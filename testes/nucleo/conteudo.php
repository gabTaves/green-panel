<?php

declare(strict_types=1);

use Cms\Banco;
use Cms\Conflito;
use Cms\Idiomas;
use Cms\Itens;
use Cms\Previa;

/** Idiomas, rascunho e publicação, e as marcas da prévia. */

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
