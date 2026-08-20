<?php

namespace App\Exceptions;

use Exception;

class VideoSessionException extends Exception
{
    public function __construct(string $message = 'Error en la sesión de video.')
    {
        parent::__construct($message);
    }
}
