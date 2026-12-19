<?php

declare(strict_types=1);

/**
 * A ponte com um site feito com o Alicerce: tudo o que o site sabe do painel passa por aqui. O inc/painel.php do
 * site carrega este arquivo quando o painel está instalado; sem o painel, ele usa as versões vazias de
 * inc/sem-painel.php, com as mesmas funções. Mudou uma função daqui, mude lá também, e suba o Config::CONTRATO
 * se o site precisar mudar junto.
 *
 * Um site sem o Alicerce não usa este arquivo: ele carrega cms/site.php e chama cms('banner').
 */

require_once __DIR__ . '/site.php';

/** Um bloco do Alicerce lê o módulo de mesmo nome. Estes leem outro: bloco => módulo. O npm run novo lê daqui. */
const MODULO_DO_BLOCO = [
    'redes' => 'contato',
    'whatsapp' => 'contato',
];

/** Dados que, passados pela página ao bloco, valem no lugar dos do painel. Num bloco novo, use 'itens'. */
const DADOS_DA_PAGINA = ['itens', 'lugar', 'id', 'imagem'];

conferirContrato(defined('CONTRATO_DO_PAINEL') ? (int) CONTRATO_DO_PAINEL : 1);

/**
 * O site diz o contrato que espera, em inc/painel.php (um site do Alicerce 4 não diz, e espera o 1). Fora do que o
 * painel cumpre, algo do site pode não funcionar. O aviso é um erro do PHP: aparece no computador de
 * desenvolvimento, onde o inc/inicio.php liga os erros na tela, e vai para o registro de erros no servidor.
 */
function conferirContrato(int $esperado): void
{
    if ($esperado >= Cms\Config::CONTRATO_MINIMO && $esperado <= Cms\Config::CONTRATO) {
        return;
    }
    $aviso = 'O site espera o contrato %d do painel, e o Green Panel %s cumpre do %d ao %d. Veja a tabela de '
        . 'compatibilidade no README do Alicerce.';
    $cumpre = [Cms\Config::VERSAO, Cms\Config::CONTRATO_MINIMO, Cms\Config::CONTRATO];
    trigger_error(sprintf($aviso, $esperado, ...$cumpre), E_USER_WARNING);
}

/** O endereço do site, do CMS_URL do mail/.env, sem barra no fim. Sem preencher, vem vazio. */
function enderecoDoEnv(): string
{
    return rtrim(Cms\Config::ler('CMS_URL'), '/');
}

/**
 * O que está publicado num módulo do painel, sem escapar.
 *
 * @return list<array<string, mixed>>
 */
function doPainel(string $modulo): array
{
    return cmsDados($modulo);
}

/**
 * Troca os contatos de inc/site.php pelos do módulo Contato, depois que alguém preencher lá.
 *
 * @param array<string, mixed> $site
 * @return array<string, mixed>
 */
function comPainel(array $site): array
{
    $contato = doPainel('contato')[0] ?? null;
    if (!$contato) {
        return $site;
    }
    $texto = static fn (string $campo): string => (string) ($contato[$campo] ?? '');
    $redes = array_map($texto, ['instagram', 'facebook', 'youtube', 'tiktok', 'linkedin', 'vimeo']);
    $endereco = (string) preg_replace('/\s*\n\s*/', ', ', $texto('endereco'));

    return array_merge($site, [
        'email' => $texto('email'),
        'telefone' => $texto('telefone'),
        'telefone2' => $texto('telefone2'),
        'whatsapp' => $texto('whatsapp'),
        'whatsapp_mensagem' => $texto('mensagem'),
        'horario' => $texto('horario'),
        'endereco' => ['rua' => $endereco, 'cidade' => '', 'uf' => '', 'cep' => ''], // no painel, é um texto só
        'redes' => array_values(array_filter($redes)),
    ]);
}

/** Diz se a página está aberta na prévia do painel. */
function naPrevia(): bool
{
    return Cms\Previa::ativa();
}

/**
 * Na prévia, diz ao painel quais campos aparecem neste elemento, para ele destacar o que a pessoa está editando:
 *
 *   <h2<?= marca('agenda', 'titulo', $evento['id']) ?>>
 *
 * Aceita mais de um campo, separados por espaço. O número só existe nos módulos com vários itens.
 */
function marca(string $modulo, string $campos, int|string|null $item = null): string
{
    return naPrevia() ? Cms\Previa::marca($modulo, $campos, $item) : '';
}

/**
 * Na prévia do painel, marca o bloco para ele mudar enquanto a pessoa digita. Um bloco com dados da página não
 * vem do painel, e fica sem a marca.
 *
 * @param array<string, mixed> $dados o que a página passou ao bloco
 */
function comMarca(string $bloco, array $dados, string $html): string
{
    $modulo = MODULO_DO_BLOCO[$bloco] ?? $bloco;
    $usaDadosDaPagina = array_intersect(array_keys($dados), DADOS_DA_PAGINA) !== [];
    if (!naPrevia() || $usaDadosDaPagina || !Cms\Modulos::um($modulo)) {
        return $html;
    }

    return '<div data-cms="' . $modulo . '">' . $html . '</div>';
}

/**
 * O publicado na Identidade do site, pronto para o header.php: 'icones' são os <link> (vazio sem ícone
 * publicado, e aí o site usa os arquivos dele), 'imagem' é a de compartilhar e 'nome', o nome curto no celular.
 * O .ico vai para a aba, o de 192 para o Android e o de 180 para o iPhone; o de 512 fica em uploads/identidade/.
 *
 * @return array{icones: list<array<string, string>>, imagem: string|null, nome: string}
 */
function identidadeDoPainel(): array
{
    $publicada = cmsIdentidade();
    $icones = $publicada['favicon'] === '' ? [] : [
        ['rel' => 'icon', 'href' => $publicada['favicon'], 'sizes' => '32x32'],
        ['rel' => 'icon', 'href' => $publicada['icones'][192], 'sizes' => '192x192', 'type' => 'image/png'],
        ['rel' => 'apple-touch-icon', 'href' => $publicada['icones'][180]],
    ];

    return ['icones' => $icones, 'imagem' => $publicada['imagem']['src'] ?? null, 'nome' => $publicada['nome']];
}
