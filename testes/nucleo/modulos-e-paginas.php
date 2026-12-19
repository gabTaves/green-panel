<?php

declare(strict_types=1);

use Cms\Banco;
use Cms\Config;
use Cms\Itens;
use Cms\Modulos;
use Cms\Paginas;

/** A conferência dos modulo.php, os valores iniciais e as páginas. */

function testarModulosEPaginas(string $site): void
{
    echo 'Módulos e páginas', PHP_EOL;
    foreach (array_keys(Modulos::doSite()) as $slug) {
        $modulo = require "$site/" . Cms\Lugares::pastaDoModulo($slug) . "/modulo.php";
        confere("o modulo.php de $slug passa na conferência", Modulos::conferir($modulo) === []);
    }
    $certo = [
        'nome' => 'Exemplo',
        'singular' => 'exemplo',
        'tabela' => 'mod_exemplo',
        'titulo' => 'titulo',
        'campos' => ['titulo' => ['rotulo' => 'Título', 'tipo' => 'texto']],
    ];
    confere('módulo certo não tem aviso', Modulos::conferir($certo) === []);
    $avisos = Modulos::conferir($certo + ['unica' => true]);
    confere('opção que não existe sugere a certa', $avisos === ["a opção 'unica' não existe. Quis dizer 'unico'?"]);
    $tipoErrado = $certo;
    $tipoErrado['campos']['titulo']['tipo'] = 'textp';
    $avisos = Modulos::conferir($tipoErrado);
    $esperado = "o campo 'titulo' tem o tipo 'textp', que não existe. Quis dizer 'texto'?";
    confere('tipo de campo que não existe sugere o certo', $avisos === [$esperado]);
    $avisos = Modulos::conferir($certo + ['foto' => 'imagem']);
    confere('campo citado que falta', $avisos === ["o campo 'imagem' é citado, mas não está em 'campos'"]);

    $seo = Paginas::camposDeSeo(['seo_imagem' => 'Vazio, vale a capa.']);
    $comSeo = $certo;
    $comSeo['campos'] += $seo;
    confere('os campos de SEO passam na conferência', Modulos::conferir($comSeo) === []);
    confere('a ajuda de um campo de SEO muda', $seo['seo_imagem']['ajuda'] === 'Vazio, vale a capa.');

    file_put_contents("$site/iniciais.php", "<?php return ['contato' => ['email' => 'inicial@exemplo.com']];");
    $idiomas = Config::painel('idiomas');
    Config::iniciar($site, [], ['idiomas' => $idiomas, 'site' => 'Loja', 'iniciais' => 'iniciais.php']);
    Paginas::esquecer();
    confere('o título padrão leva o nome do site', Paginas::tituloPadrao('Contato') === 'Contato | Loja');
    confere('na página inicial, só o nome do site', Paginas::tituloPadrao() === 'Loja');
    $email = Modulos::doSite()['contato']['campos']['email'];
    confere('o formulário abre com o valor inicial', ($email['padrao'] ?? '') === 'inicial@exemplo.com');
    confere('o site mostra o inicial até publicarem', Paginas::noSite('contato')['email'] === 'inicial@exemplo.com');

    $id = Itens::criarPublicado('mod_contato', ['email' => 'publicado@exemplo.com', 'nao_existe' => 1, 'ordem' => 1]);
    $criado = Banco::um('mod_contato', ['id' => $id]);
    confere('criarPublicado deixa de fora a coluna que não existe', $criado !== null);
    confere('e já publica', (int) ($criado['publicado'] ?? 0) === 1 && $criado['rascunho'] === null);
    confere('o site mostra o publicado', Paginas::noSite('contato')['email'] === 'publicado@exemplo.com');
    $seo = Paginas::seo('', ['seo_titulo' => ' Do item ', 'seo_esconder' => 1]);
    confere('o SEO do item vale, sem espaços', $seo['seo_titulo'] === 'Do item' && $seo['seo_esconder'] === true);
    $campos = array_keys($seo);
    $doFormulario = array_keys(Paginas::camposDeSeo());
    sort($campos);
    sort($doFormulario);
    confere('o SEO tem sempre todos os campos do formulário', $campos === $doFormulario);

    Banco::apagar('mod_contato', ['id' => $id]);
    Config::iniciar($site, [], ['idiomas' => $idiomas]);
    Paginas::esquecer();
}
