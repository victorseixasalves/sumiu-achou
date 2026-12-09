<?php

namespace App\Enums;

enum TipoRelato: string
{
    case Perdi = 'perdi';
    case Achei = 'achei';

    public function rotulo(): string
    {
        return match ($this) {
            self::Perdi => 'Perdi',
            self::Achei => 'Achei',
        };
    }
}
