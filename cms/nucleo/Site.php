<?php

declare(strict_types=1);

namespace Cms;

/** O lado do site: mostra os blocos dos módulos. As páginas usam cms/site.php e chamam cms('banner'). */
final class Site
{
    /** O HTML do bloco. Módulo desligado, vazio ou com erro não mostra nada e não quebra a página. */
    public static function bloco(string $slug): string
    {
        $nivel = ob_get_level();
        try {
            $modulo = Banco::conectado() ? Modulos::um($slug) : null; // a falha de conexão já foi para o registro
            if (!$modulo) {
                return '';
            }
            $itens = self::itens($modulo);
            ob_start();
            if ($itens) {
                (static function (array $itens): void {
                    require func_get_arg(1);
                })($itens, Config::raiz("cms/modulos/$slug/site.php"));
            }
            $html = (string) ob_get_clean();

            // A marca diz ao painel que parte da página trocar enquanto a pessoa digita
            return Previa::ativa() ? '<div data-cms="' . e($slug) . "\">$html</div>" : $html;
        } catch (\Throwable $erro) {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
            error_log("cms, bloco $slug: " . $erro);

            return '';
        }
    }

    /**
     * O conteúdo do módulo sem o HTML, para montar outro visual. Com erro, vem vazio e não quebra a página.
     *
     * @return list<array<string, mixed>>
     */
    public static function dados(string $slug): array
    {
        try {
            $modulo = Banco::conectado() ? Modulos::um($slug) : null;

            return $modulo ? self::itens($modulo) : [];
        } catch (\Throwable $erro) {
            error_log("cms, dados de $slug: " . $erro);

            return [];
        }
    }

    /**
     * Itens prontos para mostrar: textos no idioma da página e imagens com endereço e tamanhos.
     *
     * @param array<string, mixed> $modulo
     * @return list<array<string, mixed>>
     */
    private static function itens(array $modulo): array
    {
        $editando = Previa::ativa() && post('m') === $modulo['slug'] ? (int) post('id') : null;
        if ($modulo['janela'] && Previa::ativa() && $editando === null) {
            return []; // cobriria o que a pessoa está editando
        }
        $itens = Itens::noSite($modulo['tabela'], $modulo['datas'][0] ?? 'ordem');
        if ($editando !== null) {
            $itens = self::comEdicao($modulo, $itens, $editando);
        }
        $hoje = date('Y-m-d');
        $visiveis = array_filter($itens, static fn (array $item): bool => ($editando !== null && (int) $item['id'] === $editando)
            || (($item['ativo'] ?? 1) && !Modulos::passou($modulo, $item) && (empty($item['de']) || $item['de'] <= $hoje) && (empty($item['ate']) || $item['ate'] >= $hoje)));

        return array_map(static function (array $item) use ($modulo): array {
            foreach ($modulo['campos'] as $nome => $campo) {
                $item[$nome] ??= null; // coluna nova, antes de alguém abrir o painel e ela ser criada
                if (!empty($campo['traduzir'])) {
                    $item[$nome] = Idiomas::texto($item[$nome]);
                } elseif ($campo['tipo'] === 'imagem') {
                    $item[$nome] = self::imagem((int) $item[$nome]);
                } elseif ($campo['tipo'] === 'imagens') {
                    $item[$nome] = self::fotos($item[$nome]);
                } elseif (in_array($campo['tipo'], ['url', 'rede'], true) && !Campos::linkSeguro((string) $item[$nome])) {
                    $item[$nome] = '';
                }
            }

            return $item;
        }, array_values($visiveis));
    }

    /**
     * Na prévia, põe no lugar do item salvo o que está no formulário aberto, sem gravar.
     *
     * @param array<string, mixed> $modulo
     * @param list<array<string, mixed>> $itens
     * @return list<array<string, mixed>>
     */
    private static function comEdicao(array $modulo, array $itens, int $id): array
    {
        $salvo = ($id ? Itens::um($modulo['tabela'], $id) : null) ?? Campos::vazio($modulo);
        $novo = Campos::enviados($modulo, $salvo) + $salvo;
        if ($modulo['previa'] === 'item') {
            return [$novo];
        }
        $outros = array_filter($itens, static fn (array $item): bool => (int) $item['id'] !== $id);
        $antes = array_filter($outros, static fn (array $item): bool => $id === 0 || $item['ordem'] < $novo['ordem']);

        return [...$antes, $novo, ...array_diff_key($outros, $antes)];
    }

    /** @return array{src: string, srcset: string, largura: int, altura: int}|null */
    public static function imagem(int $id): ?array
    {
        $imagem = $id ? Banco::um('cms_imagens', ['id' => $id]) : null;

        return $imagem ? self::pronta($imagem) : null;
    }

    /**
     * As fotos de um campo de várias, com a legenda no idioma da página.
     *
     * @return list<array<string, mixed>>
     */
    private static function fotos(?string $guardado): array
    {
        $fotos = Campos::abrirFotos($guardado);
        $imagens = array_column(Banco::buscar('cms_imagens', ['id' => array_column($fotos, 'id')]), null, 'id');
        $prontas = [];
        foreach ($fotos as $foto) {
            if (isset($imagens[$foto['id']])) {
                $prontas[] = ['legenda' => Idiomas::texto($foto['legenda'])] + self::pronta($imagens[$foto['id']]);
            }
        }

        return $prontas;
    }

    /**
     * @param array<string, mixed> $imagem
     * @return array{src: string, srcset: string, largura: int, altura: int}
     */
    private static function pronta(array $imagem): array
    {
        $base = self::base();

        return [
            'src' => $base . $imagem['caminho'],
            'srcset' => implode(', ', array_map(static fn (array $v): string => $base . $v['caminho'] . " {$v['largura']}w", Imagens::versoes($imagem))),
            'largura' => (int) $imagem['largura'],
            'altura' => (int) $imagem['altura'],
        ];
    }

    /** Pasta do site no endereço, com barra no fim: "/" num domínio, "/projeto/" no computador. */
    private static function base(): string
    {
        $script = str_replace('\\', '/', (string) realpath((string) $_SERVER['SCRIPT_FILENAME']));
        $raiz = str_replace('\\', '/', (string) realpath(Config::raiz()));
        $dentro = substr($script, strlen($raiz) + 1);

        return substr((string) $_SERVER['SCRIPT_NAME'], 0, -strlen($dentro)) ?: '/';
    }
}
