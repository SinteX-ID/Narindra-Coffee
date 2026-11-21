<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use Exception;

class StatusConflictException extends Exception
{
    public function __construct(
        public readonly OrderStatus $current,
        public readonly OrderStatus $expected,
    ) {
        parent::__construct('Status order sudah berubah menjadi '.$current->value.' oleh perangkat lain. Silakan segarkan.');
    }
}
