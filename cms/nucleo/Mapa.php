<?php

declare(strict_types=1);

namespace Cms;

/**
 * O lugar de um mapa do Google, escrito de qualquer um destes jeitos:
 *
 *   - endereço ou nome, como se procura no Google Maps
 *   - link do botão Compartilhar, curto (maps.app.goo.gl) ou longo
 *   - código do botão "Incorporar um mapa"
 *
 * Um link é guardado numa forma curta, só com o nome, as coordenadas e o número do lugar no Google.
 * Assim o site monta o mapa sem consultar o Google de novo.
 */
final class Mapa
{
    /** Tamanho da coluna no banco. */
    private const TAMANHO_MAXIMO = 190;
    private const REDIRECIONAMENTOS = 5;
    private const ESPERA = 5; // segundos

    /** Prepara para gravar o que a pessoa digitou ou colou. */
    public static function guardar(string $texto): string
    {
        $link = self::linkEm($texto);
        if ($link === null) {
            return mb_substr($texto, 0, self::TAMANHO_MAXIMO);
        }
        if (self::curto($link)) {
            $link = self::seguir($link);
        }
        $lugar = self::lugarDoLink($link) ?? throw new Aviso(t('erro.mapa_link'));

        return self::montarLink($lugar);
    }

    /**
     * O que o site precisa para mostrar o mapa.
     *
     * @return array{nome: string, abrir: string, incorporar: string}|null
     */
    public static function ler(string $guardado): ?array
    {
        if ($guardado === '') {
            return null;
        }
        $lugar = self::linkEm($guardado) === null
            ? ['nome' => $guardado, 'numero' => '', 'coordenadas' => '']
            : self::lugarDoLink($guardado);
        if (!$lugar) {
            return null;
        }
        // Do mais exato para o menos: o número identifica o lugar mesmo que o nome mude ou se repita
        $procura = match (true) {
            $lugar['numero'] !== '' => ['cid' => $lugar['numero']],
            $lugar['coordenadas'] !== '' => ['q' => $lugar['coordenadas'], 'z' => 17],
            default => ['q' => $lugar['nome']],
        };
        $busca = $lugar['coordenadas'] ?: $lugar['nome'];

        return [
            'nome' => $lugar['nome'],
            'abrir' => $lugar['numero'] !== ''
                ? 'https://www.google.com/maps?cid=' . $lugar['numero']
                : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($busca),
            'incorporar' => 'https://www.google.com/maps?' . http_build_query($procura + ['output' => 'embed']),
        ];
    }

    /** O primeiro endereço da web no texto: o celular copia o nome do lugar junto com o link. */
    private static function linkEm(string $texto): ?string
    {
        if (!preg_match('~https?://[^\s"\'<>]+~i', html_entity_decode($texto), $achado)) {
            return null;
        }

        return $achado[0];
    }

    private static function curto(string $link): bool
    {
        $partes = parse_url($link);
        $dominio = strtolower($partes['host'] ?? '');

        return $dominio === 'maps.app.goo.gl'
            || ($dominio === 'goo.gl' && str_starts_with($partes['path'] ?? '', '/maps/'));
    }

    /** Só endereços do próprio Google: o servidor nunca visita outro site a pedido de quem preenche o campo. */
    private static function doGoogle(string $link): bool
    {
        $dominio = (string) parse_url($link, PHP_URL_HOST);

        return (bool) preg_match('/^((www|maps|consent)\.)?google\.(com?\.)?[a-z]{2,3}$/Di', $dominio);
    }

    /** Descobre para onde leva um link curto. Guarda a resposta, porque a prévia pergunta a cada mudança. */
    private static function seguir(string $link): string
    {
        $arquivo = Config::raiz('dados/mapas/' . hash('sha256', $link) . '.txt');
        if (is_file($arquivo)) {
            return (string) file_get_contents($arquivo);
        }
        $destino = $link;
        for ($i = 0; $i < self::REDIRECIONAMENTOS && self::curto($destino); $i++) {
            $destino = self::redirecionamento($destino);
        }
        if (!self::doGoogle($destino)) {
            throw new Aviso(t('erro.mapa_curto'));
        }
        if (is_dir(dirname($arquivo)) || @mkdir(dirname($arquivo), 0755)) {
            file_put_contents($arquivo, $destino, LOCK_EX);
        }

        return $destino;
    }

    /** O endereço que o Google responde, sem abrir a página. Vazio quando não há resposta. */
    private static function redirecionamento(string $link): string
    {
        $link = (string) preg_replace('~^http:~i', 'https:', $link);
        if (function_exists('curl_init')) {
            $pedido = curl_init($link);
            curl_setopt_array($pedido, [
                CURLOPT_NOBODY => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => self::ESPERA,
            ]);
            curl_exec($pedido);
            $destino = (string) curl_getinfo($pedido, CURLINFO_REDIRECT_URL);
            curl_close($pedido);

            return $destino;
        }
        $opcoes = ['http' => ['method' => 'HEAD', 'follow_location' => 0, 'timeout' => self::ESPERA]];
        foreach (@get_headers($link, false, stream_context_create($opcoes)) ?: [] as $linha) {
            if (stripos($linha, 'Location:') === 0) {
                return trim(substr($linha, strlen('Location:')));
            }
        }

        return '';
    }

    /**
     * Nome, número e coordenadas de um link do Google Maps. Sem nenhum deles, devolve null.
     *
     * @return array{nome: string, numero: string, coordenadas: string}|null
     */
    private static function lugarDoLink(string $link): ?array
    {
        if (!self::doGoogle($link)) {
            return null;
        }
        parse_str((string) parse_url($link, PHP_URL_QUERY), $parametros);
        $parametro = static fn (string $nome): string => textoOuVazio($parametros[$nome] ?? '');

        // Na Europa, o Google pode pedir o aceite dos cookies antes: o link certo vem dentro
        if (str_starts_with((string) parse_url($link, PHP_URL_HOST), 'consent.')) {
            $continua = $parametro('continue');

            return str_contains($continua, '://consent.') ? null : self::lugarDoLink($continua);
        }
        $caminho = (string) parse_url($link, PHP_URL_PATH);
        $dados = $caminho . $parametro('pb'); // o código de incorporar traz tudo em "pb"

        $nome = match (true) {
            (bool) preg_match('~/maps/(?:place|search)/([^/@]+)~', $caminho, $achado) => urldecode($achado[1]),
            (bool) preg_match('/!1s0x[0-9a-f]+:0x[0-9a-f]+!2s([^!]+)/i', $dados, $achado) => urldecode($achado[1]),
            default => $parametro('q') ?: $parametro('query'),
        };
        $numero = preg_match('/0x[0-9a-f]+:0x([0-9a-f]{1,16})\b/i', $dados . ' ' . $parametro('ftid'), $achado)
            ? self::paraDecimal($achado[1])
            : (ctype_digit($parametro('cid')) ? $parametro('cid') : '');

        $coordenadas = self::coordenadas($dados);
        if ($coordenadas === '' && self::pareceCoordenada($parametro('ll'))) {
            $coordenadas = $parametro('ll');
        }
        if (self::pareceCoordenada($nome)) {
            $coordenadas = $coordenadas ?: str_replace([' ', '+'], '', $nome);
            $nome = '';
        }
        if ($nome === '' && $numero === '' && $coordenadas === '') {
            return null;
        }

        return ['nome' => trim($nome), 'numero' => $numero, 'coordenadas' => $coordenadas];
    }

    /** "-22.508,-43.175". Prefere o ponto do lugar (!3d!4d) ao centro da tela (@ ou !2d!3d). */
    private static function coordenadas(string $dados): string
    {
        $numero = '(-?\d{1,3}(?:\.\d+)?)';

        return match (true) {
            (bool) preg_match("/!3d$numero!4d$numero/", $dados, $ponto) => "$ponto[1],$ponto[2]",
            (bool) preg_match("/@$numero,$numero/", $dados, $ponto) => "$ponto[1],$ponto[2]",
            (bool) preg_match("/!2d$numero!3d$numero/", $dados, $ponto) => "$ponto[2],$ponto[1]",
            default => '',
        };
    }

    private static function pareceCoordenada(string $texto): bool
    {
        return (bool) preg_match('/^\s*-?\d{1,3}\.\d+\s*,[\s+]*-?\d{1,3}\.\d+\s*$/D', $texto);
    }

    /** O número do lugar vem em base 16, e o endereço do mapa pede em base 10. */
    private static function paraDecimal(string $hexadecimal): string
    {
        $completo = str_pad($hexadecimal, 16, '0', STR_PAD_LEFT);
        $numero = (hexdec(substr($completo, 0, 8)) << 32) | hexdec(substr($completo, 8));

        return sprintf('%u', $numero);
    }

    /**
     * Um link do Google Maps com o mínimo para voltar ao mesmo lugar. Um nome longo demais é cortado.
     *
     * @param array{nome: string, numero: string, coordenadas: string} $lugar
     */
    private static function montarLink(array $lugar): string
    {
        $parametros = array_filter(['cid' => $lugar['numero'], 'll' => $lugar['coordenadas']]);
        $nome = $lugar['nome'];
        do {
            $link = 'https://www.google.com/maps?' . http_build_query(array_filter(['q' => $nome]) + $parametros);
            $nome = mb_substr($nome, 0, -1);
        } while (strlen($link) > self::TAMANHO_MAXIMO);

        return $link;
    }
}
