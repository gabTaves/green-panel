<?php

/** @var list<array<string, mixed>> $imagens linhas de cms_imagens */

use Cms\Imagens;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\t;

?>
<form method="post" action="?p=imagens" enctype="multipart/form-data">
    <?= camposEscondidos() ?>
    <?= campoSimples(t('campo.imagem', Imagens::MAXIMO_MB), [
        'type' => 'file',
        'name' => 'imagem',
        'accept' => Imagens::ACEITAS,
        'required' => true,
    ]) ?>
    <button name="acao" value="enviar-imagem"><?= e(t('botao.enviar')) ?></button>
</form>

<?php if (!$imagens): ?>
<p><?= e(t('texto.sem_imagens')) ?></p>
<?php endif; ?>

<ul class="imagens">
<?php foreach ($imagens as $imagem): ?>
    <?php $menor = Imagens::versoes($imagem)[0]['caminho'] ?? $imagem['caminho']; ?>
    <li>
        <img src="../../<?= e($menor) ?>" alt="" loading="lazy">
        <p>
            <?= e($imagem['nome']) ?><br>
            <?= e($imagem['largura']) ?> x <?= e($imagem['altura']) ?>
        </p>
        <form method="post" action="?p=imagens">
            <?= camposEscondidos(['id' => $imagem['id']]) ?>
            <button <?= atributos([
                'class' => 'simples',
                'name' => 'acao',
                'value' => 'apagar-imagem',
                'aria-label' => t('botao.apagar_nome', $imagem['nome']),
            ]) ?>><?= e(t('botao.apagar')) ?></button>
        </form>
    </li>
<?php endforeach; ?>
</ul>
