<?php

use Cms\Imagens;
use Cms\Sessao;

use function Cms\e;

?>
<form method="post" action="?p=imagens" enctype="multipart/form-data">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label>Imagem JPG, PNG ou WebP, com até <?= Imagens::MAXIMO_MB ?> MB
        <input type="file" name="imagem" accept="image/jpeg,image/png,image/webp" required>
    </label>
    <button name="acao" value="enviar-imagem">Enviar</button>
</form>
<?php if (!$imagens) { ?>
<p>Nenhuma imagem enviada ainda.</p>
<?php } ?>
<ul class="imagens">
<?php foreach ($imagens as $imagem) {
    $menor = Imagens::versoes($imagem)[0]['caminho'] ?? $imagem['caminho']; ?>
    <li>
        <img src="../../<?= e($menor) ?>" alt="" loading="lazy">
        <p><?= e($imagem['nome']) ?><br><?= (int) $imagem['largura'] ?> x <?= (int) $imagem['altura'] ?></p>
        <form method="post" action="?p=imagens">
            <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $imagem['id'] ?>">
            <button class="simples" name="acao" value="apagar-imagem" aria-label="Apagar <?= e($imagem['nome']) ?>">Apagar</button>
        </form>
    </li>
<?php } ?>
</ul>
