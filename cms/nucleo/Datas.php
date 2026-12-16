<?php

declare(strict_types=1);

namespace Cms;

/** Datas e horas por extenso, sem depender da extensão intl, que nem toda hospedagem tem. */
final class Datas
{
    private const MESES = [
        'pt' => [
            1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
            'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
        ],
        'es' => [
            1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
            'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
        ],
        'en' => [
            1 => 'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December',
        ],
    ];

    /**
     * "12 de março de 2027", "12 a 15 de março de 2027" ou "30 de março a 2 de abril de 2027".
     * As datas vêm como no banco: AAAA-MM-DD.
     */
    public static function periodo(string $inicio, string $fim = '', ?string $idioma = null): string
    {
        if ($inicio === '') {
            return '';
        }
        $fim = $fim ?: $inicio;

        return match (substr($idioma ?? Idiomas::atual(), 0, 2)) {
            'pt' => self::latino($inicio, $fim, self::MESES['pt'], 'a', '1º'),
            'es' => self::latino($inicio, $fim, self::MESES['es'], 'al', '1'),
            'en' => self::ingles($inicio, $fim),
            default => self::emNumeros($inicio, $fim),
        };
    }

    /** Data e hora do banco para ler na tela: 16/12/2026 15:30. */
    public static function comHora(string $quando): string
    {
        return date(t('formato.data_hora'), (int) strtotime($quando));
    }

    /** "20:30" vira "20h30" em português. Nos outros idiomas, fica como está. */
    public static function hora(?string $hora, ?string $idioma = null): string
    {
        $portugues = str_starts_with($idioma ?? Idiomas::atual(), 'pt');
        if (!$hora || !$portugues) {
            return (string) $hora;
        }
        [$horas, $minutos] = explode(':', $hora);

        return (int) $horas . 'h' . ($minutos === '00' ? '' : $minutos);
    }

    /**
     * Quando é um evento da agenda.
     *
     * @param array<string, mixed> $evento com data, data_fim e hora
     * @return array{texto: string, codigo: string} o texto para ler e o código para o atributo datetime
     */
    public static function doEvento(array $evento): array
    {
        $periodo = self::periodo((string) $evento['data'], (string) $evento['data_fim']);

        return [
            'texto' => implode(', ', array_filter([$periodo, self::hora($evento['hora'])])),
            'codigo' => implode('T', array_filter([$evento['data'], $evento['hora']])),
        ];
    }

    /**
     * Português e espanhol, que escrevem o dia antes do mês.
     *
     * @param array<int, string> $meses
     */
    private static function latino(string $inicio, string $fim, array $meses, string $ate, string $primeiro): string
    {
        [$ano, $mes, $dia] = self::partes($inicio);
        [$anoFim, $mesFim, $diaFim] = self::partes($fim);
        $dia = $dia === 1 ? $primeiro : $dia;
        $diaFim = $diaFim === 1 ? $primeiro : $diaFim;

        $ultimoDia = "$diaFim de {$meses[$mesFim]} de $anoFim";

        return match (true) {
            $inicio === $fim => $ultimoDia,
            $ano !== $anoFim => "$dia de {$meses[$mes]} de $ano $ate $ultimoDia",
            $mes !== $mesFim => "$dia de {$meses[$mes]} $ate $ultimoDia",
            default => "$dia $ate $ultimoDia",
        };
    }

    private static function ingles(string $inicio, string $fim): string
    {
        [$ano, $mes, $dia] = self::partes($inicio);
        [$anoFim, $mesFim, $diaFim] = self::partes($fim);
        $comeco = self::MESES['en'][$mes] . " $dia";
        $ultimoDia = self::MESES['en'][$mesFim] . " $diaFim, $anoFim";

        return match (true) {
            $inicio === $fim => $ultimoDia,
            $ano !== $anoFim => "$comeco, $ano – $ultimoDia",
            $mes !== $mesFim => "$comeco – $ultimoDia",
            default => "{$comeco}–$diaFim, $ano",
        };
    }

    /** Para idiomas sem a lista de meses: 12/03/2027. */
    private static function emNumeros(string $inicio, string $fim): string
    {
        $datas = array_unique([$inicio, $fim]);

        return implode(' – ', array_map(
            static fn (string $data): string => date('d/m/Y', (int) strtotime($data)),
            $datas
        ));
    }

    /** @return array{int, int, int} ano, mês e dia */
    private static function partes(string $data): array
    {
        return array_map('intval', explode('-', $data));
    }
}
