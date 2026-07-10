<?php

namespace App\Exceptions;

use Exception;

class InsufficientCoinsException extends Exception
{
    protected $message = 'Koin Anda tidak cukup untuk melakukan gacha ini.';
}
