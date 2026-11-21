<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Qris = 'qris';
    case Transfer = 'transfer';
}
