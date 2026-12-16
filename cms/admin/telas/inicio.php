<?php

/** @var array<string, array<string, mixed>> $cartoes um por módulo: veja Telas::cartao() */

use function Cms\atributos;
use function Cms\e;
use function Cms\icone;
use function Cms\t;

?>
<p class="dica"><?= e(t('texto.inicio')) ?></p>
<ul class="cartoes">
<?php foreach ($cartoes as $cartao): ?>
    <?php $foto = $cartao['foto']; ?>
    <li>
        <a href="<?= e($cartao['endereco']) ?>">
            <span class="foto">
            <?php if ($foto): ?>
                <img <?= atributos([
                    'src' => $foto['src'],
                    'srcset' => $foto['srcset'],
                    'sizes' => '420px',
                    'alt' => '',
                ]) ?>>
            <?php else: ?>
                <?= icone($cartao['icone']) ?>
            <?php endif; ?>
            </span>
            <span class="nome"><?= e($cartao['nome']) ?></span>
            <span class="dica"><?= e($cartao['resumo']) ?></span>
        <?php if ($cartao['pendentes']): ?>
            <span class="selo pendente"><?= e(t('texto.pendentes', $cartao['pendentes'])) ?></span>
        <?php endif; ?>
        </a>
    </li>
<?php endforeach; ?>
</ul>
