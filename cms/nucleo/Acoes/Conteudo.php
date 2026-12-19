<?php

declare(strict_types=1);

namespace Cms\Acoes;

use Cms\Aviso;
use Cms\Banco;
use Cms\Campos;
use Cms\Conflito;
use Cms\Identidade;
use Cms\Itens;
use Cms\Modulos;
use Cms\Resposta;
use Cms\Sessao;
use Cms\Telas;

use function Cms\post;
use function Cms\t;

/** O que se faz com os itens de um módulo: salvar, publicar, descartar, apagar, ordenar e ligar ou desligar. */
final class Conteudo
{
    public static function salvar(): void
    {
        $modulo = self::modulo();
        $item = self::gravar($modulo);
        Sessao::avisar(t('aviso.rascunho'));
        Resposta::ir('item', ['m' => $modulo['slug'], 'id' => (int) $item['id']]);
    }

    public static function publicar(): void
    {
        $modulo = self::modulo();
        Banco::transacao(static function () use ($modulo): void {
            $item = self::gravar($modulo);
            Itens::publicar($modulo['tabela'], (int) $item['id'], (int) $item['versao']);
        });
        Identidade::depoisDePublicar($modulo);
        Sessao::avisar(t('aviso.publicado'));
        self::irParaLista($modulo);
    }

    public static function descartar(): void
    {
        $modulo = self::modulo();
        Itens::descartar($modulo['tabela'], (int) post('id'), (int) post('versao'));
        Sessao::avisar(t('aviso.descartado'));
        Resposta::ir('item', Telas::moduloEItem());
    }

    public static function apagar(): void
    {
        $modulo = self::modulo();
        $id = (int) post('id');
        Itens::apagar($modulo['tabela'], $id, (int) post('versao'));

        $continuaNoSite = Itens::um($modulo['tabela'], $id) !== null;
        Sessao::avisar(t($continuaNoSite ? 'aviso.marcado_apagar' : 'aviso.apagado'));
        self::irParaLista($modulo);
    }

    public static function publicarTudo(): void
    {
        $modulo = self::modulo();
        $quantos = Itens::publicarTudo($modulo['tabela']);
        Identidade::depoisDePublicar($modulo);
        Sessao::avisar(t('aviso.publicados', $quantos));
        self::irParaLista($modulo);
    }

    /** Muda a ordem com os botões de subir e descer ou arrastando. Fica no rascunho, como o resto. */
    public static function ordenar(): void
    {
        $modulo = self::modulo();
        Banco::transacao(static function () use ($modulo): void {
            $itens = array_column(Itens::noPainel($modulo['tabela'], 'ordem'), null, 'id');
            foreach (self::novaOrdem(array_keys($itens)) as $indice => $id) {
                $ordem = $indice + 1;
                if ((int) $itens[$id]['ordem'] !== $ordem) {
                    Itens::mover($modulo['tabela'], $id, (int) $itens[$id]['versao'], $ordem);
                }
            }
        });
        Sessao::avisar(t('aviso.ordem'));
        self::irParaLista($modulo);
    }

    /**
     * O botão da lista que liga ou desliga um campo, como o de encerrar uma vaga. Vai direto ao ar, menos quando
     * o item tem um rascunho: publicar levaria junto o que a pessoa ainda não terminou.
     */
    public static function alternar(): void
    {
        $modulo = self::modulo();
        $campo = $modulo['atalho']['campo'] ?? throw new Aviso(t('erro.formulario'));
        $ligar = post('ligar') !== '';
        $id = (int) post($ligar ? 'ligar' : 'desligar');
        $item = Itens::um($modulo['tabela'], $id) ?? throw new Aviso(t('erro.item_sumiu'));
        $versao = (int) $item['versao'];

        Banco::transacao(static function () use ($modulo, $campo, $ligar, $id, $item, $versao): void {
            Itens::salvar($modulo['tabela'], $id, $versao, [$campo => (int) $ligar]);
            if (!$item['pendente']) {
                Itens::publicar($modulo['tabela'], $id, $versao + 1);
            }
        });
        Sessao::avisar(t($item['pendente'] ? 'aviso.rascunho' : 'aviso.publicado'));
        self::irParaLista($modulo);
    }

    /**
     * @param list<int> $ids na ordem atual
     * @return list<int>
     */
    private static function novaOrdem(array $ids): array
    {
        $sobe = post('subir') !== '';
        $posicao = array_search((int) (post('subir') ?: post('descer')), $ids, true);
        if ($posicao === false) {
            $arrastados = array_map('intval', explode(',', post('ids', 5000)));

            // Quem não veio na lista fica no fim
            return array_values(array_unique([...array_intersect($arrastados, $ids), ...$ids]));
        }
        $vizinho = $posicao + ($sobe ? -1 : 1);
        if (isset($ids[$vizinho])) {
            [$ids[$posicao], $ids[$vizinho]] = [$ids[$vizinho], $ids[$posicao]];
        }

        return $ids;
    }

    /**
     * Grava o formulário no rascunho e devolve o item como ficou.
     *
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    private static function gravar(array $modulo): array
    {
        $id = (int) post('id');
        $id = $id ? self::gravarExistente($modulo, $id) : self::gravarNovo($modulo);

        return Itens::um($modulo['tabela'], $id);
    }

    /** @param array<string, mixed> $modulo */
    private static function gravarNovo(array $modulo): int
    {
        $dados = Campos::receber($modulo, Campos::vazio($modulo));
        $ordens = array_column(Itens::noPainel($modulo['tabela']), 'ordem');
        if ($modulo['unico'] && $ordens) { // outra pessoa salvou primeiro
            throw new Conflito(t('erro.conflito'));
        }

        return Itens::criar($modulo['tabela'], $dados + ['ordem' => (int) max([0, ...$ordens]) + 1]);
    }

    /** @param array<string, mixed> $modulo */
    private static function gravarExistente(array $modulo, int $id): int
    {
        $atual = Itens::um($modulo['tabela'], $id) ?? throw new Aviso(t('erro.item_sumiu'));
        $dados = Campos::receber($modulo, $atual);
        $versao = (int) post('versao');

        // Sem mudança, não cria rascunho à toa. Com outra versão, salvar() avisa do conflito
        if ($atual['remover'] || $versao !== (int) $atual['versao'] || self::mudou($dados, $atual)) {
            Itens::salvar($modulo['tabela'], $id, $versao, $dados);
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $dados
     * @param array<string, mixed> $atual
     */
    private static function mudou(array $dados, array $atual): bool
    {
        foreach ($dados as $nome => $valor) {
            // Uma coluna que ainda não existe no item conta como igual. Números vêm do banco como texto
            if (array_key_exists($nome, $atual) && (string) $valor !== (string) $atual[$nome]) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private static function modulo(): array
    {
        return Modulos::paraMudar(post('m')) ?? throw new Aviso(t('erro.modulo_desligado'));
    }

    /** @param array<string, mixed> $modulo */
    private static function irParaLista(array $modulo): void
    {
        Resposta::ir('modulo', ['m' => $modulo['slug']]);
    }
}
