<?php

declare(strict_types=1);

namespace Cms;

/**
 * A atualização pelo painel: procura a última release do GitHub, guarda a resposta e, quando a pessoa manda,
 * baixa o pacote e a assinatura e entrega ao PacoteDoPainel. Só troca cms/; o que é do site fica em inc/painel/.
 */
final class AtualizacaoRemota
{
    private const CONSULTA = 'dados/atualizacao-do-painel.json';

    /**
     * Busca a última versão publicada. Devolve null quando o repositório ainda não tem uma release.
     *
     * @return array<string, mixed>|null
     */
    public static function procurar(): ?array
    {
        $versao = GitHub::ultimaVersao();
        if ($versao === null) {
            self::apagarConsulta();

            return null;
        }
        $versao['consultado_em'] = date('d/m/Y H:i');
        self::guardarConsulta($versao);

        return $versao;
    }

    /** @return array<string, mixed>|null a última resposta guardada pela busca */
    public static function ultimaConsulta(): ?array
    {
        $texto = @file_get_contents(Config::raiz(self::CONSULTA));
        $dados = $texto === false ? null : json_decode($texto, true);
        if (
            !is_array($dados) || !is_string($dados['versao'] ?? null)
            || !is_string($dados['pacote'] ?? null) || !is_string($dados['assinatura'] ?? null)
        ) {
            return null;
        }

        return $dados;
    }

    /** @param array<string, mixed> $consulta */
    public static function haVersaoNova(array $consulta): bool
    {
        return version_compare((string) ($consulta['versao'] ?? ''), Config::VERSAO, '>');
    }

    /**
     * Por que o botão não pode trocar cms/ agora. Vazio quando pode.
     * Um site de antes da 0.20.0 guarda o config e os módulos próprios em cms/, que a troca apagaria.
     */
    public static function impedimento(): string
    {
        if (Lugares::antigos() !== []) {
            return t('erro.atualizacao_site_antigo');
        }
        $conferencia = Versao::conferir();
        if ($conferencia === null) {
            return t('erro.atualizacao_sem_manifesto');
        }
        if (array_filter($conferencia) !== []) {
            return t('erro.atualizacao_cms_diferente');
        }

        return '';
    }

    /**
     * Baixa, confere a assinatura e instala a consulta guardada. Devolve o que ficou na cópia de antes.
     *
     * @return array{versao: string, arquivos: int, copia: string}
     * @throws Aviso
     */
    public static function instalar(): array
    {
        $consulta = self::ultimaConsulta();
        if ($consulta === null) {
            throw new Aviso(t('erro.atualizacao_sem_consulta'));
        }
        if (!self::haVersaoNova($consulta)) {
            throw new Aviso(t('erro.atualizacao_nao_nova', (string) $consulta['versao'], Config::VERSAO));
        }
        $impedimento = self::impedimento();
        if ($impedimento !== '') {
            throw new Aviso($impedimento);
        }
        $pasta = Config::raiz('dados/atualizacoes');
        if (!is_dir($pasta) && !@mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            throw new Aviso(t('erro.atualizacao_pasta'));
        }
        $trava = @fopen("$pasta/.trava", 'c');
        if ($trava === false || !@flock($trava, LOCK_EX | LOCK_NB)) {
            if ($trava !== false) {
                fclose($trava);
            }
            throw new Aviso(t('erro.atualizacao_em_andamento'));
        }
        $numero = bin2hex(random_bytes(4));
        $zip = "$pasta/baixando-$numero.zip";
        $assinatura = "$zip.sig";
        try {
            GitHub::baixar((string) $consulta['pacote'], $zip);
            GitHub::baixar((string) $consulta['assinatura'], $assinatura);

            return PacoteDoPainel::instalar(Config::raiz(), $zip, $assinatura, (string) $consulta['versao']);
        } finally {
            @unlink($zip);
            @unlink($assinatura);
            @flock($trava, LOCK_UN);
            fclose($trava);
        }
    }

    /** @param array<string, mixed> $consulta */
    private static function guardarConsulta(array $consulta): void
    {
        $arquivo = Config::raiz(self::CONSULTA);
        $texto = json_encode($consulta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($texto === false || @file_put_contents($arquivo, "$texto\n", LOCK_EX) === false) {
            throw new Aviso(t('erro.atualizacao_consulta_guardar'));
        }
    }

    private static function apagarConsulta(): void
    {
        @unlink(Config::raiz(self::CONSULTA));
    }
}
