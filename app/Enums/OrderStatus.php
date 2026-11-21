<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguBayar = 'menunggu_bayar';
    case Antre = 'antre';
    case Proses = 'proses';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';
}
