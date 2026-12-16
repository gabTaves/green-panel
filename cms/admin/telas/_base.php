<?php

use Cms\Config;
use Cms\Sessao;

use function Cms\e;

/** @var string $titulo @var string $tela @var string $conteudo @var array|null $aviso @var array|null $usuario */
$nome = Config::painel('nome', 'Green Panel');
$logo = Config::painel('logo', '');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($titulo) ?> | <?= e($nome) ?></title>
    <link rel="stylesheet" href="painel.css">
</head>
<body>
<?php if ($usuario) { ?>
    <header>
        <strong><?= $logo ? '<img src="' . e($logo) . '" alt="' . e($nome) . '" height="32">' : e($nome) ?></strong>
        <a href="?p=inicio">Início</a>
        <a href="?p=imagens">Imagens</a>
    <?php if (Sessao::administrador()) { ?>
        <a href="?p=usuarios">Usuários</a>
        <a href="?p=registro">Registro</a>
    <?php } ?>
        <a href="?p=conta"><?= e($usuario['nome']) ?></a>
        <form method="post">
            <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
            <button class="simples" name="acao" value="sair">Sair</button>
        </form>
    </header>
<?php } ?>
    <main<?= $usuario ? '' : ' class="estreita"' ?>>
    <?php if (!$usuario) { ?>
        <p><?= $logo ? '<img src="' . e($logo) . '" alt="' . e($nome) . '" height="40">' : '<strong>' . e($nome) . '</strong>' ?></p>
    <?php } ?>
        <h1><?= e($titulo) ?></h1>
    <?php if ($aviso) { ?>
        <p class="aviso<?= $aviso[1] ? '' : ' erro' ?>" role="<?= $aviso[1] ? 'status' : 'alert' ?>"><?= e($aviso[0]) ?></p>
    <?php } ?>
        <?= $conteudo ?>
    </main>
    <footer><?= e($nome) ?> <?= e(Config::painel('assinatura', '')) ?></footer>
</body>
</html>
