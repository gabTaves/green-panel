<?php

/**
 * Todas as imagens enviadas, da mais nova para a mais antiga.
 *
 * @var list<array<string, mixed>> $linhas de cms_imagens
 * @var int $pagina
 * @var int $paginas
 */

use Cms\Imagens;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\parte;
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

<?php if (!$linhas): ?>
<p><?= e(t('texto.sem_imagens')) ?></p>
<?php endif; ?>

<ul class="imagens">
<?php foreach ($linhas as $imagem): ?>
    <?php $menor = Imagens::versoes($imagem)[0]['caminho'] ?? $imagem['caminho']; ?>
    <li>
        <img src="../../<?= e($menor) ?>" alt="" loading="lazy">
        <p>
            <?= e($imagem['nome']) ?><br>
            <?= e($imagem['largura']) ?> x <?= e($imagem['altura']) ?>
        </p>
        <form method="post" action="?p=imagens">
            <?= camposEscondidos(['id' => $imagem['id'], 'pagina' => $pagina]) ?>
            <details class="confirmar">
                <summary <?= atributos(['aria-label' => t('botao.apagar_nome', $imagem['nome'])]) ?>>
                    <?= e(t('botao.apagar')) ?>
                </summary>
                <p><?= e(t('texto.apagar_imagem')) ?></p>
                <button name="acao" value="apagar-imagem"><?= e(t('botao.apagar_de_vez')) ?></button>
            </details>
        </form>
    </li>
<?php endforeach; ?>
</ul>
<?= parte('_paginas', ['tela' => 'imagens', 'pagina' => $pagina, 'paginas' => $paginas]) ?>
