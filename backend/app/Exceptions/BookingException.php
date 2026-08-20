<?php

namespace App\Exceptions;

use Exception;

class BookingException extends Exception
{
    public function __construct(string $message = 'Error en el booking.')
    {
        parent::__construct($message);
    }
}
