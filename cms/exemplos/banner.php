<?php

/**
 * Faixa de banners. Um banner sem título, texto nem botão mostra só a imagem, que pode ser um link.
 *
 * Exemplo, para um site sem o Alicerce: cms('banner') mostra este arquivo. Para mudar o HTML, copie para
 * inc/painel/blocos/banner.php, que vale no lugar dele e não é trocado nas atualizações.
 */

use function Cms\atributos;
use function Cms\e;
use function Cms\foto;
use function Cms\linhas;
use function Cms\textoDoSite;

/** @var list<array<string, mixed>> $itens */
?>
<section class="cms-banner" aria-label="Destaques">
<?php foreach ($itens as $posicao => $banner): ?>
    <?php
    $soImagem = $banner['titulo'] === '' && $banner['texto'] === '' && $banner['botao'] === '';
    $temLink = $banner['link'] !== '';
    $carregar = ['loading' => $posicao === 0 ? 'eager' : 'lazy']; // a primeira já aparece ao abrir a página
    $foto = foto($banner['imagem'], $banner['alt'], '100vw', $banner['imagem_celular'], $carregar);
    ?>

    <?php if ($soImagem): ?>
        <div class="cms-banner-item so-imagem">
        <?php if ($temLink): ?>
            <a <?= atributos([
                'href' => $banner['link'],
                'aria-label' => $banner['alt'] === '' ? textoDoSite('saiba_mais') : null,
            ]) ?>><?= $foto ?></a>
        <?php else: ?>
            <?= $foto ?>
        <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="cms-banner-item">
            <?= $foto ?>
            <div class="cms-banner-texto">
            <?php if ($banner['titulo'] !== ''): ?>
                <h2><?= e($banner['titulo']) ?></h2>
            <?php endif; ?>
            <?php if ($banner['texto'] !== ''): ?>
                <p><?= linhas($banner['texto']) ?></p>
            <?php endif; ?>
            <?php if ($temLink): ?>
                <a href="<?= e($banner['link']) ?>"><?= e($banner['botao'] ?: textoDoSite('saiba_mais')) ?></a>
            <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
</section>
