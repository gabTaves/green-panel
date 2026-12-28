<?php

declare(strict_types=1);

namespace Cms\Telas;

use Cms\AtualizacaoRemota;
use Cms\Banco;
use Cms\Config;
use Cms\Integracoes;
use Cms\Lugares;
use Cms\Manutencao;
use Cms\Modulos;
use Cms\Recuperacao;
use Cms\Sessao;
use Cms\Versao;

use function Cms\pedido;
use function Cms\post;
use function Cms\t;
use function Cms\textoOuVazio;

/** As telas da conta e do servidor: senha, usuário, e-mail, integrações, registro e site no ar. */
final class Conta
{
    private const REGISTROS_NA_TELA = 100;

    /** @return array<string, mixed> */
    public static function redefinir(): array
    {
        $codigo = pedido('codigo');

        return [
            'titulo' => t('titulo.redefinir'),
            'codigo' => $codigo,
            'valido' => Recuperacao::valida($codigo),
        ];
    }

    /** @return array<string, mixed> o usuário como está no banco ou, depois de um erro, como foi digitado */
    public static function usuario(int $id): array
    {
        $salvo = $id ? Banco::um('cms_usuarios', ['id' => $id]) : null;
        $valores = isset($_POST['nome'])
            ? ['nome' => post('nome'), 'papel' => post('papel'), 'ativo' => post('ativo') === '1']
            : $salvo ?? ['nome' => '', 'papel' => 'editor', 'ativo' => true];

        return [
            'titulo' => t($id ? 'titulo.usuario_editar' : 'titulo.usuario_novo'),
            'salvo' => $salvo,
            'valores' => $valores,
        ];
    }

    /** @return array<string, mixed> */
    public static function email(): array
    {
        $padroes = [
            'SMTP_HOST' => '',
            'SMTP_SECURE' => 'tls',
            'SMTP_PORT' => '587',
            'SMTP_USER' => '',
            'MAIL_FROM' => '',
            'MAIL_FROM_NAME' => '',
            'MAIL_TO' => '',
            'CMS_URL' => '',
        ];
        $valores = [];
        foreach ($padroes as $nome => $padrao) {
            $valores[$nome] = isset($_POST[$nome]) ? post($nome, 500) : Config::ler($nome, $padrao);
        }

        return [
            'titulo' => t('titulo.email'),
            'valores' => $valores,
            'temSenha' => Config::ler('SMTP_PASS') !== '',
        ];
    }

    /** @return array<string, mixed> */
    public static function integracoes(): array
    {
        $salvos = Integracoes::salvos();
        $valores = [];
        foreach (Integracoes::LIMITES as $nome => $limite) {
            $valores[$nome] = isset($_POST[$nome]) ? post($nome, $limite) : $salvos[$nome];
        }

        return ['titulo' => t('titulo.integracoes'), 'valores' => $valores];
    }

    /**
     * O registro de todos ou de uma pessoa. "sistema" mostra o que ninguém fez pelo painel, como senhas erradas.
     *
     * @return array<string, mixed>
     */
    public static function registro(string $quem): array
    {
        $onde = match (true) {
            $quem === 'sistema' => ['usuario_id' => null],
            (int) $quem > 0 => ['usuario_id' => (int) $quem],
            default => [],
        };
        $pessoas = array_column(Banco::buscar('cms_usuarios', [], 'nome'), 'nome', 'id');

        return [
            'titulo' => t('titulo.registro'),
            'quem' => $onde ? $quem : '',
            'pessoas' => ['' => t('texto.todos')] + $pessoas + ['sistema' => t('texto.sem_pessoa')],
        ] + Lista::pagina('cms_registro', self::REGISTROS_NA_TELA, $onde);
    }

    /** @return array<string, mixed> */
    public static function noAr(): array
    {
        return [
            'titulo' => t('titulo.no_ar'),
            'temPagina' => Manutencao::temPagina(),
            'emManutencao' => Manutencao::ligada(),
            'linkDaEquipe' => self::linkDaEquipe(),
        ];
    }

    /** O endereço completo do link da equipe, para copiar e mandar. Vazio quando não há link. */
    private static function linkDaEquipe(): string
    {
        $codigo = Manutencao::linkDaEquipe();
        if ($codigo === '') {
            return '';
        }
        $site = rtrim(Config::ler('CMS_URL'), '/');
        $painel = $site !== ''
            ? "$site/cms/admin/"
            : (Sessao::https() ? 'https' : 'http') . '://' . textoOuVazio($_SERVER['HTTP_HOST'] ?? '')
                . strtok(textoOuVazio($_SERVER['REQUEST_URI'] ?? ''), '?');

        return "$painel?equipe=$codigo";
    }

    /**
     * A tela Módulos, com os avisos da atualização: arquivos de cms/ que não batem com o cms/versao.json (uma subida
     * pela metade) e o que um site de antes da 0.20.0 ainda guarda em cms/.
     *
     * @return array<string, mixed>
     */
    public static function modulos(): array
    {
        $conferencia = Versao::conferir();
        $avisos = [];
        foreach ($conferencia ?? [] as $tipo => $arquivos) {
            if ($arquivos) {
                $avisos[] = t("aviso.arquivos_$tipo", count($arquivos), implode(', ', array_slice($arquivos, 0, 5)));
            }
        }
        if ($conferencia === null) {
            $avisos[] = t('aviso.sem_versao');
        }
        $antigos = Lugares::antigos();
        if ($antigos) {
            $avisos[] = t('aviso.lugar_antigo', implode(', ', $antigos));
        }

        return [
            'titulo' => t('titulo.modulos'),
            'modulos' => Modulos::doSite(),
            'ligados' => array_keys(Modulos::lista()),
            'avisos' => $avisos,
        ];
    }

    /** A tela de atualizar o painel pelo GitHub: a versão instalada e a última resposta guardada. */
    public static function atualizar(): array
    {
        $consulta = AtualizacaoRemota::ultimaConsulta();

        return [
            'titulo' => t('titulo.atualizar'),
            'versaoAtual' => Config::VERSAO,
            'consulta' => $consulta,
            'temAtualizacao' => $consulta !== null && AtualizacaoRemota::haVersaoNova($consulta),
            'impedimento' => AtualizacaoRemota::impedimento(),
        ];
    }
}
