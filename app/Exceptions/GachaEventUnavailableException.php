<?php

namespace App\Exceptions;

use Exception;

class GachaEventUnavailableException extends Exception
{
    protected $message = 'Event gacha ini tidak aktif atau konfigurasi drop rate belum lengkap (total harus 100%).';
}
