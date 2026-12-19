<?php

declare(strict_types=1);

use Cms\Atualizacao;
use Cms\Banco;
use Cms\Config;

/** O painel usado por duas pessoas: "admin", que é administrador, e "edu", que é editor. */
function testarPainel(string $site): void
{
    echo 'Painel no navegador', PHP_EOL;
    $navegador = new Navegador($site);
    $senha = bin2hex(random_bytes(8));
    try {
        testarPrimeiroAcesso($navegador, $site, $senha);
        testarPapeis($navegador, $senha);
        $imagem = testarEnvioDeImagem($navegador);
        testarPaginas($navegador);
        testarBanner($navegador, $imagem);
        testarContato($navegador);
        testarGaleria($navegador, $imagem);
        testarAgenda($navegador);
        testarMapaNoSite($navegador);
        testarPopup($navegador);
        testarImagemEmUso($navegador, $imagem);
        testarModulos($navegador, $imagem);
        testarOpcoesDoModulo($navegador, $site, $imagem);
        testarGrupo($navegador, $site);
        testarPendencias($navegador, $imagem);
        testarCopias($navegador, $site);
        testarAtualizacaoNoPainel($navegador, $site);
        testarManutencao($navegador, $site);
        testarEmail($navegador, $site);
        testarIntegracoes($navegador);
        testarTelas($navegador);
        testarSaida($navegador, $site, $senha);

        $erros = is_file($navegador->errosDoPhp()) ? trim(file_get_contents($navegador->errosDoPhp())) : '';
        confere('nenhum erro do PHP no caminho', $erros === '');
        echo $erros;
    } finally {
        $navegador->fechar();
    }
}

function testarPrimeiroAcesso(Navegador $navegador, string $site, string $senha): void
{
    $tela = $navegador->abrir('admin', '?p=usuarios')['texto'];
    confere('sem usuários, abre o primeiro acesso', str_contains($tela, 'Primeiro acesso'));
    foreach (['dados', 'uploads'] as $pasta) {
        $modelo = dirname(__DIR__) . "/$pasta/.htaccess";
        confere("cria a pasta $pasta já protegida", sha1_file("$site/$pasta/.htaccess") === sha1_file($modelo));
    }
    confere('cookie protegido', (bool) preg_match('/^Set-Cookie: cms=.*HttpOnly.*SameSite=Strict/mi', $tela));
    confere('só aceita scripts do painel', str_contains($tela, "default-src 'none'"));
    confere('fora dos buscadores', str_contains($tela, 'noindex'));

    $cadastro = [
        'codigo' => 'errado',
        'nome' => 'Ana <b>',
        'email' => 'ana@exemplo.com',
        'senha' => $senha,
        'repetir' => $senha,
    ];
    $recusa = $navegador->enviar('admin', 'primeiro-acesso', $cadastro);
    confere('código errado não cria o administrador', $recusa['codigo'] === 422);
    confere('e o aviso diz o motivo', str_contains($recusa['texto'], 'não confere'));
    confere('e o texto digitado volta escapado', str_contains($recusa['texto'], 'Ana &lt;b&gt;'));

    $cadastro['codigo'] = file_get_contents("$site/dados/primeiro-acesso.txt");
    $entrada = $navegador->enviar('admin', 'primeiro-acesso', $cadastro);
    confere('com o código, cria e entra', $entrada['destino'] === '?p=inicio');
    confere('o código é apagado', !is_file("$site/dados/primeiro-acesso.txt"));
    $outro = $navegador->abrir('outro', '?p=primeiro-acesso');
    confere('e ninguém repete o primeiro acesso', !str_contains($outro['texto'], 'Código'));
}

function testarPapeis(Navegador $navegador, string $senha): void
{
    $senhas = ['senha' => $senha, 'repetir' => $senha];

    $navegador->abrir('admin', '?p=usuario');
    $semToken = $navegador->enviar('admin', 'salvar-usuario', ['token' => '', 'nome' => 'X']);
    confere('sem token, recusa', $semToken['destino'] === '?p=usuario');
    $edu = ['nome' => 'Edu', 'email' => 'edu@exemplo.com', 'papel' => 'editor'];
    $navegador->enviar('admin', 'salvar-usuario', $edu + $senhas);

    $navegador->abrir('edu', '?p=login');
    $errada = $navegador->enviar('edu', 'entrar', ['email' => 'edu@exemplo.com', 'senha' => 'errada']);
    confere('senha errada não entra', $errada['codigo'] === 422);
    $certa = $navegador->enviar('edu', 'entrar', ['email' => 'edu@exemplo.com', 'senha' => $senha]);
    confere('editor entra', $certa['destino'] === '?p=inicio');

    confere('editor não abre os usuários', $navegador->abrir('edu', '?p=usuarios')['destino'] === '?p=inicio');
    $doEditor = $navegador->abrir('edu', '?p=inicio')['texto'];
    confere('editor só tem o conteúdo no menu', substr_count($doEditor, 'class="grupo-nome"') === 1);
    $doAdmin = $navegador->abrir('admin', '?p=inicio')['texto'];
    confere('administrador tem também o site e a administração', substr_count($doAdmin, 'class="grupo-nome"') === 3);
    $navegador->abrir('edu', '?p=conta');
    $invasor = ['nome' => 'Invasor', 'email' => 'x@exemplo.com', 'papel' => 'administrador'];
    $navegador->enviar('edu', 'salvar-usuario', $invasor + $senhas);
    $usuarios = $navegador->abrir('admin', '?p=usuarios')['texto'];
    confere('nem cria um pelo formulário', !str_contains($usuarios, 'Invasor'));
}

function testarEnvioDeImagem(Navegador $navegador): string
{
    $navegador->abrir('edu', '?p=imagens');
    $navegador->enviar('edu', 'enviar-imagem', ['imagem' => $navegador->arquivo('logo.png')]);
    $tela = $navegador->abrir('edu', '?p=imagens')['texto'];
    confere('editor envia imagem', str_contains($tela, '-480.webp'));
    confere('apagar imagem pede confirmação', str_contains($tela, 'Não dá para desfazer'));
    confere('CSS com a versão no endereço', str_contains($tela, 'painel.css?v=' . Cms\Config::VERSAO));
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

function testarImagemEmUso(Navegador $navegador, string $imagemDoBanner): void
{
    $album = $navegador->abrir('edu', '?p=item&m=galeria&id=1')['texto'];
    $fotoDoAlbum = Navegador::achar('/name="f\[fotos\]\[1\]\[id\]" value="(\d+)"/', $album);
    foreach (['foto de álbum' => $fotoDoAlbum, 'imagem de banner' => $imagemDoBanner] as $qual => $id) {
        $resposta = $navegador->enviar('edu', 'apagar-imagem', ['id' => $id]);
        confere("$qual não é apagada", str_contains($resposta['texto'], 'está em uso'));
    }
}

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

/** Os códigos e os trechos: o formato é conferido, e a tela mostra o que foi salvo. */
function testarIntegracoes(Navegador $navegador): void
{
    $editor = $navegador->abrir('edu', '?p=integracoes');
    confere('o editor não abre as integrações', $editor['destino'] === '?p=inicio');
    $navegador->abrir('admin', '?p=integracoes');
    $errado = $navegador->enviar('admin', 'salvar-integracoes', ['pixel' => '12ab']);
    confere('recusa um pixel fora do formato', $errado['codigo'] === 422);
    $navegador->enviar('admin', 'salvar-integracoes', [
        'google' => ' gtm-ab12cd ',
        'pixel' => '1234567890',
        'verificacao' => '<meta name="google-site-verification" content="abc_DEF-123456" />',
        'trecho_fim' => '<script src="https://exemplo.com/chat.js"></script>',
    ]);
    $tela = $navegador->abrir('admin', '?p=integracoes')['texto'];
    confere('grava o Google limpo', str_contains($tela, 'value="GTM-AB12CD"'));
    confere('tira o código da etiqueta do Search Console', str_contains($tela, 'value="abc_DEF-123456"'));
    confere('guarda o trecho de código', str_contains($tela, '&lt;script src=&quot;https://exemplo.com/chat.js'));
    $navegador->enviar('admin', 'salvar-integracoes', []);
    confere('vazio desliga', !str_contains($navegador->abrir('admin', '?p=integracoes')['texto'], 'GTM-AB12CD'));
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

/** As cópias precisam servir para voltar: o teste abre cada uma e confere o que tem dentro. */
function testarCopias(Navegador $navegador, string $site): void
{
    Banco::conectar();
    $banners = Banco::buscar('mod_banner');
    $extensao = Banco::mysql() ? 'sql' : 'sqlite';
    Banco::desconectar();
    $doDia = date('Y-m-d') . ".$extensao";
    confere('copia o banco uma vez por dia', is_file("$site/dados/copias/$doDia"));

    unlink("$site/dados/copias/$doDia");
    for ($dia = 10; $dia <= 18; $dia++) {
        touch("$site/dados/copias/2020-01-$dia.$extensao");
    }
    $tela = $navegador->abrir('admin', '?p=copias')['texto'];
    preg_match_all('/name="arquivo" value="([^"]+)"/', $tela, $nomes);
    confere('guarda só as 7 últimas', count($nomes[1]) === 7 && $nomes[1][0] === $doDia);

    $doBanco = corpo($navegador->enviar('admin', 'baixar-copia', ['arquivo' => $doDia]));
    confere('a cópia do dia volta com o mesmo conteúdo', bannersDaCopia($doBanco, $site) === $banners);
    $fora = $navegador->enviar('admin', 'baixar-copia', ['arquivo' => '../chave-previa.txt']);
    confere('só baixa o que está na lista', str_contains($fora['texto'], 'não existe mais'));

    file_put_contents("$site/copia.zip", corpo($navegador->enviar('admin', 'baixar-copia')));
    $zip = new ZipArchive();
    confere('a cópia completa é um .zip', $zip->open("$site/copia.zip") === true);
    $banco = (string) $zip->getFromName($extensao === 'sql' ? 'banco.sql' : 'dados/cms.sqlite');
    confere('com o banco', bannersDaCopia($banco, $site) === $banners);
    $nomes = array_map(static fn (int $i): string => $zip->getNameIndex($i), range(0, $zip->count() - 1));
    $fotos = preg_grep('#^uploads/#', $nomes);
    $iguais = array_filter($fotos, static fn (string $foto): bool =>
        $zip->getFromName($foto) === file_get_contents("$site/$foto"));
    confere('com todas as fotos', $fotos && $iguais === $fotos && count($fotos) === count(glob("$site/uploads/*/*/*")));
    confere('e como voltar a ela', str_contains((string) $zip->getFromName('LEIA-ME.txt'), 'uploads/'));
    $zip->close();
    confere('o .zip não fica no servidor', !glob("$site/dados/copias/*.{zip,tmp,parcial}", GLOB_BRACE));

    confere('editor não abre as cópias', $navegador->abrir('edu', '?p=copias')['destino'] === '?p=inicio');
    confere('nem baixa', $navegador->enviar('edu', 'baixar-copia')['destino'] === '?p=inicio');
}

/** Uma versão nova enviada por FTP chega ao banco na próxima vez que alguém abre o painel. */
function testarAtualizacaoNoPainel(Navegador $navegador, string $site): void
{
    Banco::conectar();
    $naInstalacao = Atualizacao::versaoGuardada() === Config::VERSAO;
    $semAnotar = Banco::contar('cms_registro', ['acao' => 'atualizou']) === 0;
    confere('a instalação guarda a versão, sem anotar atualização', $naInstalacao && $semAnotar);
    Banco::atualizar('cms_ajustes', ['valor' => '0.17.1'], ['nome' => 'versao_do_painel']);
    $extensao = Banco::mysql() ? 'sql' : 'sqlite';
    Banco::desconectar();

    $registro = $navegador->abrir('admin', '?p=registro&quem=sistema')['texto'];
    $frase = '<td>Painel atualizado de 0.17.1 para ' . Config::VERSAO . '</td>';
    confere('o registro mostra a atualização, feita pelo sistema', str_contains($registro, $frase));

    touch("$site/dados/copias/antes-da-0.17.1-2020-01-01-120000.$extensao");
    $tela = $navegador->abrir('admin', '?p=copias')['texto'];
    confere('a tela Cópias diz qual é a de antes de atualizar', str_contains($tela, 'Antes de atualizar para 0.17.1'));
}

/** @param array{texto: string} $resposta */
function corpo(array $resposta): string
{
    return explode("\r\n\r\n", $resposta['texto'], 2)[1];
}

/**
 * Volta a cópia para um banco vazio e lê os banners de lá.
 *
 * @return list<array<string, mixed>>
 */
function bannersDaCopia(string $copia, string $site): array
{
    $consulta = 'SELECT * FROM mod_banner ORDER BY id';
    if (str_starts_with($copia, 'SQLite format')) {
        file_put_contents("$site/volta.sqlite", $copia);

        return (new PDO("sqlite:$site/volta.sqlite"))->query($consulta)->fetchAll(PDO::FETCH_ASSOC);
    }
    $banco = 'cms_teste_volta_' . bin2hex(random_bytes(4));
    $mysql = conectarMysqlDeTeste();
    $mysql->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    try {
        $mysql->exec("CREATE DATABASE $banco");
        $mysql->exec("USE $banco");
        foreach (explode(";\n", rtrim($copia, ";\n")) as $comando) {
            $mysql->exec($comando);
        }

        $linhas = $mysql->prepare($consulta); // preparada, devolve os números como números
        $linhas->execute();

        return $linhas->fetchAll(PDO::FETCH_ASSOC);
    } finally {
        $mysql->exec("DROP DATABASE IF EXISTS $banco");
    }
}

function testarManutencao(Navegador $navegador, string $site): void
{
    $semPagina = $navegador->abrir('admin', '?p=inicio')['texto'];
    confere('sem a pasta manutencao, a opção não aparece no menu', !str_contains($semPagina, '?p=no-ar'));
    $navegador->abrir('admin', '?p=no-ar');
    confere('nem liga', $navegador->enviar('admin', 'por-em-manutencao')['codigo'] === 422);

    mkdir("$site/manutencao");
    file_put_contents("$site/manutencao/index.php", 'PAGINA DE MANUTENCAO');
    $doEditor = $navegador->enviar('edu', 'por-em-manutencao')['destino'];
    confere('editor não liga a manutenção', $doEditor === '?p=inicio');
    confere('e o site continua no ar', !str_contains($navegador->site(), 'PAGINA DE MANUTENCAO'));

    $navegador->abrir('admin', '?p=no-ar');
    confere('administrador liga', $navegador->enviar('admin', 'por-em-manutencao')['destino'] === '?p=no-ar');
    confere('visitante vê a página de manutenção', $navegador->site() === 'PAGINA DE MANUTENCAO');
    confere('quem ligou vê o site', str_contains($navegador->siteComo('admin'), 'Promoção'));
    $estranho = $navegador->siteComo('estranho');
    confere('a hospedagem não guarda a página', (bool) preg_match('/^Cache-Control: no-store/mi', $estranho));
    $navegador->abrir('edu', '?p=inicio');
    confere('quem já tinha entrado no painel também vê', str_contains($navegador->siteComo('edu'), 'Promoção'));
    $lembrete = $navegador->abrir('edu', '?p=inicio')['texto'];
    confere('e o painel lembra da manutenção', str_contains($lembrete, 'Site em manutenção'));

    $navegador->abrir('admin', '?p=no-ar');
    $navegador->enviar('admin', 'criar-link-equipe');
    $tela = $navegador->abrir('admin', '?p=no-ar')['texto'];
    $codigo = preg_match('/\?equipe=([a-f0-9]{32})/', $tela, $achado) ? $achado[1] : '';
    confere('o administrador cria o link da equipe', $codigo !== '');
    $navegador->abrir('intruso', '?equipe=' . str_repeat('a', 32));
    confere('um código inventado não abre o site', !str_contains($navegador->siteComo('intruso'), 'Promoção'));
    $doAdministrador = array_filter(
        glob("$site/dados/manutencao/*.txt") ?: [],
        static fn (string $arquivo): bool => !in_array(basename($arquivo, '.txt'), ['ligada', $codigo], true),
    );
    $navegador->abrir('intruso', '?equipe=' . basename((string) reset($doAdministrador), '.txt'));
    confere('nem o código do cookie de quem entrou', !str_contains($navegador->siteComo('intruso'), 'Promoção'));
    $entrada = $navegador->abrir('equipe', "?equipe=$codigo");
    confere('o link leva ao site', $entrada['codigo'] === 302 && $entrada['destino'] !== '');
    confere('quem abriu o link vê o site sem entrar', str_contains($navegador->siteComo('equipe'), 'Promoção'));
    confere('o link não dá acesso ao painel', $navegador->abrir('equipe', '?p=inicio')['destino'] !== '');
    confere('o administrador continua vendo', str_contains($navegador->siteComo('admin'), 'Promoção'));
    $navegador->abrir('admin', '?p=no-ar');
    $navegador->enviar('admin', 'apagar-link-equipe');
    $depois = $navegador->siteComo('equipe');
    confere('desativado, quem tinha aberto volta à manutenção', !str_contains($depois, 'Promoção'));
    confere('e o administrador continua vendo', str_contains($navegador->siteComo('admin'), 'Promoção'));

    $navegador->abrir('admin', '?p=no-ar');
    $navegador->enviar('admin', 'por-no-ar');
    confere('de volta no ar para todo mundo', str_contains($navegador->site(), 'Promoção'));
    confere('e o código de quem via é apagado', !glob("$site/dados/manutencao/*"));
}

function testarEmail(Navegador $navegador, string $site): void
{
    $senha = 'com espaço # "aspas" \\barra $cifrao \'simples\'';
    $email = [
        'SMTP_HOST' => 'smtp.exemplo.com',
        'SMTP_SECURE' => 'ssl',
        'SMTP_PORT' => '465',
        'SMTP_USER' => 'site@exemplo.com',
        'SMTP_PASS' => $senha,
        'MAIL_FROM' => 'site@exemplo.com',
        'MAIL_FROM_NAME' => 'Ação & Cia',
        'MAIL_TO' => 'ana@exemplo.com, edu@exemplo.com',
        'CMS_URL' => 'https://exemplo.com/',
    ];
    $salvar = static fn (array $campos): array => $navegador->enviar('admin', 'salvar-email', $campos + $email);
    $guardado = static fn (): array => Dotenv\Dotenv::createArrayBacked("$site/mail")->load();
    $antes = $guardado();

    confere('editor não abre o e-mail', $navegador->abrir('edu', '?p=email')['destino'] === '?p=inicio');
    $navegador->abrir('admin', '?p=email');
    confere('sem senha, não salva', $salvar(['SMTP_PASS' => ''])['codigo'] === 422);
    confere('remetente errado é recusado', $salvar(['MAIL_FROM' => 'x'])['codigo'] === 422);
    confere('quebra de linha é recusada', $salvar(['MAIL_FROM_NAME' => "A\nCMS_DB=mysql"])['codigo'] === 422);
    confere('endereço com javascript é recusado', $salvar(['CMS_URL' => 'javascript:alert(1)'])['codigo'] === 422);
    confere('e nada mudou no .env', $guardado() === $antes);

    confere('salva', $salvar([])['destino'] === '?p=email');
    $depois = $guardado();
    confere('a senha volta igual, com qualquer sinal', $depois['SMTP_PASS'] === $senha);
    confere('com os outros campos', $depois['MAIL_FROM_NAME'] === 'Ação & Cia' && $depois['SMTP_PORT'] === '465');
    confere('o endereço fica sem barra no fim', $depois['CMS_URL'] === 'https://exemplo.com');
    $outros = array_diff_key($antes, $email);
    confere('e o que já estava no .env continua', array_intersect_key($depois, $outros) === $outros);

    $tela = $navegador->abrir('admin', '?p=email')['texto'];
    confere('a senha não aparece na tela', !str_contains($tela, 'cifrao') && str_contains($tela, 'uma senha guardada'));
    $navegador->enviar('admin', 'salvar-email', ['SMTP_PASS' => '', 'MAIL_FROM_NAME' => 'Outro'] + $email);
    confere('em branco, continua a senha guardada', $guardado()['SMTP_PASS'] === $senha);
    $outroServidor = $salvar(['SMTP_PASS' => '', 'SMTP_HOST' => 'smtp.invasor.com']);
    confere('trocar o servidor pede a senha de novo', $outroServidor['codigo'] === 422);

    $enviados = static fn (): int => count(glob("$site/dados/emails/*.txt") ?: []);
    $quantos = $enviados();
    $navegador->abrir('admin', '?p=email');
    $navegador->enviar('admin', 'testar-email');
    confere('envia o teste', $enviados() === $quantos + 1);
    $registro = $navegador->abrir('admin', '?p=registro')['texto'];
    $anotou = str_contains($registro, 'Alterou: E-mail');
    confere('o registro anota sem a senha', $anotou && !str_contains($registro, 'cifrao'));
}

function testarTelas(Navegador $navegador): void
{
    $telas = [
        'inicio', 'imagens', 'conta', 'usuarios', 'usuario', 'usuario&id=2', 'modulos', 'copias', 'registro',
        'email', 'no-ar',
        'modulo&m=banner', 'item&m=banner',
        'modulo&m=galeria', 'item&m=galeria&id=1',
        'modulo&m=agenda', 'item&m=agenda',
        'modulo&m=popup', 'item&m=popup',
        'item&m=contato&id=1', 'item&m=mapa&id=1',
    ];
    foreach ($telas as $tela) {
        $resposta = $navegador->abrir('admin', "?p=$tela");
        confere("abre a tela $tela", $resposta['codigo'] === 200 && str_contains($resposta['texto'], '</html>'));
    }
    confere('tela inexistente responde 404', $navegador->abrir('admin', '?p=nada')['codigo'] === 404);
}

function testarSaida(Navegador $navegador, string $site, string $senha): void
{
    $navegador->abrir('admin', '?p=usuario&id=2');
    $navegador->enviar('admin', 'salvar-usuario', ['id' => '2', 'nome' => 'Edu', 'papel' => 'editor']); // sem "ativo"
    $doEdu = $navegador->abrir('edu', '?p=inicio');
    confere('usuário desativado perde o acesso na hora', $doEdu['destino'] === '?p=login');

    $navegador->abrir('admin', '?p=conta');
    $navegador->copiarCookies('admin', 'copia');
    $nova = bin2hex(random_bytes(8));
    $navegador->enviar('admin', 'trocar-senha', ['atual' => $senha, 'senha' => $nova, 'repetir' => $nova]);
    confere('trocar a senha mantém quem trocou', $navegador->abrir('admin', '?p=inicio')['codigo'] === 200);
    confere('e derruba a sessão antiga', $navegador->abrir('copia', '?p=inicio')['destino'] === '?p=login');

    $navegador->enviar('admin', 'sair');
    confere('sair encerra', $navegador->abrir('admin', '?p=inicio')['destino'] === '?p=login');

    $emails = static fn (): array => glob("$site/dados/emails/*.txt") ?: [];
    $antes = count($emails());
    $navegador->abrir('admin', '?p=esqueci');
    $navegador->enviar('admin', 'esqueci', ['email' => 'ana@exemplo.com']);
    confere('esqueci a senha envia um e-mail', count($emails()) === $antes + 1);
    $mensagens = implode('', array_map('file_get_contents', $emails()));
    $link = Navegador::achar('/(\?p=redefinir&codigo=\w+)/', $mensagens);
    $tela = $navegador->abrir('admin', $link)['texto'];
    confere('e o link abre a troca de senha', str_contains($tela, 'Salvar a nova senha'));
}
