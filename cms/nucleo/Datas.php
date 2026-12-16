<?php

declare(strict_types=1);

namespace Cms;

/** Datas e horas por extenso, sem depender da extensão intl, que nem toda hospedagem tem. */
final class Datas
{
    private const MESES = [
        'pt' => ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'],
        'es' => ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    ];

    /** "12 de março de 2027", "12 a 15 de março de 2027" ou "30 de março a 2 de abril de 2027". Recebe AAAA-MM-DD. */
    public static function periodo(string $inicio, string $fim = '', ?string $idioma = null): string
    {
        if ($inicio === '') {
            return '';
        }
        $lingua = substr($idioma ?? Idiomas::atual(), 0, 2);
        [$ano, $mes, $dia] = array_map('intval', explode('-', $inicio));
        [$ano2, $mes2, $dia2] = $fim === '' ? [$ano, $mes, $dia] : array_map('intval', explode('-', $fim));
        $um = $inicio === $fim || $fim === '';
        if (!isset(self::MESES[$lingua])) {
            return implode(' – ', array_map(static fn (string $data): string => date('d/m/Y', (int) strtotime($data)), $um ? [$inicio] : [$inicio, $fim]));
        }
        $nome = static fn (int $m): string => self::MESES[$lingua][$m - 1];
        if ($lingua === 'en') {
            return match (true) {
                $um => "{$nome($mes)} $dia, $ano",
                $ano !== $ano2 => "{$nome($mes)} $dia, $ano – {$nome($mes2)} $dia2, $ano2",
                $mes !== $mes2 => "{$nome($mes)} $dia – {$nome($mes2)} $dia2, $ano",
                default => "{$nome($mes)} {$dia}–{$dia2}, $ano",
            };
        }
        $ate = $lingua === 'es' ? 'al' : 'a';
        $d = static fn (int $n): string => $n === 1 && $lingua === 'pt' ? '1º' : (string) $n;

        return match (true) {
            $um => "{$d($dia)} de {$nome($mes)} de $ano",
            $ano !== $ano2 => "{$d($dia)} de {$nome($mes)} de $ano $ate {$d($dia2)} de {$nome($mes2)} de $ano2",
            $mes !== $mes2 => "{$d($dia)} de {$nome($mes)} $ate {$d($dia2)} de {$nome($mes2)} de $ano",
            default => "{$d($dia)} $ate {$d($dia2)} de {$nome($mes)} de $ano",
        };
    }

    /** "20:30" vira "20h30" em português. Nos outros idiomas, fica como está. */
    public static function hora(?string $hora, ?string $idioma = null): string
    {
        if (!$hora || !str_starts_with($idioma ?? Idiomas::atual(), 'pt')) {
            return (string) $hora;
        }
        [$h, $m] = explode(':', $hora);

        return (int) $h . 'h' . ($m === '00' ? '' : $m);
    }
}
