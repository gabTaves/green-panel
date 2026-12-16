<?php

declare(strict_types=1);

namespace Cms;

/** Quem alterou o quê e quando, com o conteúdo de antes e de depois. */
final class Registro
{
    private const NUNCA_GUARDAR = ['senha', 'sessao', 'codigo'];

    /**
     * @param array<string, mixed>|null $antes
     * @param array<string, mixed>|null $depois
     */
    public static function anotar(string $acao, string $tabela, int $itemId, ?array $antes = null, ?array $depois = null): void
    {
        $usuario = Sessao::usuario();
        Banco::inserir('cms_registro', [
            'usuario_id' => $usuario ? (int) $usuario['id'] : null,
            'usuario' => $usuario['nome'] ?? 'sistema',
            'acao' => $acao,
            'tabela' => $tabela,
            'item_id' => $itemId,
            'antes' => self::json($antes),
            'depois' => self::json($depois),
            'criado_em' => agora(),
        ]);
    }

    /** @return list<array<string, mixed>> do mais novo para o mais antigo */
    public static function listar(int $limite = 50, string $tabela = '', int $itemId = 0): array
    {
        $onde = ($tabela === '' ? [] : ['tabela' => $tabela]) + ($itemId ? ['item_id' => $itemId] : []);

        return Banco::buscar('cms_registro', $onde, 'id desc', $limite);
    }

    /** @param array<string, mixed>|null $dados */
    private static function json(?array $dados): ?string
    {
        return $dados === null ? null : json_encode(
            array_diff_key($dados, array_flip(self::NUNCA_GUARDAR)),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
    }
}
