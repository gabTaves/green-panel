<?php

declare(strict_types=1);

namespace Cms;

/**
 * Lê os módulos de cms/modulos/ e inc/painel/modulos/ (veja Lugares). Cada pasta tem um modulo.php que descreve o
 * conteúdo: veja PADRAO e Campos.
 */
final class Modulos
{
    /** @var list<string>|null os módulos desligados, depois da primeira consulta deste pedido */
    private static ?array $desligados = null;

    /** @var array<string, array<string, mixed>>|null tabela => módulo: o registro pergunta uma vez por linha */
    private static ?array $porTabela = null;

    /** O que um modulo.php pode dizer, além de nome, singular, tabela, titulo e campos, que são obrigatórios. */
    public const PADRAO = [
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
        // 'administrador' para o que só ele muda, como a Identidade do site. Vazio, o editor também muda.
        // O site lê o conteúdo de qualquer jeito
        'papel' => '',
    ];

    /** Os valores aceitos em 'papel'. */
    public const PAPEIS = ['', 'administrador'];

    /** @return array<string, array<string, mixed>> só os ligados, na ordem do menu */
    public static function lista(): array
    {
        return array_diff_key(self::doSite(), array_flip(self::desligados()));
    }

    /** @return array<string, array<string, mixed>> os escolhidos no config.php do site, mesmo desligados no painel */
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
     * Os ligados que quem entrou pode mudar: o editor não vê os de 'papel' => 'administrador'. Para o painel; o
     * site usa lista() e um().
     *
     * @return array<string, array<string, mixed>>
     */
    public static function doUsuario(): array
    {
        return array_filter(self::lista(), [self::class, 'podeMudar']);
    }

    /** @return array<string, mixed>|null o módulo ligado, se quem entrou pode mudar */
    public static function paraMudar(string $slug): ?array
    {
        $modulo = self::um($slug);

        return $modulo && self::podeMudar($modulo) ? $modulo : null;
    }

    /** @param array<string, mixed> $modulo */
    public static function podeMudar(array $modulo): bool
    {
        return $modulo['papel'] !== 'administrador' || Sessao::administrador();
    }

    /**
     * Os módulos de um grupo, como "Páginas", pelo endereço dele ("paginas"), entre os que quem entrou pode mudar.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function doGrupo(string $endereco): array
    {
        $doGrupo = static fn (array $modulo): bool => $modulo['grupo'] !== ''
            && self::enderecoDoGrupo($modulo['grupo']) === $endereco;

        return array_filter(self::doUsuario(), $doGrupo);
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
                    if (in_array($imagem, ItensDoModulo::imagensDoCampo($campo, $item[$nome] ?? null), true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param list<string> $slugs
     * @return array<string, array<string, mixed>>
     */
    private static function abrir(array $slugs): array
    {
        $modulos = [];
        foreach ($slugs as $slug) {
            $pasta = Lugares::pastaDoModulo($slug);
            $arquivo = Config::raiz("$pasta/modulo.php");
            if (!is_file($arquivo)) {
                continue;
            }
            $modulo = require $arquivo;
            foreach (self::conferir($modulo) as $problema) {
                // Aparece na tela do computador de desenvolvimento e vai para o registro de erros no servidor
                trigger_error("$pasta/modulo.php: $problema", E_USER_WARNING);
            }
            $modulo['campos'] = self::comIniciais($slug, $modulo['campos'] ?? []);
            $modulos[$slug] = $modulo + ['slug' => $slug] + self::PADRAO;
        }

        return $modulos;
    }

    /**
     * O que está errado num modulo.php: uma opção ou um tipo de campo que não existe, um campo citado que falta.
     * A conferência fica em Conferencia; este nome continua, porque está na documentação dos módulos.
     *
     * @param array<string, mixed> $modulo
     * @return list<string> uma frase por problema. Vazia, está tudo certo
     */
    public static function conferir(array $modulo): array
    {
        return Conferencia::modulo($modulo);
    }

    /**
     * Os campos com o valor inicial do arquivo de 'iniciais' do config.php do site, no que o modulo.php não deu um.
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
        return Lugares::modulos();
    }
}
