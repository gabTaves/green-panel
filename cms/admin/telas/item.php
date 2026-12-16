<?php

/**
 * O formulário de um item, com a prévia do site ao lado. Cada tipo de campo tem o seu arquivo em campos/.
 *
 * @var array<string, mixed> $modulo
 * @var array<string, mixed> $item
 * @var array{string, string} $situacao código do visual e texto
 * @var string $previa endereço da página mostrada na prévia
 * @var bool $conflito outra pessoa salvou este item antes
 */

use Cms\Formulario;
use Cms\Idiomas;
use Cms\Telas;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\parte;
use function Cms\t;

$id = (int) $item['id'];
$endereco = Telas::endereco($modulo['slug'], $id);
[$tipoDaSituacao, $textoDaSituacao] = $situacao;

// Um item único não tem lista, então a volta é para o início
$voltarPara = $modulo['unico'] ? '?p=inicio' : Telas::endereco($modulo['slug']);
$nomeDaVolta = $modulo['unico'] ? t('titulo.inicio') : $modulo['nome'];

$temTraducao = count(Idiomas::lista()) > 1 && array_filter(array_column($modulo['campos'], 'traduzir'));
$podeDescartar = $id && $item['publicado'] && $item['pendente'];
$podeApagar = $id && !$item['remover'] && !$modulo['unico'];

// Os campos de imagem mostram a ajuda junto do botão de envio
$ajudaEmbaixo = static fn (array $campo): bool => !empty($campo['ajuda'])
    && !in_array($campo['tipo'], ['imagem', 'imagens'], true);
?>
<p class="trilha">
    <a href="<?= e($voltarPara) ?>">← <?= e($nomeDaVolta) ?></a>
    <span class="selo <?= e($tipoDaSituacao) ?>"><?= e($textoDaSituacao) ?></span>
</p>
<?php if ($conflito): ?>
<p><a href="<?= e($endereco) ?>"><?= e(t('link.versao_atual')) ?></a></p>
<?php endif; ?>

<div <?= atributos([
    'class' => 'editor',
    'data-editor' => true,
    'data-modulo' => $modulo['slug'],
    'data-janela' => $modulo['janela'],
    'data-previa' => $previa,
]) ?>>
<form method="post" action="<?= e($endereco) ?>" enctype="multipart/form-data" class="campos">
    <?= camposEscondidos(['m' => $modulo['slug'], 'id' => $id, 'versao' => $item['versao']]) ?>
<?php if ($temTraducao): ?>
    <?= parte('_idiomas') ?>
<?php endif; ?>

<?php foreach ($modulo['campos'] as $nome => $campo): ?>
    <div class="campo <?= e($campo['tipo']) ?>">
        <?= Formulario::campo($nome, $campo, $item[$nome] ?? null) ?>
    <?php if ($ajudaEmbaixo($campo)): ?>
        <p class="ajuda" id="ajuda-<?= e($nome) ?>"><?= e($campo['ajuda']) ?></p>
    <?php endif; ?>
    </div>
<?php endforeach; ?>

    <div class="acoes">
        <button name="acao" value="publicar-item"><?= e(t('botao.publicar')) ?></button>
        <button class="simples" name="acao" value="salvar-item"><?= e(t('botao.salvar_rascunho')) ?></button>
    <?php if ($id): ?>
        <span class="mais">
        <?php if ($podeDescartar): ?>
            <button class="texto" name="acao" value="descartar-item" formnovalidate>
                <?= e(t('botao.descartar')) ?>
            </button>
        <?php endif; ?>
        <?php if ($podeApagar): ?>
            <button class="texto" name="acao" value="apagar-item" formnovalidate>
                <?= e(t('botao.apagar')) ?>
            </button>
        <?php endif; ?>
        </span>
    <?php endif; ?>
    </div>
</form>
<?= parte('_previa', ['previa' => $previa]) ?>
</div>
