# Green Panel

CMS modular em PHP (8.0 ou mais novo), com SQLite ou MySQL. Sobe por FTP junto com o site, sem instalar nada na hospedagem.

## Abrir no computador

1. `composer install`. Para verificar o código, também `npm install`, com o Node 26 (`nvm use 26.15.0`)
2. Copie `mail/.env.example` para `mail/.env`. Sem ele, o painel usa SQLite.
3. Abra `cms/admin/` no navegador. No primeiro acesso ele pede o código que está em `dados/primeiro-acesso.txt`.

## Pastas

| Pasta | O que tem |
| --- | --- |
| `cms/nucleo/` | banco, login, idiomas, imagens, rascunho e registro. Igual em todos os sites |
| `cms/nucleo/Acoes/` | o que cada botão do painel faz: entrar, salvar, enviar imagem, apagar |
| `cms/nucleo/html.php` | funções para montar HTML, como `e()`, `atributos()` e `foto()` |
| `cms/modulos/` | um módulo por pasta, com as tabelas em `migracoes/` |
| `cms/admin/telas/` | o HTML do painel. Os que começam com `_` são pedaços usados por outras telas |
| `cms/admin/telas/campos/` | o HTML de cada tipo de campo |
| `cms/admin/js/` | o JavaScript do painel, um arquivo por assunto |
| `cms/nucleo/textos/` | textos da interface, um arquivo por idioma, e os textos fixos dos blocos, em `site.php` |
| `cms/config.php` | nome e logo do painel, site e idiomas |
| `dados/` | banco SQLite e códigos. **Nunca envie por FTP**: apagaria o conteúdo do cliente |
| `uploads/` | imagens enviadas. Também não envie por FTP |

## Pôr num site que já existe

1. Copie a pasta `cms/` para a raiz do site.
2. O site precisa do PHPMailer e do phpdotenv: `composer require phpmailer/phpmailer vlucas/phpdotenv`.
3. Junte ao `mail/.env` as linhas `CMS_` do `mail/.env.example`.
4. Preencha `cms/config.php` e abra `cms/admin/`. As pastas `dados/` e `uploads/` são criadas nessa hora, já protegidas.

Para atualizar, copie de novo a pasta `cms/`, menos o `config.php`. As tabelas se atualizam ao abrir o painel.

## Criar um módulo

Crie a pasta `cms/modulos/<nome>/` com três arquivos. O de Banners serve de modelo.

- `modulo.php`: nome, tabela e campos. O formulário, a lista e a prévia saem daqui.
- `migracoes/001_criar.php`: a tabela, com uma coluna por campo e mais `ordem`. O nome dela começa com `mod_`.
- `site.php`: o HTML do bloco. Recebe `$itens` com os textos já no idioma da página. Um site feito com o esqueleto não usa este arquivo: lá, o bloco fica em `inc/blocos/`, e `npm run modulo` cria os dois.

Tipos de campo:

| Tipo | O que guarda |
| --- | --- |
| `texto`, `texto_longo` | texto de uma ou de várias linhas |
| `url`, `email`, `telefone` | conferidos ao salvar |
| `rede` | perfil de rede social. A opção `base` completa o endereço de quem digita só o nome |
| `mapa` | lugar no Google Maps: link de compartilhar, código de incorporar, nome ou endereço |
| `imagem`, `imagens` | uma foto, ou várias com legenda e ordem |
| `data`, `hora` | com o calendário do navegador |
| `escolha` | um item da lista `opcoes` |
| `sim_nao` | caixa de marcar |

Opções de um campo: `rotulo`, `ajuda`, `obrigatorio`, `max`, `traduzir`, `padrao` e `pagina`, a que a prévia abre quando a pessoa clica nele.

Um formulário longo pode ser dividido em seções que abrem e fecham, com `secoes`, no `modulo.php`:

```php
'secoes' => [
    'Início' => ['campos' => ['titulo', 'frase']],
    'Página Contato' => ['pagina' => 'contato', 'campos' => ['contato_titulo']],
],
```

Com `atalho`, a lista ganha um botão que liga e desliga um campo `sim_nao` sem abrir o item, como encerrar uma vaga.

Com `'grupo' => 'Páginas'`, os módulos do mesmo grupo ficam num item só do menu, que abre a lista deles, e saem dos cartões do Início. Serve, por exemplo, para uma página do site por módulo, cada uma com os seus textos e o seu SEO.

Com `'dentro' => 'pagina_portfolio'`, um conteúdo sai do menu e é mudado pela página em que aparece. Na página, uma seção com `'conteudo' => 'portfolio'` mostra o atalho para ele, e uma com `'google' => ['titulo' => 'seo_titulo', 'descricao' => 'seo_descricao', 'titulo_padrao' => '...', 'pagina' => 'portfolio']` mostra como a página pode aparecer no Google.

Ao ler um `modulo.php`, o painel confere as opções e os tipos de campo. Um erro de digitação, como `'unica'` no lugar de `'unico'`, aparece como aviso do PHP, com o nome certo. `Modulos::conferir($modulo)` devolve a mesma lista.

Com `'unico' => true`, o módulo guarda um item só e abre direto no formulário, como o de Contato. As outras opções, como a ordem por data da Agenda, estão no começo de `cms/nucleo/Modulos.php`.

### Páginas do site

Uma página com textos no painel é um módulo com `'unico' => true` e `'grupo' => 'Páginas'`. `Cms\Paginas` dá o que todas repetem:

```php
use Cms\Paginas;

return [
    // ...
    'secoes' => [
        'Textos' => ['campos' => ['titulo', 'mostrar_mapa']],
        'SEO' => Paginas::secaoDeSeo('contato', 'Contato'), // prévia do Google com "Contato | <site do config>"
    ],
    'campos' => [
        'titulo' => ['rotulo' => 'Título', 'tipo' => 'texto'],
        'mostrar_mapa' => Paginas::mostrar('Mostrar o mapa'),
    ] + Paginas::camposDeSeo(),
];
```

Os textos que a página traz antes de alguém mudar ficam num arquivo do site, indicado em `iniciais` no `cms/config.php`, com um grupo por módulo: `['pagina_contato' => ['titulo' => 'Fale com a gente']]`. O formulário abre com eles. No site, `cmsPagina('pagina_contato')` devolve o publicado e, no que faltar, os iniciais, e `cmsSeo('pagina_contato')` devolve todos os campos de SEO. Para a migração já deixar a página publicada, use `Itens::criarPublicado('mod_pagina_contato', $iniciais + ['ordem' => 1])`.

## Ligar e desligar módulos

No painel, o administrador escolhe em **Módulos**. O editor não vê essa tela. Um módulo desligado sai do menu e do site na hora, e o conteúdo fica guardado.

No código, a linha `modulos` do `cms/config.php` diz quais módulos o site tem e a ordem do menu. O que não está nela não aparece nem para o administrador.

## Site no ar ou em manutenção

Crie a pasta `manutencao/` na raiz do site, com um `index.php` ou `index.html`, e o menu ganha **Site no ar**. Com a manutenção ligada, os visitantes vão para essa página, e quem entrou no painel vê o site. Use endereços relativos nela (`css/...`, e não `/css/...`).

Só com isso, o endereço vira `/manutencao/`. Para ele não mudar, acrescente ao `.htaccess` do site, antes das outras regras de endereço:

```apache
# %1 é a pasta do site no endereço: "/" num domínio
RewriteCond %{REQUEST_URI}::$1 ^(.*?/)(.*)::\2$
RewriteRule ^(.*)$ - [E=PASTA_DO_SITE:%1]
# quem entrou no painel tem um cookie com o código que está em dados/manutencao/
RewriteCond %{HTTP_COOKIE} (?:^|;\s*)cms_ver=([a-f0-9]{32})(?:;|$)
RewriteCond %{DOCUMENT_ROOT}%{ENV:PASTA_DO_SITE}dados/manutencao/%1.txt -f
RewriteRule ^ - [E=PODE_VER:sim]
RewriteCond %{ENV:PODE_VER} !=sim
RewriteCond %{DOCUMENT_ROOT}%{ENV:PASTA_DO_SITE}dados/manutencao/ligada.txt -f
RewriteRule ^(?!cms/|manutencao/|\.well-known/)(.*)$ manutencao/$1 [L]
```

Para o site já subir em manutenção, envie um arquivo vazio em `dados/manutencao/ligada.txt`.

## Integrações

Em **Integrações**, o administrador preenche o código do Google (Analytics `G-`, Tag Manager `GTM-` ou Ads `AW-`), o Pixel da Meta, a verificação do Search Console e trechos de código para o começo do `<head>` e o fim do `<body>`. Ficam na tabela `cms_ajustes`. O site lê com `cmsIntegracoes()`, que só devolve os códigos em formato certo. Ligue os serviços no `Content-Security-Policy` do `.htaccess`; os `<script>` dos trechos precisam de um nonce, que o site põe ao mostrar.

## E-mail

Em **E-mail**, o administrador preenche o SMTP, quem recebe os contatos e o endereço do site. O painel grava no `mail/.env`, sem mexer nas outras linhas, e envia um teste. O PHP precisa ter permissão para gravar na pasta `mail/`. O banco de dados não é configurado ali, porque um erro deixaria todos sem acesso.

## Cópias de segurança

O painel copia o banco uma vez por dia, quando alguém entra, e guarda as últimas 7 em `dados/copias/`. Em **Cópias**, o administrador baixa uma delas ou um `.zip` com o banco e as fotos. O `.zip` traz um `LEIA-ME.txt` com os passos para voltar. Guarde essa cópia fora da hospedagem: as automáticas ficam no mesmo servidor do site.

## Mostrar no site

No começo da página, `require __DIR__ . '/cms/site.php';`. No lugar do bloco, `<?= cms('banner') ?>`. O `index.php` deste projeto é um exemplo.

Para usar um dado fora do bloco, como o WhatsApp num botão do topo, `cmsDados('contato')[0]['whatsapp'] ?? ''`. Os textos de uma página, com os iniciais no que faltar, vêm de `cmsPagina()`. Vem sem escapar: mostre com `Cms\e()`. `Cms\numeroCompleto()` devolve o número pronto para o link do WhatsApp, e `Cms\linkDeTelefone()`, o endereço completo do link para ligar.

O campo `mapa` chega ao bloco com `nome`, `abrir` (link) e `incorporar` (endereço para o `<iframe>`). Um link curto do Google (`maps.app.goo.gl`) é aberto pelo servidor ao salvar, então a hospedagem precisa deixar o PHP acessar a internet. Se ela bloquear, use o código de "Incorporar um mapa". Se o site tiver `Content-Security-Policy`, libere `https://www.google.com` em `frame-src`.

A prévia abre a página inicial. Se o bloco fica em outra, indique em `paginas`, no `cms/config.php`. Para um módulo em que cada item tem a sua página, use `{id}`, como em `'portfolio' => 'portfolio/{id}'`: entra o número do item, ou 0 enquanto ele é novo. O site precisa aceitar ser aberto num quadro do próprio endereço (`X-Frame-Options: SAMEORIGIN`).

Ao clicar num campo, a prévia rola até o bloco do módulo e faz um contorno em volta. Para destacar só o que o campo muda, marque o elemento. Fora da prévia, a marca não aparece:

```php
<h2<?= Cms\Previa::marca('agenda', 'titulo', $evento['id']) ?>><?= e($evento['titulo']) ?></h2>
```

Num módulo de item único, deixe o número de fora. Um elemento pode ter mais de um campo: `'titulo link'`. Um campo de várias fotos leva a marca em cada foto, na ordem.

## Escrever código

O [guia de código](docs/guia-de-codigo.md) mostra como os arquivos são escritos, com exemplos.

## Regras

- Módulos gravam com `Itens` e leem no site com `Itens::noSite()`, que só devolve o que foi publicado. Na prévia, devolve também os rascunhos.
- Coluna `traduzivel` guarda um valor por idioma. Use `Idiomas::juntar()` para gravar e `Idiomas::texto()` para mostrar.
- Uma migração publicada não muda mais: crie a próxima.
- No site, preencha `CMS_URL` no `mail/.env`, senão a recuperação de senha não envia o link.
- O Registro guarda as mudanças por 1 ano e os acessos por 180 dias. Para mudar, veja o começo de `cms/nucleo/Registro.php`.
- As pastas privadas são protegidas por `.htaccess`. Numa hospedagem sem suporte a ele (Nginx puro), bloqueie `dados/`, `mail/` e `vendor/` na configuração do servidor.

## Testes

`npm run lint` verifica a escrita do PHP, do JavaScript e do CSS, com as mesmas regras do esqueleto de site, e `npm run format` corrige o que der.

`composer test` roda tudo no SQLite e repete no MySQL, se houver um no computador. Usa uma pasta e um banco temporários, apagados no fim.

O JavaScript do painel é testado no esqueleto de site, com `npm run testar:painel`, que usa um navegador de verdade.

Os testes simulam arquivos falsos, e alguns antivírus estranham. Se os arquivos de `testes/` sumirem, confira a quarentena.

## Versões

O que muda em cada uma está no [CHANGELOG.md](CHANGELOG.md). Cada versão tem uma tag no git, como `v0.17.0`.

## Contribuir

O [CONTRIBUTING.md](CONTRIBUTING.md) diz como preparar o computador, as regras e os testes. Para uma falha de segurança, veja o [SECURITY.md](SECURITY.md): não abra issue pública.

## Licença

MIT: veja `LICENSE`. A fonte Space Grotesk, em `cms/admin/assets/fontes/`, usa a licença OFL, que está na mesma pasta.
