<?php

declare(strict_types=1);

/** A Identidade do site no painel: só o administrador muda, e o site passa a usar o ícone publicado. */

function testarIdentidadeNoPainel(Navegador $navegador, string $site): void
{
    $doEditor = $navegador->abrir('edu', '?p=inicio')['texto'];
    confere('o editor não vê a Identidade do site', !str_contains($doEditor, 'Identidade do site'));
    confere('nem abre o formulário', $navegador->abrir('edu', '?p=item&m=identidade')['codigo'] === 404);
    $tentativa = $navegador->enviar('edu', 'publicar-item', ['m' => 'identidade']);
    confere('nem publica', $tentativa['codigo'] === 404);

    $doAdministrador = $navegador->abrir('admin', '?p=inicio')['texto'];
    confere('o administrador vê no menu', str_contains($doAdministrador, 'Identidade do site'));
    $retangular = enviarIcone($navegador, $site, 800, 600);
    $recusado = publicarIdentidade($navegador, $retangular);
    confere('o ícone retangular volta com o aviso', $recusado['codigo'] === 422
        && str_contains($recusado['texto'], 'precisa ser quadrada'));

    $icone = enviarIcone($navegador, $site, 600, 600);
    $publicado = publicarIdentidade($navegador, $icone);
    confere('publica o ícone quadrado', $publicado['destino'] === '?p=modulo&m=identidade');
    confere('e gera os tamanhos', is_file("$site/uploads/identidade/icone-$icone-512.png"));
    $pagina = $navegador->site();
    confere('o site usa o favicon publicado', str_contains($pagina, "uploads/identidade/favicon-$icone.ico"));
    confere('e o ícone da tela do iPhone', str_contains($pagina, "uploads/identidade/icone-$icone-180.png"));
    $protecao = (string) file_get_contents("$site/uploads/.htaccess");
    $regra = 'identidade)/[a-z0-9-]+\.(jpg|png|webp|ico)';
    confere('a pasta dos ícones abre no navegador', str_contains($protecao, $regra));
}

/** Envia, como administrador, um PNG desse tamanho. Devolve o número dele. */
function enviarIcone(Navegador $navegador, string $site, int $largura, int $altura): string
{
    $imagem = imagecreatetruecolor($largura, $altura);
    imagefilledrectangle($imagem, 0, 0, $largura - 1, $altura - 1, (int) imagecolorallocate($imagem, 0, 160, 0));
    imagepng($imagem, "$site/icone-$largura.png");
    $navegador->abrir('admin', '?p=imagens');
    $resposta = $navegador->enviar('admin', 'enviar-imagem', [
        'json' => '1',
        'imagem' => $navegador->arquivo("icone-$largura.png"),
    ]);

    return Navegador::achar('/"id":(\d+)/', $resposta['texto']);
}

/** @return array{codigo: int, texto: string, destino: string} */
function publicarIdentidade(Navegador $navegador, string $icone): array
{
    $tela = $navegador->abrir('admin', '?p=item&m=identidade')['texto'];
    $id = Navegador::achar('/name="id" value="(\d+)"/', $tela);
    $versao = Navegador::achar('/name="versao" value="(\d+)"/', $tela);

    return $navegador->enviar('admin', 'publicar-item', [
        'm' => 'identidade',
        'id' => $id,
        'versao' => $versao,
        'f[icone]' => $icone,
    ]);
}
