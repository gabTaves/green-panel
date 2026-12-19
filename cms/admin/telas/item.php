<?php

/**
 * O formulário de um item, com a prévia do site ao lado. Cada tipo de campo tem o seu arquivo em campos/.
 *
 * @var array<string, mixed> $modulo
 * @var array<string, mixed> $item
 * @var array{string, string} $situacao código do visual e texto
 * @var string $previa endereço da página mostrada na prévia
 * @var array<string, array<string, array<string, mixed>>> $partes nome da seção => campos. Sem nome, os campos soltos
 * @var array<string, array<string, mixed>> $extras nome da seção => conteudo e google:
 *      veja Telas\Formulario::extrasDasSecoes()
 * @var bool $conflito outra pessoa salvou este item antes
 */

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

// Um item único não tem lista, então a volta é para o grupo dele, como "Páginas", ou para o início
$volta = $modulo['unico']
    ? Telas::volta($modulo)
    : ['endereco' => Telas::endereco($modulo['slug']), 'nome' => $modulo['nome']];
$voltarPara = $volta['endereco'];
$nomeDaVolta = $volta['nome'];

$temTraducao = count(Idiomas::lista()) > 1 && array_filter(array_column($modulo['campos'], 'traduzir'));
$podeDescartar = $id && $item['publicado'] && $item['pendente'];
$podeApagar = $id && !$item['remover'] && !$modulo['unico'];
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
    'data-item' => $id,
    'data-janela' => $modulo['janela'],
    'data-previa' => $previa,
]) ?>>
<form method="post" action="<?= e($endereco) ?>" enctype="multipart/form-data" class="campos" id="campos">
    <?= camposEscondidos(['m' => $modulo['slug'], 'id' => $id, 'versao' => $item['versao']]) ?>
<?php if ($temTraducao): ?>
    <?= parte('_idiomas') ?>
<?php endif; ?>

<?php foreach ($partes as $parte => $campos): ?>
    <?php if ($parte !== ''): ?>
    <details class="parte" name="parte">
        <summary><?= e($parte) ?></summary>
    <?php endif; ?>
    <?php if (!empty($extras[$parte]['conteudo'])): ?>
        <?= parte('_conteudo', ['conteudo' => $extras[$parte]['conteudo']]) ?>
    <?php endif; ?>
    <?php if (!empty($extras[$parte]['google'])): ?>
        <?= parte('_google', ['google' => $extras[$parte]['google']]) ?>
    <?php endif; ?>
    <?php foreach ($campos as $nome => $campo): ?>
        <?= parte('_campo', ['nome' => $nome, 'campo' => $campo, 'valor' => $item[$nome] ?? null]) ?>
    <?php endforeach; ?>
    <?php if ($parte !== ''): ?>
    </details>
    <?php endif; ?>
<?php endforeach; ?>

    <div class="acoes">
        <button name="acao" value="publicar-item"><?= e(t('botao.publicar')) ?></button>
        <button class="simples" name="acao" value="salvar-item"><?= e(t('botao.salvar_rascunho')) ?></button>
        <a class="botao simples ver-previa" href="#previa"><?= e(t('botao.ver_previa')) ?></a>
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
