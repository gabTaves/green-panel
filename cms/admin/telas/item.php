<?php

use Cms\Campos;
use Cms\Idiomas;
use Cms\Imagens;
use Cms\Modulos;
use Cms\Sessao;
use Cms\Site;

use function Cms\e;
use function Cms\t;

/** @var array $modulo @var array $item @var string $previa @var bool $conflito */
$idiomas = Idiomas::lista();
$traduz = count($idiomas) > 1 && array_filter($modulo['campos'], static fn (array $campo): bool => !empty($campo['traduzir']));
$volta = $modulo['unico'] ? '?p=inicio' : '?p=modulo&m=' . rawurlencode($modulo['slug']);
$endereco = '?p=item&m=' . rawurlencode($modulo['slug']) . ($item['id'] ? '&id=' . (int) $item['id'] : '');
[$tipo, $situacao] = Modulos::situacao($item, $modulo);

// Um campo de texto, para um idioma ou para todos
$entrada = static function (string $nome, array $campo, string $valor, string $idioma = '') use ($idiomas): string {
    $id = "f-$nome" . ($idioma ? "-$idioma" : '');
    $atributos = 'id="' . e($id) . '" name="f[' . e($nome) . ']' . ($idioma ? '[' . e($idioma) . ']' : '') . '"'
        . ($idioma ? ' lang="' . e($idioma) . '"' : '')
        . (!empty($campo['ajuda']) ? ' aria-describedby="ajuda-' . e($nome) . '"' : '')
        . (!empty($campo['obrigatorio']) && (!$idioma || $idioma === Idiomas::padrao()) ? ' required' : '')
        . (in_array($campo['tipo'], ['data', 'hora'], true) ? '' : ' maxlength="' . (int) ($campo['max'] ?? ($campo['tipo'] === 'texto_longo' ? 5000 : 190)) . '"');
    $rotulo = e($campo['rotulo']) . ($idioma && count($idiomas) > 1 ? ' <small>' . e($idiomas[$idioma]) . '</small>' : '');

    return '<label for="' . e($id) . "\">$rotulo</label>" . ($campo['tipo'] === 'texto_longo'
        ? "<textarea $atributos rows=\"3\">" . e($valor) . '</textarea>'
        : '<input ' . $atributos . ' type="' . (['data' => 'date', 'hora' => 'time', 'email' => 'email', 'telefone' => 'tel'][$campo['tipo']] ?? 'text') . '"' . (in_array($campo['tipo'], ['url', 'rede'], true) ? ' autocapitalize="none" spellcheck="false"' : '') . ' value="' . e($valor) . '">');
};
?>
<p class="trilha"><a href="<?= e($volta) ?>">← <?= e($modulo['unico'] ? t('titulo.inicio') : $modulo['nome']) ?></a> <span class="selo <?= e($tipo) ?>"><?= e($situacao) ?></span></p>
<?php if ($conflito) { ?>
<p><a href="<?= e($endereco) ?>"><?= e(t('link.versao_atual')) ?></a></p>
<?php } ?>
<div class="editor" data-editor data-modulo="<?= e($modulo['slug']) ?>"<?= $modulo['janela'] ? ' data-janela' : '' ?> data-previa="<?= e($previa) ?>">
<form method="post" action="<?= e($endereco) ?>" enctype="multipart/form-data" class="campos">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="m" value="<?= e($modulo['slug']) ?>">
    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
    <input type="hidden" name="versao" value="<?= (int) $item['versao'] ?>">
<?php if ($traduz) { ?>
    <div class="idiomas" role="group" aria-label="<?= e(t('campo.idioma')) ?>" hidden>
    <?php foreach ($idiomas as $codigo => $rotulo) { ?>
        <button type="button" data-idioma="<?= e($codigo) ?>" aria-pressed="<?= $codigo === Idiomas::padrao() ? 'true' : 'false' ?>"><?= e($rotulo) ?></button>
    <?php } ?>
    </div>
<?php } ?>
<?php foreach ($modulo['campos'] as $nome => $campo) {
    $valor = $item[$nome] ?? null; ?>
    <div class="campo <?= e($campo['tipo']) ?>">
    <?php if ($campo['tipo'] === 'imagem') {
        $foto = Site::imagem((int) $valor); ?>
        <span class="rotulo" id="r-<?= e($nome) ?>"><?= e($campo['rotulo']) ?></span>
        <div class="envio">
            <img src="<?= e($foto['src'] ?? '') ?>" alt=""<?= $foto ? '' : ' hidden' ?>>
            <label class="botao"><span><?= e(t($foto ? 'botao.trocar_foto' : 'botao.escolher_foto')) ?></span>
                <input type="file" name="arquivo_<?= e($nome) ?>" accept="image/jpeg,image/png,image/webp" aria-labelledby="r-<?= e($nome) ?>" <?= ($campo['tela'] ?? '') === 'celular' ? 'data-tela="390" ' : 'data-tela="1280" ' ?>data-trocar="<?= e(t('botao.trocar_foto')) ?>" data-enviando="<?= e(t('texto.enviando')) ?>" data-falha="<?= e(t('erro.envio')) ?>">
            </label>
            <input type="hidden" name="f[<?= e($nome) ?>]" value="<?= $valor ? (int) $valor : '' ?>">
        </div>
        <?php if (empty($campo['obrigatorio'])) { ?>
        <button type="button" class="texto" data-tirar="<?= e(t('botao.escolher_foto')) ?>"<?= $foto ? '' : ' hidden' ?>><?= e(t('botao.tirar_foto')) ?></button>
        <?php } ?>
        <p class="erro-campo" role="alert"></p>
        <p class="ajuda"><?= e(trim(($campo['ajuda'] ?? '') . ' ' . t('campo.imagem', Imagens::MAXIMO_MB))) ?></p>
    <?php } elseif ($campo['tipo'] === 'imagens') {
        $umaFoto = static function (string $chave, array $foto) use ($nome): void {
            require __DIR__ . '/_foto.php';
        }; ?>
        <span class="rotulo" id="r-<?= e($nome) ?>"><?= e($campo['rotulo']) ?></span>
        <ul class="fotos" data-max="<?= (int) ($campo['max'] ?? 100) ?>">
        <?php foreach (Campos::abrirFotos($valor) as $i => $foto) {
            $umaFoto((string) $i, $foto + (Site::imagem((int) $foto['id']) ?? []));
        } ?>
        </ul>
        <template><?php $umaFoto('NOVA', []); ?></template>
        <label class="botao mais-fotos"><span><?= e(t('botao.adicionar_fotos')) ?></span>
            <input type="file" multiple name="arquivo_<?= e($nome) ?>[]" accept="image/jpeg,image/png,image/webp" data-enviando="<?= e(t('texto.enviando')) ?>" data-falha="<?= e(t('erro.envio')) ?>" data-demais="<?= e(t('erro.fotos_demais', $campo['max'] ?? 100)) ?>">
        </label>
        <p class="erro-campo" role="alert"></p>
        <p class="ajuda"><?= e(trim(($campo['ajuda'] ?? '') . ' ' . t('campo.imagem', Imagens::MAXIMO_MB))) ?></p>
    <?php } elseif ($campo['tipo'] === 'sim_nao') { ?>
        <label class="marcar"><input type="checkbox" name="f[<?= e($nome) ?>]" value="1"<?= $valor ? ' checked' : '' ?>><?= e($campo['rotulo']) ?></label>
    <?php } elseif ($campo['tipo'] === 'escolha') { ?>
        <label for="f-<?= e($nome) ?>"><?= e($campo['rotulo']) ?></label>
        <select id="f-<?= e($nome) ?>" name="f[<?= e($nome) ?>]"<?= !empty($campo['ajuda']) ? ' aria-describedby="ajuda-' . e($nome) . '"' : '' ?>>
        <?php foreach ($campo['opcoes'] as $opcao => $texto) { ?>
            <option value="<?= e($opcao) ?>"<?= (string) $valor === (string) $opcao ? ' selected' : '' ?>><?= e($texto) ?></option>
        <?php } ?>
        </select>
    <?php } elseif (!empty($campo['traduzir'])) { ?>
        <?php foreach (array_intersect_key(Idiomas::abrir($valor), $idiomas) as $codigo => $texto) { ?>
        <div data-em="<?= e($codigo) ?>"><?= $entrada($nome, $campo, $texto, $codigo) ?></div>
        <?php } ?>
    <?php } else { ?>
        <?= $entrada($nome, $campo, (string) $valor) ?>
    <?php } ?>
    <?php if (!empty($campo['ajuda']) && !in_array($campo['tipo'], ['imagem', 'imagens'], true)) { ?>
        <p class="ajuda" id="ajuda-<?= e($nome) ?>"><?= e($campo['ajuda']) ?></p>
    <?php } ?>
    </div>
<?php } ?>
    <div class="acoes">
        <button name="acao" value="publicar-item"><?= e(t('botao.publicar')) ?></button>
        <button class="simples" name="acao" value="salvar-item"><?= e(t('botao.salvar_rascunho')) ?></button>
    <?php if ($item['id']) { ?>
        <span class="mais">
        <?php if ($item['publicado'] && $item['pendente']) { ?>
            <button class="texto" name="acao" value="descartar-item" formnovalidate><?= e(t('botao.descartar')) ?></button>
        <?php } ?>
        <?php if (!$item['remover'] && !$modulo['unico']) { ?>
            <button class="texto" name="acao" value="apagar-item" formnovalidate><?= e(t('botao.apagar')) ?></button>
        <?php } ?>
        </span>
    <?php } ?>
    </div>
</form>
<section class="previa" aria-label="<?= e(t('texto.previa')) ?>">
    <div class="previa-topo">
        <strong><?= e(t('texto.previa')) ?></strong>
        <span class="dica"><?= e(t('texto.previa_dica')) ?></span>
        <div class="telas" role="group" aria-label="<?= e(t('texto.tamanho')) ?>">
            <button type="button" data-largura="1280" aria-pressed="true"><?= e(t('botao.computador')) ?></button>
            <button type="button" data-largura="390" aria-pressed="false"><?= e(t('botao.celular')) ?></button>
        </div>
    </div>
    <div class="moldura"><iframe src="<?= e($previa) ?>" title="<?= e(t('texto.previa')) ?>"></iframe></div>
</section>
</div>
