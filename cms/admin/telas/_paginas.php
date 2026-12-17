<?php

/**
 * Os botões de uma lista dividida em páginas. Com uma página só, não mostra nada.
 *
 * @var string $tela
 * @var int $pagina a que está aberta, a partir de 1
 * @var int $paginas quantas são
 * @var array<string, string>|null $filtro outros valores que continuam no endereço
 */

use function Cms\e;
use function Cms\t;

if ($paginas < 2) {
    return;
}
$fixos = ['p' => $tela] + array_filter($filtro ?? []);
$endereco = static fn (int $numero): string => '?' . http_build_query($fixos + ['pagina' => $numero]);
?>
<nav class="paginas" aria-label="<?= e(t('texto.paginas')) ?>">
<?php if ($pagina > 1): ?>
    <a class="botao" href="<?= e($endereco($pagina - 1)) ?>">← <?= e(t('botao.mais_novas')) ?></a>
<?php endif; ?>
    <span><?= e(t('texto.pagina', $pagina, $paginas)) ?></span>
<?php if ($pagina < $paginas): ?>
    <a class="botao" href="<?= e($endereco($pagina + 1)) ?>"><?= e(t('botao.mais_antigas')) ?> →</a>
<?php endif; ?>
</nav>
