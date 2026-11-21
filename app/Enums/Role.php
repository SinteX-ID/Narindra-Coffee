<?php

namespace App\Enums;

enum Role: string
{
    case Kasir = 'kasir';
    case Barista = 'barista';
    case Owner = 'owner';
    case Admin = 'admin';

    public function home(): string
    {
        return match ($this) {
            self::Kasir => '/kasir',
            self::Barista => '/barista',
            self::Owner => '/owner',
            self::Admin => '/admin',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Kasir => 'Kasir',
            self::Barista => 'Barista',
            self::Owner => 'Owner',
            self::Admin => 'Admin',
        };
    }
}
