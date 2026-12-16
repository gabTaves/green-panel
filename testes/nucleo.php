<?php

declare(strict_types=1);

use Cms\Aviso;
use Cms\Banco;
use Cms\Config;
use Cms\Conflito;
use Cms\Datas;
use Cms\Idiomas;
use Cms\Itens;
use Cms\Migracoes;
use Cms\Previa;
use Cms\Recuperacao;
use Cms\Registro;
use Cms\Tentativas;
use Cms\Usuarios;

function testarNucleo(string $site): void
{
    Config::iniciar($site, [], ['idiomas' => ['pt-br' => 'Português', 'en' => 'English', 'es' => 'Español']]);
    Banco::conectar();

    echo 'Banco e migrações', PHP_EOL;
    confere('datas por extenso', Datas::periodo('2027-03-01') === '1º de março de 2027' && Datas::periodo('2027-03-12', '2027-03-15') === '12 a 15 de março de 2027'
        && Datas::periodo('2027-03-30', '2027-04-02') === '30 de março a 2 de abril de 2027' && Datas::periodo('2027-12-30', '2028-01-02', 'es') === '30 de diciembre de 2027 al 2 de enero de 2028'
        && Datas::periodo('2027-03-12', '2027-03-15', 'en') === 'March 12–15, 2027' && Datas::periodo('2027-03-12', '', 'fr') === '12/03/2027');
    confere('horas', Datas::hora('20:00') === '20h' && Datas::hora('09:30') === '9h30' && Datas::hora('20:30', 'en') === '20:30' && Datas::hora(null) === '');
    confere('cria as tabelas do núcleo e do módulo', Migracoes::aplicar() === ['nucleo/001_criar', 'agenda/001_criar', 'banner/001_criar', 'banner/002_foto_celular', 'contato/001_criar', 'exemplo/001_criar', 'galeria/001_criar', 'mapa/001_criar', 'popup/001_criar']);
    confere('não repete o que já aplicou', Migracoes::aplicar() === []);
    copy(__DIR__ . '/exemplo/002_link.php', "$site/cms/modulos/exemplo/migracoes/002_link.php");
    confere('aplica só a migração nova', Migracoes::aplicar() === ['exemplo/002_link']);
    recusa('nome de coluna com SQL', static fn () => Banco::buscar('mod_exemplo', ['id; DROP TABLE x' => 1]), InvalidArgumentException::class);
    recusa('atualizar sem condição', static fn () => Banco::atualizar('mod_exemplo', ['ordem' => 1], []), InvalidArgumentException::class);
    recusa('erro no meio da transação', static fn () => Banco::transacao(static function (): void {
        Itens::criar('mod_exemplo', ['titulo' => '{}', 'ordem' => 9]);
        throw new RuntimeException('de propósito');
    }), RuntimeException::class);
    confere('a transação com erro não grava nada', Banco::contar('mod_exemplo') === 0 && Banco::contar('cms_registro') === 0);

    echo 'Conteúdo, idiomas e histórico', PHP_EOL;
    $texto = "Olá 'mundo' 🌎 \"; DROP TABLE cms_usuarios; --";
    $id = Itens::criar('mod_exemplo', ['titulo' => Idiomas::juntar(['pt-br' => $texto, 'en' => 'Hello']), 'preco' => 12.5, 'ordem' => 1]);
    $item = Banco::um('mod_exemplo', ['id' => $id]);
    confere('acentos, aspas e emoji voltam iguais', Idiomas::texto($item['titulo']) === $texto);
    confere('número decimal', (float) $item['preco'] === 12.5);
    Idiomas::definir('en');
    confere('texto no idioma da página', Idiomas::texto($item['titulo']) === 'Hello');
    Idiomas::definir('es');
    confere('sem tradução, cai no português', Idiomas::texto($item['titulo']) === $texto);
    Idiomas::definir('fr');
    confere('idioma que o site não usa vira o principal', Idiomas::atual() === 'pt-br');
    confere('salvar um idioma mantém os outros', Idiomas::abrir(Idiomas::juntar(['es' => 'Hola'], $item['titulo'])) === ['es' => 'Hola', 'pt-br' => $texto, 'en' => 'Hello']);
    confere('texto antigo, sem idioma, vale como principal', Idiomas::texto('Texto comum') === 'Texto comum');

    echo 'Rascunho e publicação', PHP_EOL;
    $ver = static fn (): array => Itens::um('mod_exemplo', $id);
    $noAr = static fn (): array => array_map('intval', array_column(Itens::noSite('mod_exemplo', 'ordem'), 'ordem'));
    confere('item novo não aparece no site', $noAr() === [] && $ver()['pendente']);
    Itens::publicar('mod_exemplo', $id, (int) $ver()['versao']);
    confere('publicado, aparece', $noAr() === [1] && !$ver()['pendente']);
    $aberta = (int) $ver()['versao'];
    Itens::salvar('mod_exemplo', $id, $aberta, ['ordem' => 2]);
    recusa('quem abriu antes não sobrescreve', static fn () => Itens::salvar('mod_exemplo', $id, $aberta, ['ordem' => 3]), Conflito::class);
    confere('salvar não muda o site', $noAr() === [1] && (int) $ver()['ordem'] === 2);
    $outro = Itens::criar('mod_exemplo', ['titulo' => '{}', 'ordem' => 0]);
    confere('código de prévia inventado não vale', !Previa::ligar('9999999999-' . str_repeat('a', 64)) && $noAr() === [1]);
    Previa::ligar(Previa::codigo());
    confere('a prévia mostra os rascunhos, na ordem nova', $noAr() === [0, 2]);
    Previa::ligar('');
    confere('publicar tudo põe os dois no ar', Itens::publicarTudo('mod_exemplo') === 2 && $noAr() === [0, 2] && Itens::publicarTudo('mod_exemplo') === 0);
    Itens::salvar('mod_exemplo', $id, (int) $ver()['versao'], ['ordem' => 5]);
    Itens::descartar('mod_exemplo', $id, (int) $ver()['versao']);
    confere('descartar volta ao que está no ar', (int) $ver()['ordem'] === 2 && !$ver()['pendente']);
    Itens::salvar('mod_exemplo', $id, (int) $ver()['versao'], ['ordem' => 7]);
    Itens::desfazer((int) Registro::listar(1)[0]['id']);
    confere('desfaz uma alteração', (int) $ver()['ordem'] === 2);
    Itens::apagar('mod_exemplo', $id, (int) $ver()['versao']);
    confere('apagar só tira do site ao publicar', $noAr() === [0, 2] && $ver()['remover']);
    Itens::publicar('mod_exemplo', $id, (int) $ver()['versao']);
    confere('e então some', $noAr() === [0] && Itens::um('mod_exemplo', $id) === null);
    Itens::desfazer((int) Registro::listar(1)[0]['id']);
    confere('desfaz a exclusão, como rascunho e com o mesmo número', $noAr() === [0] && Idiomas::texto($ver()['titulo']) === $texto && (float) $ver()['preco'] === 12.5);

    echo 'Usuários', PHP_EOL;
    $_SERVER['REMOTE_ADDR'] = '203.0.113.1';
    $senha = bin2hex(random_bytes(8));
    $admin = Usuarios::criar('Admin', 'Admin@Exemplo.com', $senha, 'administrador');
    confere('entra, sem diferenciar maiúsculas no e-mail', (int) Usuarios::entrar('admin@exemplo.COM', $senha)['id'] === $admin);
    recusa('e-mail repetido', static fn () => Usuarios::criar('Outro', 'admin@exemplo.com', $senha, 'editor'));
    recusa('senha curta', static fn () => Usuarios::criar('Outro', 'b@exemplo.com', 'curta', 'editor'));
    recusa('senha repetitiva', static fn () => Usuarios::criar('Outro', 'b@exemplo.com', 'aaaaaaaaaaaa', 'editor'));
    recusa('papel inventado', static fn () => Usuarios::criar('Outro', 'b@exemplo.com', $senha, 'dono'));
    recusa('tirar o último administrador', static fn () => Usuarios::alterar($admin, 'Admin', 'editor', true));
    confere('e a mudança recusada não fica gravada', Banco::um('cms_usuarios', ['id' => $admin])['papel'] === 'administrador');
    confere('o registro nunca guarda a senha', !array_filter(Registro::listar(100), static fn (array $r): bool => str_contains($r['antes'] . $r['depois'], '$2y$')));

    for ($i = 1; $i <= 5; $i++) {
        $_SERVER['REMOTE_ADDR'] = "203.0.113.1$i";
        try {
            Usuarios::entrar('admin@exemplo.com', 'errada');
        } catch (Aviso) {
        }
    }
    $_SERVER['REMOTE_ADDR'] = '203.0.113.99';
    recusa('5 erros bloqueiam o usuário, mesmo de outro IP e com a senha certa', static fn () => Usuarios::entrar('admin@exemplo.com', $senha));
    for ($i = 1; $i <= 5; $i++) {
        try {
            Usuarios::entrar("ninguem$i@exemplo.com", 'errada');
        } catch (Aviso) {
        }
    }
    confere('5 erros bloqueiam o IP', !Tentativas::permitir(['login-ip:203.0.113.99']));
    Banco::executar('UPDATE cms_tentativas SET ate = ?', ['2020-01-01 00:00:00']);
    confere('passado o tempo, libera', (int) Usuarios::entrar('admin@exemplo.com', $senha)['id'] === $admin);

    echo 'Recuperação de senha', PHP_EOL;
    Recuperacao::pedir('ninguem@exemplo.com', 'http://localhost/');
    confere('e-mail desconhecido não recebe nada', !glob("$site/dados/emails/*.txt"));
    Recuperacao::pedir('admin@exemplo.com', 'http://localhost/');
    $emails = glob("$site/dados/emails/*.txt") ?: [''];
    preg_match('/codigo=(\w+)/', (string) @file_get_contents($emails[0]), $achado);
    $codigo = $achado[1] ?? '';
    confere('o código do e-mail vale', Recuperacao::valida($codigo));
    confere('no banco fica só o hash', Banco::contar('cms_recuperacoes', ['codigo' => $codigo]) === 0);
    $nova = bin2hex(random_bytes(8));
    Recuperacao::redefinir($codigo, $nova);
    confere('entra com a nova', (int) Usuarios::entrar('admin@exemplo.com', $nova)['id'] === $admin);
    recusa('a antiga não serve mais', static fn () => Usuarios::entrar('admin@exemplo.com', $senha));
    recusa('o código vale uma vez só', static fn () => Recuperacao::redefinir($codigo, $senha));
    Recuperacao::pedir('admin@exemplo.com', 'http://localhost/');
    Banco::executar('UPDATE cms_recuperacoes SET expira_em = ?', ['2020-01-01 00:00:00']);
    confere('link vencido não vale', Banco::contar('cms_recuperacoes') === 1 && Banco::contar('cms_recuperacoes', ['expira_em >' => Cms\agora()]) === 0);
}
