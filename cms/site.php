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

/** @return array<string, string> google, pixel, verificacao, trecho_head e trecho_fim, de Integrações */
function cmsIntegracoes(): array
{
    try {
        return Cms\Integracoes::doSite();
    } catch (Throwable $erro) {
        error_log('cms: ' . $erro->getMessage());

        return array_fill_keys(['google', 'pixel', 'verificacao', 'trecho_head', 'trecho_fim'], '');
    }
}
