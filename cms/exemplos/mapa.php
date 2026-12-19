<?php

/**
 * Mapa do Google, sempre visível, com o texto de como chegar. Só carrega quando a pessoa rola até perto dele.
 *
 * Exemplo, para um site sem o Alicerce: cms('mapa') mostra este arquivo. Para mudar o HTML, copie para
 * inc/painel/blocos/mapa.php, que vale no lugar dele e não é trocado nas atualizações.
 */

use function Cms\atributos;
use function Cms\e;
use function Cms\linhas;
use function Cms\textoDoSite;

/** @var list<array<string, mixed>> $itens */
$lugar = $itens[0]['busca']; // nome, abrir e incorporar: veja Cms\Mapa
$comoChegar = $itens[0]['texto'];

if (!$lugar) {
    return;
}
$titulo = implode(': ', array_filter([textoDoSite('mapa'), $lugar['nome']]));
?>
<section class="cms-mapa">
    <iframe <?= atributos([
        'src' => $lugar['incorporar'],
        'title' => $titulo,
        'loading' => 'lazy',
        'referrerpolicy' => 'strict-origin-when-cross-origin',
        'allowfullscreen' => true,
    ]) ?>></iframe>
<?php if ($lugar['nome'] !== ''): ?>
    <p><?= e($lugar['nome']) ?></p>
<?php endif; ?>
<?php if ($comoChegar !== ''): ?>
    <p><?= linhas($comoChegar) ?></p>
<?php endif; ?>
    <p><a href="<?= e($lugar['abrir']) ?>"><?= e(textoDoSite('abrir_mapa')) ?></a></p>
</section>
