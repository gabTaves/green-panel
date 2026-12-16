<?php

use Cms\Modulos;
use Cms\Sessao;
use Cms\Site;

use function Cms\e;
use function Cms\t;

/** @var array $modulo @var array $itens */
$pendentes = count(array_filter($itens, static fn (array $item): bool => $item['pendente']));
$ultimo = count($itens) - 1;
?>
<form method="post" action="?p=modulo&amp;m=<?= e($modulo['slug']) ?>" class="barra">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="m" value="<?= e($modulo['slug']) ?>">
    <a class="botao" href="?p=item&amp;m=<?= e($modulo['slug']) ?>"><?= e(t('botao.novo', $modulo['singular'])) ?></a>
<?php if ($pendentes) { ?>
    <button class="simples" name="acao" value="publicar-tudo"><?= e(t('botao.publicar_tudo', $pendentes)) ?></button>
<?php } ?>
</form>
<?php if (!$itens) { ?>
<p class="vazio"><?= e(t('texto.lista_vazia')) ?></p>
<?php } else { ?>
<p class="dica"><?= e(t('texto.ordenar')) ?></p>
<form method="post" action="?p=modulo&amp;m=<?= e($modulo['slug']) ?>" data-ordenar>
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="m" value="<?= e($modulo['slug']) ?>">
    <input type="hidden" name="acao" value="ordenar">
    <input type="hidden" name="ids" value="">
    <ol class="lista">
    <?php foreach ($itens as $i => $item) {
        $nome = Modulos::nomeDoItem($modulo, $item);
        [$tipo, $situacao] = Modulos::situacao($item);
        $foto = $modulo['foto'] ? Site::imagem((int) $item[$modulo['foto']]) : null; ?>
        <li data-id="<?= (int) $item['id'] ?>">
            <a class="linha" href="?p=item&amp;m=<?= e($modulo['slug']) ?>&amp;id=<?= (int) $item['id'] ?>">
            <?php if ($modulo['foto']) { ?>
                <span class="foto"><?php if ($foto) { ?><img src="<?= e($foto['src']) ?>" srcset="<?= e($foto['srcset']) ?>" sizes="280px" alt="" draggable="false"<?= $i > 3 ? ' loading="lazy"' : '' ?>><?php } ?></span>
            <?php } ?>
                <span class="nome"><?= e($nome) ?></span>
                <span class="selo <?= e($tipo) ?>"><?= e($situacao) ?></span>
            </a>
            <span class="mover">
                <button class="simples" name="subir" value="<?= (int) $item['id'] ?>" aria-label="<?= e(t('botao.subir', $nome)) ?>"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
                <button class="simples" name="descer" value="<?= (int) $item['id'] ?>" aria-label="<?= e(t('botao.descer', $nome)) ?>"<?= $i === $ultimo ? ' disabled' : '' ?>>↓</button>
            </span>
        </li>
    <?php } ?>
    </ol>
</form>
<?php } ?>
