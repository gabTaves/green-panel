<?php

/**
 * Um item na lista de um módulo.
 *
 * @var array<string, mixed> $linha veja Telas::linha()
 * @var bool $comFoto o módulo mostra foto nas listas
 * @var bool $ordenavel
 * @var bool $primeira
 * @var bool $ultima
 * @var bool $adiarFoto está longe do topo, então a foto pode esperar
 */

use function Cms\atributos;
use function Cms\e;
use function Cms\t;

$foto = $linha['foto'];
[$tipo, $situacao] = $linha['situacao'];
?>
<li data-id="<?= e($linha['id']) ?>">
    <a class="linha" href="<?= e($linha['endereco']) ?>">
    <?php if ($comFoto): ?>
        <span class="foto">
        <?php if ($foto): ?>
            <img <?= atributos([
                'src' => $foto['src'],
                'srcset' => $foto['srcset'],
                'sizes' => '280px',
                'alt' => '',
                'draggable' => 'false',
                'loading' => $adiarFoto ? 'lazy' : null,
            ]) ?>>
        <?php endif; ?>
        </span>
    <?php endif; ?>
        <span class="nome">
            <?= e($linha['nome']) ?>
        <?php if ($linha['periodo'] !== ''): ?>
            <small><?= e($linha['periodo']) ?></small>
        <?php endif; ?>
        </span>
        <span class="selo <?= e($tipo) ?>"><?= e($situacao) ?></span>
    </a>
<?php if ($ordenavel): ?>
    <span class="mover">
        <button <?= atributos([
            'class' => 'simples',
            'name' => 'subir',
            'value' => $linha['id'],
            'aria-label' => t('botao.subir', $linha['nome']),
            'disabled' => $primeira,
        ]) ?>>↑</button>
        <button <?= atributos([
            'class' => 'simples',
            'name' => 'descer',
            'value' => $linha['id'],
            'aria-label' => t('botao.descer', $linha['nome']),
            'disabled' => $ultima,
        ]) ?>>↓</button>
    </span>
<?php endif; ?>
</li>
