# Mudanças

O número fica em `Config::VERSAO` e aparece na tela Módulos. Abaixo de 1.0, o painel ainda não foi usado num site publicado.

## 0.22.1 - 2026-12-28

- **Atualizar o painel, texto:** depois de uma busca sem versão publicada, a tela não diz mais que “ainda não
  foi feita uma busca”. Ela só orienta a usar o botão, e a mensagem do GitHub diz que não há versão publicada.

## 0.22.0 - 2026-12-28

Atualizar o painel pelo próprio painel, com uma release assinada do GitHub.

- **Administração → Atualizar o painel:** o administrador procura a última release de `gabTaves/green-panel`,
  vê a versão e as notas e manda baixar e instalar. O `.zip` e a `.sig` são conferidos com a chave pública
  `cms/chave-publica-das-atualizacoes.pem` (RSA-SHA256) antes de qualquer troca.
- **Antes e volta:** guarda o banco e a pasta `cms/` antiga em `dados/atualizacoes/`; se a troca da pasta
  falhar, a antiga volta ao lugar. As migrações do banco rodam na abertura seguinte do painel.
- **Recusas:** assinatura errada, pacote de outro contrato, versão que não é mais nova, site anterior à 0.20.0
  e pasta `cms/` diferente do `cms/versao.json`. Nesses casos nada é trocado.
- **Publicar:** `composer release` monta o zip e a assinatura em `_backup/releases/`; a chave privada fica fora
  do git, em `_backup/chaves/`. Extensão `openssl` (e cURL ou `allow_url_fopen`) para o botão.
- **Testes:** leitura da release, assinatura, contrato, troca da pasta, cópia do banco e da `cms/`, e a tela
  nova nos testes do painel.

## 0.21.0 - 2026-12-19

A ponte com o Alicerce 5: o site fala com o painel só por `cms/alicerce.php`.

- **Ponte:** `cms/alicerce.php` reúne o que o site do Alicerce usa do painel (`doPainel()`, `comPainel()`,
  `naPrevia()`, `marca()`, `comMarca()`, `enderecoDoEnv()`, `identidadeDoPainel()`, `MODULO_DO_BLOCO`,
  `DADOS_DA_PAGINA` e `conferirContrato()`). O `inc/painel.php` do site fica só escolhendo a ponte; sem painel,
  as versões vazias vêm de `inc/sem-painel.php`.
- **Contrato:** `Config::CONTRATO = 2` e `Config::CONTRATO_MINIMO = 1`; os dois vão para `cms/versao.json`. O
  painel ainda cumpre o contrato 1 (Alicerce 4.0 a 4.3) e o 2 (Alicerce 5.0). Um site de outro contrato recebe
  um aviso, e o `npm run painel` do Alicerce 5 recusa instalar um painel que não o cumpra.
- **Blocos de exemplo:** o HTML dos blocos padrão saiu de `cms/modulos/<nome>/site.php` para
  `cms/exemplos/<nome>.php`. Num site sem Alicerce, `cms('banner')` usa `inc/painel/blocos/banner.php`, depois o
  `site.php` do módulo (como antes) e, por fim, o exemplo; `Cms\Lugares::bloco()` escolhe.
- **README:** tabela de compatibilidade com o Alicerce e o que o `npm run painel` faz com a ponte.
- **Testes:** `testes/painel/ponte.php` cobre a ponte, os contratos e os blocos sem Alicerce. O
  `composer test` também confere os dois contratos no `cms/versao.json`.
- Par compatível: Alicerce 5.0.0; o 4.x continua atendido pelo contrato 1.

## 0.20.0 - 2026-12-18

Atualização segura: `cms/` passa a ser só do painel, trocada inteira a cada versão.

- **O que é do site sai de `cms/`:** o `config.php` vai para `inc/painel/config.php`, e os módulos do site, para
  `inc/painel/modulos/`. Um módulo lá com o nome de um padrão vale no lugar dele. O modelo do config virou
  `cms/config.exemplo.php`. Quem sabe os lugares é `Cms\Lugares`; `Config`, `Modulos`, `Migracoes` e `Site` usam.
- **Sites antigos:** o painel ainda lê o `cms/config.php` e os módulos próprios em `cms/modulos/`, e a tela Módulos
  avisa o administrador. O `npm run painel` do Alicerce 4.3.0 muda tudo de lugar.
- **`cms/versao.json`:** a versão, o contrato (provisório, 1) e o sha256 de cada arquivo de `cms/`, com a quebra de
  linha dos textos contada como `\n` (o FTP no modo texto troca). Gerado por `composer versao` (`tools/versao.php`);
  o `composer test` falha se ele estiver atrasado. Quem lê é `Cms\Versao`.
- **Tela Módulos:** compara os arquivos do servidor com o `cms/versao.json` e avisa do que falta, sobra ou está
  diferente, como numa subida pela metade.
- A lista `'modulos'` passa a ser o jeito de tirar um módulo padrão do site: a pasta dele continua em `cms/modulos/`.
- **Testes:** "Versão do painel" (o arquivo em dia e a quebra de linha), "Lugar do que é do site" e os avisos da
  tela Módulos. O módulo de exemplo dos testes fica em `inc/painel/modulos/`.
- Par compatível: Alicerce 4.3.0.

## 0.19.0 - 2026-12-18

- **Identidade do site:** módulo padrão novo, em `cms/modulos/identidade/` (`'unico' => true`), com o ícone do site
  (PNG ou JPG quadrado, de pelo menos 512 x 512), o nome curto no celular e a imagem de compartilhamento (pelo menos
  1200 x 630). Ao publicar, `Cms\Identidade` gera em `uploads/identidade/` o ícone em 32, 180, 192 e 512 e um
  `favicon.ico` de 32 (um PNG dentro do `.ico`). O nome leva o número da imagem: trocar o ícone muda o endereço. Os
  de ícones antigos são apagados, e os que faltarem voltam na próxima visita ao site. O site lê com `cmsIdentidade()`.
- **Módulo só do administrador:** opção nova `'papel' => 'administrador'` no `modulo.php`. O editor não vê o módulo
  no menu nem no Início, e a tela e o publicar respondem como módulo que não existe. O site lê do mesmo jeito.
  `Modulos::conferir()` avisa outro valor. Novos: `Modulos::doUsuario()`, `paraMudar()` e `podeMudar()`.
- **Exigências de imagem:** um campo `imagem` aceita `'quadrada' => true`, `'minimo' => [largura, altura]` e
  `'formatos' => ['png', 'jpg']`, conferidos por `Cms\ImagemExigida` na imagem já guardada (também a escolhida em
  Imagens), com o aviso dizendo o tamanho que ela tem.
- `uploads/.htaccess` abre também `uploads/identidade/` e arquivos `.ico`. O painel troca o de sites que já existem
  no primeiro acesso.
- A preparação dos valores dos campos saiu de `Campos` para `Cms\ValoresDosCampos`, para o `Campos.php` ficar abaixo
  de 300 linhas.
- Par compatível: Alicerce 4.2.0.

## 0.18.1 - 2026-12-18

Só organização, sem mudar o que o painel faz: um assunto por arquivo, em até cerca de 250 linhas.

- **Telas:** `Cms\Telas` só escolhe a tela (`dados()`, `endereco()`, `moduloEItem()`, `volta()`). As partes ficam em
  `cms/nucleo/Telas/`: `Inicio`, `Lista` (módulo, grupo e página), `Formulario` (item) e `Conta` (usuário, e-mail,
  integrações, Site no ar, registro e redefinir a senha).
- **Módulos:** a conferência do `modulo.php` foi para `Cms\Conferencia` e os itens (situação, ordem, nome, foto) para
  `Cms\ItensDoModulo`. `Modulos::conferir()` continua funcionando e `Modulos::PADRAO` ficou pública.
- **Banco:** criar tabela, coluna e índice foi para `Cms\Esquema`, e abrir a conexão para `Cms\Conexao`.
  `Banco::criarTabela()`, `criarColuna()`, `colunas()` e `tabelas()` continuam funcionando, para as migrações.
- **CSS:** o `cms/admin/painel.css` virou 14 partes em `cms/admin/css/` (base, marca, menu, entrada, formularios,
  selo, inicio, lista, editor, telas, telas-pequenas, conteudo, google, no-ar), ligadas em ordem pelo
  `telas/_base.php`, cada uma com `?v=`. O `npm run painel` do Alicerce 4.1.1 apaga o `painel.css` antigo.
- **Testes:** `testes/nucleo.php` e `testes/painel.php` viraram as pastas `testes/nucleo/` e `testes/painel/`, um
  arquivo por área, com as mesmas verificações. O `composer test` agora avisa arquivo de código com mais de 300
  linhas (os textos dos idiomas ficam de fora).
- **Guia de código:** nova regra "Arquivos: um assunto por arquivo".
- Par compatível: Alicerce 4.1.1.

## 0.18.0 - 2026-12-18

- **Cópia antes de atualizar:** quando há migração pendente, o painel copia o banco antes de aplicá-la, mesmo que a
  cópia do dia já tenha sido feita. O arquivo é `dados/copias/antes-da-0.18.0-<dia>-<hora>.sqlite` (`.sql` no
  MySQL), fica fora das 7 diárias e o painel guarda as 3 últimas. A tela Cópias diz qual é cada uma ("Cópia do dia"
  ou "Antes de atualizar para 0.18.0"). Novos: `Migracoes::pendentes()` e `Copias::antesDeAtualizar()`.
- **Registro da atualização:** a versão instalada fica em `cms_ajustes`, na chave `versao_do_painel`. Quando a versão
  do código é outra, o Registro anota, como Sistema, "Painel atualizado de 0.17.1 para 0.18.0" (num site que veio de
  antes desta versão, só "Painel atualizado para 0.18.0"). Quem cuida disso é o `Cms\Atualizacao`, chamado em
  `Painel::atender()`; as migrações só rodam quando há alguma pendente.
- **README:** a parte "Atualizar" explica a versão fechada exigida pelo `npm run painel` do Alicerce 4.1.0 e que,
  depois de subir, é preciso abrir `/cms/admin/` para o banco ser atualizado.
- Par compatível: Alicerce 4.1.0.

## 0.17.1 - 2026-12-17

- O texto do link da equipe, em Site no ar, explica que ele vale até ser desativado e que cada vez que alguém abre
  conta mais 30 dias naquele navegador.
- Integrações avisa que, com um trecho de código, a página aceita só os scripts dele e os que ele carregar. A regra
  fica no Alicerce, a partir da 3.4.1.
- Um painel instalado e ainda sem banco não grava mais uma linha no log a cada página, além do erro da conexão.
- O menu da lateral saiu do `Telas.php` para o `Menu.php`. Quem montava a tela chama `Menu::grupos()`.
- **README:** visão geral, requisitos completos e os caminhos e comandos do Alicerce; manutenção e
  Integrações atualizadas para o que a 3.4.1/4.0.0 já faz.
- **Foto do celular:** o `srcset` de uma foto cujo caminho tem espaço agora usa `%20`, como no Alicerce
  (`fonteParaCelular()`, em `cms/nucleo/html.php`).
- **GitHub:** `.github` com a verificação a cada envio e o Dependabot; `AGENTS.md` no `.gitignore`.
- **Histórico:** o repositório no GitHub foi recomeçado em 17/12/2026, com um commit só. Este changelog
  guarda a história das versões anteriores (0.11 a 0.17); as tags antigas não vêm no histórico novo.

## 0.17.0 - 2026-12-17

- **Páginas:** `Cms\Paginas` junta o que toda página do painel repete. `Paginas::camposDeSeo()` dá os campos de SEO,
  `Paginas::secaoDeSeo('contato', 'Contato')` dá a seção com a prévia do Google, e `Paginas::mostrar('Mostrar o
  mapa')`, o campo que esconde uma parte da página. O título padrão do Google usa o `site` do `cms/config.php`.
- **Valores iniciais:** com `'iniciais' => 'inc/textos-iniciais.php'` no `cms/config.php`, o formulário de cada
  módulo abre com os valores desse arquivo, um grupo por módulo. No site, `cmsPagina('pagina_contato')` devolve o
  publicado e, no que faltar, os iniciais. `cmsSeo()` devolve o SEO de uma página, com o de um item por cima.
- **Conferência dos módulos:** ao ler um `modulo.php`, o painel avisa de opção ou tipo de campo que não existe, com o
  nome parecido (`'unica'`: "Quis dizer 'unico'?"), e de campo citado que falta. `Modulos::conferir()` devolve a
  lista.
- `Itens::criarPublicado()` cria um item já publicado, para migrações e conteúdo inicial. `Banco::colunas()` ficou
  pública.
- Contato ganha o campo do Vimeo.

## 0.16.0 - 2026-12-17

- Em Site no ar, com o site em manutenção, o administrador cria um link para a equipe conferir. Quem abre o link vê
  o site por 30 dias, sem entrar no painel. Ao desativar, o link para de funcionar para todos.

## 0.15.1 - 2026-12-17

- O aviso de arquivos privados abertos aparecia sem motivo com o site em manutenção: o bloqueio redireciona para a
  página inicial, e a conferência seguia o redirecionamento.

## 0.15.0 - 2026-12-17

- Os módulos de um `grupo` viram um item só no menu, como "Páginas", que abre a lista deles com a situação de cada um.
- Com `'dentro' => 'pagina_x'`, um conteúdo, como os projetos, sai do menu e é mudado pela página em que aparece. Numa seção da página, `'conteudo' => 'portfolio'` mostra o atalho com a contagem e o botão de criar. A lista do conteúdo volta para a página.
- Com `'google' => [...]` numa seção, ela mostra como a página pode aparecer no Google, com a contagem de letras, enquanto a pessoa digita.
- **Integrações:** ficam no banco, na tabela `cms_ajustes` (a migração traz o que estava no `mail/.env`). Ganham dois trechos de código, para o começo do `<head>` e o fim do `<body>`.

## 0.14.0 - 2026-12-17

- Com `grupo` no `modulo.php`, os módulos ganham uma categoria própria no menu, antes do Conteúdo, como "Páginas". Eles saem dos cartões do Início.
- **Integrações:** o administrador preenche o código do Google (Analytics, Tag Manager ou Ads), o Pixel da Meta e a verificação do Search Console. Ficam no `mail/.env`, e o site lê com `cmsIntegracoes()`.
- Os testes no navegador desligam o OPcache: no PHP 8.5, ele guardava o `modulo.php` mudado pelo teste.

## 0.13.0 - 2026-12-17

- **Prévia:** ao clicar num campo, ela abre a página em que ele aparece, rola até lá e faz um contorno em volta. O site marca os elementos com `Previa::marca()`. Sem as marcas, destaca o bloco inteiro.
- A prévia de um item pode abrir a página dele, com `{id}` em `paginas`. Enquanto a pessoa digita, só muda o que está diferente: um vídeo na página não recomeça.
- **Seções:** com `secoes` no `modulo.php`, um formulário longo vira partes que abrem e fecham.
- **Início:** uma lista mostra o que falta preencher, publicar e configurar.
- **Listas:** linhas mais baixas. Com `atalho`, um botão liga e desliga um campo sem abrir o item.
- **Registro:** mostra o nome do item e tem filtro por pessoa.
- Numa tela pequena, a prévia abre por cima do formulário, no botão "Ver prévia".
- A opção `novo` troca o texto do botão de criar: "Nova vaga" no lugar de "Novo vaga".
- Ícones `trabalho` e `escudo`, e `foto_inteira` para logos não serem cortados no Início.

## 0.12.0 - 2026-12-17

- O menu é separado em Conteúdo, Site e Administração. O editor vê só o Conteúdo.
- O nome de quem entrou e o botão Sair ficam sempre à vista, mesmo com muitos módulos.
- No celular, o menu abre num botão, com os itens um embaixo do outro. Antes era uma faixa que rolava para o lado.

## 0.11.0 - 2026-12-17

- **Site no ar:** com uma página na pasta `manutencao/`, o administrador põe o site no ar ou em manutenção com um botão. Na manutenção, os visitantes veem essa página, e quem entrou no painel vê o site.
- **E-mail:** o administrador configura o SMTP, quem recebe os contatos e o endereço do site, e envia um teste. Fica no `mail/.env`, sem precisar abrir o arquivo. A senha nunca aparece na tela nem no Registro.

## 0.10.0 - 2026-12-16

- O Registro mostra quem entrou e quem não conseguiu, com o IP. O e-mail digitado errado não é guardado.
- Ninguém trava a conta de outra pessoa só com o e-mail dela: 5 erros bloqueiam a conta naquele IP, e 20 tentativas, o IP. Com muitos erros vindos de lugares diferentes, a conta só fica mais lenta.
- O Registro guarda as mudanças por 1 ano e os acessos por 180 dias. Uma mudança apagada do Registro não pode mais ser desfeita.
- A tela Registro abre mais rápido, e as tabelas têm título em todas as colunas.

## 0.9.3 - 2026-12-16

- Testado no PHP 8.0, 8.3 e 8.5, sem avisos. No 8.5, duas opções do MySQL e o `curl_close` estavam obsoletos.
- Os testes do painel agora enxergam os avisos do PHP mesmo quando o `php.ini` não os registra.

## 0.9.2 - 2026-12-16

- Depois de atualizar o painel, o navegador usa o CSS e o JavaScript novos na hora.
- Apagar uma imagem pede confirmação.
- Links para ligar funcionam com 0800, 4004 e números sem DDD.
- Erros do PHP nunca aparecem na tela do painel, só no registro do servidor.

## 0.9.1 - 2026-12-16

- O site busca todas as fotos de um módulo numa consulta só, e a lista de módulos desligados, uma vez por página.
- As letras do painel acompanham o tamanho de fonte escolhido no navegador.

## 0.9.0 - 2026-12-16

Primeira versão com número.

- Cópias de segurança: uma do banco por dia e, para baixar, o banco com as fotos.
- Todas as imagens e todo o registro aparecem, divididos em páginas.
- Aviso para o administrador quando a hospedagem deixa abrir os arquivos privados, e segunda trava nos `.htaccess`.
- Telefone com o código do país e sem `+` gera o link certo.
- Verificação do código com `npm run lint`. Precisa do Node 26, como o esqueleto de site. O painel em si não usa Node.

Para quem tem módulos próprios:

- `Cms\imagem()` agora é `Cms\foto($imagem, $alt, $tamanho, $celular, $atributos)`. No lugar de `adiar: false`, use `['loading' => 'eager']`.
- `Cms\telefone()` agora é `Cms\numeroCompleto()`.
- A tabela de um módulo precisa começar com `mod_`.
