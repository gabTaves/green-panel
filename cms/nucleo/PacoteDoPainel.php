<?php

declare(strict_types=1);

namespace Cms;

use ZipArchive;

/**
 * Instala no site um pacote assinado de uma versão do painel. Antes de trocar a pasta cms/ inteira, guarda a
 * pasta antiga e o banco em dados/atualizacoes/. Se a troca da pasta falhar, a antiga volta no lugar.
 */
final class PacoteDoPainel
{
    private const CHAVE_PUBLICA = 'cms/chave-publica-das-atualizacoes.pem';
    private const PASTA_DAS_COPIAS = 'dados/atualizacoes';
    private const MANIFESTO = 'cms/versao.json';

    /**
     * @return array{versao: string, arquivos: int, copia: string}
     * @throws Aviso quando o pacote, a assinatura, a versão ou o contrato não servem
     */
    public static function instalar(
        string $raiz,
        string $arquivoZip,
        string $arquivoAssinatura,
        string $versaoEsperada,
        ?string $chavePublica = null,
    ): array {
        $raiz = rtrim(str_replace('\\', '/', $raiz), '/');
        $chavePublica ??= (string) @file_get_contents("$raiz/" . self::CHAVE_PUBLICA);
        self::conferirAssinatura($arquivoZip, $arquivoAssinatura, $chavePublica);
        $preparo = self::preparar($raiz, $arquivoZip, $versaoEsperada);
        $temporaria = $preparo['pasta'];
        try {
            $copia = self::guardarCopia($raiz, $versaoEsperada);
            self::trocarCms($raiz, "$temporaria/cms", $copia);
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            Versao::esquecer();

            return [
                'versao' => $preparo['versao'],
                'arquivos' => $preparo['arquivos'],
                'copia' => substr($copia, strlen($raiz) + 1),
            ];
        } finally {
            self::apagar($temporaria);
        }
    }

    /**
     * Põe a pasta cms/ nova no lugar da antiga. A antiga vai para a cópia; se a nova não entrar, a antiga volta.
     */
    public static function trocarCms(string $raiz, string $cmsNova, string $copia): void
    {
        if (!@rename("$raiz/cms", "$copia/cms")) {
            throw new Aviso(t('erro.atualizacao_trocar'));
        }
        if (!@rename($cmsNova, "$raiz/cms")) {
            @rename("$copia/cms", "$raiz/cms");
            throw new Aviso(t('erro.atualizacao_voltar'));
        }
    }

    /** A assinatura RSA-SHA256 do zip confere com a chave pública que veio com o painel? */
    public static function conferirAssinatura(string $arquivoZip, string $arquivoAssinatura, string $chavePublica): void
    {
        if (!function_exists('openssl_verify')) {
            throw new Aviso(t('erro.atualizacao_sem_openssl'));
        }
        $assinatura = base64_decode(
            preg_replace('/\s+/', '', (string) @file_get_contents($arquivoAssinatura)) ?? '',
            true,
        );
        $conteudo = @file_get_contents($arquivoZip);
        $certo = $assinatura !== false && $conteudo !== false && $chavePublica !== ''
            && openssl_verify($conteudo, $assinatura, $chavePublica, OPENSSL_ALGO_SHA256) === 1;
        if (!$certo) {
            throw new Aviso(t('erro.atualizacao_assinatura'));
        }
    }

    /**
     * Confere o zip e o extrai para uma pasta temporária. A pasta cms/ do site ainda não é tocada aqui.
     *
     * @return array{pasta: string, versao: string, arquivos: int}
     */
    private static function preparar(string $raiz, string $arquivoZip, string $versaoEsperada): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new Aviso(t('erro.sem_zip'));
        }
        $zip = new ZipArchive();
        if ($zip->open($arquivoZip, ZipArchive::CHECKCONS) !== true) {
            throw new Aviso(t('erro.atualizacao_zip'));
        }
        $temporaria = '';
        try {
            $manifesto = json_decode((string) $zip->getFromName(self::MANIFESTO), true);
            if (
                !is_array($manifesto) || !is_string($manifesto['versao'] ?? null)
                || !is_array($manifesto['arquivos'] ?? null)
            ) {
                throw new Aviso(t('erro.atualizacao_manifesto'));
            }
            $versao = $manifesto['versao'];
            if ($versao !== $versaoEsperada) {
                throw new Aviso(t('erro.atualizacao_versao', $versao, $versaoEsperada));
            }
            if (version_compare($versao, Config::VERSAO, '<=')) {
                throw new Aviso(t('erro.atualizacao_nao_nova', $versao, Config::VERSAO));
            }
            $minimo = (int) ($manifesto['contrato_minimo'] ?? $manifesto['contrato'] ?? 0);
            $maximo = (int) ($manifesto['contrato'] ?? 0);
            $doSite = self::contratoEsperado($raiz);
            if ($doSite !== null && ($doSite < $minimo || $doSite > $maximo)) {
                throw new Aviso(t('erro.atualizacao_contrato', $doSite, $minimo, $maximo));
            }

            $pasta = "$raiz/" . self::PASTA_DAS_COPIAS;
            $temporaria = "$pasta/nova-" . bin2hex(random_bytes(4));
            if (!is_dir($pasta) && !@mkdir($pasta, 0755, true) && !is_dir($pasta)) {
                throw new Aviso(t('erro.atualizacao_pasta'));
            }
            if (!@mkdir($temporaria, 0755, true) && !is_dir($temporaria)) {
                throw new Aviso(t('erro.atualizacao_pasta'));
            }
            $vistos = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nome = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (str_ends_with($nome, '/')) {
                    continue;
                }
                if (!self::nomeSeguro($nome) || isset($vistos[$nome])) {
                    throw new Aviso(t('erro.atualizacao_zip'));
                }
                $vistos[$nome] = true;
                $destino = "$temporaria/$nome";
                if (
                    !is_dir(dirname($destino)) && !@mkdir(dirname($destino), 0755, true)
                    && !is_dir(dirname($destino))
                ) {
                    throw new Aviso(t('erro.atualizacao_pasta'));
                }
                $conteudo = $zip->getFromIndex($i);
                if ($conteudo === false || @file_put_contents($destino, $conteudo, LOCK_EX) === false) {
                    throw new Aviso(t('erro.atualizacao_extrair'));
                }
            }
            foreach ($manifesto['arquivos'] as $caminho => $resumo) {
                if (
                    !is_string($caminho) || !self::nomeSeguro($caminho) || !is_string($resumo)
                    || !is_file("$temporaria/$caminho")
                    || !hash_equals($resumo, Versao::resumo("$temporaria/$caminho"))
                ) {
                    throw new Aviso(t('erro.atualizacao_arquivo', (string) $caminho));
                }
            }

            return ['pasta' => $temporaria, 'versao' => $versao, 'arquivos' => count($manifesto['arquivos'])];
        } catch (\Throwable $erro) {
            self::apagar($temporaria);
            throw $erro;
        } finally {
            $zip->close();
        }
    }

    /** Guarda o banco e devolve a pasta da cópia; a cms/ antiga vai para lá na hora da troca. */
    private static function guardarCopia(string $raiz, string $versao): string
    {
        $pasta = "$raiz/" . self::PASTA_DAS_COPIAS;
        if (!is_dir($pasta) && !@mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            throw new Aviso(t('erro.atualizacao_pasta'));
        }
        $limpa = trim((string) preg_replace('/[^0-9A-Za-z.-]/', '', $versao));
        $copia = "$pasta/antes-da-$limpa-" . date('Y-m-d-His');
        if (file_exists($copia)) {
            $copia .= '-' . bin2hex(random_bytes(2));
        }
        if (!@mkdir($copia, 0755) && !is_dir($copia)) {
            throw new Aviso(t('erro.atualizacao_pasta'));
        }
        try {
            Copias::copiarPara("$copia/banco." . (Banco::mysql() ? 'sql' : 'sqlite'));
        } catch (\Throwable $erro) {
            error_log('cms, cópia antes de atualizar pelo painel: ' . $erro->getMessage());
            throw new Aviso(t('erro.atualizacao_copia_banco'));
        }

        return $copia;
    }

    /** O contrato que o site espera: o CONTRATO_DO_PAINEL de inc/painel.php; um Alicerce 4 espera o 1. */
    private static function contratoEsperado(string $raiz): ?int
    {
        $arquivo = "$raiz/inc/painel.php";
        if (!is_file($arquivo)) {
            return null;
        }
        $texto = (string) @file_get_contents($arquivo);
        if (preg_match('/\bconst\s+CONTRATO_DO_PAINEL\s*=\s*(\d+)\s*;/', $texto, $achado) === 1) {
            return (int) $achado[1];
        }

        return 1;
    }

    private static function nomeSeguro(string $nome): bool
    {
        if (!str_starts_with($nome, 'cms/') || str_contains($nome, "\0") || str_contains($nome, '\\')) {
            return false;
        }
        foreach (explode('/', $nome) as $parte) {
            if ($parte === '' || $parte === '.' || $parte === '..') {
                return false;
            }
        }

        return true;
    }

    private static function apagar(string $pasta): void
    {
        if ($pasta === '' || !is_dir($pasta)) {
            return;
        }
        $itens = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($pasta, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($itens as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($pasta);
    }
}
