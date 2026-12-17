<?php

declare(strict_types=1);

namespace Cms;

/** Lê os módulos de cms/modulos/. Cada pasta tem um modulo.php que descreve o conteúdo: veja PADRAO e Campos. */
final class Modulos
{
    /** @var list<string>|null os módulos desligados, depois da primeira consulta deste pedido */
    private static ?array $desligados = null;

    /** @var array<string, array<string, mixed>>|null tabela => módulo: o registro pergunta uma vez por linha */
    private static ?array $porTabela = null;

    /** O que um modulo.php pode dizer, além de nome, singular, tabela, titulo e campos, que são obrigatórios. */
    private const PADRAO = [
        // o botão de criar, quando "Novo" e o singular não combinam: 'Nova vaga'
        'novo' => '',
        // nome de um item do menu que junta vários módulos numa lista, como 'Páginas'. Eles saem dos cartões
        // do início
        'grupo' => '',
        // o módulo, em geral uma página, em que este conteúdo é mudado: ele sai do menu, e a lista dele volta
        // para lá. A página mostra o atalho com 'conteudo' numa seção: ['conteudo' => 'portfolio', ...]
        'dentro' => '',
        // desenho do menu, de cms/admin/telas/_icones.php
        'icone' => 'texto',
        // campo de imagem, ou de várias, que aparece grande nas listas
        'foto' => '',
        // true quando há um item só, como os dados de contato: sem lista, abre direto o formulário
        'unico' => false,
        // divide o formulário em partes que abrem e fecham: nome => ['campos' => [...], 'pagina' => 'contato'].
        // A página é a que a prévia abre, e pode faltar. Campo fora das seções aparece antes delas
        'secoes' => [],
        // botão na lista para ligar e desligar um campo sim_nao, sem abrir o item:
        // ['campo' => 'aberta', 'ligar' => 'Reabrir', 'desligar' => 'Encerrar', 'desligado' => 'Encerrada']
        'atalho' => [],
        // true para logos e outras imagens que não podem ser cortadas na tela inicial
        'foto_inteira' => false,
        // 'item' mostra na prévia só o item em edição
        'previa' => '',
        // true para o que abre por cima da página: na prévia, só aparece enquanto é editado
        'janela' => false,
        // [campo do começo, campo do fim]: ordena por data e tira do site o que já passou
        'datas' => [],
        // campos dos quais pelo menos um precisa estar preenchido
        'algum' => [],
        // frase acima da lista
        'dica' => '',
    ];

    /** @return array<string, array<string, mixed>> só os ligados, na ordem do menu */
    public static function lista(): array
    {
        return array_diff_key(self::doSite(), array_flip(self::desligados()));
    }

    /** @return array<string, array<string, mixed>> os escolhidos no cms/config.php, mesmo desligados no painel */
    public static function doSite(): array
    {
        return self::abrir(Config::painel('modulos') ?? self::instalados());
    }

    /**
     * Guarda a escolha do administrador. O conteúdo de um módulo desligado continua no banco.
     *
     * @param list<string> $ligados
     */
    public static function ligarSo(array $ligados): void
    {
        self::$desligados = null; // vai mudar: a próxima leitura consulta de novo
        Banco::transacao(static function () use ($ligados): void {
            $antes = array_column(Banco::buscar('cms_modulos_desligados'), 'slug');
            foreach (self::doSite() as $slug => $modulo) {
                $estava = !in_array($slug, $antes, true);
                $fica = in_array($slug, $ligados, true);
                if ($estava === $fica) {
                    continue;
                }
                if ($fica) {
                    Banco::apagar('cms_modulos_desligados', ['slug' => $slug]);
                } else {
                    Banco::inserir('cms_modulos_desligados', ['slug' => $slug]);
                }
                Registro::anotar($fica ? 'ligou' : 'desligou', $modulo['tabela'], 0);
            }
        });
    }

    /**
     * Os módulos de um grupo, como "Páginas", pelo endereço dele ("paginas").
     *
     * @return array<string, array<string, mixed>>
     */
    public static function doGrupo(string $endereco): array
    {
        $doGrupo = static fn (array $modulo): bool => $modulo['grupo'] !== ''
            && self::enderecoDoGrupo($modulo['grupo']) === $endereco;

        return array_filter(self::lista(), $doGrupo);
    }

    /** "Páginas" vira "paginas", para o endereço da tela. */
    public static function enderecoDoGrupo(string $grupo): string
    {
        // O iconv do Windows troca "á" por "'a": aqui, a troca é feita à mão
        $semAcento = strtr(mb_strtolower($grupo), [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
        ]);

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $semAcento), '-');
    }

    /** @return array<string, mixed>|null */
    public static function um(string $slug): ?array
    {
        return self::lista()[$slug] ?? null;
    }

    /**
     * Como o item está agora: código para o visual e texto para a pessoa.
     *
     * @param array<string, mixed> $item como vem de Itens::noPainel()
     * @param array<string, mixed> $modulo
     * @return array{string, string}
     */
    public static function situacao(array $item, array $modulo): array
    {
        $hoje = date('Y-m-d');
        $de = $item['de'] ?? '';
        $ate = $item['ate'] ?? '';
        $dia = static fn (string $data): string => date(t('formato.data'), (int) strtotime($data));

        return match (true) {
            (bool) $item['remover'] => ['pendente', t('situacao.apagar')],
            !$item['publicado'] => ['pendente', t('situacao.rascunho')],
            $item['pendente'] => ['pendente', t('situacao.alterado')],
            isset($item['ativo']) && !$item['ativo'] => ['fora', t('situacao.oculto')],
            self::passou($modulo, $item) => ['fora', t('situacao.passou')],
            $de && $de > $hoje => ['agendado', t('situacao.agendado', $dia($de))],
            $ate && $ate < $hoje => ['fora', t('situacao.encerrado', $dia($ate))],
            default => ['no-ar', t('situacao.no_ar')],
        };
    }

    /**
     * Os itens como aparecem no painel. Com datas, primeiro o que vem aí e no fim o que já passou.
     *
     * @param array<string, mixed> $modulo
     * @return list<array<string, mixed>>
     */
    public static function itens(array $modulo): array
    {
        $itens = Itens::noPainel($modulo['tabela'], self::ordem($modulo));
        $passados = array_filter($itens, static fn (array $item): bool => self::passou($modulo, $item));
        $proximos = array_diff_key($itens, $passados);

        return [...$proximos, ...array_reverse($passados)];
    }

    /**
     * A coluna que ordena os itens: a data ou a posição escolhida no painel.
     *
     * @param array<string, mixed> $modulo
     */
    public static function ordem(array $modulo): string
    {
        return $modulo['datas'][0] ?? 'ordem';
    }

    /**
     * Diz se o item, num módulo com datas, terminou antes de hoje.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     */
    public static function passou(array $modulo, array $item): bool
    {
        if (!$modulo['datas']) {
            return false;
        }
        [$inicio, $fim] = $modulo['datas'];
        $ultimoDia = ($item[$fim] ?? '') ?: ($item[$inicio] ?? '');

        return $ultimoDia !== '' && $ultimoDia < date('Y-m-d');
    }

    /**
     * Nome do item para listas e títulos, no idioma principal. Com vários campos, vale o primeiro preenchido.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     */
    public static function nomeDoItem(array $modulo, array $item): string
    {
        foreach ((array) $modulo['titulo'] as $campo) {
            $valor = (string) ($item[$campo] ?? '');
            $traduzir = !empty($modulo['campos'][$campo]['traduzir']);
            $nome = $traduzir ? Idiomas::texto($valor, Idiomas::padrao()) : $valor;
            if ($nome !== '') {
                return $nome;
            }
        }

        return t('texto.sem_titulo');
    }

    /**
     * A foto grande do item nas listas. De um campo com várias, a primeira.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     * @return array<string, mixed>|null
     */
    public static function fotoDoItem(array $modulo, array $item): ?array
    {
        if ($modulo['foto'] === '') {
            return null;
        }
        $imagens = self::imagensDoCampo($modulo['campos'][$modulo['foto']], $item[$modulo['foto']] ?? null);

        return Site::imagem($imagens[0] ?? 0);
    }

    /** @return array<string, mixed>|null o módulo instalado que guarda o conteúdo nesta tabela */
    public static function daTabela(string $tabela): ?array
    {
        self::$porTabela ??= array_column(self::abrir(self::instalados()), null, 'tabela');

        return self::$porTabela[$tabela] ?? null;
    }

    /** Nome de uma tabela para o registro: "mod_banner" vira "Banners". */
    public static function nomeDaTabela(string $tabela): string
    {
        return self::daTabela($tabela)['nome'] ?? match ($tabela) {
            'cms_usuarios' => t('titulo.usuarios'),
            'cms_imagens' => t('titulo.imagens'),
            'cms_copias' => t('titulo.copias'),
            'cms_email' => t('titulo.email'),
            'cms_integracoes' => t('titulo.integracoes'),
            'cms_manutencao' => t('texto.manutencao'),
            default => $tabela,
        };
    }

    /** Diz se uma imagem aparece em algum item, no ar ou em rascunho. Vale também para os módulos desligados. */
    public static function usaImagem(int $imagem): bool
    {
        foreach (self::abrir(self::instalados()) as $modulo) {
            $itens = [...Banco::buscar($modulo['tabela']), ...Itens::noPainel($modulo['tabela'])];
            foreach ($itens as $item) {
                foreach ($modulo['campos'] as $nome => $campo) {
                    if (in_array($imagem, self::imagensDoCampo($campo, $item[$nome] ?? null), true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Os números das imagens guardadas num campo. Nos tipos que não são de imagem, vem vazio.
     *
     * @param array<string, mixed> $campo
     * @return list<int>
     */
    public static function imagensDoCampo(array $campo, mixed $valor): array
    {
        return match ($campo['tipo']) {
            'imagem' => [(int) $valor],
            'imagens' => array_column(Fotos::abrir($valor), 'id'),
            default => [],
        };
    }

    /**
     * @param list<string> $slugs
     * @return array<string, array<string, mixed>>
     */
    private static function abrir(array $slugs): array
    {
        $modulos = [];
        foreach ($slugs as $slug) {
            $arquivo = Config::raiz('cms/modulos/' . basename($slug) . '/modulo.php');
            if (!is_file($arquivo)) {
                continue;
            }
            $modulo = require $arquivo;
            foreach (self::conferir($modulo) as $problema) {
                // Aparece na tela do computador de desenvolvimento e vai para o registro de erros no servidor
                trigger_error("cms/modulos/$slug/modulo.php: $problema", E_USER_WARNING);
            }
            $modulo['campos'] = self::comIniciais($slug, $modulo['campos'] ?? []);
            $modulos[$slug] = $modulo + ['slug' => $slug] + self::PADRAO;
        }

        return $modulos;
    }

    /**
     * O que está errado num modulo.php: uma opção ou um tipo de campo que não existe, um campo citado que falta.
     * Sem isso, um erro de digitação, como 'unica' no lugar de 'unico', seria ignorado sem aviso.
     *
     * @param array<string, mixed> $modulo
     * @return list<string> uma frase por problema. Vazia, está tudo certo
     */
    public static function conferir(array $modulo): array
    {
        $problemas = [];
        $obrigatorias = ['nome', 'singular', 'tabela', 'titulo', 'campos'];
        foreach (array_diff($obrigatorias, array_keys($modulo)) as $falta) {
            $problemas[] = "falta a opção '$falta'";
        }
        $conhecidas = [...$obrigatorias, ...array_keys(self::PADRAO)];
        foreach (array_diff(array_keys($modulo), $conhecidas) as $opcao) {
            $problemas[] = "a opção '$opcao' não existe" . self::parecida($opcao, $conhecidas);
        }
        $campos = is_array($modulo['campos'] ?? null) ? $modulo['campos'] : [];
        foreach ($campos as $nome => $campo) {
            array_push($problemas, ...self::conferirCampo((string) $nome, $campo));
        }
        // 'titulo' pode ser uma lista: vale o primeiro preenchido. 'algum' também é uma lista
        $citados = [...(array) ($modulo['titulo'] ?? []), ...(array) ($modulo['algum'] ?? [])];
        $citados = array_filter([...$citados, $modulo['foto'] ?? '', $modulo['atalho']['campo'] ?? '']);
        foreach ($modulo['secoes'] ?? [] as $secao) {
            array_push($citados, ...($secao['campos'] ?? []));
        }
        foreach (array_diff($citados, array_keys($campos)) as $campo) {
            $problemas[] = "o campo '$campo' é citado, mas não está em 'campos'";
        }

        return $problemas;
    }

    /**
     * @param mixed $campo
     * @return list<string>
     */
    private static function conferirCampo(string $nome, mixed $campo): array
    {
        if (!is_array($campo)) {
            return ["o campo '$nome' precisa ser uma lista de opções"];
        }
        $problemas = [];
        $tipo = $campo['tipo'] ?? '';
        if (!in_array($tipo, Campos::TIPOS, true)) {
            $problemas[] = "o campo '$nome' tem o tipo '$tipo', que não existe" . self::parecida($tipo, Campos::TIPOS);
        }
        foreach (array_diff(array_keys($campo), Campos::OPCOES) as $opcao) {
            $parecida = self::parecida($opcao, Campos::OPCOES);
            $problemas[] = "o campo '$nome' tem a opção '$opcao', que não existe$parecida";
        }

        return $problemas;
    }

    /**
     * ". Quis dizer 'unico'?", quando um nome conhecido está a uma ou duas letras de distância.
     *
     * @param list<string> $conhecidos
     */
    private static function parecida(string $escrito, array $conhecidos): string
    {
        foreach ($conhecidos as $conhecido) {
            if (levenshtein($escrito, $conhecido) <= 2) {
                return ". Quis dizer '$conhecido'?";
            }
        }

        return '';
    }

    /**
     * Os campos com o valor inicial do arquivo de 'iniciais' do cms/config.php, no que o modulo.php não deu um.
     *
     * @param array<string, array<string, mixed>> $campos
     * @return array<string, array<string, mixed>>
     */
    private static function comIniciais(string $slug, array $campos): array
    {
        foreach (Paginas::iniciais($slug) as $nome => $valor) {
            if (isset($campos[$nome]) && !array_key_exists('padrao', $campos[$nome])) {
                $campos[$nome]['padrao'] = $valor;
            }
        }

        return $campos;
    }

    /** @return list<string> */
    private static function desligados(): array
    {
        try {
            return self::$desligados ??= array_column(Banco::buscar('cms_modulos_desligados'), 'slug');
        } catch (\PDOException) {
            // Depois de atualizar o painel, a tabela só é criada quando alguém o abre. Até lá, o site segue inteiro
            return [];
        }
    }

    /** @return list<string> */
    private static function instalados(): array
    {
        return array_map('basename', glob(Config::raiz('cms/modulos/*'), GLOB_ONLYDIR) ?: []);
    }
}
