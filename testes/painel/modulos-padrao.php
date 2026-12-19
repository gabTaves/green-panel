<?php

declare(strict_types=1);

/** Os módulos que vêm com o painel, publicados e vistos no site. */

function testarBanner(Navegador $navegador, string $imagem): void
{
    $banner = ['m' => 'banner', 'f[titulo][pt-br]' => 'Verão <b>', 'f[imagem]' => $imagem, 'f[ativo]' => '1'];
    $salvar = static fn (array $campos): array => $navegador->enviar('edu', 'salvar-item', $campos + $banner);
    $publicar = static fn (array $campos): array => $navegador->enviar('edu', 'publicar-item', $campos + $banner);

    confere('campo obrigatório', str_contains($salvar(['f[imagem]' => ''])['texto'], 'Preencha o campo'));
    confere('link com javascript é recusado', $salvar(['f[link]' => 'JavaScript:alert(1)'])['codigo'] === 422);
    confere('salva um banner em rascunho', $salvar([])['destino'] === '?p=item&m=banner&id=1');

    $versao = $navegador->versao('edu', 'banner', 1);
    $previa = $navegador->codigoDaPrevia('edu');
    confere('o site não mostra o rascunho', !str_contains($navegador->site(), 'Verão'));
    confere('nem com um código inventado', !str_contains($navegador->site('?previa=9999999999-x'), 'Verão'));
    $html = $navegador->site("?previa=$previa");
    confere('a prévia mostra, com o texto escapado', str_contains($html, 'Verão &lt;b&gt;'));

    $publicado = $publicar(['id' => '1', 'versao' => $versao]);
    confere('publica e volta para a lista', $publicado['destino'] === '?p=modulo&m=banner');
    confere('e aparece no site', str_contains($navegador->site(), 'Verão &lt;b&gt;'));
    $antigo = $salvar(['id' => '1', 'versao' => $versao, 'f[titulo][pt-br]' => 'Outro']);
    confere('com a versão antiga, avisa em vez de gravar', str_contains($antigo['texto'], 'Outra pessoa alterou'));

    $soImagem = ['f[titulo][pt-br]' => '', 'f[link]' => 'contato', 'f[alt][pt-br]' => 'Promoção'];
    $publicar($soImagem);
    $fotoComLink = '#so-imagem">\s*<a href="contato">\s*<img [^>]*alt="Promoção"[^>]*></a>\s*</div>#';
    confere('banner só de imagem, com a foto como link', (bool) preg_match($fotoComLink, $navegador->site()));
    $lista = $navegador->abrir('edu', '?p=modulo&m=banner')['texto'];
    confere('e a lista usa a descrição da foto como nome', (bool) preg_match('/nome">\s*Promoção\s*</', $lista));

    $segundo = ['id' => '2', 'versao' => $navegador->versao('edu', 'banner', 2)];
    $publicar($segundo + ['f[imagem_celular]' => $imagem] + $soImagem);
    $fonte = '<source media="\(max-width: 767px\)" srcset="[^"]+-480\.webp 480w[^>]+>';
    $comCelular = "#<picture>$fonte\s*<img [^>]+></picture></a>#";
    confere('foto para celular', (bool) preg_match($comCelular, $navegador->site()));
}

function testarContato(Navegador $navegador): void
{
    $direto = $navegador->abrir('edu', '?p=modulo&m=contato')['destino'];
    confere('contato abre direto no formulário', $direto === '?p=item&m=contato');

    $contato = [
        'm' => 'contato',
        'f[whatsapp]' => '(11) 91234-5678',
        'f[mensagem][pt-br]' => 'Olá & bom dia',
        'f[telefone]' => '+351 21 123 4567',
        'f[instagram]' => '@exemplo.oficial',
        'f[youtube]' => 'youtube.com/@exemplo',
        'f[email]' => 'contato@exemplo.com',
    ];
    $invalidos = ['telefone' => 'ligue já', 'email' => 'sem arroba', 'instagram' => 'javascript:alert(1)'];
    foreach ($invalidos as $campo => $valor) {
        $resposta = $navegador->enviar('edu', 'publicar-item', ["f[$campo]" => $valor] + $contato);
        confere("recusa $campo inválido", $resposta['codigo'] === 422);
    }

    $navegador->enviar('edu', 'publicar-item', $contato);
    $html = $navegador->site();
    $whatsapp = 'https://wa.me/5511912345678?text=Ol%C3%A1%20%26%20bom%20dia"';
    confere('WhatsApp com o país e a mensagem', str_contains($html, $whatsapp));
    confere('telefone de outro país', str_contains($html, 'href="tel:+351211234567"'));
    confere('rede pelo nome', str_contains($html, 'href="https://www.instagram.com/exemplo.oficial"'));
    confere('rede pelo endereço', str_contains($html, 'href="https://youtube.com/@exemplo"'));

    $segundo = $navegador->enviar('edu', 'publicar-item', $contato);
    confere('não cria um segundo contato', str_contains($segundo['texto'], 'Outra pessoa alterou'));
    $unico = $navegador->abrir('edu', '?p=item&m=contato')['destino'];
    confere('e leva para o que já existe', $unico === '?p=item&m=contato&id=1');
}

function testarGaleria(Navegador $navegador, string $imagem): void
{
    $outra = $navegador->enviarImagem('edu');
    $album = ['m' => 'galeria', 'f[titulo][pt-br]' => 'Praia', 'f[ativo]' => '1'];
    $semFoto = $navegador->enviar('edu', 'publicar-item', $album);
    confere('álbum sem foto é recusado', str_contains($semFoto['texto'], 'Preencha o campo'));

    $fotos = [
        'f[fotos][0][id]' => $outra,
        'f[fotos][0][legenda][pt-br]' => 'Segunda <b>',
        'f[fotos][1][id]' => $imagem,
        'f[fotos][2][id]' => '99999', // não existe
        'f[fotos][3][id]' => $imagem, // repetida
    ];
    $publicado = $navegador->enviar('edu', 'publicar-item', $fotos + $album);
    confere('publica o álbum', $publicado['destino'] === '?p=modulo&m=galeria');
    $html = strstr($navegador->site(), 'cms-galeria') ?: '';
    confere('sem a foto repetida nem a inexistente', substr_count($html, '<img') === 2);
    $naOrdem = strpos($html, 'Segunda &lt;b&gt;') < strpos($html, 'Ampliar a foto 2');
    confere('na ordem escolhida', $naOrdem);

    $semJavaScript = [
        'id' => '1',
        'versao' => $navegador->versao('edu', 'galeria', 1),
        'f[fotos][0][tirar]' => '1',
        'arquivo_fotos[0]' => $navegador->arquivo('logo.png'),
    ];
    $navegador->enviar('edu', 'publicar-item', $semJavaScript + $fotos + $album);
    $html = $navegador->site();
    confere('sem JavaScript, tira uma foto', !str_contains($html, 'Segunda'));
    confere('e envia outra', substr_count($html, 'Ampliar a foto') === 2);

    $lista = $navegador->abrir('edu', '?p=modulo&m=galeria')['texto'];
    confere('a capa aparece na lista', (bool) preg_match('/class="foto">\s*<img src="[^"]+"/', $lista));
}

/** Em ordem de data, e o que passou sai sozinho. */
function testarAgenda(Navegador $navegador): void
{
    $dia = static fn (int $daqui): string => date('Y-m-d', strtotime("$daqui days"));
    $publicar = static function (string $nome, array $campos) use ($navegador): array {
        return $navegador->enviar('edu', 'publicar-item', $campos + [
            'm' => 'agenda',
            'f[titulo][pt-br]' => $nome,
            'f[hora]' => '20:30',
            'f[ativo]' => '1',
        ]);
    };

    confere('evento sem data é recusado', str_contains($publicar('X', [])['texto'], 'Preencha o campo'));
    $invertido = $publicar('X', ['f[data]' => $dia(5), 'f[data_fim]' => $dia(4)]);
    confere('fim antes do começo é recusado', str_contains($invertido['texto'], 'A data final'));

    $publicar('Evento Depois', ['f[data]' => $dia(20)]);
    $publicar('Evento Ontem', ['f[data]' => $dia(-1)]);
    $publicar('Evento Antes', ['f[data]' => $dia(3)]);
    $publicar('Evento Acontecendo', ['f[data]' => $dia(-2), 'f[data_fim]' => $dia(1)]);

    $html = $navegador->site();
    preg_match_all('/Evento (\w+)/', $html, $nomes);
    confere('no site, por data e sem o que passou', $nomes[1] === ['Acontecendo', 'Antes', 'Depois']);
    confere('com a hora por extenso', str_contains($html, '20h30'));

    $lista = $navegador->abrir('edu', '?p=modulo&m=agenda')['texto'];
    preg_match_all('/>\s*Evento (\w+)/', $lista, $nomes);
    confere('no painel, o que passou fica no fim', $nomes[1] === ['Acontecendo', 'Antes', 'Depois', 'Ontem']);
    confere('e marcado', str_contains($lista, 'Já passou'));
    confere('a ordem é a das datas, sem botões', !str_contains($lista, 'name="subir"'));
}

function testarMapaNoSite(Navegador $navegador): void
{
    $publicar = static function (string $lugar, array $campos = []) use ($navegador): array {
        return $navegador->enviar('edu', 'publicar-item', $campos + ['m' => 'mapa', 'f[busca]' => $lugar]);
    };
    $outroSite = $publicar('https://exemplo.com/maps/place/X/@1.5,2.5,17z');
    confere('link de outro site é recusado', str_contains($outroSite['texto'], 'não é de um lugar no Google Maps'));
    confere('e volta no campo, para corrigir', str_contains($outroSite['texto'], 'value="https://exemplo.com/maps/'));

    $publicar('Praça & Centro');
    $html = $navegador->site();
    $mapa = '<iframe src="https://www.google.com/maps?q=Pra%C3%A7a+%26+Centro&amp;output=embed"';
    confere('o mapa aparece direto na página', str_contains($html, $mapa));
    confere('com link para abrir', str_contains($html, 'query=Pra%C3%A7a%20%26%20Centro"'));

    $edicao = ['id' => '1', 'versao' => $navegador->versao('edu', 'mapa', 1)];
    $publicar('Veja: https://www.google.com/maps/place/Praça+Sol/@1.5,2.5,17z/data=!1s0x1:0xff!3d1.6!4d2.6', $edicao);
    $html = $navegador->site();
    confere('com um link, mostra o lugar exato', str_contains($html, 'maps?cid=255&amp;output=embed'));
    confere('e o nome que está no link', str_contains($html, '<p>Praça Sol</p>'));
}

function testarPopup(Navegador $navegador): void
{
    $popup = ['m' => 'popup', 'f[ativo]' => '1', 'f[dias]' => '999'];
    $vazio = $navegador->enviar('edu', 'publicar-item', $popup);
    confere('pop-up vazio é recusado', str_contains($vazio['texto'], 'Preencha pelo menos um'));

    foreach (['Recado um', 'Recado dois'] as $titulo) {
        $navegador->enviar('edu', 'publicar-item', ['f[titulo][pt-br]' => $titulo] + $popup);
    }
    $html = $navegador->site();
    confere('mostra o primeiro pop-up', str_contains($html, 'Recado um'));
    confere('e só ele', !str_contains($html, 'Recado dois'));

    $tela = $navegador->abrir('edu', '?p=item&m=popup&id=1')['texto'];
    confere('opção inválida vira a padrão', (bool) preg_match('/value="7" selected/', $tela));
    $html = $navegador->site('?previa=' . $navegador->codigoDaPrevia('edu'));
    confere('na prévia de outro módulo, o pop-up não cobre a página', !str_contains($html, 'Recado'));
    confere('mas o lugar dele fica marcado', str_contains($html, 'data-cms="popup"'));
}
