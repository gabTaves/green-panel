<?php

declare(strict_types=1);

use Cms\Aviso;
use Cms\Banco;
use Cms\Config;
use Cms\Conflito;
use Cms\Datas;
use Cms\Idiomas;
use Cms\Itens;
use Cms\Mapa;
use Cms\Migracoes;
use Cms\Modulos;
use Cms\Paginas;
use Cms\Previa;
use Cms\Recuperacao;
use Cms\Registro;
use Cms\Usuarios;

function testarNucleo(string $site): void
{
    Config::iniciar($site, [], ['idiomas' => ['pt-br' => 'Português', 'en' => 'English', 'es' => 'Español']]);
    Banco::conectar();

    testarDatas();
    testarTelefones();
    testarMapas($site);
    testarBanco($site);
    $item = testarIdiomas();
    testarRascunho($item);
    testarMarcas();
    $senha = testarUsuarios();
    testarRecuperacao($site, $senha);
    testarModulosEPaginas($site);
}

function testarDatas(): void
{
    echo 'Datas', PHP_EOL;
    $casos = [
        '1º de março de 2027' => ['2027-03-01'],
        '12 a 15 de março de 2027' => ['2027-03-12', '2027-03-15'],
        '30 de março a 2 de abril de 2027' => ['2027-03-30', '2027-04-02'],
        '30 de diciembre de 2027 al 2 de enero de 2028' => ['2027-12-30', '2028-01-02', 'es'],
        'March 12–15, 2027' => ['2027-03-12', '2027-03-15', 'en'],
        '12/03/2027' => ['2027-03-12', '', 'fr'],
    ];
    foreach ($casos as $esperado => $periodo) {
        confere($esperado, Datas::periodo(...$periodo) === $esperado);
    }
    confere('hora cheia', Datas::hora('20:00') === '20h');
    confere('hora com minutos', Datas::hora('09:30') === '9h30');
    confere('hora em inglês', Datas::hora('20:30', 'en') === '20:30');
    confere('sem hora', Datas::hora(null) === '');
}

function testarTelefones(): void
{
    echo 'Telefones', PHP_EOL;
    $casos = [
        '(24) 99999-0000' => '5524999990000',
        '024 3333-0000' => '552433330000',
        '5524999990000' => '5524999990000',
        '+351 21 123 4567' => '351211234567',
        '' => '',
    ];
    foreach ($casos as $digitado => $esperado) {
        confere("\"$digitado\" vira \"$esperado\"", Cms\numeroCompleto((string) $digitado) === $esperado);
    }
    $links = [
        '(24) 3333-0000' => 'tel:+552433330000',
        '+351 21 123 4567' => 'tel:+351211234567',
        '0800 123 4567' => 'tel:08001234567',
        '4004-1234' => 'tel:40041234',
        '3333-0000' => 'tel:33330000',
    ];
    foreach ($links as $digitado => $esperado) {
        confere("ligar para \"$digitado\" usa \"$esperado\"", Cms\linkDeTelefone($digitado) === $esperado);
    }
}

/** Sem internet: o destino do link curto já está guardado, como se tivesse sido aberto antes. */
function testarMapas(string $site): void
{
    echo 'Mapas', PHP_EOL;
    $incorporar = static fn (string $texto): string => Mapa::ler(Mapa::guardar($texto))['incorporar'] ?? '';
    $peloNumero = static fn (string $numero): string => "https://www.google.com/maps?cid=$numero&output=embed";

    $longo = 'https://www.google.com/maps/place/Museu+da+Pra%C3%A7a/@-22.50,-43.17,17z/'
        . 'data=!3m1!4b1!4m6!3m5!1s0x9908004e1d5b27:0xa6a68b319c6dc6b0!8m2!3d-22.5081723!4d-43.1752245?entry=ttu';
    confere('link longo: usa o número do lugar', $incorporar($longo) === $peloNumero('12008438501624104624'));
    confere('e guarda o nome', Mapa::ler(Mapa::guardar($longo))['nome'] === 'Museu da Praça');
    confere('guardar de novo não muda nada', Mapa::guardar(Mapa::guardar($longo)) === Mapa::guardar($longo));

    $codigo = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3685.8!2d-43.17!3d-22.50!2m3!1f0'
        . '!3m3!1m2!1s0x9908004e1d5b27%3A0x3276bb74b7c165c9!2sMuseu%20Central!5e0" width="600"></iframe>';
    confere('código de incorporar', $incorporar($codigo) === $peloNumero('3636299859121759689'));
    confere('com o nome', Mapa::ler(Mapa::guardar($codigo))['nome'] === 'Museu Central');

    $curto = 'https://maps.app.goo.gl/Exemplo123';
    mkdir("$site/dados/mapas");
    file_put_contents("$site/dados/mapas/" . hash('sha256', $curto) . '.txt', $longo);
    confere('link curto, colado com outro texto', $incorporar("Museu\n$curto") === $incorporar($longo));

    $ponto = 'https://www.google.com.br/maps/@-22.5085397,-43.1733177,17z';
    $noPonto = 'https://www.google.com/maps?q=-22.5085397%2C-43.1733177&z=17&output=embed';
    confere('link sem lugar usa o ponto', $incorporar($ponto) === $noPonto);
    confere('coordenadas na busca', $incorporar('https://maps.google.com/?q=-22.5085397,-43.1733177') === $noPonto);
    $endereco = $incorporar('Rua das Flores, 100 - Centro');
    $peloEndereco = 'https://www.google.com/maps?q=Rua+das+Flores%2C+100+-+Centro&output=embed';
    confere('endereço escrito', $endereco === $peloEndereco);

    $nomeLongo = 'https://www.google.com/maps/place/' . str_repeat('Praça+', 60) . '/data=!3d-22.5!4d-43.1';
    confere('nome longo demais cabe no banco', strlen(Mapa::guardar($nomeLongo)) <= 190);
    foreach (['https://exemplo.com/maps/place/X/@1.5,2.5', 'https://google.com.exemplo.com/maps?q=X'] as $outroSite) {
        recusa("recusa $outroSite", static fn () => Mapa::guardar($outroSite));
    }
    recusa('link do Google sem lugar', static fn () => Mapa::guardar('https://www.google.com/maps'));
    recusa('link com o nome em branco', static fn () => Mapa::guardar('https://www.google.com/maps/place/+/'));
}

function testarBanco(string $site): void
{
    echo 'Banco e migrações', PHP_EOL;
    $migracoes = [
        'nucleo/001_criar',
        'nucleo/002_modulos_desligados',
        'nucleo/003_ajustes',
        'agenda/001_criar',
        'banner/001_criar',
        'banner/002_foto_celular',
        'contato/001_criar',
        'contato/002_vimeo',
        'exemplo/001_criar',
        'galeria/001_criar',
        'mapa/001_criar',
        'popup/001_criar',
    ];
    confere('antes das tabelas, vale a lista do código', isset(Modulos::lista()['banner']));
    confere('cria as tabelas do núcleo e dos módulos', Migracoes::aplicar() === $migracoes);
    confere('não repete o que já aplicou', Migracoes::aplicar() === []);
    copy(__DIR__ . '/exemplo/002_link.php', "$site/cms/modulos/exemplo/migracoes/002_link.php");
    confere('aplica só a migração nova', Migracoes::aplicar() === ['exemplo/002_link']);

    $comSql = static fn () => Banco::buscar('mod_exemplo', ['id; DROP TABLE x' => 1]);
    recusa('nome de coluna com SQL', $comSql, InvalidArgumentException::class);
    $semCondicao = static fn () => Banco::atualizar('mod_exemplo', ['ordem' => 1], []);
    recusa('atualizar sem condição', $semCondicao, InvalidArgumentException::class);

    $comErro = static fn () => Banco::transacao(static function (): void {
        Itens::criar('mod_exemplo', ['titulo' => '{}', 'ordem' => 9]);
        throw new RuntimeException('de propósito');
    });
    recusa('erro no meio da transação', $comErro, RuntimeException::class);
    $nadaGravado = Banco::contar('mod_exemplo') === 0 && Banco::contar('cms_registro') === 0;
    confere('a transação com erro não grava nada', $nadaGravado);
}

/** @return array<string, mixed> o item criado, para os próximos testes */
function testarIdiomas(): array
{
    echo 'Conteúdo e idiomas', PHP_EOL;
    $texto = "Olá 'mundo' 🌎 \"; DROP TABLE cms_usuarios; --";
    $titulo = Idiomas::juntar(['pt-br' => $texto, 'en' => 'Hello']);
    $id = Itens::criar('mod_exemplo', ['titulo' => $titulo, 'preco' => 12.5, 'ordem' => 1]);
    $item = Banco::um('mod_exemplo', ['id' => $id]);
    confere('acentos, aspas e emoji voltam iguais', Idiomas::texto($item['titulo']) === $texto);
    confere('número decimal', (float) $item['preco'] === 12.5);

    Idiomas::definir('en');
    confere('texto no idioma da página', Idiomas::texto($item['titulo']) === 'Hello');
    Idiomas::definir('es');
    confere('sem tradução, cai no português', Idiomas::texto($item['titulo']) === $texto);
    Idiomas::definir('fr');
    confere('idioma que o site não usa vira o principal', Idiomas::atual() === 'pt-br');

    $comEspanhol = Idiomas::abrir(Idiomas::juntar(['es' => 'Hola'], $item['titulo']));
    $esperado = ['es' => 'Hola', 'pt-br' => $texto, 'en' => 'Hello'];
    confere('salvar um idioma mantém os outros', $comEspanhol === $esperado);
    confere('texto antigo, sem idioma, vale como principal', Idiomas::texto('Texto comum') === 'Texto comum');

    return $item;
}

/** @param array<string, mixed> $original */
function testarRascunho(array $original): void
{
    echo 'Rascunho e publicação', PHP_EOL;
    $id = (int) $original['id'];
    $item = static fn (): array => Itens::um('mod_exemplo', $id);
    $versao = static fn (): int => (int) $item()['versao'];
    $ordem = static fn (): int => (int) $item()['ordem'];
    // A coluna "ordem" de cada item que o site mostra: basta para saber o que está no ar
    $noAr = static fn (): array => array_map('intval', array_column(Itens::noSite('mod_exemplo', 'ordem'), 'ordem'));

    confere('item novo não aparece no site', $noAr() === [] && $item()['pendente']);
    Itens::publicar('mod_exemplo', $id, $versao());
    confere('publicado, aparece', $noAr() === [1] && !$item()['pendente']);

    $versaoAberta = $versao();
    Itens::salvar('mod_exemplo', $id, $versaoAberta, ['ordem' => 2]);
    $atrasado = static fn () => Itens::salvar('mod_exemplo', $id, $versaoAberta, ['ordem' => 3]);
    recusa('quem abriu antes não sobrescreve', $atrasado, Conflito::class);
    confere('salvar não muda o site', $noAr() === [1] && $ordem() === 2);

    Itens::criar('mod_exemplo', ['titulo' => '{}', 'ordem' => 0]);
    $inventado = '9999999999-' . str_repeat('a', 64);
    confere('código de prévia inventado não vale', !Previa::ligar($inventado) && $noAr() === [1]);
    Previa::ligar(Previa::codigo());
    confere('a prévia mostra os rascunhos, na ordem nova', $noAr() === [0, 2]);
    Previa::ligar('');

    confere('publicar tudo', Itens::publicarTudo('mod_exemplo') === 2);
    confere('põe os dois no ar', $noAr() === [0, 2]);
    confere('e não sobra nada para publicar', Itens::publicarTudo('mod_exemplo') === 0);

    Itens::salvar('mod_exemplo', $id, $versao(), ['ordem' => 5]);
    Itens::descartar('mod_exemplo', $id, $versao());
    confere('descartar volta ao que está no ar', $ordem() === 2 && !$item()['pendente']);

    $desfazerUltima = static function (): void {
        $ultima = Banco::buscar('cms_registro', [], 'id desc', 1)[0];
        Itens::desfazer((int) $ultima['id']);
    };
    Itens::salvar('mod_exemplo', $id, $versao(), ['ordem' => 7]);
    $desfazerUltima();
    confere('desfaz uma alteração', $ordem() === 2);

    Itens::apagar('mod_exemplo', $id, $versao());
    confere('apagar só tira do site ao publicar', $noAr() === [0, 2] && $item()['remover']);
    Itens::publicar('mod_exemplo', $id, $versao());
    confere('e então some', $noAr() === [0] && Itens::um('mod_exemplo', $id) === null);
    $desfazerUltima();
    confere('desfaz a exclusão, com o mesmo número', $item()['titulo'] === $original['titulo']);
    confere('e os mesmos valores', (float) $item()['preco'] === (float) $original['preco']);
    confere('mas só como rascunho', $noAr() === [0]);
}

/** @return string a senha do administrador criado, para os próximos testes */
function testarMarcas(): void
{
    confere('fora da prévia, a página não leva marcas', Previa::marca('agenda', 'titulo', 1) === '');
    Previa::ligar(Previa::codigo());
    $marca = Previa::marca('agenda', 'titulo link', 3);
    confere('na prévia, cada campo tem a sua', $marca === ' data-cms-campo="agenda.titulo.3 agenda.link.3"');
    confere('e o item único vai sem número', Previa::marca('contato', 'email') === ' data-cms-campo="contato.email"');
    Previa::ligar('');
}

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

function testarModulosEPaginas(string $site): void
{
    echo 'Módulos e páginas', PHP_EOL;
    foreach (array_keys(Modulos::doSite()) as $slug) {
        $modulo = require "$site/cms/modulos/$slug/modulo.php";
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
