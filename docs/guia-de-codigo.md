# Guia de código

Regras para o código ser fácil de ler, aprender, mudar e reaproveitar. Em dúvida, escolha o jeito que outra pessoa entende sem explicação.

## Arquivos: um assunto por arquivo

- Cada arquivo cuida de um assunto, e o nome diz qual: `Copias.php`, `css/lista.css`, `testes/painel/copias.php`.
- Até cerca de 250 linhas. Passou disso, procure as partes que já têm um comentário de título: cada uma pode virar
  um arquivo. Uma classe grande vira uma pasta com o mesmo nome, como `cms/nucleo/Telas/`.
- Quem já chama uma função continua chamando pelo mesmo nome. Se ela mudar de classe, a antiga passa para a nova,
  como `Banco::criarTabela()`, que as migrações dos sites usam.
- `composer test` avisa quando um arquivo de código passa de 300 linhas. Os textos da interface (`cms/nucleo/textos/`)
  ficam de fora: são uma lista, fácil de achar pela chave.

## Modelos: PHP em cima, HTML embaixo

Vale para os blocos (`site.php` de cada módulo, em `cms/modulos/` ou `inc/painel/modulos/`) e para as telas (`cms/admin/telas/`).

1. Um comentário curto diz o que o arquivo mostra.
2. Os dados viram variáveis com nomes claros, no topo do arquivo ou do `foreach`.
3. O HTML só mostra essas variáveis.

Evite:

```php
<a href="<?= e($b['link']) ?>"<?= $b['alt'] === '' ? ' aria-label="Saiba mais"' : '' ?>><?= $b['foto'] ? '<img src="' . e($b['foto']) . '">' : '' ?></a>
```

Prefira:

```php
<?php
$rotulo = $banner['alt'] === '' ? 'Saiba mais' : null;
$foto = foto($banner['imagem'], $banner['alt']);
?>
<a <?= atributos(['href' => $banner['link'], 'aria-label' => $rotulo]) ?>><?= $foto ?></a>
```

### Regras do HTML

- Use `if: endif;` e `foreach: endforeach;`. Chaves perdidas no meio do HTML são difíceis de casar.
- A linha do `if` fica alinhada com a tag que está em volta, e o conteúdo, um nível para dentro.
- Um ternário pode escolher um texto, mas não montar uma tag. Para um pedaço que aparece ou não, use `if`.
- Tag longa: um atributo por linha, com `atributos([...])`. Valor `null` ou `false` tira o atributo.
- Todo texto passa por `e()`. Se a pessoa pode quebrar linhas, por `linhas()`.

### Peças prontas

| Função | Para quê |
| --- | --- |
| `e($texto)` | mostrar um texto com segurança |
| `linhas($texto)` | o mesmo, mantendo as quebras de linha |
| `atributos([...])` | atributos de uma tag, já escapados |
| `foto($imagem, $alt, $tamanho, $celular)` | foto que se adapta à tela, com versão para celular |
| `parte('_nome', [...])` | incluir um pedaço de tela, só com os dados que ele recebe |
| `camposEscondidos([...])` | campos escondidos e proteção dos formulários do painel |

Elas ficam em `cms/nucleo/html.php`, com exemplos. Um HTML repetido em dois lugares vira uma função ou uma `parte()`.

## PHP

- Uma função faz uma coisa, e o nome diz qual: `juntarFotos()`, `podeEntrar()`.
- Responda os casos simples primeiro e saia com `return`. O caminho principal fica sem degraus de `if`.
- Condição comprida ganha nome: `$soImagem = ...; if ($soImagem)`.
- Arrays com mais de três itens, ou que passam da linha, ficam um item por linha.
- Nomes em português, sem abreviar: `$banner`, não `$b`.
- Linhas com até 120 letras.

## JavaScript e CSS

- Cada arquivo de `cms/admin/js/` cuida de um assunto, e `painel.js` liga todos.
- O JavaScript acha os elementos por atributos `data-...`. As classes são só para o visual.
- Tamanho de letra em `rem`, para acompanhar a escolha de quem usa: `0.875rem` são 14 pixels no tamanho padrão.
- No CSS, uma declaração por linha, e o nome inteiro da classe. No SCSS de um site, `.banner-texto`, e não `&-texto`.

## Comentários

Explique o porquê, não o que já se lê no código.

```php
$i++; // soma um                                       não ajuda
$versao++; // quem abriu antes não salva por cima      ajuda
```

## Conferir

`npm run lint` confere a escrita. `composer test` roda os testes e aponta linhas longas, chaves misturadas com HTML e arquivos com mais de 300 linhas.
