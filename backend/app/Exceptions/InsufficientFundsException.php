<?php

namespace App\Exceptions;

use Exception;

class InsufficientFundsException extends Exception
{
    public function __construct(string $message = 'Saldo insuficiente en la wallet.')
    {
        parent::__construct($message);
    }
}
