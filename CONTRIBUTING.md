# Como contribuir

Obrigado por querer ajudar. O Green Panel é um painel em PHP puro, sem framework, pensado para ser lido e aprendido.
Qualquer mudança deve deixar o código tão fácil de entender quanto antes.

## Antes de começar

- Para um erro ou uma ideia, abra uma issue antes do código: assim a gente combina o caminho.
- Para uma falha de segurança, **não abra issue**: siga o [SECURITY.md](SECURITY.md).

## Preparar o computador

- PHP 8.0 ou mais novo, Composer e Node 26 (a versão está no `.nvmrc`)
- `composer install` e `npm install`
- Para os testes no MySQL, um MySQL local (o do XAMPP serve). Sem ele, os testes rodam só no SQLite.

## Ao mudar o código

1. Siga o [guia de código](docs/guia-de-codigo.md): nomes em português e sem abreviar, PHP em cima e HTML embaixo,
   comentários que explicam o porquê, linhas de até 120 letras.
2. Uma mudança de comportamento leva um teste em `testes/`. Um erro corrigido leva o teste que mostraria o erro.
3. Uma migração publicada não muda mais: crie a próxima.
4. Rode e deixe passar:

   ```
   npm run lint
   composer test
   ```

5. Escreva o que mudou no [CHANGELOG.md](CHANGELOG.md), na versão nova, e suba `Config::VERSAO`
   (`cms/nucleo/Config.php`).
6. Rode `composer versao`, que grava o `cms/versao.json` com o resumo de cada arquivo de `cms/`. Sem ele em dia, o
   `composer test` falha.
7. Para publicar pelo botão de atualizar, rode `composer release` e anexe o `.zip` e o `.sig` gerados a um Release
   do GitHub com a tag `v` + versão. A chave privada fica fora do git, em `_backup/chaves/`.

## Versões

O número segue o [Versionamento Semântico](https://semver.org/lang/pt-BR/): `MAIOR.MENOR.CORREÇÃO`.

- **Correção** (0.17.1): conserta algo sem mudar como se usa.
- **Menor** (0.18.0): acrescenta algo, e o que já funcionava continua igual.
- **Maior** (1.0.0): muda algo que obriga os sites a mudar também. Abaixo de 1.0, uma versão menor ainda pode fazer
  isso, e o CHANGELOG avisa.

Cada versão ganha uma tag no git, como `v0.17.0`, no commit que a publica.

## Commits e pull requests

- Um commit por assunto, com a mensagem em português dizendo o que muda para quem usa.
- O commit de uma versão começa pelo número: `0.17.0: Páginas, valores iniciais e conferência dos módulos`.
- No pull request, diga o que muda, por quê e como testou.
