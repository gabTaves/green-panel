<?php

declare(strict_types=1);

/** Ligar e desligar módulos, as opções do modulo.php, os grupos e as pendências do início. */

/** O administrador desliga o banner e liga de novo. */
function testarModulos(Navegador $navegador, string $imagemDoBanner): void
{
    $tela = $navegador->abrir('admin', '?p=modulos')['texto'];
    preg_match_all('/name="ligados\[(\w+)\]" value="1" checked/', $tela, $achados);
    $todos = array_fill_keys(array_map(static fn (string $slug): string => "ligados[$slug]", $achados[1]), '1');
    confere('no começo, todos os módulos ligados', isset($todos['ligados[banner]'], $todos['ligados[mapa]']));

    confere('editor não abre a tela de módulos', $navegador->abrir('edu', '?p=modulos')['destino'] === '?p=inicio');
    $inicio = $navegador->abrir('edu', '?p=inicio')['texto'];
    confere('nem vê o link dela', !str_contains($inicio, '?p=modulos'));
    $navegador->enviar('edu', 'salvar-modulos');
    confere('nem desliga pelo formulário', str_contains($navegador->site(), 'cms-banner'));

    $semBanner = array_diff_key($todos, ['ligados[banner]' => '']);
    $navegador->enviar('admin', 'salvar-modulos', $semBanner);
    $site = $navegador->site();
    confere('desligado, sai do site', !str_contains($site, 'cms-banner'));
    confere('e os outros continuam', str_contains($site, 'cms-galeria'));
    $inicio = $navegador->abrir('edu', '?p=inicio')['texto'];
    confere('sai do menu', !str_contains($inicio, 'm=banner') && str_contains($inicio, 'm=galeria'));
    confere('a lista não abre pelo endereço', $navegador->abrir('edu', '?p=modulo&m=banner')['codigo'] === 404);
    $salvar = $navegador->enviar('edu', 'salvar-item', ['m' => 'banner', 'f[imagem]' => $imagemDoBanner]);
    confere('quem estava editando recebe um aviso', str_contains($salvar['texto'], 'módulo está desligado'));
    $navegador->abrir('edu', '?p=imagens');
    $apagar = $navegador->enviar('edu', 'apagar-imagem', ['id' => $imagemDoBanner]);
    confere('as imagens dele continuam protegidas', str_contains($apagar['texto'], 'está em uso'));
    $registro = $navegador->abrir('admin', '?p=registro')['texto'];
    confere('fica no registro', str_contains($registro, '<td>Desligou: Banners</td>'));
    confere('que mostra quem entrou', str_contains($registro, '<td>Entrou no painel, do IP 127.0.0.1</td>'));
    confere('e quem errou a senha', str_contains($registro, 'Não conseguiu entrar na conta de Edu, do IP 127.0.0.1'));

    $navegador->abrir('admin', '?p=modulos');
    $navegador->enviar('admin', 'salvar-modulos', $todos);
    confere('ligado de novo, volta com o conteúdo', str_contains($navegador->site(), 'cms-banner'));
}

/** Seções, atalho da lista, página da prévia e foto inteira, que os módulos deste projeto não usam. */
function testarOpcoesDoModulo(Navegador $navegador, string $site, string $imagem): void
{
    $arquivo = "$site/cms/modulos/galeria/modulo.php";
    $original = file_get_contents($arquivo);
    $opcoes = "'foto_inteira' => true,
        'atalho' => ['campo' => 'ativo', 'ligar' => 'Mostrar', 'desligar' => 'Esconder', 'desligado' => 'Escondido'],
        'secoes' => ['Textos do álbum' => ['pagina' => 'album/{id}', 'campos' => ['titulo', 'texto']]],";
    file_put_contents($arquivo, str_replace("'campos' => [", "$opcoes 'campos' => [", $original));
    try {
        $tela = $navegador->abrir('edu', '?p=item&m=galeria&id=1')['texto'];
        confere('o formulário ganha a seção', str_contains($tela, '<summary>Textos do álbum</summary>'));
        confere('a prévia do campo abre a página do item', str_contains($tela, 'data-previa="../../album/1?previa='));
        confere('o campo solto usa a página do módulo', (bool) preg_match('/data-campo="fotos">/', $tela));
        $novo = $navegador->abrir('edu', '?p=item&m=galeria')['texto'];
        confere('num item novo, a página sabe qual é', (bool) preg_match('~album/0\?previa=[^"]+novo=galeria~', $novo));

        $lista = $navegador->abrir('edu', '?p=modulo&m=galeria')['texto'];
        confere('a lista tem o botão do atalho', str_contains($lista, 'name="desligar" value="1"'));
        $navegador->enviar('edu', 'alternar', ['m' => 'galeria', 'desligar' => '1']);
        confere('desligar sai do site na hora', !str_contains($navegador->site(), 'cms-galeria'));
        $lista = $navegador->abrir('edu', '?p=modulo&m=galeria')['texto'];
        confere('a lista diz como ficou', str_contains($lista, '<small>Escondido</small>'));

        $rascunho = [
            'm' => 'galeria',
            'id' => '1',
            'versao' => $navegador->versao('edu', 'galeria', 1),
            'f[titulo][pt-br]' => 'Ainda não terminei',
            'f[fotos][0][id]' => $imagem,
        ];
        $salvou = $navegador->enviar('edu', 'salvar-item', $rascunho);
        confere('guarda um rascunho', $salvou['destino'] === '?p=item&m=galeria&id=1');
        $navegador->abrir('edu', '?p=modulo&m=galeria');
        $navegador->enviar('edu', 'alternar', ['m' => 'galeria', 'ligar' => '1']);
        confere('com rascunho, não publica junto', !str_contains($navegador->site(), 'Ainda não terminei'));
    } finally {
        file_put_contents($arquivo, $original);
    }
    $navegador->abrir('edu', '?p=item&m=galeria&id=1');
    $versao = $navegador->versao('edu', 'galeria', 1);
    $navegador->enviar('edu', 'descartar-item', ['m' => 'galeria', 'id' => '1', 'versao' => $versao]);
    $semAtalho = $navegador->enviar('edu', 'alternar', ['m' => 'galeria', 'ligar' => '1']);
    confere('um módulo sem atalho recusa', $semAtalho['codigo'] === 422);
}

/** Um grupo vira um link só no menu, com a lista dos módulos. O conteúdo de dentro de uma página sai do menu. */
function testarGrupo(Navegador $navegador, string $site): void
{
    $mapa = "$site/cms/modulos/mapa/modulo.php";
    $galeria = "$site/cms/modulos/galeria/modulo.php";
    $originais = [$mapa => file_get_contents($mapa), $galeria => file_get_contents($galeria)];
    $secao = "'secoes' => ['Fotos' => ['conteudo' => 'galeria', 'campos' => []]],";
    $acrescentar = static fn (string $arquivo, string $opcoes): int|false => file_put_contents(
        $arquivo,
        str_replace("'campos' => [", "$opcoes 'campos' => [", $originais[$arquivo]),
    );
    $acrescentar($mapa, "'grupo' => 'Páginas', $secao");
    $acrescentar($galeria, "'dentro' => 'mapa',");
    try {
        $inicio = $navegador->abrir('edu', '?p=inicio')['texto'];
        $comeco = (int) strpos($inicio, '<nav');
        $menu = substr($inicio, $comeco, (int) strpos($inicio, '</nav>') - $comeco);
        confere('o grupo vira um link do menu', str_contains($menu, '?p=grupo&amp;g=paginas'));
        confere('os módulos dele saem do menu', !str_contains($menu, 'm=mapa'));
        confere('o conteúdo de dentro da página também', !str_contains($menu, 'm=galeria'));
        $cartoes = substr($inicio, (int) strpos($inicio, 'class="cartoes'));
        confere('o grupo sai dos cartões do início', !str_contains($cartoes, 'm=mapa'));

        $lista = $navegador->abrir('edu', '?p=grupo&g=paginas')['texto'];
        confere('a lista do grupo tem o módulo', str_contains($lista, '?p=modulo&amp;m=mapa'));
        confere('e diz o que fica dentro dele', str_contains($lista, 'Aqui também: Galeria'));
        $pagina = $navegador->abrir('edu', '?p=item&m=mapa&id=1')['texto'];
        confere('a página volta para o grupo', str_contains($pagina, 'href="?p=grupo&amp;g=paginas">'));
        confere('a seção leva ao conteúdo', str_contains($pagina, 'class="conteudo-da-secao"')
            && str_contains($pagina, '?p=modulo&amp;m=galeria'));
        $fotos = $navegador->abrir('edu', '?p=modulo&m=galeria')['texto'];
        $trilha = 'class="trilha"><a href="?p=modulo&amp;m=mapa"';
        confere('a lista do conteúdo volta para a página', str_contains($fotos, $trilha));
        confere('um grupo que não existe dá 404', $navegador->abrir('edu', '?p=grupo&g=nada')['codigo'] === 404);
    } finally {
        foreach ($originais as $arquivo => $texto) {
            file_put_contents($arquivo, $texto);
        }
    }
}

function testarPendencias(Navegador $navegador, string $imagem): void
{
    $navegador->abrir('edu', '?p=item&m=banner');
    $navegador->enviar('edu', 'salvar-item', [
        'm' => 'banner',
        'f[imagem]' => $imagem,
        'f[titulo][pt-br]' => 'Pendente',
    ]);
    $inicio = $navegador->abrir('admin', '?p=inicio')['texto'];
    confere('o início mostra o que falta', str_contains($inicio, '<strong>Pendente</strong>'));
    confere('e o e-mail sem configurar', str_contains($inicio, 'Falta configurar o envio'));
    $doEditor = $navegador->abrir('edu', '?p=inicio')['texto'];
    confere('que o editor não vê', !str_contains($doEditor, 'Falta configurar o envio'));

    $registro = $navegador->abrir('admin', '?p=registro')['texto'];
    confere('o registro diz o nome do item', str_contains($registro, 'Ainda não terminei ('));
    $deEdu = $navegador->abrir('admin', '?p=registro&quem=2')['texto'];
    confere('o filtro mostra uma pessoa só', str_contains($deEdu, '<td>Edu</td>') && !str_contains($deEdu, '<td>Ana'));
    $semPessoa = $navegador->abrir('admin', '?p=registro&quem=sistema')['texto'];
    confere('ou o que ficou sem pessoa', !str_contains($semPessoa, '<td>Edu</td>'));
}
