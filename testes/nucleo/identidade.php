<?php

declare(strict_types=1);

use Cms\Aviso;
use Cms\Banco;
use Cms\Campos;
use Cms\Config;
use Cms\Identidade;
use Cms\ImagemExigida;
use Cms\Itens;
use Cms\Modulos;

/** O módulo Identidade do site: o papel do módulo, as exigências da imagem e os ícones gerados. */

function testarIdentidade(string $site): void
{
    echo 'Identidade do site', PHP_EOL;
    testarPapelDoModulo();
    $icone = testarImagemExigida($site);
    testarIconesGerados($site, $icone);
}

function testarPapelDoModulo(): void
{
    $modulo = [
        'nome' => 'Exemplo',
        'singular' => 'exemplo',
        'tabela' => 'mod_exemplo',
        'titulo' => 'titulo',
        'campos' => ['titulo' => ['rotulo' => 'Título', 'tipo' => 'texto']],
    ];
    confere('o papel administrador é aceito', Modulos::conferir($modulo + ['papel' => 'administrador']) === []);
    $avisos = Modulos::conferir($modulo + ['papel' => 'editor']);
    confere('outro papel é avisado', $avisos === ["a opção 'papel' aceita só 'administrador'"]);
    $soDoAdministrador = Modulos::um('identidade')['papel'] === 'administrador';
    confere('o modulo.php da identidade é só do administrador', $soDoAdministrador);
    confere('sem ninguém no painel, o site ainda lê o módulo', Modulos::um('identidade') !== null);
    confere('mas não aparece para mudar', Modulos::paraMudar('identidade') === null);
}

/** Devolve o número de um ícone que passa nas exigências. */
function testarImagemExigida(string $site): int
{
    $campo = Modulos::um('identidade')['campos']['icone'];
    $guardar = static function (int $largura, int $altura, string $tipo) use ($site): int {
        $arquivo = "$site/teste-icone.$tipo";
        $imagem = imagecreatetruecolor($largura, $altura);
        imagefilledrectangle($imagem, 0, 0, $largura - 1, $altura - 1, (int) imagecolorallocate($imagem, 0, 160, 0));
        $tipo === 'png' ? imagepng($imagem, $arquivo) : imagewebp($imagem, $arquivo);

        return (int) guardarImagem($arquivo, "icone.$tipo")['id'];
    };
    $recusa = static fn (string $nome, int $id, string $trecho) => recusaComAviso(
        $nome,
        static fn () => ImagemExigida::conferir($id, $campo),
        $trecho
    );
    $recusa('o ícone retangular é recusado', $guardar(800, 600, 'png'), 'precisa ser quadrada');
    $recusa('o ícone pequeno é recusado', $guardar(100, 100, 'png'), 'pelo menos 512 x 512');
    if (function_exists('imagewebp')) {
        $recusa('o ícone em WebP é recusado', $guardar(600, 600, 'webp'), 'envie uma imagem PNG ou JPG');
    }
    $certo = $guardar(600, 600, 'png');
    ImagemExigida::conferir($certo, $campo);
    confere('o PNG quadrado de 600 passa', true);
    confere('o campo conhece as opções novas', array_diff(['minimo', 'quadrada', 'formatos'], Campos::OPCOES) === []);

    return $certo;
}

function testarIconesGerados(string $site, int $icone): void
{
    confere('sem nada publicado, o site usa os ícones dele', Identidade::doSite()['icones'] === []);
    Itens::criarPublicado('mod_identidade', ['icone' => $icone, 'nome' => 'Loja', 'ordem' => 1]);
    $identidade = Identidade::doSite();
    $tamanhos = array_map(
        static fn (string $caminho): int => (int) getimagesize(Config::raiz($caminho))[0],
        Identidade::icones($icone)
    );
    confere('gera os quatro tamanhos do ícone', $tamanhos === [32 => 32, 180 => 180, 192 => 192, 512 => 512]);
    confere('e o site recebe os endereços', str_ends_with($identidade['icones'][180], "icone-$icone-180.png"));
    $ico = (string) file_get_contents(Config::raiz(Identidade::favicon($icone)));
    confere('o favicon.ico tem o cabeçalho de ícone', substr($ico, 0, 4) === "\0\0\1\0");
    confere('com um PNG de 32 dentro', substr($ico, 22, 4) === "\x89PNG" && ord($ico[6]) === 32);
    confere('e o nome curto vai junto', $identidade['nome'] === 'Loja');

    unlink(Config::raiz(Identidade::icones($icone)[32]));
    Identidade::doSite();
    confere('um arquivo apagado volta na próxima visita', is_file(Config::raiz(Identidade::icones($icone)[32])));
    $antigo = Config::raiz('uploads/identidade/icone-999999-32.png');
    touch($antigo);
    Identidade::depoisDePublicar(Modulos::um('identidade'));
    confere('ao publicar, os ícones antigos saem', !is_file($antigo));
    confere('e os do ícone no ar ficam', is_file(Config::raiz(Identidade::favicon($icone))));
    Identidade::depoisDePublicar(Modulos::um('banner'));
    confere('publicar outro módulo não mexe nos ícones', is_file(Config::raiz(Identidade::favicon($icone))));
    Banco::executar('DELETE FROM mod_identidade');
}

/** Como recusa(), conferindo também a frase do aviso. */
function recusaComAviso(string $nome, callable $tarefa, string $trecho): void
{
    try {
        $tarefa();
        confere($nome, false);
    } catch (Aviso $aviso) {
        $certo = str_contains($aviso->getMessage(), $trecho);
        confere($certo ? $nome : "$nome: {$aviso->getMessage()}", $certo);
    }
}
