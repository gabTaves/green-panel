<?php

use Cms\Imagens;
use Cms\Sessao;

use function Cms\e;
use function Cms\t;

?>
<form method="post" action="?p=imagens" enctype="multipart/form-data">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label><?= e(t('campo.imagem', Imagens::MAXIMO_MB)) ?>
        <input type="file" name="imagem" accept="image/jpeg,image/png,image/webp" required>
    </label>
    <button name="acao" value="enviar-imagem"><?= e(t('botao.enviar')) ?></button>
</form>
<?php if (!$imagens) { ?>
<p><?= e(t('texto.sem_imagens')) ?></p>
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
            <button class="simples" name="acao" value="apagar-imagem" aria-label="<?= e(t('botao.apagar_nome', $imagem['nome'])) ?>"><?= e(t('botao.apagar')) ?></button>
        </form>
    </li>
<?php } ?>
</ul>
