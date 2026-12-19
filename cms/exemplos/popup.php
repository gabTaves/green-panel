<?php

/**
 * Janela por cima da página, com o primeiro pop-up que estiver no ar.
 * Abre e fecha sem JavaScript. Lembrar de quem já fechou (campo "dias") fica por conta do site.
 *
 * Exemplo, para um site sem o Alicerce: cms('popup') mostra este arquivo. Para mudar o HTML, copie para
 * inc/painel/blocos/popup.php, que vale no lugar dele e não é trocado nas atualizações.
 */

use function Cms\atributos;
use function Cms\e;
use function Cms\foto;
use function Cms\linhas;
use function Cms\textoDoSite;

/** @var list<array<string, mixed>> $itens */
$popup = $itens[0];

$foto = foto($popup['imagem'], $popup['alt'], '(max-width: 560px) 90vw, 500px');
$temLink = $popup['link'] !== '';
$temTexto = $popup['titulo'] !== '' || $popup['texto'] !== '' || $popup['botao'] !== '';
$fotoComLink = $foto && $temLink && !$temTexto;
$titulo = $popup['titulo'] ?: $popup['alt'] ?: textoDoSite('aviso');
?>
<dialog open class="cms-popup" aria-label="<?= e($titulo) ?>">
    <form method="dialog"><button aria-label="<?= e(textoDoSite('fechar')) ?>">×</button></form>

<?php if ($fotoComLink): ?>
    <a <?= atributos([
        'href' => $popup['link'],
        'aria-label' => $popup['alt'] === '' ? textoDoSite('saiba_mais') : null,
    ]) ?>><?= $foto ?></a>
<?php else: ?>
    <?= $foto ?>
<?php endif; ?>

<?php if ($popup['titulo'] !== ''): ?>
    <h2><?= e($popup['titulo']) ?></h2>
<?php endif; ?>
<?php if ($popup['texto'] !== ''): ?>
    <p><?= linhas($popup['texto']) ?></p>
<?php endif; ?>
<?php if ($temLink && !$fotoComLink): ?>
    <p><a href="<?= e($popup['link']) ?>"><?= e($popup['botao'] ?: textoDoSite('saiba_mais')) ?></a></p>
<?php endif; ?>
</dialog>
