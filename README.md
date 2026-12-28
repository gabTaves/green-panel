# Green Panel

CMS modular em PHP (8.0 ou mais novo), com SQLite ou MySQL. Sobe por FTP junto com o site, sem instalar
nada na hospedagem. Versão atual: 0.22.0; testada com o Alicerce 5.0.0 (e ainda atende o contrato 1 do
Alicerce 4).

É o painel que combina com o **Alicerce**, a base de sites em PHP. Os dois são projetos separados: o
Alicerce funciona sem o painel, e o Green Panel pode ser posto num site que já existe. Num site feito
com o Alicerce, use `npm run painel` (veja "Pôr num site que já existe").

## O que ele faz

- **Conteúdo:** módulos para banner, galeria, agenda, contato (com redes sociais, WhatsApp e Vimeo),
  mapa e pop-up. O administrador liga e desliga os que o site usa, e o conteúdo fica guardado.
- **Identidade do site:** o ícone (o da aba e o da tela do celular) e a imagem de compartilhamento. Só o
  administrador muda; ao publicar, o painel gera o ícone em 32, 180, 192 e 512 e um `favicon.ico`.
- **Páginas:** cada página pode ter textos e SEO (título, descrição, compartilhamento, canonical,
  noindex e nofollow), com prévia do Google, e esconder partes como o mapa.
- **Rascunho e publicação:** salva rascunho, mostra na prévia, publica e desfaz; o site só vê o que foi
  publicado.
- **Prévia ao vivo:** clicar num campo leva à página e destaca o bloco que ele muda.
- **Dois papéis:** administrador e editor.
- **Cópias de segurança:** cópia diária do banco (guarda as 7 últimas), uma cópia antes de cada atualização que
  muda as tabelas (guarda as 3 últimas) e um `.zip` com o banco e as fotos.
- **Integrações:** Google (Analytics, Tag Manager e Ads), Pixel da Meta, verificação do Search Console
  e trechos de código.
- **E-mail e manutenção:** SMTP em E-mail; Site no ar liga a manutenção com a página de `manutencao/`.
- **Registro:** guarda as mudanças por 1 ano e os acessos por 180 dias.

## Requisitos

- PHP 8.0 ou mais novo (testado em 8.0, 8.3 e 8.5)
- Extensões `gd`, `mbstring`, `openssl` e `pdo`; a classe `ZipArchive` para as cópias
- cURL ou `allow_url_fopen`, para o botão de atualizar pelo GitHub
- SQLite (o padrão) ou MySQL
- Apache 2.4 com `.htaccess` (ou o equivalente no Nginx; veja "Regras")
- Composer; Node 26 para `npm run lint` e os testes de desenvolvimento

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
| `cms/modulos/` | os módulos padrão, um por pasta, com as tabelas em `migracoes/` |
| `cms/admin/telas/` | o HTML do painel. Os que começam com `_` são pedaços usados por outras telas |
| `cms/admin/telas/campos/` | o HTML de cada tipo de campo |
| `cms/admin/js/` | o JavaScript do painel, um arquivo por assunto |
| `cms/nucleo/textos/` | textos da interface, um arquivo por idioma, e os textos fixos dos blocos, em `site.php` |
| `cms/config.exemplo.php` | o modelo das escolhas do site: nome e logo do painel, site e idiomas |
| `cms/versao.json` | a versão, os contratos e o resumo (hash) de cada arquivo de `cms/`. `composer versao` grava |
| `cms/alicerce.php` | a ponte com um site do Alicerce: as funções que ele usa do painel |
| `cms/exemplos/` | o HTML dos blocos padrão, para `cms('banner')` num site sem o Alicerce |
| `inc/painel/config.php` | num site, as escolhas dele, a partir do modelo |
| `inc/painel/modulos/` | num site, os módulos dele. Um com o nome de um padrão vale no lugar dele |
| `inc/painel/blocos/` | num site sem o Alicerce, o HTML de um bloco padrão no lugar do exemplo |
| `dados/` | banco SQLite e códigos. **Nunca envie por FTP**: apagaria o conteúdo do cliente |
| `uploads/` | imagens enviadas. Também não envie por FTP |

**`cms/` é só do painel**: numa atualização, a pasta é trocada inteira. O que é do site fica em `inc/painel/`. Um site
de antes da 0.20.0, com o `cms/config.php` e módulos próprios em `cms/modulos/`, continua funcionando, e a tela
Módulos avisa o administrador; o `npm run painel` do Alicerce muda tudo de lugar.

## Pôr num site que já existe

**Num site feito com o Alicerce, não copie o painel à mão.** No Alicerce, rode
`npm run painel -- --site <pasta>`; ele troca o `cms/` e mantém o conteúdo e o `inc/painel/`, com o config e os
módulos do site. Os módulos padrão que o site não usa ficam fora da lista `'modulos'` e não aparecem. O `npm run novo` também
pergunta se leva o painel. O passo a passo abaixo é para sites que não usam o Alicerce.

1. Copie a pasta `cms/` para a raiz do site.
2. O site precisa do PHPMailer e do phpdotenv: `composer require phpmailer/phpmailer vlucas/phpdotenv`.
3. Junte ao `mail/.env` as linhas `CMS_` do `mail/.env.example`.
4. Copie `cms/config.exemplo.php` para `inc/painel/config.php`, preencha e abra `cms/admin/`. As pastas `dados/` e `uploads/` são criadas nessa hora, já protegidas.

### Atualizar

Num site do Alicerce, use `npm run painel`. Ele:

1. só instala uma versão fechada: a pasta do Green Panel com o git limpo e numa tag igual à versão (`v0.21.0`), e
   recusa voltar para uma versão mais antiga que a do site;
2. confere o contrato que o site espera do painel (`CONTRATO_DO_PAINEL`, no `inc/painel.php` do site) e recusa
   um painel que não o cumpra, sem alterar o site;
3. para se algum arquivo de `cms/` foi mudado à mão no site, dizendo qual (confere pelo `cms/versao.json` dele). Leve
   a mudança para `inc/painel/`: um módulo com o nome de um padrão vale no lugar dele;
4. num site de antes da 0.20.0, leva o `cms/config.php` e os módulos próprios para `inc/painel/`, e avisa do que
   mudou de lugar;
5. num site do Alicerce 4 com os arquivos da ponte iguais aos de alguma tag 4.x, troca `inc/painel.php`,
   `inc/identidade.php` e `tools/unidade.php` pelos do 5 e acrescenta `inc/sem-painel.php`. Se algum foi mudado no
   site, não troca nenhum e diz quais foram; siga o `docs/atualizar-do-4-para-o-5.md` do Alicerce;
6. troca a pasta `cms/` inteira, sem sobras, mostra o que mudou no CHANGELOG, roda o `npm test` do site e, se o
   site usa git e estava sem mudanças, faz o commit "Green Panel 0.20.0 → 0.21.0".

Para subir só o painel, `npm run pacote -- --atualizacao` monta no `dist/` a pasta `cms/`, o `inc/painel/` e um
`apagar-no-servidor.txt` com os arquivos que saíram em relação à versão anterior. Se a subida ficar pela metade, a
tela Módulos avisa do arquivo que falta, sobra ou está diferente. No Alicerce, `npm run sites` lista os sites com o
painel, a versão de cada um e se estão atrás.

Num site que não usa o Alicerce, troque a pasta `cms/` inteira e apague o que o `cms/versao.json` não lista.

**Depois de subir, abra `/cms/admin/`.** As tabelas só mudam quando alguém abre o painel. Se a versão nova tem
migração, o painel faz antes uma cópia do banco, como `dados/copias/antes-da-0.18.0-2026-12-18-153012.sqlite`
(`.sql` no MySQL), aplica as migrações e anota no Registro "Painel atualizado de 0.17.1 para 0.18.0". A versão
instalada fica em `cms_ajustes`, na chave `versao_do_painel`. Até alguém abrir o painel, o site novo usa o banco
velho.

### Atualizar pelo painel (0.22.0 ou mais novo)

O administrador abre **Administração → Atualizar o painel**. O botão consulta a última release de
`gabTaves/green-panel` no GitHub, mostra a versão e as notas, baixa o .zip e a assinatura e confere a assinatura
RSA-SHA256 com `cms/chave-publica-das-atualizacoes.pem`. Só depois troca a pasta `cms/`.

- Só funciona quando `cms/` é só do painel (0.20.0 ou mais novo) e os arquivos batem com o `cms/versao.json`.
  Num site antigo ou com mudança feita à mão em `cms/`, atualize primeiro pelo `npm run painel`, no computador.
- Antes de trocar, copia o banco e guarda a pasta `cms/` antiga em
  `dados/atualizacoes/antes-da-<versão>-<dia>-<hora>/`. Se a troca da pasta falhar, a antiga volta ao lugar.
  As tabelas mudam na abertura seguinte do painel, pelo mecanismo normal de migração.
- O download precisa de cURL ou `allow_url_fopen`; a assinatura, da extensão OpenSSL.

**Publicar uma versão para esse botão.** Depois do commit e da tag `v0.22.0`, rode `composer release`. Ele gera
`_backup/releases/green-panel-0.22.0.zip` e o `.sig`. Crie no GitHub um Release com a tag `v0.22.0` e anexe os
dois arquivos, com esses nomes. A chave privada fica em `_backup/chaves/chave-privada-das-atualizacoes.pem`, fora
do git; guarde-a, porque os sites já instalados só aceitam pacotes assinados por ela. O texto do Release aparece
na tela, como “O que mudou nesta versão”.

## Criar um módulo

Num site, crie a pasta `inc/painel/modulos/<nome>/`; um módulo padrão, que vem com o painel, fica em
`cms/modulos/<nome>/`. São três arquivos, e o de Banners serve de modelo.

- `modulo.php`: nome, tabela e campos. O formulário, a lista e a prévia saem daqui.
- `migracoes/001_criar.php`: a tabela, com uma coluna por campo e mais `ordem`. O nome dela começa com `mod_`.
- `site.php` (opcional): o HTML do bloco, para `cms('<nome>')` num site sem o Alicerce. Recebe `$itens` com os textos já no idioma da página. Os módulos padrão trazem o deles em `cms/exemplos/`. Um site feito com o Alicerce não usa este arquivo: lá, o bloco fica em `inc/blocos/`, e `npm run modulo` cria os dois.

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

Num campo `imagem`, para o que precisa de um tamanho certo: `'quadrada' => true`, `'minimo' => [512, 512]` (largura e altura) e `'formatos' => ['png', 'jpg']`. O painel nunca aceita SVG. A conferência fica em `Cms\ImagemExigida`.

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

Com `'papel' => 'administrador'`, o módulo some do menu e do Início do editor, e ele não abre nem publica, como a Identidade do site. O site lê o conteúdo do mesmo jeito.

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

Os textos que a página traz antes de alguém mudar ficam num arquivo do site, indicado em `iniciais` no `inc/painel/config.php`, com um grupo por módulo: `['pagina_contato' => ['titulo' => 'Fale com a gente']]`. O formulário abre com eles. No site, `cmsPagina('pagina_contato')` devolve o publicado e, no que faltar, os iniciais, e `cmsSeo('pagina_contato')` devolve todos os campos de SEO. Para a migração já deixar a página publicada, use `Itens::criarPublicado('mod_pagina_contato', $iniciais + ['ordem' => 1])`.

## Ligar e desligar módulos

No painel, o administrador escolhe em **Módulos**. O editor não vê essa tela. Um módulo desligado sai do menu e do site na hora, e o conteúdo fica guardado.

No código, a linha `modulos` do `inc/painel/config.php` diz quais módulos o site tem e a ordem do menu. O que não está nela não aparece nem para o administrador.

## Site no ar ou em manutenção

Num site feito com o Alicerce, a regra já está no `.htaccess` (seção "Manutenção"), e o menu ganha
**Site no ar** quando existe a pasta `manutencao/` na raiz. A pasta pode ter uma página só ou o site
antigo inteiro:

- Com a manutenção ligada, os visitantes veem a pasta `manutencao/` sem o endereço mudar. Quem entrou
  no painel (cookie `cms_ver`) continua vendo o site novo.
- Um endereço que existe na pasta abre o arquivo de lá: `/` abre `manutencao/index.php`; `/game` abre
  `manutencao/game.php`.
- Um endereço que ela não tem abre `manutencao/404.php` ou, sem esse arquivo, a página inicial da
  manutenção.
- **Uma página só:** faça `manutencao/index.php` começar com
  `<?php http_response_code(503); header('Retry-After: 86400'); ?>`, para o Google saber que a parada
  é passageira. **O site antigo inteiro:** copie-o para `manutencao/`. Use endereços relativos na
  página da manutenção (`css/...`, e não `/css/...`).
- Para o site já subir em manutenção, envie um arquivo vazio em `dados/manutencao/ligada.txt`.

Para um site que não usa o Alicerce, copie a seção "Manutenção" do `.htaccess` do Alicerce para o
`.htaccess` dele, antes das outras regras de endereço: é a regra completa, com o cookie da equipe, os
arquivos da manutenção, o 404 dela e a página inicial como último recurso.

## Integrações

Em **Integrações**, o administrador preenche o código do Google (Analytics `G-`, Tag Manager `GTM-` ou
Ads `AW-`), o Pixel da Meta, a verificação do Search Console e trechos de código para o começo do
`<head>` e o fim do `<body>`. Ficam na tabela `cms_ajustes`. O site lê com `cmsIntegracoes()`, que só
devolve os códigos em formato certo.

Num site feito com o Alicerce, o `header.php` já usa esses dados: o Google e o Pixel só entram no site
no ar, nunca na prévia. Os trechos de código ganham um nonce e, com um trecho preenchido, a página
aceita só os scripts com o nonce e os que eles carregarem (`'strict-dynamic'`); os scripts do
`header.php` e do `footer.php` já levam o nonce. Veja "Scripts e segurança" no README do Alicerce. Em
outro site, o arquivo que mostra as integrações precisa fazer o mesmo.

## E-mail

Em **E-mail**, o administrador preenche o SMTP, quem recebe os contatos e o endereço do site. O painel grava no `mail/.env`, sem mexer nas outras linhas, e envia um teste. O PHP precisa ter permissão para gravar na pasta `mail/`. O banco de dados não é configurado ali, porque um erro deixaria todos sem acesso.

## Cópias de segurança

O painel copia o banco uma vez por dia, quando alguém entra, e guarda as últimas 7 em `dados/copias/`. Antes de
uma versão nova mudar as tabelas, faz também uma cópia própria (`antes-da-<versão>-<dia>-<hora>`), fora dessas 7,
e guarda as 3 últimas. Em **Cópias**, o administrador baixa uma delas ou um `.zip` com o banco e as fotos. O `.zip` traz um `LEIA-ME.txt` com os passos para voltar. Guarde essa cópia fora da hospedagem: as automáticas ficam no mesmo servidor do site.

## Mostrar no site

Esta parte é para sites que não usam o Alicerce. Num site do Alicerce, o `inc/painel.php` carrega a ponte
`cms/alicerce.php`, que dá ao site as funções que ele usa (`doPainel()`, `marca()`, `comMarca()`...), e os blocos
são chamados por `bloco('banner')` (veja "Blocos prontos" no README dele); o resto abaixo, sobre dados fora do
bloco, mapa e prévia, vale para os dois.

No começo da página, `require __DIR__ . '/cms/site.php';`. No lugar do bloco, `<?= cms('banner') ?>`. O `index.php` deste projeto é um exemplo. O HTML de cada bloco padrão é um exemplo, em `cms/exemplos/`. Para mudar o de um, copie para `inc/painel/blocos/<nome>.php`, que vale no lugar dele e não é trocado nas atualizações.

### Compatibilidade com o Alicerce

O painel cumpre um contrato com o site, numerado (`Config::CONTRATO`, e o mais antigo que ainda cumpre,
`Config::CONTRATO_MINIMO`; os dois vão também no `cms/versao.json`). O site do Alicerce diz em `inc/painel.php`
qual espera. O contrato sobe quando muda o que o site pode usar do painel.

| Alicerce | Green Panel | Contrato | Como o site fala com o painel |
| --- | --- | --- | --- |
| 5.0 ou mais novo | 0.21 ou mais novo | 2 | pela ponte `cms/alicerce.php`, que o `inc/painel.php` carrega |
| 4.0 a 4.3 | 0.17 a 0.20 | 1 | o `inc/painel.php` do site usa as classes do painel direto |
| 4.0 a 4.3 | 0.21 ou mais novo | 1 | também funciona: o painel ainda cumpre o contrato 1 |
| 5.0 ou mais novo | 0.20 ou mais antigo | — | não funciona: o `npm run painel` recusa, e o site avisa |


Para usar um dado fora do bloco, como o WhatsApp num botão do topo, `cmsDados('contato')[0]['whatsapp'] ?? ''`. Os textos de uma página, com os iniciais no que faltar, vêm de `cmsPagina()`. Vem sem escapar: mostre com `Cms\e()`. `Cms\numeroCompleto()` devolve o número pronto para o link do WhatsApp, e `Cms\linkDeTelefone()`, o endereço completo do link para ligar.

O campo `mapa` chega ao bloco com `nome`, `abrir` (link) e `incorporar` (endereço para o `<iframe>`). Um link curto do Google (`maps.app.goo.gl`) é aberto pelo servidor ao salvar, então a hospedagem precisa deixar o PHP acessar a internet. Se ela bloquear, use o código de "Incorporar um mapa". Se o site tiver `Content-Security-Policy`, libere `https://www.google.com` em `frame-src`.

O ícone e a imagem da Identidade do site vêm de `cmsIdentidade()`: `'icones'` (32, 180, 192 e 512 => endereço), `'favicon'` (o `.ico`), `'imagem'` (com `src`) e `'nome'` (o nome curto no celular). Sem nada publicado, vêm vazios, e o site usa os arquivos dele. Os ícones ficam em `uploads/identidade/`, com o número da imagem no nome, e voltam sozinhos se a pasta for apagada.

A prévia abre a página inicial. Se o bloco fica em outra, indique em `paginas`, no `inc/painel/config.php`. Para um módulo em que cada item tem a sua página, use `{id}`, como em `'portfolio' => 'portfolio/{id}'`: entra o número do item, ou 0 enquanto ele é novo. O site precisa aceitar ser aberto num quadro do próprio endereço (`X-Frame-Options: SAMEORIGIN`).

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

`npm run lint` verifica a escrita do PHP, do JavaScript e do CSS, com as mesmas regras do Alicerce, e `npm run format` corrige o que der.

`composer test` roda tudo no SQLite e repete no MySQL, se houver um no computador. Usa uma pasta e um banco temporários, apagados no fim.

O JavaScript do painel é testado no Alicerce, com `npm run testar:painel`, que usa um navegador de verdade. Precisa do Green Panel ao lado do Alicerce.

Os testes simulam arquivos falsos, e alguns antivírus estranham. Se os arquivos de `testes/` sumirem, confira a quarentena.

## Versões

O que muda em cada uma está no [CHANGELOG.md](CHANGELOG.md). Cada versão tem uma tag no git, como `v0.18.0`. Antes
do commit de uma versão, `composer versao` grava o `cms/versao.json`; o `composer test` avisa quando ele ficou para
trás.

## Contribuir

O [CONTRIBUTING.md](CONTRIBUTING.md) diz como preparar o computador, as regras e os testes. Para uma falha de segurança, veja o [SECURITY.md](SECURITY.md): não abra issue pública.

## Licença

MIT: veja o [LICENSE](LICENSE). A fonte Space Grotesk, em `cms/admin/assets/fontes/`, usa a licença OFL, que está na mesma pasta.
