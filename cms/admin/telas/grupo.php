<?php

/**
 * A lista dos módulos de um grupo, como as páginas do site. Cada um abre o seu formulário.
 *
 * @var list<array<string, mixed>> $linhas veja Telas\Lista::grupo()
 */

use function Cms\e;
use function Cms\icone;
use function Cms\t;

?>
<p class="dica"><?= e(t('texto.grupo')) ?></p>
<ol class="lista">
<?php foreach ($linhas as $linha): ?>
    <?php [$tipo, $situacao] = $linha['situacao']; ?>
    <li>
        <a class="linha com-icone" href="<?= e($linha['endereco']) ?>">
            <span class="icone-da-linha"><?= icone($linha['icone']) ?></span>
            <span class="nome">
                <?= e($linha['nome']) ?>
            <?php if ($linha['conteudos']): ?>
                <small><?= e(t('texto.com_conteudo', implode(', ', $linha['conteudos']))) ?></small>
            <?php endif; ?>
            </span>
            <span class="selo <?= e($tipo) ?>"><?= e($situacao) ?></span>
        </a>
    </li>
<?php endforeach; ?>
</ol>
