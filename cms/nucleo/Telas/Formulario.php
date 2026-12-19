<?php

declare(strict_types=1);

namespace Cms\Telas;

use Cms\Campos;
use Cms\Config;
use Cms\Itens;
use Cms\ItensDoModulo;
use Cms\Modulos;
use Cms\Previa;
use Cms\Telas;

use function Cms\post;
use function Cms\t;

/** O formulário de um item: os campos divididos em seções, a prévia e o que cada seção mostra além dos campos. */
final class Formulario
{
    /**
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    public static function item(array $modulo, int $id): array
    {
        $item = $id ? Itens::um($modulo['tabela'], $id) : Campos::vazio($modulo);
        if (isset($_POST['f'])) { // voltou com erro: mantém o que a pessoa digitou e a versão que ela abriu
            $item = ['versao' => (int) post('versao')] + Campos::enviados($modulo, $item) + $item;
        }
        $paginaDoModulo = Config::painel('paginas', [])[$modulo['slug']] ?? '';
        $enderecoDaPrevia = self::enderecoDaPrevia($modulo, $id);

        return [
            'titulo' => match (true) {
                $modulo['unico'] => $modulo['nome'],
                $id > 0 => ItensDoModulo::nomeDoItem($modulo, $item),
                default => $modulo['novo'] ?: t('titulo.novo', $modulo['singular']),
            },
            'modulo' => $modulo,
            'item' => $item,
            'situacao' => ItensDoModulo::situacao($item, $modulo),
            'previa' => $enderecoDaPrevia($paginaDoModulo),
            'partes' => self::partesDoFormulario($modulo, $enderecoDaPrevia),
            'extras' => self::extrasDasSecoes($modulo, $id),
        ];
    }

    /**
     * O que uma seção mostra além dos campos: o atalho para o conteúdo da página ("conteudo") e a prévia
     * do resultado no Google ("google").
     *
     * @param array<string, mixed> $modulo
     * @return array<string, array{conteudo: array<string, mixed>|null, google: array<string, string>|null}>
     */
    private static function extrasDasSecoes(array $modulo, int $id): array
    {
        $extras = [];
        foreach ($modulo['secoes'] as $nome => $secao) {
            $conteudo = isset($secao['conteudo']) ? Modulos::paraMudar($secao['conteudo']) : null;
            $google = $secao['google'] ?? null;
            $extras[$nome] = [
                'conteudo' => $conteudo ? self::conteudoDaSecao($conteudo) : null,
                'google' => $google ? self::previaDoGoogle($google, $id) : null,
            ];
        }

        return $extras;
    }

    /**
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    private static function conteudoDaSecao(array $modulo): array
    {
        $itens = ItensDoModulo::itens($modulo);
        $noAr = count(array_filter($itens, static fn (array $item): bool => (bool) $item['publicado']));

        return [
            'nome' => $modulo['nome'],
            'icone' => $modulo['icone'],
            'endereco' => Telas::endereco($modulo['slug']),
            'novo' => $modulo['unico'] ? '' : Telas::endereco($modulo['slug'], 0),
            'botaoNovo' => $modulo['novo'] ?: t('botao.novo', $modulo['singular']),
            'resumo' => $modulo['unico'] ? '' : t('texto.publicados', $noAr),
            'pendentes' => Lista::pendentes($itens),
        ];
    }

    /**
     * @param array<string, string> $google titulo e descricao: os campos; titulo_padrao, descricao_padrao e
     *                                      pagina: o que vale com o campo vazio e o endereço da página
     * @return array<string, string>
     */
    private static function previaDoGoogle(array $google, int $id): array
    {
        $site = rtrim(Config::ler('CMS_URL'), '/') ?: 'https://seusite.com.br';
        $pagina = str_replace('{id}', (string) $id, $google['pagina'] ?? '');

        return [
            'titulo' => $google['titulo'] ?? '',
            'descricao' => $google['descricao'] ?? '',
            'tituloPadrao' => $google['titulo_padrao'] ?? '',
            'descricaoPadrao' => $google['descricao_padrao'] ?? '',
            'endereco' => (string) preg_replace('~^https?://~', '', $site . ($pagina === '' ? '' : "/$pagina")),
        ];
    }

    /**
     * Monta o endereço de uma página na prévia. Em "portfolio/{id}", entra o número do item.
     *
     * @param array<string, mixed> $modulo
     * @return callable(string): string
     */
    private static function enderecoDaPrevia(array $modulo, int $id): callable
    {
        $itemNovo = $id === 0 ? ['novo' => $modulo['slug']] : [];
        $parametros = http_build_query(['previa' => Previa::codigo()] + $itemNovo);

        return static fn (string $pagina): string => '../../' . str_replace('{id}', "$id", $pagina) . "?$parametros";
    }

    /**
     * Os campos do formulário, separados pelas seções do módulo. A parte sem nome é a dos campos soltos.
     *
     * @param array<string, mixed> $modulo
     * @param callable(string): string $enderecoDaPrevia
     * @return array<string, array<string, array<string, mixed>>> nome da parte => campos, com o endereço em "previa"
     */
    private static function partesDoFormulario(array $modulo, callable $enderecoDaPrevia): array
    {
        $partes = ['' => []];
        $parteDoCampo = [];
        foreach ($modulo['secoes'] as $nome => $secao) {
            $partes[$nome] = [];
            $parteDoCampo += array_fill_keys($secao['campos'], $nome);
        }
        foreach ($modulo['campos'] as $nome => $campo) {
            $parte = $parteDoCampo[$nome] ?? '';
            $pagina = $campo['pagina'] ?? $modulo['secoes'][$parte]['pagina'] ?? null;
            $partes[$parte][$nome] = $campo + ['previa' => $pagina === null ? '' : $enderecoDaPrevia($pagina)];
        }

        // Uma seção só com o atalho para o conteúdo, sem campos, também fica
        $temConteudo = static fn (array $campos, string $nome): bool => $campos !== []
            || isset($modulo['secoes'][$nome]['conteudo']);

        return array_filter($partes, $temConteudo, ARRAY_FILTER_USE_BOTH);
    }
}
