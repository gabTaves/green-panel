<?php

declare(strict_types=1);

use Cms\Banco;
use Cms\Config;

/** As imagens enviadas pelo painel: envio, lista longa em páginas e a que está em uso. */

function testarEnvioDeImagem(Navegador $navegador): string
{
    $navegador->abrir('edu', '?p=imagens');
    $navegador->enviar('edu', 'enviar-imagem', ['imagem' => $navegador->arquivo('logo.png')]);
    $tela = $navegador->abrir('edu', '?p=imagens')['texto'];
    confere('editor envia imagem', str_contains($tela, '-480.webp'));
    confere('apagar imagem pede confirmação', str_contains($tela, 'Não dá para desfazer'));
    confere('CSS com a versão no endereço', str_contains($tela, 'css/base.css?v=' . Cms\Config::VERSAO));
    $falsa = $navegador->enviar('edu', 'enviar-imagem', ['imagem' => $navegador->arquivo('falsa.jpg')]);
    confere('arquivo falso é recusado com aviso', str_contains($falsa['texto'], 'Envie uma imagem JPG'));

    return $navegador->enviarImagem('edu');
}

/** Com muitas imagens, todas continuam ao alcance. */
function testarPaginas(Navegador $navegador): void
{
    $comuns = ['largura' => 10, 'altura' => 10, 'tamanhos' => '', 'criado_em' => Cms\agora()];
    Banco::conectar();
    Banco::transacao(static function () use ($comuns): void {
        for ($i = 1; $i <= 60; $i++) {
            Banco::inserir('cms_imagens', ['nome' => "extra$i", 'caminho' => "uploads/extra$i.jpg"] + $comuns);
        }
    });
    $primeira = $navegador->abrir('edu', '?p=imagens')['texto'];
    confere('as imagens mais antigas vão para a outra página', !str_contains($primeira, 'logo.png'));
    confere('com o botão para chegar nelas', str_contains($primeira, '?p=imagens&amp;pagina=2'));
    $segunda = $navegador->abrir('edu', '?p=imagens&pagina=2')['texto'];
    confere('que mostra as que faltavam', str_contains($segunda, 'logo.png'));
    $alem = $navegador->abrir('edu', '?p=imagens&pagina=999')['texto'];
    confere('uma página que não existe abre a última', str_contains($alem, 'Página 2 de 2'));
    Banco::executar('DELETE FROM cms_imagens WHERE nome LIKE ?', ['extra%']);
    Banco::desconectar();
}

function testarImagemEmUso(Navegador $navegador, string $imagemDoBanner): void
{
    $album = $navegador->abrir('edu', '?p=item&m=galeria&id=1')['texto'];
    $fotoDoAlbum = Navegador::achar('/name="f\[fotos\]\[1\]\[id\]" value="(\d+)"/', $album);
    foreach (['foto de álbum' => $fotoDoAlbum, 'imagem de banner' => $imagemDoBanner] as $qual => $id) {
        $resposta = $navegador->enviar('edu', 'apagar-imagem', ['id' => $id]);
        confere("$qual não é apagada", str_contains($resposta['texto'], 'está em uso'));
    }
}
