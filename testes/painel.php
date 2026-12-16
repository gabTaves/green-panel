<?php

declare(strict_types=1);

/** Usa o painel como um navegador, com o servidor embutido do PHP. */
function testarPainel(string $site): void
{
    echo 'Painel no navegador', PHP_EOL;
    $soquete = stream_socket_server('tcp://127.0.0.1:0');
    $endereco = stream_socket_get_name($soquete, false);
    fclose($soquete);
    $servidor = proc_open([PHP_BINARY, '-d', 'error_log=' . "$site/erros.log", '-d', 'display_errors=0', '-S', $endereco, '-t', $site], [['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], ['file', "$site/servidor.log", 'a'], ['file', "$site/servidor.log", 'a']], $canos);
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', (int) explode(':', $endereco)[1]); $i++) {
        usleep(100000);
    }

    $pedir = static function (string $quem, string $caminho, ?array $dados = null) use ($endereco, $site): array {
        $c = curl_init("http://$endereco/cms/admin/index.php$caminho");
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => "$site/$quem.txt", CURLOPT_COOKIEFILE => "$site/$quem.txt", CURLOPT_TIMEOUT => 30]);
        if ($dados !== null) {
            curl_setopt($c, CURLOPT_POSTFIELDS, $dados);
        }
        $resposta = (string) curl_exec($c);
        $codigo = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);
        preg_match('/^Location: (.*?)\r?$/mi', $resposta, $destino);
        preg_match('/name="token" value="(\w+)"/', $resposta, $token);

        return ['codigo' => $codigo, 'texto' => $resposta, 'destino' => $destino[1] ?? '', 'token' => $token[1] ?? ''];
    };
    $senha = bin2hex(random_bytes(8));

    try {
        $r = $pedir('admin', '?p=usuarios');
        confere('sem usuários, abre o primeiro acesso', str_contains($r['texto'], 'Primeiro acesso'));
        confere('cria as pastas do conteúdo já protegidas', sha1_file("$site/dados/.htaccess") === sha1_file(dirname(__DIR__) . '/dados/.htaccess') && sha1_file("$site/uploads/.htaccess") === sha1_file(dirname(__DIR__) . '/uploads/.htaccess'));
        confere('cookie protegido', (bool) preg_match('/^Set-Cookie: cms=.*HttpOnly.*SameSite=Strict/mi', $r['texto']));
        confere('cabeçalhos de segurança', str_contains($r['texto'], "default-src 'none'") && str_contains($r['texto'], 'noindex'));
        $dados = ['acao' => 'primeiro-acesso', 'token' => $r['token'], 'codigo' => 'errado', 'nome' => 'Ana <b>', 'email' => 'ana@exemplo.com', 'senha' => $senha, 'repetir' => $senha];
        $r = $pedir('admin', '', $dados);
        confere('código errado não cria o administrador', $r['codigo'] === 422 && str_contains($r['texto'], 'não confere'));
        confere('e o texto digitado volta escapado', str_contains($r['texto'], 'Ana &lt;b&gt;'));
        $dados['codigo'] = file_get_contents("$site/dados/primeiro-acesso.txt");
        confere('com o código, cria e entra', $pedir('admin', '', $dados)['destino'] === '?p=inicio');
        confere('o código é apagado', !is_file("$site/dados/primeiro-acesso.txt"));
        confere('e ninguém repete o primeiro acesso', !str_contains($pedir('outro', '?p=primeiro-acesso')['texto'], 'Código'));

        $r = $pedir('admin', '?p=usuario');
        confere('sem token, recusa', $pedir('admin', '', ['acao' => 'salvar-usuario', 'nome' => 'X'])['destino'] === '?p=usuario');
        $pedir('admin', '', ['acao' => 'salvar-usuario', 'token' => $r['token'], 'nome' => 'Edu', 'email' => 'edu@exemplo.com', 'papel' => 'editor', 'senha' => $senha, 'repetir' => $senha]);
        $r = $pedir('edu', '?p=login');
        confere('senha errada não entra', $pedir('edu', '', ['acao' => 'entrar', 'token' => $r['token'], 'email' => 'edu@exemplo.com', 'senha' => 'errada'])['codigo'] === 422);
        confere('editor entra', $pedir('edu', '', ['acao' => 'entrar', 'token' => $r['token'], 'email' => 'edu@exemplo.com', 'senha' => $senha])['destino'] === '?p=inicio');
        confere('editor não abre os usuários', $pedir('edu', '?p=usuarios')['destino'] === '?p=inicio');
        $r = $pedir('edu', '?p=conta');
        $pedir('edu', '', ['acao' => 'salvar-usuario', 'token' => $r['token'], 'nome' => 'Invasor', 'email' => 'x@exemplo.com', 'papel' => 'administrador', 'senha' => $senha, 'repetir' => $senha]);
        confere('nem cria um pelo formulário', !str_contains($pedir('admin', '?p=usuarios')['texto'], 'Invasor'));

        $r = $pedir('edu', '?p=imagens');
        confere('editor envia imagem', $pedir('edu', '', ['acao' => 'enviar-imagem', 'token' => $r['token'], 'imagem' => new CURLFile("$site/logo.png")])['destino'] === '?p=imagens' && str_contains($pedir('edu', '?p=imagens')['texto'], '-480.webp'));
        confere('arquivo falso é recusado com aviso', str_contains($pedir('edu', '', ['acao' => 'enviar-imagem', 'token' => $r['token'], 'imagem' => new CURLFile("$site/falsa.jpg")])['texto'], 'Envie uma imagem JPG'));
        $pagina = static fn (string $extra = ''): string => (string) file_get_contents("http://$endereco/index.php$extra");
        $banner = ['m' => 'banner', 'token' => $r['token'], 'f[titulo][pt-br]' => 'Verão <b>', 'f[ativo]' => '1'];
        $r = $pedir('edu', '', ['acao' => 'enviar-imagem', 'json' => '1', 'token' => $r['token'], 'imagem' => new CURLFile("$site/logo.png")]);
        $banner['f[imagem]'] = preg_match('/"id":(\d+)/', $r['texto'], $m) ? $m[1] : '';
        confere('campo obrigatório', str_contains($pedir('edu', '', ['acao' => 'salvar-item', 'f[imagem]' => ''] + $banner)['texto'], 'Preencha o campo'));
        confere('link com javascript é recusado', $pedir('edu', '', ['acao' => 'salvar-item', 'f[link]' => 'JavaScript:alert(1)'] + $banner)['codigo'] === 422);
        confere('salva um banner em rascunho', $pedir('edu', '', ['acao' => 'salvar-item'] + $banner)['destino'] === '?p=item&m=banner&id=1');
        $tela = $pedir('edu', '?p=item&m=banner&id=1')['texto'];
        preg_match('/name="versao" value="(\d+)"/', $tela, $versao);
        preg_match('/previa=([\w-]+)"/', $tela, $previa);
        confere('o site não mostra o rascunho', !str_contains($pagina(), 'Verão') && !str_contains($pagina('?previa=9999999999-x'), 'Verão'));
        confere('a prévia mostra, com o texto escapado', str_contains($pagina('?previa=' . ($previa[1] ?? '')), 'Verão &lt;b&gt;'));
        confere('publica', $pedir('edu', '', ['acao' => 'publicar-item', 'id' => '1', 'versao' => $versao[1] ?? ''] + $banner)['destino'] === '?p=modulo&m=banner' && str_contains($pagina(), 'Verão &lt;b&gt;'));
        confere('com a versão antiga, avisa em vez de gravar', str_contains($pedir('edu', '', ['acao' => 'salvar-item', 'id' => '1', 'versao' => $versao[1] ?? '', 'f[titulo][pt-br]' => 'Outro'] + $banner)['texto'], 'Outra pessoa alterou'));
        $so = ['acao' => 'publicar-item', 'f[titulo][pt-br]' => '', 'f[link]' => 'contato', 'f[alt][pt-br]' => 'Promoção'] + $banner;
        confere('publica banner só de imagem, com a foto como link', $pedir('edu', '', $so)['destino'] === '?p=modulo&m=banner'
            && (bool) preg_match('#so-imagem">\s*<a href="contato">\s*<img [^>]*alt="Promoção"[^>]*></a>\s*</div>#', $pagina()));
        confere('e a lista usa a descrição da foto como nome', str_contains($pedir('edu', '?p=modulo&m=banner')['texto'], 'nome">Promoção<'));
        $pedir('edu', '', ['id' => '2', 'versao' => preg_match('/name="versao" value="(\d+)"/', $pedir('edu', '?p=item&m=banner&id=2')['texto'], $m) ? $m[1] : '', 'f[imagem_celular]' => $banner['f[imagem]']] + $so);
        confere('foto para celular', (bool) preg_match('#<picture><source media="\(max-width: 767px\)" srcset="[^"]+-480\.webp 480w[^>]+>\s*<img [^>]+></picture></a>#', $pagina()));
        // Contato: um item só, que abre direto
        $versaoDe = static fn (string $onde): string => preg_match('/name="versao" value="(\d+)"/', $pedir('edu', $onde)['texto'], $m) ? $m[1] : '';
        confere('contato abre direto no formulário', $pedir('edu', '?p=modulo&m=contato')['destino'] === '?p=item&m=contato');
        $contato = ['acao' => 'publicar-item', 'm' => 'contato', 'token' => $banner['token'], 'f[whatsapp]' => '(11) 91234-5678', 'f[mensagem][pt-br]' => 'Olá & bom dia', 'f[telefone]' => '+351 21 123 4567', 'f[instagram]' => '@exemplo.oficial', 'f[youtube]' => 'youtube.com/@exemplo', 'f[email]' => 'contato@exemplo.com'];
        foreach (['telefone' => 'ligue já', 'email' => 'sem arroba', 'instagram' => 'javascript:alert(1)'] as $campo => $ruim) {
            confere("recusa $campo inválido", $pedir('edu', '', ["f[$campo]" => $ruim] + $contato)['codigo'] === 422);
        }
        $pedir('edu', '', $contato);
        $html = $pagina();
        confere('WhatsApp com o país e a mensagem', str_contains($html, 'https://wa.me/5511912345678?text=Ol%C3%A1%20%26%20bom%20dia"'));
        confere('telefone de outro país', str_contains($html, 'href="tel:+351211234567"'));
        confere('redes pelo nome ou pelo endereço', str_contains($html, 'href="https://www.instagram.com/exemplo.oficial"') && str_contains($html, 'href="https://youtube.com/@exemplo"'));
        confere('não cria um segundo contato', str_contains($pedir('edu', '', $contato)['texto'], 'Outra pessoa alterou') && $pedir('edu', '?p=item&m=contato')['destino'] === '?p=item&m=contato&id=1');

        // Galeria: várias fotos, com legenda e ordem
        $envio = $pedir('edu', '', ['acao' => 'enviar-imagem', 'json' => '1', 'token' => $banner['token'], 'imagem' => new CURLFile("$site/logo.png")]);
        $outra = preg_match('/"id":(\d+)/', $envio['texto'], $m) ? $m[1] : '';
        $album = ['acao' => 'publicar-item', 'm' => 'galeria', 'token' => $banner['token'], 'f[titulo][pt-br]' => 'Praia', 'f[ativo]' => '1'];
        confere('álbum sem foto é recusado', str_contains($pedir('edu', '', $album)['texto'], 'Preencha o campo'));
        $duas = ['f[fotos][0][id]' => $outra, 'f[fotos][0][legenda][pt-br]' => 'Segunda <b>', 'f[fotos][1][id]' => $banner['f[imagem]'], 'f[fotos][2][id]' => '99999', 'f[fotos][3][id]' => $banner['f[imagem]']];
        confere('publica o álbum', $pedir('edu', '', $duas + $album)['destino'] === '?p=modulo&m=galeria');
        $html = strstr($pagina(), 'cms-galeria') ?: '';
        confere('na ordem, sem repetida nem inexistente', substr_count($html, '<img') === 2 && strpos($html, 'Segunda &lt;b&gt;') < strpos($html, 'Ampliar a foto 2'));
        $pedir('edu', '', ['id' => '1', 'versao' => $versaoDe('?p=item&m=galeria&id=1'), 'f[fotos][0][tirar]' => '1', 'arquivo_fotos[0]' => new CURLFile("$site/logo.png")] + $duas + $album);
        confere('sem JavaScript, tira uma e envia outra', substr_count($pagina(), 'Ampliar a foto') === 2 && !str_contains($pagina(), 'Segunda'));
        confere('a capa aparece na lista', (bool) preg_match('/class="foto"><img src="[^"]+"/', $pedir('edu', '?p=modulo&m=galeria')['texto']));
        // Agenda: em ordem de data, e o que passou sai sozinho
        $evento = ['acao' => 'publicar-item', 'm' => 'agenda', 'token' => $banner['token'], 'f[ativo]' => '1'];
        $dia = static fn (int $dias): string => date('Y-m-d', strtotime("$dias days"));
        confere('evento sem data é recusado', str_contains($pedir('edu', '', ['f[titulo][pt-br]' => 'X'] + $evento)['texto'], 'Preencha o campo'));
        confere('fim antes do começo é recusado', str_contains($pedir('edu', '', ['f[titulo][pt-br]' => 'X', 'f[data]' => $dia(5), 'f[data_fim]' => $dia(4)] + $evento)['texto'], 'A data final'));
        foreach (['Depois' => [20, null], 'Ontem' => [-1, null], 'Antes' => [3, null], 'Acontecendo' => [-2, 1]] as $nome => [$de, $ate]) {
            $pedir('edu', '', ['f[titulo][pt-br]' => "Evento $nome", 'f[data]' => $dia($de), 'f[data_fim]' => $ate === null ? '' : $dia($ate), 'f[hora]' => '20:30'] + $evento);
        }
        preg_match_all('/Evento (\w+)/', $pagina(), $nomes);
        confere('no site, por data e sem o que passou', $nomes[1] === ['Acontecendo', 'Antes', 'Depois'] && str_contains($pagina(), '20h30'));
        preg_match_all('/Evento (\w+)/', $lista = $pedir('edu', '?p=modulo&m=agenda')['texto'], $nomes);
        confere('no painel, o que passou fica no fim', $nomes[1] === ['Acontecendo', 'Antes', 'Depois', 'Ontem'] && str_contains($lista, 'Já passou') && !str_contains($lista, 'name="subir"'));

        // Mapa e pop-up
        $pedir('edu', '', ['acao' => 'publicar-item', 'm' => 'mapa', 'token' => $banner['token'], 'f[busca]' => 'Praça & Centro']);
        confere('mapa', str_contains($pagina(), 'query=Pra%C3%A7a%20%26%20Centro"'));
        $popup = ['acao' => 'publicar-item', 'm' => 'popup', 'token' => $banner['token'], 'f[ativo]' => '1', 'f[dias]' => '999'];
        confere('pop-up vazio é recusado', str_contains($pedir('edu', '', $popup)['texto'], 'Preencha pelo menos um'));
        $pedir('edu', '', ['f[titulo][pt-br]' => 'Recado um'] + $popup);
        $pedir('edu', '', ['f[titulo][pt-br]' => 'Recado dois'] + $popup);
        confere('pop-up: só o primeiro', str_contains($pagina(), 'Recado um') && !str_contains($pagina(), 'Recado dois'));
        confere('opção inválida vira a padrão', (bool) preg_match('/value="7" selected/', $pedir('edu', '?p=item&m=popup&id=1')['texto']));
        preg_match('/previa=([\w-]+)"/', $pedir('edu', '?p=item&m=banner&id=1')['texto'], $previa);
        confere('na prévia de outro módulo, o pop-up não cobre a página', !str_contains($html = $pagina('?previa=' . ($previa[1] ?? '')), 'Recado') && str_contains($html, 'data-cms="popup"'));

        $r = $pedir('edu', '?p=imagens');
        confere('foto de álbum não é apagada', str_contains($pedir('edu', '', ['acao' => 'apagar-imagem', 'token' => $r['token'], 'id' => preg_match('/name="f\[fotos\]\[1\]\[id\]" value="(\d+)"/', $pedir('edu', '?p=item&m=galeria&id=1')['texto'], $m) ? $m[1] : ''])['texto'], 'está em uso'));
        confere('imagem em uso não é apagada', str_contains($pedir('edu', '', ['acao' => 'apagar-imagem', 'token' => $r['token'], 'id' => $banner['f[imagem]']])['texto'], 'está em uso'));
        foreach (['modulo&m=banner', 'item&m=banner', 'modulo&m=galeria', 'item&m=galeria&id=1', 'item&m=contato&id=1', 'modulo&m=agenda', 'item&m=agenda', 'item&m=mapa&id=1', 'modulo&m=popup', 'item&m=popup', 'inicio', 'usuarios', 'usuario', 'usuario&id=2', 'registro', 'conta', 'imagens'] as $tela) {
            $r = $pedir('admin', "?p=$tela");
            confere("abre a tela $tela", $r['codigo'] === 200 && str_contains($r['texto'], '</html>'));
        }
        confere('tela inexistente responde 404', $pedir('admin', '?p=nada')['codigo'] === 404);

        // Desativar derruba quem está dentro
        $r = $pedir('admin', '?p=usuario&id=2');
        $pedir('admin', '', ['acao' => 'salvar-usuario', 'token' => $r['token'], 'id' => '2', 'nome' => 'Edu', 'papel' => 'editor']);
        confere('usuário desativado perde o acesso na hora', $pedir('edu', '?p=inicio')['destino'] === '?p=login');

        $r = $pedir('admin', '?p=conta');
        $antigo = file_get_contents("$site/admin.txt");
        $nova = bin2hex(random_bytes(8));
        $pedir('admin', '', ['acao' => 'trocar-senha', 'token' => $r['token'], 'atual' => $senha, 'senha' => $nova, 'repetir' => $nova]);
        confere('trocar a senha mantém quem trocou', $pedir('admin', '?p=inicio')['codigo'] === 200);
        file_put_contents("$site/copia.txt", $antigo);
        confere('e derruba a sessão antiga', $pedir('copia', '?p=inicio')['destino'] === '?p=login');

        $r = $pedir('admin', '?p=inicio');
        $pedir('admin', '', ['acao' => 'sair', 'token' => $r['token']]);
        confere('sair encerra', $pedir('admin', '?p=inicio')['destino'] === '?p=login');
        $r = $pedir('admin', '?p=esqueci');
        $antes = count(glob("$site/dados/emails/*.txt") ?: []);
        $pedir('admin', '', ['acao' => 'esqueci', 'token' => $r['token'], 'email' => 'ana@exemplo.com']);
        $emails = glob("$site/dados/emails/*.txt") ?: [];
        preg_match('/(\?p=redefinir&codigo=\w+)/', implode('', array_map('file_get_contents', $emails)), $link);
        confere('o link do e-mail abre a troca de senha', count($emails) === $antes + 1 && str_contains($pedir('admin', $link[1] ?? '')['texto'], 'Salvar a nova senha'));
        confere('nenhum erro do PHP no caminho', !is_file("$site/erros.log") || trim(file_get_contents("$site/erros.log")) === '');
        if (is_file("$site/erros.log")) {
            echo file_get_contents("$site/erros.log");
        }
    } finally {
        proc_terminate($servidor);
        proc_close($servidor);
    }
}
