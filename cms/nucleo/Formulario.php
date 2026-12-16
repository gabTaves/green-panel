<?php

declare(strict_types=1);

namespace Cms;

/** Mostra os campos de um item. O HTML de cada tipo fica em cms/admin/telas/campos/. */
final class Formulario
{
    /** Tipos com arquivo próprio. Os outros usam texto.php, com um destes no atributo type. */
    private const COM_ARQUIVO = ['texto_longo', 'imagem', 'imagens', 'sim_nao', 'escolha'];
    private const TIPO_DO_INPUT = ['data' => 'date', 'hora' => 'time', 'email' => 'email', 'telefone' => 'tel'];

    /** @param array<string, mixed> $campo */
    public static function campo(string $nome, array $campo, mixed $valor): string
    {
        $arquivo = self::arquivo($campo['tipo']);
        if (empty($campo['traduzir'])) {
            return parte($arquivo, ['nome' => $nome, 'campo' => $campo, 'valor' => $valor, 'idioma' => '']);
        }

        return parte('campos/traduzido', [
            'nome' => $nome,
            'campo' => $campo,
            'textos' => array_intersect_key(Idiomas::abrir($valor), Idiomas::lista()),
            'arquivoDoTipo' => $arquivo,
        ]);
    }

    /**
     * Os atributos que todo campo de texto tem, em um idioma ou para todos.
     *
     * @param array<string, mixed> $campo
     * @return array<string, string|int|bool|null>
     */
    public static function atributos(string $nome, array $campo, string $idioma = ''): array
    {
        $temLimite = !in_array($campo['tipo'], ['data', 'hora'], true);
        $idiomaObrigatorio = $idioma === '' || $idioma === Idiomas::padrao();

        return [
            'id' => self::id($nome, $idioma),
            'name' => "f[$nome]" . ($idioma === '' ? '' : "[$idioma]"),
            'lang' => $idioma ?: null,
            'aria-describedby' => empty($campo['ajuda']) ? null : "ajuda-$nome",
            'required' => !empty($campo['obrigatorio']) && $idiomaObrigatorio,
            'maxlength' => $temLimite ? Campos::limite($campo) : null,
        ];
    }

    public static function id(string $nome, string $idioma = ''): string
    {
        return "f-$nome" . ($idioma === '' ? '' : "-$idioma");
    }

    public static function tipoDoInput(string $tipo): string
    {
        return self::TIPO_DO_INPUT[$tipo] ?? 'text';
    }

    /** O nome do idioma, para o rótulo. Com um idioma só, não precisa. */
    public static function nomeDoIdioma(string $idioma): string
    {
        $idiomas = Idiomas::lista();

        return count($idiomas) > 1 ? ($idiomas[$idioma] ?? '') : '';
    }

    /**
     * A ajuda do campo, com o tamanho aceito quando é de imagem.
     *
     * @param array<string, mixed> $campo
     */
    public static function ajudaDaImagem(array $campo): string
    {
        return trim(($campo['ajuda'] ?? '') . ' ' . t('campo.imagem', Imagens::MAXIMO_MB));
    }

    private static function arquivo(string $tipo): string
    {
        return 'campos/' . (in_array($tipo, self::COM_ARQUIVO, true) ? $tipo : 'texto');
    }
}
