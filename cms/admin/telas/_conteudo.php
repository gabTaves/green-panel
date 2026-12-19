<?php

/**
 * Numa seção de uma página, o atalho para o conteúdo que aparece nela, como os projetos do portfólio.
 *
 * @var array<string, mixed> $conteudo veja Telas\Formulario::conteudoDaSecao()
 */

use function Cms\e;
use function Cms\icone;
use function Cms\t;

?>
<div class="conteudo-da-secao">
    <span class="icone-da-linha"><?= icone($conteudo['icone']) ?></span>
    <p>
        <strong><?= e($conteudo['nome']) ?></strong>
    <?php if ($conteudo['resumo'] !== ''): ?>
        <small><?= e($conteudo['resumo']) ?></small>
    <?php endif; ?>
    <?php if ($conteudo['pendentes']): ?>
        <small class="selo pendente"><?= e(t('texto.para_publicar', $conteudo['pendentes'])) ?></small>
    <?php endif; ?>
    </p>
    <a class="botao simples" href="<?= e($conteudo['endereco']) ?>"><?= e(t('botao.ver_conteudo')) ?></a>
<?php if ($conteudo['novo'] !== ''): ?>
    <a class="botao simples" href="<?= e($conteudo['novo']) ?>"><?= e($conteudo['botaoNovo']) ?></a>
<?php endif; ?>
</div>
