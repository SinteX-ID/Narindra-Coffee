<?php

namespace App\Exceptions;

use Exception;

class ShiftNotOpenException extends Exception
{
    public function __construct()
    {
        parent::__construct('Kasir belum membuka shift.');
    }
}
