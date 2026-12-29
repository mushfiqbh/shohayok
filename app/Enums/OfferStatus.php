<?php

namespace App\Enums;

enum OfferStatus: string
{
    case Available = 'available';
    case Claimed = 'claimed';
    case Closed = 'closed';
}
