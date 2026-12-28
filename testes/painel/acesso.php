<?php

declare(strict_types=1);

/** Primeiro acesso, os papéis de administrador e editor e a saída. */

function testarPrimeiroAcesso(Navegador $navegador, string $site, string $senha): void
{
    $tela = $navegador->abrir('admin', '?p=usuarios')['texto'];
    confere('sem usuários, abre o primeiro acesso', str_contains($tela, 'Primeiro acesso'));
    foreach (['dados', 'uploads'] as $pasta) {
        $modelo = dirname(__DIR__, 2) . "/$pasta/.htaccess";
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
    confere('editor não abre a atualização', $navegador->abrir('edu', '?p=atualizar')['destino'] === '?p=inicio');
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
