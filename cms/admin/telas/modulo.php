<?php

use Cms\Datas;
use Cms\Idiomas;
use Cms\Modulos;
use Cms\Sessao;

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
<p class="dica"><?= e(trim($modulo['dica'] . ' ' . ($modulo['datas'] ? '' : t('texto.ordenar')))) ?></p>
<form method="post" action="?p=modulo&amp;m=<?= e($modulo['slug']) ?>"<?= $modulo['datas'] ? '' : ' data-ordenar' ?>>
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="m" value="<?= e($modulo['slug']) ?>">
    <input type="hidden" name="acao" value="ordenar">
    <input type="hidden" name="ids" value="">
    <ol class="lista">
    <?php foreach ($itens as $i => $item) {
        $nome = Modulos::nomeDoItem($modulo, $item);
        [$tipo, $situacao] = Modulos::situacao($item, $modulo);
        $foto = $modulo['foto'] ? Modulos::fotoDoItem($modulo, $item) : null; ?>
        <li data-id="<?= (int) $item['id'] ?>">
            <a class="linha" href="?p=item&amp;m=<?= e($modulo['slug']) ?>&amp;id=<?= (int) $item['id'] ?>">
            <?php if ($modulo['foto']) { ?>
                <span class="foto"><?php if ($foto) { ?><img src="<?= e($foto['src']) ?>" srcset="<?= e($foto['srcset']) ?>" sizes="280px" alt="" draggable="false"<?= $i > 3 ? ' loading="lazy"' : '' ?>><?php } ?></span>
            <?php } ?>
                <span class="nome"><?= e($nome) ?><?php if ($modulo['datas']) { ?><small><?= e(Datas::periodo((string) $item[$modulo['datas'][0]], (string) $item[$modulo['datas'][1]], Idiomas::padrao())) ?></small><?php } ?></span>
                <span class="selo <?= e($tipo) ?>"><?= e($situacao) ?></span>
            </a>
        <?php if (!$modulo['datas']) { ?>
            <span class="mover">
                <button class="simples" name="subir" value="<?= (int) $item['id'] ?>" aria-label="<?= e(t('botao.subir', $nome)) ?>"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
                <button class="simples" name="descer" value="<?= (int) $item['id'] ?>" aria-label="<?= e(t('botao.descer', $nome)) ?>"<?= $i === $ultimo ? ' disabled' : '' ?>>↓</button>
            </span>
        <?php } ?>
        </li>
    <?php } ?>
    </ol>
</form>
<?php } ?>
