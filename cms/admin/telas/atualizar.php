<?php

/**
 * Atualizar o painel: procura a última versão publicada no GitHub e instala o pacote assinado.
 * Só o administrador abre.
 *
 * @var string $versaoAtual
 * @var array<string, mixed>|null $consulta
 * @var bool $temAtualizacao
 * @var string $impedimento
 */

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\linhas;
use function Cms\t;

?>
<p><strong><?= e(t('texto.versao', $versaoAtual)) ?></strong></p>
<p class="dica"><?= e(t('texto.atualizacao_explica')) ?></p>
<p class="dica"><?= e(t('texto.atualizacao_copia')) ?></p>

<form method="post" action="?p=atualizar">
    <?= camposEscondidos() ?>
    <button name="acao" value="procurar-atualizacao"><?= e(t('botao.procurar_atualizacao')) ?></button>
</form>

<?php if ($consulta === null): ?>
    <p class="dica"><?= e(t('texto.atualizacao_sem_consulta')) ?></p>
<?php else: ?>
    <section class="atualizacao-publicada">
        <h2><?= e(t('aviso.atualizacao_disponivel', (string) $consulta['versao'])) ?></h2>
        <?php if (($consulta['consultado_em'] ?? '') !== ''): ?>
            <p class="dica"><?= e(t('texto.atualizacao_procurada_em', (string) $consulta['consultado_em'])) ?></p>
        <?php endif; ?>
        <?php if (($consulta['pagina'] ?? '') !== ''): ?>
            <p><a href="<?= e((string) $consulta['pagina']) ?>" target="_blank" rel="noopener">
                <?= e(t('texto.atualizacao_link')) ?></a></p>
        <?php endif; ?>

        <?php if (!$temAtualizacao): ?>
            <p class="dica"><?= e(t('texto.atualizacao_em_dia', $versaoAtual)) ?></p>
        <?php else: ?>
            <?php if (($consulta['notas'] ?? '') !== ''): ?>
                <h3><?= e(t('texto.atualizacao_notas')) ?></h3>
                <div class="notas-da-versao"><?= linhas((string) $consulta['notas']) ?></div>
            <?php endif; ?>
            <?php if ($impedimento !== ''): ?>
                <p class="aviso erro" role="alert"><?= e($impedimento) ?></p>
            <?php else: ?>
                <form method="post" action="?p=atualizar">
                    <?= camposEscondidos() ?>
                    <button <?= atributos(['name' => 'acao', 'value' => 'instalar-atualizacao']) ?>>
                        <?= e(t('botao.instalar_atualizacao', (string) $consulta['versao'])) ?>
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
