<?php

declare(strict_types=1);

namespace Cms;

/**
 * Conteúdo dos módulos, com rascunho separado do publicado.
 *
 * As colunas do item guardam o que está no ar. O que a pessoa salva fica em "rascunho" e só vai para
 * as colunas ao publicar. Item novo nasce fora do ar, e item apagado só sai do site ao publicar.
 * Toda mudança fica no registro e pode ser desfeita.
 */
final class Itens
{
    private const CONTROLE = ['id', 'versao', 'publicado', 'remover', 'rascunho', 'criado_em', 'alterado_em'];

    /** @param array<string, string> $colunas */
    public static function criarTabela(string $tabela, array $colunas): void
    {
        self::exigirModulo($tabela);
        Banco::criarTabela($tabela, $colunas + [
            'versao' => 'inteiro',
            'publicado' => 'inteiro',
            'remover' => 'inteiro',
            'rascunho' => 'longo?',
            'criado_em' => 'data',
            'alterado_em' => 'data',
        ]);
    }

    /**
     * Cria um item já publicado, sem passar pelo formulário: para migrações e conteúdo inicial. Valores de campos
     * que a tabela ainda não tem ficam de fora: a migração que cria a coluna preenche.
     *
     * @param array<string, mixed> $dados
     * @param array<string, mixed> $rascunho o que fica esperando, como se alguém tivesse salvo sem publicar
     */
    public static function criarPublicado(string $tabela, array $dados, array $rascunho = []): int
    {
        self::exigirModulo($tabela);
        $dados = array_intersect_key($dados, array_flip(Banco::colunas($tabela)));

        return Banco::inserir($tabela, array_diff_key($dados, array_flip(self::CONTROLE)) + [
            'publicado' => 1,
            'rascunho' => $rascunho ? paraJson($rascunho) : null,
        ] + self::novo());
    }

    /**
     * O que o site mostra: só o publicado ou, na prévia, tudo como vai ficar depois de publicar.
     *
     * @return list<array<string, mixed>>
     */
    public static function noSite(string $tabela, string $ordem = 'id'): array
    {
        $fica = static fn (array $item): bool => !$item['remover'];
        $itens = Previa::ativa()
            ? array_filter(self::noPainel($tabela), $fica)
            : Banco::buscar($tabela, ['publicado' => 1]);

        return self::ordenar($itens, $ordem);
    }

    /**
     * O que o painel mostra: tudo, já com o rascunho aplicado. "pendente" avisa que falta publicar.
     *
     * @return list<array<string, mixed>>
     */
    public static function noPainel(string $tabela, string $ordem = 'id'): array
    {
        return self::ordenar(array_map([self::class, 'comRascunho'], Banco::buscar($tabela)), $ordem);
    }

    /** @return array<string, mixed>|null um item, como no painel */
    public static function um(string $tabela, int $id): ?array
    {
        $item = Banco::um($tabela, ['id' => $id]);

        return $item ? self::comRascunho($item) : null;
    }

    /** @param array<string, mixed> $dados */
    public static function criar(string $tabela, array $dados): int
    {
        self::exigirModulo($tabela);
        $dados = self::conteudo($dados);

        return Banco::transacao(static function () use ($tabela, $dados): int {
            $id = Banco::inserir($tabela, $dados + self::novo());
            Registro::anotar('criou', $tabela, $id, null, $dados);

            return $id;
        });
    }

    /**
     * Salva no rascunho. $versao é a que estava no formulário quando a pessoa abriu:
     * se alguém mexeu nesse meio tempo, lança Conflito.
     *
     * @param array<string, mixed> $dados
     */
    public static function salvar(string $tabela, int $id, int $versao, array $dados, string $acao = 'alterou'): void
    {
        Banco::transacao(static function () use ($tabela, $id, $versao, $dados, $acao): void {
            $antes = self::exigir($tabela, $id);
            $depois = self::conteudo($dados) + self::conteudo($antes);
            self::mudar($tabela, $id, $versao, ['rascunho' => paraJson($depois), 'remover' => 0]);
            Registro::anotar($acao, $tabela, $id, self::conteudo($antes), $depois);
        });
    }

    /** Muda a posição no rascunho, sem cancelar uma exclusão já marcada. */
    public static function mover(string $tabela, int $id, int $versao, int $ordem): void
    {
        $item = self::exigir($tabela, $id);
        self::salvar($tabela, $id, $versao, ['ordem' => $ordem], 'moveu');
        if ($item['remover']) {
            self::mudar($tabela, $id, $versao + 1, ['remover' => 1]);
        }
    }

    /** Apaga ao publicar. Se o item nunca foi publicado, apaga já. */
    public static function apagar(string $tabela, int $id, int $versao): void
    {
        Banco::transacao(static function () use ($tabela, $id, $versao): void {
            $item = self::exigir($tabela, $id);
            self::mudar($tabela, $id, $versao, ['remover' => 1]);
            if ($item['publicado']) {
                Registro::anotar('marcou', $tabela, $id, self::conteudo($item));
            } else {
                self::eliminar($tabela, $item);
            }
        });
    }

    /** Põe no ar o que foi salvo neste item. */
    public static function publicar(string $tabela, int $id, int $versao): void
    {
        Banco::transacao(static function () use ($tabela, $id, $versao): void {
            $item = self::exigir($tabela, $id);
            if ($item['remover']) {
                self::mudar($tabela, $id, $versao, []);
                self::eliminar($tabela, $item);

                return;
            }
            $noAr = $item['publicado'] ? self::conteudo(Banco::um($tabela, ['id' => $id])) : null;
            self::mudar($tabela, $id, $versao, ['publicado' => 1, 'rascunho' => null] + self::conteudo($item));
            Registro::anotar('publicou', $tabela, $id, $noAr, self::conteudo($item));
        });
    }

    /** Publica tudo o que está pendente na tabela, de uma vez. Devolve quantos itens mudaram. */
    public static function publicarTudo(string $tabela): int
    {
        return Banco::transacao(static function () use ($tabela): int {
            $pendentes = array_filter(self::noPainel($tabela), static fn (array $item): bool => $item['pendente']);
            foreach ($pendentes as $item) {
                self::publicar($tabela, (int) $item['id'], (int) $item['versao']);
            }

            return count($pendentes);
        });
    }

    /** Joga fora o rascunho e volta ao que está no ar. */
    public static function descartar(string $tabela, int $id, int $versao): void
    {
        Banco::transacao(static function () use ($tabela, $id, $versao): void {
            $item = self::exigir($tabela, $id);
            if (!$item['publicado']) {
                throw new Aviso(t('erro.nunca_publicado'));
            }
            self::mudar($tabela, $id, $versao, ['rascunho' => null, 'remover' => 0]);
            Registro::anotar('descartou', $tabela, $id, self::conteudo($item));
        });
    }

    /** Traz de volta, como rascunho, o conteúdo de antes de uma mudança do registro. Vai ao ar só ao publicar. */
    public static function desfazer(int $registroId): void
    {
        Banco::transacao(static function () use ($registroId): void {
            $registro = Banco::um('cms_registro', ['id' => $registroId]);
            if (!$registro || !self::podeDesfazer($registro)) {
                throw new Aviso(t('erro.sem_anterior'));
            }
            $tabela = $registro['tabela'];
            $id = (int) $registro['item_id'];
            $antes = deJson($registro['antes']);
            $atual = self::um($tabela, $id);
            if ($atual) {
                self::salvar($tabela, $id, (int) $atual['versao'], $antes, 'restaurou');

                return;
            }
            Banco::inserir($tabela, ['id' => $id] + $antes + self::novo());
            Registro::anotar('restaurou', $tabela, $id, null, $antes);
        });
    }

    /** @param array<string, mixed> $registro */
    public static function podeDesfazer(array $registro): bool
    {
        return $registro['antes'] !== null && !str_starts_with($registro['tabela'], 'cms_');
    }

    /** @return array<string, mixed> */
    private static function novo(): array
    {
        return [
            // Começa pela hora: um formulário antigo, aberto antes de apagar e restaurar, não vale mais
            'versao' => time(),
            'publicado' => 0,
            'remover' => 0,
            'rascunho' => null,
            'criado_em' => agora(),
            'alterado_em' => agora(),
        ];
    }

    /** @param array<string, mixed> $mudancas */
    private static function mudar(string $tabela, int $id, int $versao, array $mudancas): void
    {
        $mudancas += ['versao' => $versao + 1, 'alterado_em' => agora()];
        if (Banco::atualizar($tabela, $mudancas, ['id' => $id, 'versao' => $versao]) === 0) {
            throw new Conflito(t('erro.conflito'));
        }
    }

    /** @param array<string, mixed> $item */
    private static function eliminar(string $tabela, array $item): void
    {
        Banco::apagar($tabela, ['id' => $item['id']]);
        Registro::anotar('apagou', $tabela, (int) $item['id'], self::conteudo($item));
    }

    /** @return array<string, mixed> */
    private static function exigir(string $tabela, int $id): array
    {
        self::exigirModulo($tabela);

        return self::um($tabela, $id) ?? throw new Aviso(t('erro.item_sumiu'));
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private static function comRascunho(array $item): array
    {
        $rascunho = deJson($item['rascunho']);
        $item['pendente'] = $rascunho || $item['remover'] || !$item['publicado'];
        unset($item['rascunho']);

        return $rascunho + $item;
    }

    /**
     * @param array<int, array<string, mixed>> $itens
     * @return list<array<string, mixed>>
     */
    private static function ordenar(array $itens, string $ordem): array
    {
        // Em PHP, porque a ordem nova pode estar só no rascunho
        [$coluna, $sentido] = explode(' ', $ordem) + [1 => ''];
        $chave = static fn (array $item): array => [$item[$coluna], $item['id']];
        usort($itens, static fn (array $a, array $b): int => $chave($a) <=> $chave($b));

        return $sentido === 'desc' ? array_reverse($itens) : $itens;
    }

    /** As tabelas cms_ são do núcleo e têm regras próprias. O começo mod_ também põe a tabela nas cópias. */
    private static function exigirModulo(string $tabela): void
    {
        if (!str_starts_with($tabela, 'mod_')) {
            throw new \InvalidArgumentException("A tabela de um módulo precisa começar com mod_: $tabela");
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    private static function conteudo(array $dados): array
    {
        return array_diff_key($dados, array_flip([...self::CONTROLE, 'pendente']));
    }
}
