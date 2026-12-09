<?php

namespace App\Enums;

enum StatusRelato: string
{
    case Aberto = 'aberto';
    case Resolvido = 'resolvido';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Aberto',
            self::Resolvido => 'Resolvido',
            self::Cancelado => 'Cancelado',
        };
    }
}
