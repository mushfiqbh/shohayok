<?php

namespace App\Enums;

/** Blood requests and relief needs. */
enum RequestStatus: string
{
    case Open = 'open';
    case Fulfilled = 'fulfilled';
    case Cancelled = 'cancelled';
}
