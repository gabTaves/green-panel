<?php

/**
 * @var array<string, mixed> $modulo
 * @var list<array<string, mixed>> $linhas um por item: veja Telas\Lista::linha()
 * @var string $dica
 * @var int $pendentes
 * @var bool $ordenavel false quando a ordem é a das datas
 */

use Cms\Telas;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\parte;
use function Cms\t;

$lista = Telas::endereco($modulo['slug']);
$volta = $modulo['dentro'] !== '' ? Telas::volta($modulo) : null; // o conteúdo de uma página volta para ela
?>
<?php if ($volta): ?>
<p class="trilha"><a href="<?= e($volta['endereco']) ?>">← <?= e($volta['nome']) ?></a></p>
<?php endif; ?>
<form method="post" action="<?= e($lista) ?>" class="barra">
    <?= camposEscondidos(['m' => $modulo['slug']]) ?>
    <a class="botao" href="<?= e(Telas::endereco($modulo['slug'], 0)) ?>">
        <?= e($modulo['novo'] ?: t('botao.novo', $modulo['singular'])) ?>
    </a>
<?php if ($pendentes): ?>
    <button class="simples" name="acao" value="publicar-tudo">
        <?= e(t('botao.publicar_tudo', $pendentes)) ?>
    </button>
<?php endif; ?>
</form>

<?php if (!$linhas): ?>
<p class="vazio"><?= e(t('texto.lista_vazia')) ?></p>
<?php else: ?>
<p class="dica"><?= e($dica) ?></p>
<form <?= atributos(['method' => 'post', 'action' => $lista, 'data-ordenar' => $ordenavel]) ?>>
    <?= camposEscondidos(['m' => $modulo['slug'], 'acao' => 'ordenar', 'ids' => '']) ?>
    <ol class="lista">
    <?php foreach ($linhas as $indice => $linha): ?>
        <?= parte('_linha', [
            'linha' => $linha,
            'comFoto' => $modulo['foto'] !== '',
            'ordenavel' => $ordenavel,
            'primeira' => $indice === 0,
            'ultima' => $indice === count($linhas) - 1,
            'adiarFoto' => $indice > 3,
        ]) ?>
    <?php endforeach; ?>
    </ol>
</form>
<?php if ($modulo['atalho']): ?>
<form method="post" action="<?= e($lista) ?>" id="alternar">
    <?= camposEscondidos(['m' => $modulo['slug'], 'acao' => 'alternar']) ?>
</form>
<?php endif; ?>
<?php endif; ?>
