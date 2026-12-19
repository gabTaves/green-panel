<?php

/**
 * Álbuns de fotos. Cada foto leva para a imagem inteira.
 *
 * Exemplo, para um site sem o Alicerce: cms('galeria') mostra este arquivo. Para mudar o HTML, copie para
 * inc/painel/blocos/galeria.php, que vale no lugar dele e não é trocado nas atualizações.
 */

use function Cms\atributos;
use function Cms\e;
use function Cms\foto;
use function Cms\linhas;
use function Cms\textoDoSite;

/** @var list<array<string, mixed>> $itens */
?>
<?php foreach ($itens as $album): ?>
<section class="cms-galeria">
    <?php if ($album['titulo'] !== ''): ?>
        <h2><?= e($album['titulo']) ?></h2>
    <?php endif; ?>
    <?php if ($album['texto'] !== ''): ?>
        <p><?= linhas($album['texto']) ?></p>
    <?php endif; ?>

    <ul>
    <?php foreach ($album['fotos'] as $posicao => $foto): ?>
        <?php
        $temLegenda = $foto['legenda'] !== '';
        $rotulo = textoDoSite('ampliar_foto') . ' ' . ($posicao + 1);
        ?>
        <li>
            <a <?= atributos(['href' => $foto['src'], 'aria-label' => $temLegenda ? null : $rotulo]) ?>>
                <?= foto($foto, tamanho: '(max-width: 767px) 50vw, 25vw') ?>
                <?php if ($temLegenda): ?>
                    <span><?= e($foto['legenda']) ?></span>
                <?php endif; ?>
            </a>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>
