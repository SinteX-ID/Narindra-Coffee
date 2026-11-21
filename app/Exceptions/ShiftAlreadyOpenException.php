<?php

namespace App\Exceptions;

use Exception;

class ShiftAlreadyOpenException extends Exception
{
    public function __construct()
    {
        parent::__construct('Kasir ini masih memiliki shift yang terbuka.');
    }
}
