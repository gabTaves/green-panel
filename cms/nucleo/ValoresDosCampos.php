<?php

declare(strict_types=1);

namespace Cms;

/**
 * Passa o que a pessoa digitou para a forma em que o banco guarda. Quem chama é Campos::enviados(); fica à parte
 * para cada arquivo tratar de um assunto.
 */
final class ValoresDosCampos
{
    /**
     * Passa o texto enviado para a forma em que o banco guarda. Valor impossível vira null ou o padrão.
     *
     * @param array<string, mixed> $campo
     */
    public static function valor(string $texto, array $campo): string|int|null
    {
        return match ($campo['tipo']) {
            'sim_nao' => $texto === '1' ? 1 : 0,
            'imagem' => self::imagem($texto),
            'data' => self::data($texto),
            'hora' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $texto) ? $texto : null,
            'escolha' => self::escolha($texto, $campo),
            'rede' => self::rede($texto, $campo['base']),
            'mapa' => self::mapa($texto),
            default => $texto,
        };
    }

    private static function imagem(string $id): ?int
    {
        $existe = ctype_digit($id) && Banco::um('cms_imagens', ['id' => (int) $id]);

        return $existe ? (int) $id : null;
    }

    private static function data(string $texto): ?string
    {
        $data = \DateTime::createFromFormat('!Y-m-d', $texto);

        // 2027-02-31 viraria 3 de março: comparar recusa dias que não existem
        return $data && $data->format('Y-m-d') === $texto ? $texto : null;
    }

    /** @param array<string, mixed> $campo */
    private static function escolha(string $texto, array $campo): string
    {
        $padrao = $campo['padrao'] ?? array_key_first($campo['opcoes']);

        return (string) (isset($campo['opcoes'][$texto]) ? $texto : $padrao);
    }

    /** Endereço do perfil: aceita "@nome", "nome" ou o endereço, com ou sem https://. */
    private static function rede(string $texto, string $base): string
    {
        $completo = preg_match('/^https?:\/\//i', $texto);
        $soNome = preg_match('/^@?[\w.-]+$/D', $texto);

        return match (true) {
            $texto === '', (bool) $completo => $texto,
            (bool) $soNome => $base . ltrim($texto, '@'),
            default => "https://$texto",
        };
    }

    /** Um link que não serve volta como foi colado, para a pessoa corrigir. */
    private static function mapa(string $texto): string
    {
        try {
            return Mapa::guardar($texto);
        } catch (Aviso) {
            return $texto;
        }
    }
}
