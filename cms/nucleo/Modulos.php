<?php

declare(strict_types=1);

namespace Cms;

/**
 * Lê os módulos de cms/modulos/. Cada pasta tem um modulo.php que descreve o conteúdo:
 *
 *   nome, singular, icone, tabela
 *   titulo  campo que dá nome ao item nas listas, ou vários: vale o primeiro preenchido
 *   foto    campo de imagem que aparece grande nas listas (opcional)
 *   previa  'item' mostra na prévia só o item em edição (opcional)
 *   campos  veja Campos
 */
final class Modulos
{
    /** @return array<string, array<string, mixed>> só os ligados neste site, na ordem do menu */
    public static function lista(): array
    {
        $ligados = Config::painel('modulos') ?? array_map('basename', glob(Config::raiz('cms/modulos/*'), GLOB_ONLYDIR) ?: []);
        $lista = [];
        foreach ($ligados as $slug) {
            $arquivo = Config::raiz('cms/modulos/' . basename($slug) . '/modulo.php');
            if (is_file($arquivo)) {
                $lista[$slug] = (require $arquivo) + ['slug' => $slug, 'icone' => 'texto', 'foto' => '', 'previa' => ''];
            }
        }

        return $lista;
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
     * @return array{string, string}
     */
    public static function situacao(array $item): array
    {
        $hoje = date('Y-m-d');
        $dia = static fn (string $data): string => date(t('formato.data'), (int) strtotime($data));

        return match (true) {
            (bool) $item['remover'] => ['pendente', t('situacao.apagar')],
            !$item['publicado'] => ['pendente', t('situacao.rascunho')],
            $item['pendente'] => ['pendente', t('situacao.alterado')],
            isset($item['ativo']) && !$item['ativo'] => ['fora', t('situacao.oculto')],
            !empty($item['de']) && $item['de'] > $hoje => ['agendado', t('situacao.agendado', $dia($item['de']))],
            !empty($item['ate']) && $item['ate'] < $hoje => ['fora', t('situacao.encerrado', $dia($item['ate']))],
            default => ['no-ar', t('situacao.no_ar')],
        };
    }

    /**
     * Nome do item para listas e títulos, no idioma principal.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     */
    public static function nomeDoItem(array $modulo, array $item): string
    {
        foreach ((array) $modulo['titulo'] as $campo) {
            $valor = $item[$campo] ?? '';
            $texto = !empty($modulo['campos'][$campo]['traduzir']) ? Idiomas::texto($valor, Idiomas::padrao()) : (string) $valor;
            if ($texto !== '') {
                return $texto;
            }
        }

        return t('texto.sem_titulo');
    }

    /** Nome de uma tabela para o registro: "mod_banner" vira "Banners". */
    public static function nomeDaTabela(string $tabela): string
    {
        foreach (self::lista() as $modulo) {
            if ($modulo['tabela'] === $tabela) {
                return $modulo['nome'];
            }
        }

        return match ($tabela) {
            'cms_usuarios' => t('titulo.usuarios'),
            'cms_imagens' => t('titulo.imagens'),
            default => $tabela,
        };
    }

    /** Diz se uma imagem aparece em algum item, no ar ou em rascunho. */
    public static function usaImagem(int $imagem): bool
    {
        foreach (self::lista() as $modulo) {
            $campos = array_keys(array_filter($modulo['campos'], static fn (array $campo): bool => $campo['tipo'] === 'imagem'));
            foreach ([...Banco::buscar($modulo['tabela']), ...Itens::noPainel($modulo['tabela'])] as $item) {
                foreach ($campos as $campo) {
                    if ((int) ($item[$campo] ?? 0) === $imagem) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
