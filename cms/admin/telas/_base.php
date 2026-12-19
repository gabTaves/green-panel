<?php

/**
 * A moldura de todas as telas: cabeçalho do HTML, menu lateral e avisos.
 *
 * @var string $titulo
 * @var string $tela
 * @var string $conteudo HTML da tela
 * @var array{string, bool}|null $aviso mensagem e se deu certo
 * @var array<string, mixed>|null $usuario null antes de entrar
 * @var list<array{nome: string, links: list<array<string, mixed>>}> $menu os grupos de Menu::grupos()
 */

use Cms\Config;
use Cms\Manutencao;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\icone;
use function Cms\parte;
use function Cms\t;

[$mensagem, $deuCerto] = $aviso ?? ['', true];
$versao = '?v=' . Config::VERSAO; // atualizou o painel, o navegador baixa de novo
// Uma parte do visual por arquivo, em cms/admin/css/. A ordem importa: as telas pequenas valem por cima das outras
$partesDoCss = [
    'base',
    'marca',
    'menu',
    'entrada',
    'formularios',
    'selo',
    'inicio',
    'lista',
    'editor',
    'telas',
    'telas-pequenas',
    'conteudo',
    'google',
    'no-ar',
];
$paginaAtual = static fn (bool $atual): ?string => $atual ? 'page' : null;
?>
<!DOCTYPE html>
<html lang="<?= e(Config::painel('idioma_painel', 'pt-br')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title><?= e($titulo) ?> | <?= e(Config::painel('nome', 'Green Panel')) ?></title>
    <link rel="icon" href="<?= e(Config::painel('favicon', 'assets/marca/favicon.svg')) ?>" type="image/svg+xml">
    <?php foreach ($partesDoCss as $parte): ?>
        <link rel="stylesheet" href="css/<?= e($parte) ?>.css<?= e($versao) ?>">
    <?php endforeach; ?>
    <script type="module" src="js/painel.js<?= e($versao) ?>"></script>
</head>
<body class="<?= $usuario ? 'dentro' : 'fora' ?>">
<?php if ($usuario): ?>
    <header class="lateral">
        <?= parte('_marca') ?>
        <input type="checkbox" id="abrir-menu" class="abrir-menu">
        <label for="abrir-menu" class="botao-do-menu"><?= icone('menu') . e(t('menu.abrir')) ?></label>
        <nav aria-label="<?= e(t('menu.rotulo')) ?>">
        <?php foreach ($menu as $numero => $grupo): ?>
            <div <?= atributos([
                'class' => 'grupo',
                'role' => $grupo['nome'] === '' ? null : 'group',
                'aria-labelledby' => $grupo['nome'] === '' ? null : "grupo-$numero",
            ]) ?>>
            <?php if ($grupo['nome'] !== ''): ?>
                <p class="grupo-nome" id="grupo-<?= $numero ?>"><?= e($grupo['nome']) ?></p>
            <?php endif; ?>
            <?php foreach ($grupo['links'] as $link): ?>
                <a <?= atributos(['href' => $link['endereco'], 'aria-current' => $paginaAtual($link['atual'])]) ?>>
                    <?= icone($link['icone']) . e($link['rotulo']) ?>
                </a>
            <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        </nav>
        <div class="pessoa">
            <a <?= atributos(['href' => '?p=conta', 'aria-current' => $paginaAtual($tela === 'conta')]) ?>>
                <?= e($usuario['nome']) ?>
                <small><?= e(t('papel.' . $usuario['papel'])) ?></small>
            </a>
            <form method="post">
                <?= camposEscondidos() ?>
                <button class="simples" name="acao" value="sair"><?= e(t('botao.sair')) ?></button>
            </form>
        </div>
    </header>
<?php endif; ?>
    <main>
    <?php if (!$usuario): ?>
        <?= parte('_marca') ?>
    <?php endif; ?>
    <?php if ($usuario && $tela !== 'no-ar' && Manutencao::ligada()): ?>
        <p class="aviso espera"><?= e(t('texto.aviso_manutencao')) ?></p>
    <?php endif; ?>
        <h1><?= e($titulo) ?></h1>
    <?php if ($mensagem !== ''): ?>
        <p <?= atributos([
            'class' => $deuCerto ? 'aviso' : 'aviso erro',
            'role' => $deuCerto ? 'status' : 'alert',
        ]) ?>><?= e($mensagem) ?></p>
    <?php endif; ?>
        <?= $conteudo ?>
    </main>
</body>
</html>
