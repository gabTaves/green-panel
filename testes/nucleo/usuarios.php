<?php

declare(strict_types=1);

use Cms\Aviso;
use Cms\Banco;
use Cms\Recuperacao;
use Cms\Registro;
use Cms\Usuarios;

/** Usuários, o registro dos acessos e a recuperação de senha. */

function testarUsuarios(): string
{
    echo 'Usuários', PHP_EOL;
    $_SERVER['REMOTE_ADDR'] = '203.0.113.1';
    $senha = bin2hex(random_bytes(8));
    $admin = Usuarios::criar('Admin', 'Admin@Exemplo.com', $senha, 'administrador');
    $entra = static fn (string $email): int => (int) Usuarios::entrar($email, $senha)['id'];
    confere('entra, sem diferenciar maiúsculas no e-mail', $entra('admin@exemplo.COM') === $admin);

    $criar = static fn (string $email, string $senha, string $papel): callable =>
        static fn () => Usuarios::criar('Outro', $email, $senha, $papel);
    recusa('e-mail repetido', $criar('admin@exemplo.com', $senha, 'editor'));
    recusa('senha curta', $criar('b@exemplo.com', 'curta', 'editor'));
    recusa('senha repetitiva', $criar('b@exemplo.com', 'aaaaaaaaaaaa', 'editor'));
    recusa('papel inventado', $criar('b@exemplo.com', $senha, 'dono'));
    recusa('tirar o último administrador', static fn () => Usuarios::alterar($admin, 'Admin', 'editor', true));
    $papel = Banco::um('cms_usuarios', ['id' => $admin])['papel'];
    confere('e a mudança recusada não fica gravada', $papel === 'administrador');
    $temSenha = static fn (array $linha): bool => str_contains($linha['antes'] . $linha['depois'], '$2y$');
    confere('o registro nunca guarda a senha', !array_filter(Banco::buscar('cms_registro'), $temSenha));

    for ($i = 1; $i <= 5; $i++) {
        $_SERVER['REMOTE_ADDR'] = "203.0.113.1$i";
        errarSenha('admin@exemplo.com');
    }
    $_SERVER['REMOTE_ADDR'] = '203.0.113.99';
    $comSenhaCerta = static fn () => $entra('admin@exemplo.com');
    confere('erros em outros lugares não travam a conta', $comSenhaCerta() === $admin);
    for ($i = 1; $i <= 5; $i++) {
        errarSenha('admin@exemplo.com');
    }
    recusa('5 erros no mesmo IP travam a conta nele, até com a senha certa', $comSenhaCerta);
    $_SERVER['REMOTE_ADDR'] = '203.0.113.98';
    confere('mas não em outro', $comSenhaCerta() === $admin);

    $_SERVER['REMOTE_ADDR'] = '203.0.113.97';
    for ($i = 1; $i <= 19; $i++) {
        errarSenha("ninguem$i@exemplo.com");
    }
    confere('entrar não zera a conta do IP', $comSenhaCerta() === $admin);
    recusa('20 tentativas travam o IP em todas as contas', $comSenhaCerta);

    Banco::executar('DELETE FROM cms_tentativas');
    for ($i = 1; $i <= 20; $i++) {
        $_SERVER['REMOTE_ADDR'] = "198.51.100.$i";
        errarSenha('admin@exemplo.com');
    }
    $inicio = microtime(true);
    confere('com 20 erros de vários lugares, a conta ainda entra', $comSenhaCerta() === $admin);
    confere('mas demora', microtime(true) - $inicio >= 2);
    $_SERVER['REMOTE_ADDR'] = '203.0.113.97';
    Banco::executar('UPDATE cms_tentativas SET ate = ?', ['2020-01-01 00:00:00']);
    confere('passado o tempo, libera', $entra('admin@exemplo.com') === $admin);
    testarRegistroDeAcessos();

    return $senha;
}

function testarRegistroDeAcessos(): void
{
    $doErro = Registro::frase(Banco::um('cms_registro', ['acao' => 'errou_senha']));
    confere('anota o erro de login com a conta e o IP', str_contains($doErro, 'Admin, do IP 203.0.113.11'));
    $semConta = Banco::um('cms_registro', ['acao' => 'errou_email']);
    confere('sem guardar o e-mail digitado', !str_contains($semConta['depois'], 'ninguem'));

    $total = Banco::contar('cms_registro');
    $velho = ['tabela' => 'cms_usuarios', 'item_id' => 1, 'usuario' => ''];
    Banco::inserir('cms_registro', ['acao' => 'entrou', 'criado_em' => Cms\agora(-181 * 86400)] + $velho);
    Banco::inserir('cms_registro', ['acao' => 'alterou', 'criado_em' => Cms\agora(-366 * 86400)] + $velho);
    $recente = Banco::inserir('cms_registro', ['acao' => 'alterou', 'criado_em' => Cms\agora(-181 * 86400)] + $velho);
    Registro::limpar();
    $ficou = Banco::um('cms_registro', ['id' => $recente]) !== null;
    confere('a limpeza tira só o que venceu', $ficou && Banco::contar('cms_registro') === $total + 1);
    Banco::apagar('cms_registro', ['id' => $recente]);
}

function errarSenha(string $email): void
{
    try {
        Usuarios::entrar($email, 'errada');
    } catch (Aviso) {
        // é o esperado
    }
}

function testarRecuperacao(string $site, string $senhaAntiga): void
{
    echo 'Recuperação de senha', PHP_EOL;
    $pedir = static fn (string $email) => Recuperacao::pedir($email, 'http://localhost/');
    $emails = static fn (): array => glob("$site/dados/emails/*.txt") ?: [];

    $pedir('ninguem@exemplo.com');
    confere('e-mail desconhecido não recebe nada', $emails() === []);
    $pedir('admin@exemplo.com');
    confere('quem tem cadastro recebe', count($emails()) === 1);
    preg_match('/codigo=(\w+)/', implode('', array_map('file_get_contents', $emails())), $achado);
    $codigo = $achado[1] ?? '';
    confere('o código do e-mail vale', Recuperacao::valida($codigo));
    confere('no banco fica só o hash', Banco::contar('cms_recuperacoes', ['codigo' => $codigo]) === 0);

    $nova = bin2hex(random_bytes(8));
    Recuperacao::redefinir($codigo, $nova);
    $entrou = Usuarios::entrar('admin@exemplo.com', $nova);
    confere('entra com a nova', $entrou['email'] === 'admin@exemplo.com');
    recusa('a antiga não serve mais', static fn () => Usuarios::entrar('admin@exemplo.com', $senhaAntiga));
    recusa('o código vale uma vez só', static fn () => Recuperacao::redefinir($codigo, $nova));

    $pedir('admin@exemplo.com');
    confere('um pedido novo fica guardado', Banco::contar('cms_recuperacoes') === 1);
    Banco::executar('UPDATE cms_recuperacoes SET expira_em = ?', ['2020-01-01 00:00:00']);
    $noPrazo = Banco::contar('cms_recuperacoes', ['expira_em >' => Cms\agora()]);
    confere('e deixa de valer quando vence', $noPrazo === 0);
}
