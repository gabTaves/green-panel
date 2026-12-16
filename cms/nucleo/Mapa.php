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

    /** Como o número do lugar aparece num link: duas partes em base 16. A segunda é a que importa. */
    private const NUMERO = '0x[0-9a-f]+:0x([0-9a-f]{1,16})';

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
     * O link de um lugar é assim, e cada informação vem depois de um sinal:
     *
     *   google.com/maps/place/Museu+Central/@-22.50,-43.17,17z/data=!1s0x99:0xa6a6!3d-22.508!4d-43.175
     *                         nome           centro da tela          número       ponto do lugar
     *
     * @return array{nome: string, numero: string, coordenadas: string}|null
     */
    private static function lugarDoLink(string $link): ?array
    {
        if (!self::doGoogle($link)) {
            return null;
        }
        $parametros = self::parametros($link);
        if (self::pedeAceite($link)) {
            $destino = $parametros['continue'];

            return self::pedeAceite($destino) ? null : self::lugarDoLink($destino);
        }
        $caminho = (string) parse_url($link, PHP_URL_PATH);
        $sinais = $caminho . $parametros['pb']; // o código de incorporar traz os mesmos sinais em "pb"

        $lugar = [
            'nome' => trim(self::nome($caminho, $sinais, $parametros)),
            'numero' => self::numero($sinais, $parametros),
            'coordenadas' => self::coordenadas($sinais, $parametros),
        ];
        if (self::pareceCoordenada($lugar['nome'])) { // a pessoa procurou pelas coordenadas, e não por um nome
            $lugar['coordenadas'] = $lugar['coordenadas'] ?: str_replace([' ', '+'], '', $lugar['nome']);
            $lugar['nome'] = '';
        }

        return array_filter($lugar) ? $lugar : null;
    }

    /** @return array<string, string> o que vem depois do ? no link, com vazio no que faltar */
    private static function parametros(string $link): array
    {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $parametros);
        $usados = ['continue', 'pb', 'q', 'query', 'ftid', 'cid', 'll'];

        return array_map('Cms\textoOuVazio', $parametros) + array_fill_keys($usados, '');
    }

    /** Na Europa, o Google pode pedir antes o aceite dos cookies. O link certo vem em "continue". */
    private static function pedeAceite(string $link): bool
    {
        return str_starts_with((string) parse_url($link, PHP_URL_HOST), 'consent.');
    }

    /** @param array<string, string> $parametros */
    private static function nome(string $caminho, string $sinais, array $parametros): string
    {
        if (preg_match('~/maps/(?:place|search)/([^/@]+)~', $caminho, $achado)) {
            return urldecode($achado[1]);
        }
        if (preg_match('/!1s' . self::NUMERO . '!2s([^!]+)/i', $sinais, $achado)) {
            return urldecode($achado[2]);
        }

        return $parametros['q'] ?: $parametros['query'];
    }

    /**
     * O número que identifica o lugar no Google, em base 10.
     *
     * @param array<string, string> $parametros
     */
    private static function numero(string $sinais, array $parametros): string
    {
        if (preg_match('/' . self::NUMERO . '\b/i', "$sinais {$parametros['ftid']}", $achado)) {
            return self::paraDecimal($achado[1]);
        }

        return ctype_digit($parametros['cid']) ? $parametros['cid'] : '';
    }

    /**
     * "-22.508,-43.175". O ponto do lugar é mais exato do que o centro da tela.
     *
     * @param array<string, string> $parametros
     */
    private static function coordenadas(string $sinais, array $parametros): string
    {
        $grau = '(-?\d{1,3}(?:\.\d+)?)';
        $latitudePrimeiro = [
            "/!3d$grau!4d$grau/", // ponto do lugar
            "/@$grau,$grau/", // centro da tela
        ];
        foreach ($latitudePrimeiro as $formato) {
            if (preg_match($formato, $sinais, $ponto)) {
                return "$ponto[1],$ponto[2]";
            }
        }
        if (preg_match("/!2d$grau!3d$grau/", $sinais, $ponto)) { // no código de incorporar, a longitude vem antes
            return "$ponto[2],$ponto[1]";
        }

        return self::pareceCoordenada($parametros['ll']) ? $parametros['ll'] : '';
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
