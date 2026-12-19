<?php

declare(strict_types=1);

namespace Cms;

/**
 * Confere um modulo.php ao ler: opções e tipos de campo que não existem e campos citados que faltam, com o nome
 * parecido quando há um. Quem chama é Modulos::conferir().
 */
final class Conferencia
{
    /**
     * O que está errado num modulo.php: uma opção ou um tipo de campo que não existe, um campo citado que falta.
     * Sem isso, um erro de digitação, como 'unica' no lugar de 'unico', seria ignorado sem aviso.
     *
     * @param array<string, mixed> $modulo
     * @return list<string> uma frase por problema. Vazia, está tudo certo
     */
    public static function modulo(array $modulo): array
    {
        $problemas = [];
        $obrigatorias = ['nome', 'singular', 'tabela', 'titulo', 'campos'];
        foreach (array_diff($obrigatorias, array_keys($modulo)) as $falta) {
            $problemas[] = "falta a opção '$falta'";
        }
        $conhecidas = [...$obrigatorias, ...array_keys(Modulos::PADRAO)];
        foreach (array_diff(array_keys($modulo), $conhecidas) as $opcao) {
            $problemas[] = "a opção '$opcao' não existe" . self::parecida($opcao, $conhecidas);
        }
        if (!in_array($modulo['papel'] ?? '', Modulos::PAPEIS, true)) {
            $problemas[] = "a opção 'papel' aceita só 'administrador'";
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
}
