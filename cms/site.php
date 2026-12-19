<?php

declare(strict_types=1);

/**
 * Liga o site ao painel. No começo da página, antes de qualquer HTML:
 *
 *   require __DIR__ . '/cms/site.php';
 *
 * E no lugar do bloco:
 *
 *   <?= cms('banner') ?>
 *
 * Em página de outro idioma, acrescente Cms\Idiomas::definir('en') depois do require.
 */

require_once __DIR__ . '/autoload.php';

try {
    Cms\Config::iniciar(dirname(__DIR__));
    Cms\Manutencao::atenderVisitante();
    Cms\Banco::conectar();
    if (is_string($_GET['previa'] ?? null) && Cms\Previa::ligar($_GET['previa'])) {
        Cms\Idiomas::definir(is_string($_GET['idioma'] ?? null) ? $_GET['idioma'] : Cms\Idiomas::padrao());
    }
} catch (Throwable $erro) {
    error_log('cms: ' . $erro->getMessage()); // o site abre mesmo com o banco fora do ar
}

/** O bloco de um módulo, com o que está publicado. */
function cms(string $modulo): string
{
    return Cms\Site::bloco($modulo);
}

/**
 * O conteúdo de um módulo, para usar fora do bloco. Vem sem escapar: mostre com Cms\e().
 *
 *   $contato = cmsDados('contato')[0] ?? null;
 *
 * @return list<array<string, mixed>>
 */
function cmsDados(string $modulo): array
{
    return Cms\Site::dados($modulo);
}

/**
 * Os textos e as escolhas de uma página de Páginas, no painel: o publicado e, no que faltar, os valores iniciais
 * ('iniciais' no inc/painel/config.php). Vem sem escapar.
 *
 *   cmsPagina('pagina_vagas')['vagas_titulo']
 *
 * @return array<string, mixed>
 */
function cmsPagina(string $modulo): array
{
    return Cms\Paginas::noSite($modulo);
}

/**
 * O SEO de uma página, com o de um item por cima, como um projeto: todos os campos seo_, sempre presentes.
 *
 * @param array<string, mixed> $proprio
 * @return array<string, mixed>
 */
function cmsSeo(string $modulo, array $proprio = []): array
{
    return Cms\Paginas::seo($modulo, $proprio);
}

/** @return array<string, string> google, pixel, verificacao, trecho_head e trecho_fim, de Integrações */
function cmsIntegracoes(): array
{
    $vazio = array_fill_keys(['google', 'pixel', 'verificacao', 'trecho_head', 'trecho_fim'], '');
    if (!Cms\Banco::conectado()) { // o erro da conexão já foi para o log, no começo deste arquivo
        return $vazio;
    }
    try {
        return Cms\Integracoes::doSite();
    } catch (Throwable $erro) {
        error_log('cms: ' . $erro->getMessage());

        return $vazio;
    }
}

/**
 * O ícone do site e a imagem de compartilhamento, do módulo Identidade do site. Sem o módulo, sem o banco ou
 * sem nada publicado, vem vazio, e o site usa os arquivos dele:
 *
 *   'icones' => [32 => endereço, 180 => ..., 192 => ..., 512 => ...], 'favicon' => endereço do .ico,
 *   'imagem' => ['src' => ..., 'largura' => ..., 'altura' => ...] ou null, 'nome' => o nome curto no celular
 *
 * @return array{nome: string, icones: array<int, string>, favicon: string, imagem: array<string, mixed>|null}
 */
function cmsIdentidade(): array
{
    $vazio = ['nome' => '', 'icones' => [], 'favicon' => '', 'imagem' => null];
    if (!Cms\Banco::conectado()) { // o erro da conexão já foi para o log, no começo deste arquivo
        return $vazio;
    }
    try {
        return Cms\Identidade::doSite();
    } catch (Throwable $erro) {
        error_log('cms: ' . $erro->getMessage());

        return $vazio;
    }
}
