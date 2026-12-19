<?php

declare(strict_types=1);

namespace Cms;

/**
 * Páginas do site no painel: um módulo com 'unico' => true para cada página, com os textos dela, as partes que
 * aparecem ou não e o SEO. Esta classe junta o que todas repetem.
 *
 * No modulo.php de uma página:
 *
 *   'campos' => [
 *       'mostrar_mapa' => Paginas::mostrar('Mostrar o mapa'),
 *       'titulo' => ['rotulo' => 'Título', 'tipo' => 'texto'],
 *   ] + Paginas::camposDeSeo(),
 *   'secoes' => ['SEO' => Paginas::secaoDeSeo('contato', 'Contato')],
 *
 * No site, cmsPagina('pagina_contato') devolve os textos, e cmsSeo('pagina_contato'), o SEO.
 *
 * Os valores iniciais ficam num arquivo do site, indicado em 'iniciais' no inc/painel/config.php, com um grupo
 * por módulo.
 * O formulário abre com eles, e o site mostra os mesmos até alguém publicar.
 */
final class Paginas
{
    /** Os campos de SEO, iguais em todas as páginas. Quem não for booleano vem como texto, vazio quando falta. */
    private const SEO_VAZIO = [
        'seo_titulo' => '',
        'seo_descricao' => '',
        'seo_social_titulo' => '',
        'seo_social_descricao' => '',
        'seo_canonico' => '',
        'seo_imagem' => null,
        'seo_esconder' => false,
        'seo_nao_seguir' => false,
    ];

    /** @var array<string, array<string, mixed>>|null o arquivo de 'iniciais', lido uma vez por pedido */
    private static ?array $iniciais = null;

    /**
     * Os campos de SEO. $ajudas troca o texto de ajuda de algum deles, como num projeto, em que a imagem vazia é
     * a capa: ['seo_imagem' => 'Vazio, vale a capa.'].
     *
     * @param array<string, string> $ajudas
     * @return array<string, array<string, mixed>>
     */
    public static function camposDeSeo(array $ajudas = []): array
    {
        $campos = [
            'seo_titulo' => [
                'rotulo' => 'Título',
                'tipo' => 'texto',
                'max' => 70,
                'ajuda' => 'Aparece na aba do navegador e no link do Google. O ideal é até 60 letras, com o assunto da '
                    . 'página no começo. Vazio, fica o nome da página e o do site.',
            ],
            'seo_descricao' => [
                'rotulo' => 'Descrição',
                'tipo' => 'texto_longo',
                'max' => 200,
                'ajuda' => 'O texto embaixo do link no Google. O ideal é entre 120 e 160 letras, dizendo o que a '
                    . 'pessoa encontra aqui.',
            ],
            'seo_social_titulo' => [
                'rotulo' => 'Título ao compartilhar',
                'tipo' => 'texto',
                'max' => 90,
                'ajuda' => 'No WhatsApp, Facebook, LinkedIn e X. Vazio, vale o título de cima.',
            ],
            'seo_social_descricao' => [
                'rotulo' => 'Descrição ao compartilhar',
                'tipo' => 'texto_longo',
                'max' => 200,
                'ajuda' => 'Vazio, vale a descrição de cima.',
            ],
            'seo_imagem' => [
                'rotulo' => 'Imagem ao compartilhar',
                'tipo' => 'imagem',
                'ajuda' => 'O ideal é 1200 x 630. Vazio, vale a imagem padrão do site.',
            ],
            'seo_canonico' => [
                'rotulo' => 'Endereço principal (canonical)',
                'tipo' => 'url',
                'ajuda' => 'Só quando esta página repete o conteúdo de outra: o endereço completo da original. '
                    . 'Na dúvida, deixe vazio.',
            ],
            'seo_esconder' => [
                'rotulo' => 'Esconder esta página do Google (noindex)',
                'tipo' => 'sim_nao',
            ],
            'seo_nao_seguir' => [
                'rotulo' => 'Pedir ao Google para não seguir os links desta página (nofollow)',
                'tipo' => 'sim_nao',
            ],
        ];
        foreach ($ajudas as $campo => $ajuda) {
            $campos[$campo]['ajuda'] = $ajuda;
        }

        return $campos;
    }

    /**
     * A seção SEO do formulário, com a prévia de como a página aparece no Google.
     *
     * @param string $endereco o da página, a partir da raiz do site: 'contato'. A inicial é ''
     * @param string $nome o nome da página no título padrão: "Contato | Nome do site". Vazio, só o nome do site
     * @param list<string> $campos os campos da seção. Vazio, todos os de camposDeSeo()
     * @return array<string, mixed>
     */
    public static function secaoDeSeo(string $endereco, string $nome = '', array $campos = []): array
    {
        return [
            'google' => [
                'titulo' => 'seo_titulo',
                'descricao' => 'seo_descricao',
                'titulo_padrao' => self::tituloPadrao($nome),
                'pagina' => $endereco,
            ],
            'campos' => $campos ?: array_keys(self::SEO_VAZIO),
        ];
    }

    /** O título que a página tem sem SEO preenchido: "Contato | NOVA studio", com o 'site' do config.php do site. */
    public static function tituloPadrao(string $nome = ''): string
    {
        $site = (string) Config::painel('site', '');

        return implode(' | ', array_filter([$nome, $site], static fn (string $parte): bool => $parte !== ''));
    }

    /**
     * Um campo que mostra ou esconde uma parte da página. Desmarcado, a parte some do site, mas o texto fica
     * guardado.
     *
     * @return array<string, mixed>
     */
    public static function mostrar(string $rotulo): array
    {
        return ['rotulo' => $rotulo, 'tipo' => 'sim_nao'];
    }

    /**
     * Os valores iniciais de um módulo, do arquivo de 'iniciais' do inc/painel/config.php. Vazio, se não houver.
     *
     * @return array<string, mixed>
     */
    public static function iniciais(string $modulo): array
    {
        if (self::$iniciais === null) {
            $arquivo = (string) Config::painel('iniciais', '');
            $caminho = $arquivo === '' ? '' : Config::raiz($arquivo);
            self::$iniciais = $caminho !== '' && is_file($caminho) ? require $caminho : [];
        }

        return self::$iniciais[$modulo] ?? [];
    }

    /** Para os testes: lê o arquivo de 'iniciais' de novo. */
    public static function esquecer(): void
    {
        self::$iniciais = null;
    }

    /**
     * Os textos e as escolhas de uma página no site: o que está publicado e, no que estiver vazio ou ainda não
     * existir, os iniciais.
     *
     * @return array<string, mixed>
     */
    public static function noSite(string $modulo): array
    {
        $publicado = Site::dados($modulo)[0] ?? [];
        $preenchidos = array_filter($publicado, static fn (mixed $valor): bool => $valor !== null);

        return array_merge(self::iniciais($modulo), $preenchidos);
    }

    /**
     * O SEO de uma página, com o de um item por cima, como um projeto. Esconder vale se um dos dois pedir.
     *
     * @param array<string, mixed> $proprio o item, com os mesmos campos seo_
     * @return array<string, mixed> todos os campos seo_, sempre presentes
     */
    public static function seo(string $modulo, array $proprio = []): array
    {
        $daPagina = $modulo === '' ? [] : self::noSite($modulo);
        $seo = [];
        foreach (self::SEO_VAZIO as $campo => $vazio) {
            $valor = ($proprio[$campo] ?? null) ?: ($daPagina[$campo] ?? null);
            $seo[$campo] = match (true) {
                is_bool($vazio) => !empty($proprio[$campo]) || !empty($daPagina[$campo]),
                $campo === 'seo_imagem' => is_array($valor) ? $valor : null,
                default => trim(is_scalar($valor) ? (string) $valor : ''),
            };
        }

        return $seo;
    }
}
