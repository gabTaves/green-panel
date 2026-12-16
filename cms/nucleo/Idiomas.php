<?php

declare(strict_types=1);

namespace Cms;

/**
 * Textos em mais de um idioma. Uma coluna "traduzivel" guarda {"pt-br": "Olá", "en": "Hello"}.
 * Os idiomas do site ficam em cms/config.php, e o primeiro é o principal.
 */
final class Idiomas
{
    private static string $atual = 'pt-br';

    /** @return array<string, string> código => nome */
    public static function lista(): array
    {
        return Config::painel('idiomas') ?: ['pt-br' => 'Português'];
    }

    public static function padrao(): string
    {
        return (string) array_key_first(self::lista());
    }

    public static function atual(): string
    {
        return self::$atual;
    }

    /** Idioma da página. Um código que o site não usa vira o principal. */
    public static function definir(string $codigo): void
    {
        $codigo = strtolower($codigo);
        self::$atual = isset(self::lista()[$codigo]) ? $codigo : self::padrao();
    }

    /** O texto no idioma da página. Se faltar a tradução, vem no idioma principal. */
    public static function texto(?string $guardado, ?string $codigo = null): string
    {
        $textos = self::abrir($guardado);
        $texto = $textos[$codigo ?? self::$atual] ?? '';

        return $texto !== '' ? $texto : ($textos[self::padrao()] ?? '');
    }

    /**
     * Um texto fixo de um bloco no idioma da página, como "Saiba mais". Sem esse idioma, vale o primeiro.
     *
     * @param array<string, string> $textos
     */
    public static function escolher(array $textos): string
    {
        return $textos[self::$atual] ?? (string) reset($textos);
    }

    /**
     * Todos os idiomas, para preencher o formulário. Sem tradução, vem vazio.
     *
     * @return array<string, string>
     */
    public static function abrir(?string $guardado): array
    {
        $vazios = array_fill_keys(array_keys(self::lista()), '');
        if ($guardado === null || $guardado === '') {
            return $vazios;
        }
        $textos = json_decode($guardado, true);
        // Um campo que antes era texto comum vale como o idioma principal
        $textos = is_array($textos) ? array_filter($textos, 'is_string') : [self::padrao() => $guardado];

        return $textos + $vazios;
    }

    /**
     * Prepara para gravar. Os idiomas que não vieram no formulário continuam como estavam,
     * inclusive os que o site deixou de usar.
     *
     * @param array<string, string> $novos
     */
    public static function juntar(array $novos, ?string $guardado = null): string
    {
        $textos = array_intersect_key($novos, self::lista()) + self::abrir($guardado);

        return json_encode(
            (object) array_filter($textos, static fn (string $texto): bool => $texto !== ''),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
    }
}
