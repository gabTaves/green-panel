<?php

/**
 * @var list<array{endereco: string, nome: string, onde: string, falta: string}> $pendencias
 * @var array<string, array<string, mixed>> $cartoes um por módulo: veja Telas\Inicio::cartao()
 */

use Cms\Sessao;

use function Cms\atributos;
use function Cms\e;
use function Cms\icone;
use function Cms\t;

?>
<?php if (Sessao::administrador()): ?>
<p class="aviso erro" role="alert" data-privados="../../dados/migracoes.lock ../../mail/.env" hidden>
    <?= e(t('texto.pasta_aberta')) ?>
</p>
<?php endif; ?>
<?php if ($pendencias): ?>
<section class="pendencias">
    <h2><?= e(t('titulo.pendencias')) ?></h2>
    <ul>
    <?php foreach ($pendencias as $pendencia): ?>
        <li>
            <a href="<?= e($pendencia['endereco']) ?>">
                <span>
                    <strong><?= e($pendencia['nome']) ?></strong>
                <?php if ($pendencia['onde'] !== ''): ?>
                    <small><?= e($pendencia['onde']) ?></small>
                <?php endif; ?>
                </span>
                <span class="selo pendente"><?= e($pendencia['falta']) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<?php else: ?>
<p class="dica"><?= e(t('texto.sem_pendencias')) ?></p>
<?php endif; ?>
<p class="dica"><?= e(t('texto.inicio')) ?></p>
<ul class="cartoes">
<?php foreach ($cartoes as $cartao): ?>
    <?php $foto = $cartao['foto']; ?>
    <li>
        <a href="<?= e($cartao['endereco']) ?>">
            <span class="foto<?= $cartao['fotoInteira'] ? ' inteira' : '' ?>">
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
