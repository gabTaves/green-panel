# Segurança

## Versões que recebem correção

Só a versão mais nova. Antes de 1.0, as correções de segurança saem numa versão nova, e o CHANGELOG diz o que
mudou e o que fazer nos sites.

## Como avisar de uma falha

Não abra uma issue pública: ela mostraria a falha antes de existir a correção.

Use o aviso privado do GitHub, na aba **Security** do repositório, em **Report a vulnerability**. Conte:

- o que a falha permite (ver dados, entrar sem senha, mudar conteúdo, apagar arquivos...)
- os passos para repetir, com a versão do Green Panel (aparece na tela Módulos) e do PHP
- se você já sabe, onde está no código

Você recebe uma resposta em até 7 dias. Depois da correção publicada, a falha é descrita no CHANGELOG, com o seu
nome, se quiser.

## O que o painel já faz

Para quem for procurar falhas, o que existe hoje:

- senhas com `password_hash`, sessão renovada ao entrar e derrubada ao trocar a senha
- token contra envio de formulário por outro site (CSRF) em todas as ações
- limite de tentativas de entrada e de recuperação de senha
- consultas ao banco só com parâmetros, e nomes de tabela e coluna conferidos
- envio de imagem conferido pelo conteúdo, não pelo nome, e pastas privadas bloqueadas pelo `.htaccess`
- registro de quem mudou o quê, por 1 ano, e dos acessos, por 180 dias
