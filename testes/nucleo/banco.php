<?php

declare(strict_types=1);

use Cms\Banco;
use Cms\Itens;
use Cms\Migracoes;
use Cms\Modulos;

/** Banco e migrações. */

function testarBanco(string $site): void
{
    echo 'Banco e migrações', PHP_EOL;
    $migracoes = [
        'nucleo/001_criar',
        'nucleo/002_modulos_desligados',
        'nucleo/003_ajustes',
        'agenda/001_criar',
        'banner/001_criar',
        'banner/002_foto_celular',
        'contato/001_criar',
        'contato/002_vimeo',
        'exemplo/001_criar',
        'galeria/001_criar',
        'identidade/001_criar',
        'mapa/001_criar',
        'popup/001_criar',
    ];
    confere('antes das tabelas, vale a lista do código', isset(Modulos::lista()['banner']));
    confere('cria as tabelas do núcleo e dos módulos', Migracoes::aplicar() === $migracoes);
    confere('não repete o que já aplicou', Migracoes::aplicar() === []);
    copy(dirname(__DIR__) . '/exemplo/002_link.php', "$site/inc/painel/modulos/exemplo/migracoes/002_link.php");
    confere('aplica só a migração nova', Migracoes::aplicar() === ['exemplo/002_link']);

    $comSql = static fn () => Banco::buscar('mod_exemplo', ['id; DROP TABLE x' => 1]);
    recusa('nome de coluna com SQL', $comSql, InvalidArgumentException::class);
    $semCondicao = static fn () => Banco::atualizar('mod_exemplo', ['ordem' => 1], []);
    recusa('atualizar sem condição', $semCondicao, InvalidArgumentException::class);

    $comErro = static fn () => Banco::transacao(static function (): void {
        Itens::criar('mod_exemplo', ['titulo' => '{}', 'ordem' => 9]);
        throw new RuntimeException('de propósito');
    });
    recusa('erro no meio da transação', $comErro, RuntimeException::class);
    $nadaGravado = Banco::contar('mod_exemplo') === 0 && Banco::contar('cms_registro') === 0;
    confere('a transação com erro não grava nada', $nadaGravado);
}
