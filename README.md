# Green Panel

CMS modular em PHP (8.0 ou mais novo), com SQLite ou MySQL. Sobe por FTP junto com o site, sem instalar nada na hospedagem.

## Abrir no computador

1. `composer install`
2. Copie `mail/.env.example` para `mail/.env`. Sem ele, o painel usa SQLite.
3. Abra `cms/admin/` no navegador. No primeiro acesso ele pede o código que está em `dados/primeiro-acesso.txt`.

## Pastas

| Pasta | O que tem |
| --- | --- |
| `cms/nucleo/` | banco, login, idiomas, imagens, rascunho e registro. Igual em todos os sites |
| `cms/modulos/` | um módulo por pasta, com as tabelas em `migracoes/` |
| `cms/admin/telas/` | o HTML do painel |
| `cms/nucleo/textos/` | textos da interface, um arquivo por idioma |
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

- `modulo.php`: nome, tabela e campos. O formulário, a lista e a prévia saem daqui. Tipos de campo: `texto`, `texto_longo`, `url`, `email`, `telefone`, `rede` (perfil de rede social, com a opção `base`), `imagem`, `imagens` (várias fotos, com legenda e ordem), `data`, `hora`, `escolha` (lista de `opcoes`) e `sim_nao`. Opções: `rotulo`, `ajuda`, `obrigatorio`, `max`, `traduzir` e `padrao`. Com `'unico' => true`, o módulo guarda um item só e abre direto no formulário, como o de Contato. As outras opções do módulo, como a ordem por data da Agenda e a janela do Pop-up, estão no começo de `cms/nucleo/Modulos.php`.
- `migracoes/001_criar.php`: a tabela, com uma coluna por campo e mais `ordem`.
- `site.php`: o HTML do bloco. Recebe `$itens` com os textos já no idioma da página.

## Mostrar no site

No começo da página, `require __DIR__ . '/cms/site.php';`. No lugar do bloco, `<?= cms('banner') ?>`. O `index.php` deste projeto é um exemplo.

Para usar um dado fora do bloco, como o WhatsApp num botão do topo, `cmsDados('contato')[0]['whatsapp'] ?? ''`. Vem sem escapar: mostre com `Cms\e()`. `Cms\telefone()` devolve o número pronto para o link.

A prévia abre a página inicial. Se o bloco fica em outra, indique em `paginas`, no `cms/config.php`. O site precisa aceitar ser aberto num quadro do próprio endereço (`X-Frame-Options: SAMEORIGIN`).

## Regras

- Módulos gravam com `Itens` e leem no site com `Itens::noSite()`, que só devolve o que foi publicado. Na prévia, devolve também os rascunhos.
- Coluna `traduzivel` guarda um valor por idioma. Use `Idiomas::juntar()` para gravar e `Idiomas::texto()` para mostrar.
- Uma migração publicada não muda mais: crie a próxima.
- No site, preencha `CMS_URL` no `mail/.env`, senão a recuperação de senha não envia o link.
- As pastas privadas são protegidas por `.htaccess`. Numa hospedagem sem suporte a ele (Nginx puro), bloqueie `dados/`, `mail/` e `vendor/` na configuração do servidor.

## Testes

`composer test` roda tudo no SQLite e repete no MySQL, se houver um no computador. Usa uma pasta e um banco temporários, apagados no fim.

Os testes simulam arquivos falsos, e alguns antivírus estranham. Se os arquivos de `testes/` sumirem, confira a quarentena.

## Licença

MIT: veja `LICENSE`. A fonte Space Grotesk, em `cms/admin/assets/fontes/`, usa a licença OFL, que está na mesma pasta.
