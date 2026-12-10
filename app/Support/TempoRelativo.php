<?php

namespace App\Support;

use Carbon\CarbonInterface;

class TempoRelativo
{
    /** "agora", "há 2 h", "há 1 dia", "há 3 dias"... */
    public static function de(?CarbonInterface $momento): string
    {
        if (! $momento) {
            return '';
        }

        $minutos = (int) abs($momento->diffInMinutes(now()));

        return match (true) {
            $minutos < 1 => 'agora',
            $minutos < 60 => 'há '.$minutos.' min',
            $minutos < 1440 => 'há '.intdiv($minutos, 60).' h',
            $minutos < 43200 => ($d = intdiv($minutos, 1440)) === 1 ? 'há 1 dia' : 'há '.$d.' dias',
            default => ($m = intdiv($minutos, 43200)) === 1 ? 'há 1 mês' : 'há '.$m.' meses',
        };
    }
}
