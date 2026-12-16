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
| `cms/admin/telas/` | o HTML do painel. O visual atual é provisório |
| `cms/nucleo/textos/` | textos da interface, um arquivo por idioma |
| `cms/config.php` | nome e logo do painel, site e idiomas |
| `dados/` | banco SQLite e códigos. **Nunca envie por FTP**: apagaria o conteúdo do cliente |
| `uploads/` | imagens enviadas. Também não envie por FTP |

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
