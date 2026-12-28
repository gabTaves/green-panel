<?php

declare(strict_types=1);

namespace Cms;

/**
 * O que o botão de atualizar pergunta ao GitHub: qual é a última versão publicada, qual é o pacote dela e a
 * assinatura. Usa cURL quando existe e, sem ele, o fopen dos endereços (allow_url_fopen).
 */
final class GitHub
{
    public const REPOSITORIO = 'gabTaves/green-panel';
    private const ULTIMA = 'https://api.github.com/repos/' . self::REPOSITORIO . '/releases/latest';
    private const LIMITE_DO_JSON = 1000000;
    private const LIMITE_DO_PACOTE = 50000000;
    private const ESPERA = 20;

    /**
     * A versão mais nova publicada, ou null quando o repositório ainda não tem uma release.
     *
     * @return array{versao: string, tag: string, notas: string, pagina: string, data: string,
     *     pacote: string, assinatura: string, pacote_nome: string, assinatura_nome: string}|null
     */
    public static function ultimaVersao(): ?array
    {
        $resposta = self::pedir(self::ULTIMA, self::LIMITE_DO_JSON);
        if ($resposta['codigo'] === 404) {
            return null;
        }
        $dados = json_decode($resposta['corpo'], true);
        if ($resposta['codigo'] !== 200 || !is_array($dados)) {
            throw new Aviso(t('erro.atualizacao_resposta', $resposta['codigo']));
        }

        return self::interpretar($dados);
    }

    /**
     * Lê a resposta da API de uma release. Fica à parte para os testes lerem um exemplo sem rede.
     *
     * @param array<string, mixed> $dados
     * @return array{versao: string, tag: string, notas: string, pagina: string, data: string,
     *     pacote: string, assinatura: string, pacote_nome: string, assinatura_nome: string}
     */
    public static function interpretar(array $dados): array
    {
        $tag = is_string($dados['tag_name'] ?? null) ? $dados['tag_name'] : '';
        if (preg_match('/^v(\d+\.\d+\.\d+)$/D', $tag, $achado) !== 1) {
            throw new Aviso(t('erro.atualizacao_tag'));
        }
        $versao = $achado[1];
        $pacoteNome = "green-panel-$versao.zip";
        $assinaturaNome = "$pacoteNome.sig";
        $porNome = [];
        foreach (($dados['assets'] ?? []) as $asset) {
            if (is_array($asset) && is_string($asset['name'] ?? null)) {
                $porNome[$asset['name']] = $asset;
            }
        }
        $pacote = $porNome[$pacoteNome] ?? null;
        $assinatura = $porNome[$assinaturaNome] ?? null;
        if ($pacote === null || $assinatura === null) {
            throw new Aviso(t('erro.atualizacao_sem_arquivo', $pacoteNome));
        }
        $pagina = is_string($dados['html_url'] ?? null) ? $dados['html_url'] : '';

        return [
            'versao' => $versao,
            'tag' => $tag,
            'notas' => is_string($dados['body'] ?? null) ? $dados['body'] : '',
            'pagina' => self::enderecoSeguro($pagina),
            'data' => is_string($dados['published_at'] ?? null) ? $dados['published_at'] : '',
            'pacote' => self::enderecoSeguro(self::doAsset($pacote)),
            'assinatura' => self::enderecoSeguro(self::doAsset($assinatura)),
            'pacote_nome' => $pacoteNome,
            'assinatura_nome' => $assinaturaNome,
        ];
    }

    /** Baixa um endereço para um arquivo. */
    public static function baixar(string $endereco, string $destino): void
    {
        self::enderecoSeguro($endereco);
        $resposta = self::pedir($endereco, self::LIMITE_DO_PACOTE);
        if ($resposta['codigo'] !== 200) {
            throw new Aviso(t('erro.atualizacao_baixar', $resposta['codigo']));
        }
        if (@file_put_contents($destino, $resposta['corpo'], LOCK_EX) === false) {
            throw new Aviso(t('erro.atualizacao_gravacao'));
        }
    }

    /** @param array<string, mixed> $asset */
    private static function doAsset(array $asset): string
    {
        return is_string($asset['browser_download_url'] ?? null) ? $asset['browser_download_url'] : '';
    }

    private static function enderecoSeguro(string $endereco): string
    {
        $partes = parse_url($endereco);
        $host = is_array($partes) ? (string) ($partes['host'] ?? '') : '';
        $permitidos = ['github.com', 'api.github.com', 'raw.githubusercontent.com', 'objects.githubusercontent.com',
            'release-assets.githubusercontent.com'];
        $ehDoGitHub = in_array($host, $permitidos, true) || str_ends_with($host, '.githubusercontent.com');
        if (($partes['scheme'] ?? '') !== 'https' || !$ehDoGitHub) {
            throw new Aviso(t('erro.atualizacao_endereco'));
        }

        return $endereco;
    }

    /**
     * @return array{codigo: int, corpo: string}
     * @throws Aviso quando não há como falar com o GitHub
     */
    private static function pedir(string $endereco, int $limite): array
    {
        if (function_exists('curl_init')) {
            $pedido = curl_init($endereco);
            curl_setopt_array($pedido, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => self::ESPERA,
                CURLOPT_USERAGENT => 'Green Panel/' . Config::VERSAO,
                CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28'],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_MAXFILESIZE => $limite,
            ]);
            $corpo = curl_exec($pedido);
            $codigo = (int) curl_getinfo($pedido, CURLINFO_RESPONSE_CODE);
            $erro = curl_error($pedido);
            curl_close($pedido);
            if ($corpo === false) {
                throw new Aviso(t('erro.atualizacao_conexao', $erro));
            }
            $corpo = (string) $corpo;
            if (strlen($corpo) > $limite) {
                throw new Aviso(t('erro.atualizacao_grande'));
            }

            return ['codigo' => $codigo, 'corpo' => $corpo];
        }
        if (!ini_get('allow_url_fopen')) {
            throw new Aviso(t('erro.atualizacao_sem_rede'));
        }
        $opcoes = ['http' => [
            'ignore_errors' => true,
            'timeout' => self::ESPERA,
            'header' => "User-Agent: Green Panel/" . Config::VERSAO . "\r\n"
                . "Accept: application/vnd.github+json\r\nX-GitHub-Api-Version: 2022-11-28\r\n",
        ]];
        $corpo = @file_get_contents($endereco, false, stream_context_create($opcoes), 0, $limite + 1);
        if ($corpo === false) {
            throw new Aviso(t('erro.atualizacao_conexao', 'sem resposta'));
        }
        if (strlen($corpo) > $limite) {
            throw new Aviso(t('erro.atualizacao_grande'));
        }
        $codigo = 0;
        foreach ($http_response_header ?? [] as $linha) {
            if (preg_match('~^HTTP/\S+ (\d{3})~', $linha, $achado) === 1) {
                $codigo = (int) $achado[1];
            }
        }

        return ['codigo' => $codigo, 'corpo' => $corpo];
    }
}
