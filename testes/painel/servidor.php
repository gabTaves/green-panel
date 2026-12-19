<?php

declare(strict_types=1);

/** Site no ar e manutenção, e-mail e integrações. */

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
