<?php

declare(strict_types=1);

namespace Cms\Acoes;

use Cms\AtualizacaoRemota;
use Cms\Aviso;
use Cms\Config;
use Cms\Correio;
use Cms\Env;
use Cms\Integracoes;
use Cms\Manutencao;
use Cms\Registro;
use Cms\Resposta;
use Cms\Sessao;

use function Cms\post;
use function Cms\postSenha;
use function Cms\t;

/** O que antes pedia mexer nos arquivos do servidor: pôr o site no ar e configurar o e-mail. */
final class Servidor
{
    /** Procura a última release no GitHub e guarda a resposta para a tela mostrar. */
    public static function procurarAtualizacao(): void
    {
        $consulta = AtualizacaoRemota::procurar();
        if ($consulta === null) {
            Sessao::avisar(t('aviso.atualizacao_sem_publicacao'));
        } elseif (AtualizacaoRemota::haVersaoNova($consulta)) {
            Sessao::avisar(t('aviso.atualizacao_disponivel', (string) $consulta['versao']));
        } else {
            Sessao::avisar(t('aviso.atualizacao_em_dia', Config::VERSAO));
        }
        Resposta::ir('atualizar');
    }

    /** Baixa, confere a assinatura e troca cms/. A próxima abertura do painel aplica as migrações. */
    public static function instalarAtualizacao(): void
    {
        $resultado = AtualizacaoRemota::instalar();
        Sessao::avisar(t('aviso.atualizacao_instalada', $resultado['versao'], $resultado['copia']));
        Resposta::ir('atualizar');
    }

    public static function porNoAr(): void
    {
        Manutencao::desligar();
        Registro::anotar('desligou', 'cms_manutencao', 0);
        Sessao::avisar(t('aviso.no_ar'));
        Resposta::ir('no-ar');
    }

    public static function porEmManutencao(): void
    {
        Manutencao::ligar();
        Registro::anotar('ligou', 'cms_manutencao', 0);
        Sessao::avisar(t('aviso.em_manutencao'));
        Resposta::ir('no-ar');
    }

    public static function criarLinkDaEquipe(): void
    {
        Manutencao::criarLinkDaEquipe();
        Resposta::ir('no-ar');
    }

    public static function apagarLinkDaEquipe(): void
    {
        Manutencao::apagarLinkDaEquipe();
        Sessao::avisar(t('aviso.link_equipe_apagado'));
        Resposta::ir('no-ar');
    }

    public static function salvarEmail(): void
    {
        $valores = [
            'CMS_URL' => rtrim(post('CMS_URL'), '/'),
            'SMTP_HOST' => post('SMTP_HOST'),
            'SMTP_PORT' => post('SMTP_PORT'),
            'SMTP_SECURE' => post('SMTP_SECURE'),
            'SMTP_USER' => post('SMTP_USER'),
            'MAIL_FROM' => post('MAIL_FROM'),
            'MAIL_FROM_NAME' => post('MAIL_FROM_NAME'),
            'MAIL_TO' => post('MAIL_TO', 500),
        ];
        self::conferir($valores);
        Env::gravar($valores + self::senha($valores));
        Registro::anotar('alterou', 'cms_email', 0); // sem os valores: o registro não guarda senha
        Sessao::avisar(t('aviso.email_salvo'));
        Resposta::ir('email');
    }

    /** Os códigos e os trechos que o site carrega. O registro não guarda o que mudou, só que mudou. */
    public static function salvarIntegracoes(): void
    {
        $valores = [];
        foreach (Integracoes::LIMITES as $nome => $limite) {
            $valores[$nome] = post($nome, $limite);
        }
        Integracoes::salvar($valores);
        Registro::anotar('alterou', 'cms_integracoes', 0);
        Sessao::avisar(t('aviso.integracoes_salvas'));
        Resposta::ir('integracoes');
    }

    /** Usa o que está salvo e envia para quem pediu. */
    public static function testarEmail(): void
    {
        $para = Sessao::usuario()['email'];
        try {
            Correio::enviar($para, t('email.teste_assunto'), t('email.teste_texto'));
        } catch (\Throwable $erro) {
            error_log('cms: ' . $erro->getMessage());
            throw new Aviso(t('erro.email_teste', $erro->getMessage()));
        }
        Sessao::avisar(t('aviso.email_teste', $para));
        Resposta::ir('email');
    }

    /** @param array<string, string> $valores */
    private static function conferir(array $valores): void
    {
        foreach ($valores as $nome => $valor) {
            $podeFaltar = in_array($nome, ['CMS_URL', 'MAIL_FROM_NAME'], true);
            if ($valor === '' && !$podeFaltar) {
                throw new Aviso(t('erro.obrigatorio', t("campo.$nome")));
            }
            if (preg_match('/[[:cntrl:]]/', $valor)) { // uma quebra de linha criaria outra configuração no arquivo
                throw new Aviso(t('erro.campo', t("campo.$nome")));
            }
        }
        $emails = [$valores['MAIL_FROM'], ...array_map('trim', explode(',', $valores['MAIL_TO']))];
        $certos = [
            'CMS_URL' => $valores['CMS_URL'] === '' || self::ehEndereco($valores['CMS_URL']),
            'SMTP_HOST' => preg_match('/^[a-z0-9.-]+$/iD', $valores['SMTP_HOST']) === 1,
            'SMTP_PORT' => ctype_digit($valores['SMTP_PORT']) && (int) $valores['SMTP_PORT'] <= 65535,
            'SMTP_SECURE' => in_array($valores['SMTP_SECURE'], ['tls', 'ssl'], true),
        ];
        foreach ($certos as $nome => $certo) {
            if (!$certo) {
                throw new Aviso(t('erro.campo', t("campo.$nome")));
            }
        }
        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Aviso(t('erro.email'));
            }
        }
    }

    private static function ehEndereco(string $url): bool
    {
        $semExtras = preg_match('~^https?://[^?#\s]+$~iD', $url) === 1;

        return $semExtras && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Em branco, continua a senha guardada, que nunca aparece na tela. Com outro servidor ou usuário ela precisa
     * ser digitada de novo, para ninguém conseguir que o painel a envie para um servidor qualquer.
     *
     * @param array<string, string> $valores
     * @return array<string, string>
     */
    private static function senha(array $valores): array
    {
        $senha = postSenha('SMTP_PASS');
        if ($senha !== '') {
            if (preg_match('/[[:cntrl:]]/', $senha)) {
                throw new Aviso(t('erro.campo', t('campo.SMTP_PASS')));
            }

            return ['SMTP_PASS' => $senha];
        }
        $mesmaConta = $valores['SMTP_HOST'] === Config::ler('SMTP_HOST')
            && $valores['SMTP_USER'] === Config::ler('SMTP_USER');
        if (Config::ler('SMTP_PASS') === '' || !$mesmaConta) {
            throw new Aviso(t('erro.senha_email'));
        }

        return [];
    }
}
