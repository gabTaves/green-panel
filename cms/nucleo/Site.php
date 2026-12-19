<?php

declare(strict_types=1);

namespace Cms;

/**
 * O lado do site: mostra os blocos dos módulos. As páginas usam cms/site.php e chamam cms('banner').
 * Módulo desligado, vazio ou com erro não mostra nada e não quebra a página.
 */
final class Site
{
    /** O HTML do bloco. */
    public static function bloco(string $slug): string
    {
        return self::semQuebrar("bloco $slug", '', static function () use ($slug): string {
            $modulo = self::modulo($slug);
            if (!$modulo) {
                return '';
            }
            $itens = self::itens($modulo);
            $html = $itens ? self::montar($slug, $itens) : '';

            // A marca diz ao painel que parte da página trocar enquanto a pessoa digita
            return Previa::ativa() ? '<div data-cms="' . e($slug) . "\">$html</div>" : $html;
        });
    }

    /**
     * O conteúdo do módulo sem o HTML, para montar outro visual.
     *
     * @return list<array<string, mixed>>
     */
    public static function dados(string $slug): array
    {
        return self::semQuebrar("dados de $slug", [], static function () use ($slug): array {
            $modulo = self::modulo($slug);

            return $modulo ? self::itens($modulo) : [];
        });
    }

    /** @return array{src: string, srcset: string, largura: int, altura: int}|null */
    public static function imagem(int $id): ?array
    {
        $imagem = $id ? Banco::um('cms_imagens', ['id' => $id]) : null;

        return $imagem ? self::comEnderecos($imagem) : null;
    }

    /** Faz a tarefa ou, se algo falhar, anota no registro de erros do PHP e devolve o valor de reserva. */
    private static function semQuebrar(string $oQue, mixed $reserva, callable $tarefa): mixed
    {
        $nivel = ob_get_level();
        try {
            return $tarefa();
        } catch (\Throwable $erro) {
            while (ob_get_level() > $nivel) {
                ob_end_clean(); // descarta o HTML que ficou pela metade
            }
            error_log("cms, $oQue: " . $erro);

            return $reserva;
        }
    }

    /** @return array<string, mixed>|null */
    private static function modulo(string $slug): ?array
    {
        // Sem conexão não há o que mostrar, e a falha já foi para o registro em cms/site.php
        return Banco::conectado() ? Modulos::um($slug) : null;
    }

    /** @param list<array<string, mixed>> $itens */
    private static function montar(string $slug, array $itens): string
    {
        $arquivo = Lugares::bloco($slug);
        if ($arquivo === '') {
            return '';
        }
        ob_start();
        // Função à parte: as variáveis do bloco não se misturam com as daqui
        (static function () use ($arquivo, $itens): void {
            require Config::raiz($arquivo);
        })();

        return (string) ob_get_clean();
    }

    /**
     * Itens prontos para mostrar: textos no idioma da página e imagens com endereço e tamanhos.
     *
     * @param array<string, mixed> $modulo
     * @return list<array<string, mixed>>
     */
    private static function itens(array $modulo): array
    {
        $emEdicao = self::emEdicao($modulo);
        if ($modulo['janela'] && Previa::ativa() && $emEdicao === null) {
            return []; // cobriria o que a pessoa está editando
        }
        $itens = Itens::noSite($modulo['tabela'], ItensDoModulo::ordem($modulo));
        if ($emEdicao !== null) {
            $itens = self::comEdicao($modulo, $itens, $emEdicao);
        }
        // O item em edição aparece mesmo fora do período ou desligado
        $aparece = static fn (array $item): bool => (int) $item['id'] === $emEdicao || self::noAr($modulo, $item);

        $noSite = array_values(array_filter($itens, $aparece));
        $imagens = self::imagensDosItens($modulo, $noSite);

        return array_map(static fn (array $item): array => self::pronto($modulo, $item, $imagens), $noSite);
    }

    /**
     * Todas as imagens dos itens, numa consulta só.
     *
     * @param array<string, mixed> $modulo
     * @param list<array<string, mixed>> $itens
     * @return array<int, array<string, mixed>> número da imagem => endereço e tamanhos
     */
    private static function imagensDosItens(array $modulo, array $itens): array
    {
        $numeros = [];
        foreach ($itens as $item) {
            foreach ($modulo['campos'] as $nome => $campo) {
                array_push($numeros, ...ItensDoModulo::imagensDoCampo($campo, $item[$nome] ?? null));
            }
        }
        $numeros = array_values(array_unique(array_filter($numeros)));
        $linhas = $numeros ? Banco::buscar('cms_imagens', ['id' => $numeros]) : [];

        return array_map([self::class, 'comEnderecos'], array_column($linhas, null, 'id'));
    }

    /**
     * O número do item aberto no painel, quando a prévia pede este módulo. Item novo é 0. Fora da prévia, null.
     * A página abre primeiro sem o formulário: nessa hora, um item novo vem em "novo", no endereço.
     *
     * @param array<string, mixed> $modulo
     */
    private static function emEdicao(array $modulo): ?int
    {
        if (!Previa::ativa()) {
            return null;
        }
        if (post('m') === $modulo['slug']) {
            return (int) post('id');
        }

        return pedido('novo') === $modulo['slug'] ? 0 : null;
    }

    /**
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     */
    private static function noAr(array $modulo, array $item): bool
    {
        $hoje = date('Y-m-d');
        $ligado = (bool) ($item['ativo'] ?? 1);
        $comecou = empty($item['de']) || $item['de'] <= $hoje;
        $terminou = (!empty($item['ate']) && $item['ate'] < $hoje) || ItensDoModulo::passou($modulo, $item);

        return $ligado && $comecou && !$terminou;
    }

    /**
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     * @param array<int, array<string, mixed>> $imagens de imagensDosItens()
     * @return array<string, mixed>
     */
    private static function pronto(array $modulo, array $item, array $imagens): array
    {
        foreach ($modulo['campos'] as $nome => $campo) {
            // Uma coluna nova só é criada quando alguém abre o painel: até lá, vale null
            $valor = $item[$nome] ?? null;
            $item[$nome] = match (true) {
                !empty($campo['traduzir']) => Idiomas::texto($valor),
                $campo['tipo'] === 'imagem' => $imagens[(int) $valor] ?? null,
                $campo['tipo'] === 'imagens' => self::fotos($valor, $imagens),
                $campo['tipo'] === 'mapa' => Mapa::ler((string) $valor),
                in_array($campo['tipo'], ['url', 'rede'], true) => self::link((string) $valor),
                default => $valor,
            };
        }

        return $item;
    }

    /** Confere de novo na saída, para o caso de um link ter entrado no banco por outro caminho. */
    private static function link(string $link): string
    {
        return Campos::linkSeguro($link) ? $link : '';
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
        $editado = Campos::enviados($modulo, $salvo) + $salvo;
        if (!isset($_POST['f'])) { // ainda sem o formulário: valem os valores iniciais
            $editado = array_filter($salvo, static fn (mixed $valor): bool => $valor !== null) + $editado;
        }
        if ($modulo['previa'] === 'item') {
            return [$editado];
        }
        $outros = array_filter($itens, static fn (array $item): bool => (int) $item['id'] !== $id);
        $vemAntes = static fn (array $item): bool => $id === 0 || $item['ordem'] < $editado['ordem'];
        $antes = array_filter($outros, $vemAntes);
        $depois = array_diff_key($outros, $antes);

        return [...$antes, $editado, ...$depois];
    }

    /**
     * As fotos de um campo de várias, com a legenda no idioma da página.
     *
     * @param array<int, array<string, mixed>> $imagens de imagensDosItens()
     * @return list<array<string, mixed>>
     */
    private static function fotos(?string $guardado, array $imagens): array
    {
        $prontas = [];
        foreach (Fotos::abrir($guardado) as $foto) {
            $imagem = $imagens[$foto['id']] ?? null;
            if ($imagem) {
                $prontas[] = ['legenda' => Idiomas::texto($foto['legenda'])] + $imagem;
            }
        }

        return $prontas;
    }

    /**
     * @param array<string, mixed> $imagem linha de cms_imagens
     * @return array{src: string, srcset: string, largura: int, altura: int}
     */
    private static function comEnderecos(array $imagem): array
    {
        $base = self::base();
        $versoes = [];
        foreach (Imagens::versoes($imagem) as $versao) {
            $versoes[] = "$base{$versao['caminho']} {$versao['largura']}w";
        }

        return [
            'src' => $base . $imagem['caminho'],
            'srcset' => implode(', ', $versoes),
            'largura' => (int) $imagem['largura'],
            'altura' => (int) $imagem['altura'],
        ];
    }

    /** Pasta do site no endereço, com barra no fim: "/" num domínio, "/projeto/" no computador. */
    public static function base(): string
    {
        $caminhoReal = static fn (string $caminho): string => str_replace('\\', '/', (string) realpath($caminho));
        $pagina = $caminhoReal((string) $_SERVER['SCRIPT_FILENAME']);
        $dentroDoSite = substr($pagina, strlen($caminhoReal(Config::raiz())) + 1);

        return substr((string) $_SERVER['SCRIPT_NAME'], 0, -strlen($dentroDoSite)) ?: '/';
    }
}
