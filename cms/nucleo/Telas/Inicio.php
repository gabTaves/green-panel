<?php

declare(strict_types=1);

namespace Cms\Telas;

use Cms\Config;
use Cms\ItensDoModulo;
use Cms\Modulos;
use Cms\Sessao;
use Cms\Telas;

use function Cms\t;

/** A tela inicial: o que falta fazer no site e um cartão por módulo. */
final class Inicio
{
    private const PENDENCIAS_POR_MODULO = 3;

    /** @return array<string, mixed> */
    public static function dados(): array
    {
        return [
            'titulo' => t('titulo.ola', Sessao::usuario()['nome']),
            'pendencias' => self::pendencias(),
            'cartoes' => array_map([self::class, 'cartao'], self::semGrupo(Modulos::doUsuario())),
        ];
    }

    /**
     * O que falta fazer no site: preencher, publicar ou, para o administrador, configurar.
     *
     * @return list<array{endereco: string, nome: string, onde: string, falta: string}>
     */
    private static function pendencias(): array
    {
        $lista = [];
        foreach (Modulos::doUsuario() as $modulo) {
            array_push($lista, ...self::pendenciasDoModulo($modulo));
        }
        if (Sessao::administrador() && Config::ler('SMTP_HOST') === '') {
            $lista[] = self::pendencia('?p=email', t('titulo.email'), '', t('texto.falta_email'));
        }

        return $lista;
    }

    /**
     * @param array<string, mixed> $modulo
     * @return list<array{endereco: string, nome: string, onde: string, falta: string}>
     */
    private static function pendenciasDoModulo(array $modulo): array
    {
        $slug = $modulo['slug'];
        $itens = ItensDoModulo::itens($modulo);
        if ($modulo['unico']) {
            $nuncaPublicado = !($itens[0]['publicado'] ?? false);
            $falta = $nuncaPublicado ? t('texto.falta_preencher') : ItensDoModulo::situacao($itens[0], $modulo)[1];
            $pendente = $nuncaPublicado || $itens[0]['pendente'];

            return $pendente ? [self::pendencia(Telas::endereco($slug), $modulo['nome'], '', $falta)] : [];
        }
        $pendentes = array_filter($itens, static fn (array $item): bool => $item['pendente']);
        $lista = [];
        foreach (array_slice($pendentes, 0, self::PENDENCIAS_POR_MODULO) as $item) {
            $endereco = Telas::endereco($slug, (int) $item['id']);
            $nome = ItensDoModulo::nomeDoItem($modulo, $item);
            $lista[] = self::pendencia($endereco, $nome, $modulo['nome'], ItensDoModulo::situacao($item, $modulo)[1]);
        }
        $outros = count($pendentes) - count($lista);
        if ($outros > 0) {
            $maisPendentes = t('texto.mais_pendentes', $outros);
            $lista[] = self::pendencia(Telas::endereco($slug), $modulo['nome'], '', $maisPendentes);
        }

        return $lista;
    }

    /** @return array{endereco: string, nome: string, onde: string, falta: string} */
    private static function pendencia(string $endereco, string $nome, string $onde, string $falta): array
    {
        return ['endereco' => $endereco, 'nome' => $nome, 'onde' => $onde, 'falta' => $falta];
    }

    /**
     * Um módulo na tela inicial.
     *
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    private static function cartao(array $modulo): array
    {
        $itens = ItensDoModulo::itens($modulo);
        $noAr = count(array_filter($itens, static fn (array $item): bool => (bool) $item['publicado']));

        return [
            'endereco' => Telas::endereco($modulo['slug']),
            'nome' => $modulo['nome'],
            'icone' => $modulo['icone'],
            'foto' => $itens ? ItensDoModulo::fotoDoItem($modulo, $itens[0]) : null,
            'fotoInteira' => $modulo['foto_inteira'],
            'resumo' => match (true) {
                !$modulo['unico'] => t('texto.publicados', $noAr),
                $noAr > 0 => t('situacao.no_ar'),
                default => t('texto.falta_preencher'),
            },
            'pendentes' => Lista::pendentes($itens),
        ];
    }

    /**
     * Os módulos de um grupo, como as páginas, aparecem juntos num item do menu, e não em cartões.
     *
     * @param array<string, array<string, mixed>> $modulos
     * @return array<string, array<string, mixed>>
     */
    private static function semGrupo(array $modulos): array
    {
        return array_filter($modulos, static fn (array $modulo): bool => $modulo['grupo'] === '');
    }
}
