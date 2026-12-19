<?php

/**
 * Próximos eventos, em ordem de data.
 *
 * Exemplo, para um site sem o Alicerce: cms('agenda') mostra este arquivo. Para mudar o HTML, copie para
 * inc/painel/blocos/agenda.php, que vale no lugar dele e não é trocado nas atualizações.
 */

use Cms\Datas;

use function Cms\e;
use function Cms\foto;
use function Cms\linhas;
use function Cms\textoDoSite;

/** @var list<array<string, mixed>> $itens */
?>
<ul class="cms-agenda">
<?php foreach ($itens as $evento): ?>
    <?php $quando = Datas::doEvento($evento); ?>
    <li>
        <?= foto($evento['imagem'], tamanho: '(max-width: 767px) 100vw, 33vw') ?>
        <p><time datetime="<?= e($quando['codigo']) ?>"><?= e($quando['texto']) ?></time></p>
        <h3><?= e($evento['titulo']) ?></h3>
    <?php if ($evento['local'] !== ''): ?>
        <p><?= e($evento['local']) ?></p>
    <?php endif; ?>
    <?php if ($evento['texto'] !== ''): ?>
        <p><?= linhas($evento['texto']) ?></p>
    <?php endif; ?>
    <?php if ($evento['link'] !== ''): ?>
        <a href="<?= e($evento['link']) ?>"><?= e($evento['botao'] ?: textoDoSite('saiba_mais')) ?></a>
    <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>
