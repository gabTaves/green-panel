<?php

declare(strict_types=1);

namespace Cms;

/**
 * Recebe cada pedido do painel e decide para onde ele vai:
 *
 *   ?p=item mostra uma tela. Os dados vêm de Telas, e o HTML, de cms/admin/telas/.
 *   Um formulário com "acao" executa um método de cms/nucleo/Acoes/ e redireciona.
 */
final class Painel
{
    /** tela => quem pode abrir */
    private const TELAS = [
        'login' => 'publico',
        'esqueci' => 'publico',
        'redefinir' => 'publico',
        'primeiro-acesso' => 'publico',
        'inicio' => 'editor',
        'modulo' => 'editor',
        'grupo' => 'editor',
        'item' => 'editor',
        'imagens' => 'editor',
        'conta' => 'editor',
        'usuarios' => 'administrador',
        'usuario' => 'administrador',
        'modulos' => 'administrador',
        'copias' => 'administrador',
        'atualizar' => 'administrador',
        'registro' => 'administrador',
        'email' => 'administrador',
        'integracoes' => 'administrador',
        'no-ar' => 'administrador',
    ];

    /** ação => [classe, método, quem pode, tela em que o erro aparece] */
    private const ACOES = [
        'entrar' => [Acoes\Acesso::class, 'entrar', 'publico', 'login'],
        'esqueci' => [Acoes\Acesso::class, 'esqueci', 'publico', 'esqueci'],
        'redefinir' => [Acoes\Acesso::class, 'redefinir', 'publico', 'redefinir'],
        'primeiro-acesso' => [Acoes\Acesso::class, 'primeiroAcesso', 'publico', 'primeiro-acesso'],
        'sair' => [Acoes\Acesso::class, 'sair', 'editor', 'inicio'],
        'trocar-senha' => [Acoes\Acesso::class, 'trocarSenha', 'editor', 'conta'],
        'salvar-item' => [Acoes\Conteudo::class, 'salvar', 'editor', 'item'],
        'publicar-item' => [Acoes\Conteudo::class, 'publicar', 'editor', 'item'],
        'descartar-item' => [Acoes\Conteudo::class, 'descartar', 'editor', 'item'],
        'apagar-item' => [Acoes\Conteudo::class, 'apagar', 'editor', 'item'],
        'publicar-tudo' => [Acoes\Conteudo::class, 'publicarTudo', 'editor', 'modulo'],
        'ordenar' => [Acoes\Conteudo::class, 'ordenar', 'editor', 'modulo'],
        'alternar' => [Acoes\Conteudo::class, 'alternar', 'editor', 'modulo'],
        'enviar-imagem' => [Acoes\Arquivos::class, 'enviar', 'editor', 'imagens'],
        'apagar-imagem' => [Acoes\Arquivos::class, 'apagar', 'editor', 'imagens'],
        'salvar-usuario' => [Acoes\Administracao::class, 'salvarUsuario', 'administrador', 'usuario'],
        'salvar-modulos' => [Acoes\Administracao::class, 'salvarModulos', 'administrador', 'modulos'],
        'baixar-copia' => [Acoes\Administracao::class, 'baixarCopia', 'administrador', 'copias'],
        'salvar-email' => [Acoes\Servidor::class, 'salvarEmail', 'administrador', 'email'],
        'testar-email' => [Acoes\Servidor::class, 'testarEmail', 'administrador', 'email'],
        'salvar-integracoes' => [Acoes\Servidor::class, 'salvarIntegracoes', 'administrador', 'integracoes'],
        'procurar-atualizacao' => [Acoes\Servidor::class, 'procurarAtualizacao', 'administrador', 'atualizar'],
        'instalar-atualizacao' => [Acoes\Servidor::class, 'instalarAtualizacao', 'administrador', 'atualizar'],
        'por-no-ar' => [Acoes\Servidor::class, 'porNoAr', 'administrador', 'no-ar'],
        'por-em-manutencao' => [Acoes\Servidor::class, 'porEmManutencao', 'administrador', 'no-ar'],
        'criar-link-equipe' => [Acoes\Servidor::class, 'criarLinkDaEquipe', 'administrador', 'no-ar'],
        'apagar-link-equipe' => [Acoes\Servidor::class, 'apagarLinkDaEquipe', 'administrador', 'no-ar'],
        'desfazer' => [Acoes\Administracao::class, 'desfazer', 'administrador', 'registro'],
    ];

    public static function atender(string $raiz): void
    {
        Resposta::cabecalhos();
        try {
            Config::iniciar($raiz);
            Pastas::preparar();
            Banco::conectar();
            $copiou = Copias::diaria(); // antes das migrações, que mudam as tabelas
            Atualizacao::atualizarBanco();
            if ($copiou) {
                Registro::limpar();
            }
            Sessao::iniciar();
            if (self::entrouPeloLinkDaEquipe()) {
                return;
            }
            if (Sessao::usuario()) {
                Manutencao::liberarNavegador();
            }
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                self::executar();
            } else {
                self::abrir(pedido('p', 'inicio'));
            }
        } catch (\Throwable $erro) {
            error_log('cms: ' . $erro);
            http_response_code(500);
            Resposta::tela('erro', ['titulo' => t('titulo.erro')]);
        }
    }

    /** O link da equipe (Site no ar) leva ao site já liberado, sem passar pelo login. */
    private static function entrouPeloLinkDaEquipe(): bool
    {
        if (!isset($_GET['equipe']) || !Manutencao::entrarPeloLink(textoOuVazio($_GET['equipe']))) {
            return false;
        }
        header('Location: ' . Site::base(), true, 302);

        return true;
    }

    private static function executar(): void
    {
        if (self::passouDoLimiteDaHospedagem()) {
            return;
        }
        [$classe, $metodo, $papel, $tela] = self::ACOES[post('acao')] ?? [null, null, 'publico', 'inicio'];
        if (!$classe || !Sessao::confereToken()) {
            self::recusarFormulario($tela);

            return;
        }
        if (!self::pode($papel)) {
            Resposta::ir('inicio');

            return;
        }
        try {
            [$classe, $metodo]();
        } catch (Aviso $aviso) {
            if (Resposta::pedeJson()) {
                Resposta::json(422, ['erro' => $aviso->getMessage()]);

                return;
            }
            http_response_code(422);
            self::abrir($tela, $aviso);
        }
    }

    /** Acima do limite da hospedagem, o PHP descarta o formulário inteiro, inclusive o token. */
    private static function passouDoLimiteDaHospedagem(): bool
    {
        $aceita = (string) ini_get('post_max_size');
        $limite = bytes($aceita);
        if ($limite <= 0 || (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) <= $limite) {
            return false;
        }
        Sessao::avisar(t('erro.arquivo_hospedagem', $aceita), false);
        Resposta::ir(pedido('p', 'inicio'), Telas::moduloEItem());

        return true;
    }

    private static function recusarFormulario(string $tela): void
    {
        if (Resposta::pedeJson()) {
            Resposta::json(403, ['erro' => t('erro.formulario')]);

            return;
        }
        Sessao::avisar(t('erro.formulario'), false);
        Resposta::ir($tela, self::ehDeModulo($tela) ? Telas::moduloEItem() : []);
    }

    /** Mostra a tela ou, se ela não serve para este pedido, redireciona. $erro é o que impediu a ação. */
    private static function abrir(string $tela, ?Aviso $erro = null): void
    {
        $tela = self::telaCerta($tela);
        $papel = self::TELAS[$tela] ?? null;
        if ($papel === null) {
            http_response_code(404);
            Resposta::tela('nao-encontrada', ['titulo' => t('titulo.nao_encontrada')] + self::aviso($erro));

            return;
        }
        $jaEntrou = Sessao::usuario() !== null;
        if (!self::pode($papel)) {
            Resposta::ir($jaEntrou ? 'inicio' : 'login');

            return;
        }
        if ($papel === 'publico' && $jaEntrou) {
            Resposta::ir('inicio');

            return;
        }
        if (self::ehDeModulo($tela) && self::foiParaOutroItem($tela, $erro)) {
            return;
        }
        $aviso = self::aviso($erro);
        Resposta::tela($tela, Telas::dados($tela, $erro) + $aviso);
    }

    /** Sem usuários, só existe o primeiro acesso. Depois dele, essa tela deixa de existir. */
    private static function telaCerta(string $tela): string
    {
        if (!Banco::contar('cms_usuarios')) {
            return 'primeiro-acesso';
        }
        if ($tela === 'primeiro-acesso') {
            return 'inicio';
        }
        $semModulo = self::ehDeModulo($tela) && !Modulos::paraMudar(pedido('m'))
            || $tela === 'grupo' && !Modulos::doGrupo(pedido('g'));

        return $semModulo && Sessao::usuario() ? 'nao-encontrada' : $tela;
    }

    /** Um módulo de item único não tem lista, e um item apagado não tem formulário. */
    private static function foiParaOutroItem(string $tela, ?Aviso $erro): bool
    {
        $modulo = Modulos::paraMudar(pedido('m'));
        $id = (int) pedido('id');
        if ($modulo['unico'] && !$erro) {
            $unico = (int) (Itens::noPainel($modulo['tabela'])[0]['id'] ?? 0);
            if ($tela === 'modulo' || $id !== $unico) {
                Resposta::ir('item', array_filter(['m' => $modulo['slug'], 'id' => $unico]));

                return true;
            }
        }
        if ($tela === 'item' && $id && !Itens::um($modulo['tabela'], $id)) {
            Sessao::avisar(t('erro.item_sumiu'), false);
            Resposta::ir('modulo', ['m' => $modulo['slug']]);

            return true;
        }

        return false;
    }

    /** @return array{aviso: array{string, bool}|null} */
    private static function aviso(?Aviso $erro): array
    {
        return ['aviso' => $erro ? [$erro->getMessage(), false] : Sessao::pegarAviso()];
    }

    private static function ehDeModulo(string $tela): bool
    {
        return in_array($tela, ['modulo', 'item'], true);
    }

    private static function pode(string $papel): bool
    {
        return match ($papel) {
            'publico' => true,
            'editor' => Sessao::usuario() !== null,
            default => Sessao::administrador(),
        };
    }
}
