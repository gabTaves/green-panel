<?php

declare(strict_types=1);

use Cms\Atualizacao;
use Cms\Banco;
use Cms\Config;
use Cms\Copias;
use Cms\Migracoes;
use Cms\Registro;

/**
 * Uma versão nova chegando a um site que já tem conteúdo: a cópia antes das migrações e o registro da troca.
 * Roda depois de testarNucleo(), com o banco já criado, como num site que veio de antes da 0.18.0.
 */
function testarAtualizacao(string $site): void
{
    echo 'Atualização do painel', PHP_EOL;
    $extensao = Banco::mysql() ? 'sql' : 'sqlite';
    $copias = "$site/dados/copias";

    testarVersaoQueNaoEraGuardada();
    testarCopiaAntesDasMigracoes($site, $copias, $extensao);
    testarQuantasCopiasDeAtualizacaoFicam($site, $copias, $extensao);
}

function testarVersaoQueNaoEraGuardada(): void
{
    Atualizacao::atualizarBanco();
    confere('guarda a versão do painel no banco', Atualizacao::versaoGuardada() === Config::VERSAO);
    $frase = Registro::frase(ultimoRegistro());
    confere('e anota que atualizou, sem a versão de antes', $frase === 'Painel atualizado para ' . Config::VERSAO);

    $antes = Banco::contar('cms_registro');
    Atualizacao::atualizarBanco();
    confere('com a mesma versão, não anota de novo', Banco::contar('cms_registro') === $antes);
}

function testarCopiaAntesDasMigracoes(string $site, string $copias, string $extensao): void
{
    Banco::atualizar('cms_ajustes', ['valor' => '0.17.1'], ['nome' => 'versao_do_painel']);
    acrescentarMigracao($site, '003_resumo', 'resumo');
    confere('acha a migração que falta', Migracoes::pendentes() === ['exemplo/003_resumo']);
    $diariasAntes = glob("$copias/????-??-??.$extensao") ?: [];

    Atualizacao::atualizarBanco();
    $daVersao = glob("$copias/antes-da-" . Config::VERSAO . "-*.$extensao") ?: [];
    confere('copia o banco antes de mudar as tabelas', count($daVersao) === 1);
    confere('a cópia é do banco de antes', !str_contains((string) file_get_contents($daVersao[0] ?? ''), 'resumo'));
    confere('depois aplica a migração', Migracoes::pendentes() === [] && in_array(
        'resumo',
        Banco::colunas('mod_exemplo'),
        true,
    ));
    $esperado = 'Painel atualizado de 0.17.1 para ' . Config::VERSAO;
    confere('anota de qual versão para qual', Registro::frase(ultimoRegistro()) === $esperado);
    confere('a cópia diária fica como estava', (glob("$copias/????-??-??.$extensao") ?: []) === $diariasAntes);

    $daLista = array_values(array_filter(Copias::lista(), static fn (array $copia): bool => $copia['versao'] !== ''));
    confere('a tela Cópias lista a de antes da atualização', ($daLista[0]['versao'] ?? '') === Config::VERSAO);
}

function testarQuantasCopiasDeAtualizacaoFicam(string $site, string $copias, string $extensao): void
{
    for ($dia = 10; $dia <= 13; $dia++) {
        touch("$copias/antes-da-0.15.0-2020-01-$dia-120000.$extensao");
    }
    for ($dia = 10; $dia <= 18; $dia++) {
        touch("$copias/2020-02-$dia.$extensao"); // diárias antigas: a limpeza delas é outra
    }
    acrescentarMigracao($site, '004_autor', 'autor');
    Atualizacao::atualizarBanco();

    $deAtualizacao = glob("$copias/antes-da-*.$extensao") ?: [];
    confere('guarda só as 3 últimas de antes de atualizar', count($deAtualizacao) === 3);
    $daVersao = glob("$copias/antes-da-" . Config::VERSAO . "-*.$extensao") ?: [];
    $maisNovaDasAntigas = "$copias/antes-da-0.15.0-2020-01-13-120000.$extensao";
    confere('as que ficam são as mais novas', count($daVersao) === 2 && is_file($maisNovaDasAntigas));
    confere('e não apaga as diárias', count(glob("$copias/2020-02-*.$extensao") ?: []) === 9);
}

/** Uma migração nova no módulo de exemplo, como a que uma versão nova do painel traria. */
function acrescentarMigracao(string $site, string $nome, string $coluna): void
{
    $criarColuna = "Cms\\Banco::criarColuna('mod_exemplo', '$coluna', 'texto');";
    $codigo = "<?php\n\nreturn static function (): void {\n    $criarColuna\n};\n";
    file_put_contents("$site/inc/painel/modulos/exemplo/migracoes/$nome.php", $codigo);
    // Duas cópias no mesmo segundo teriam o mesmo nome: a de cada teste precisa ser outra
    sleep(1);
}

/** @return array<string, mixed> */
function ultimoRegistro(): array
{
    return Banco::buscar('cms_registro', [], 'id DESC', 1)[0] ?? [];
}
