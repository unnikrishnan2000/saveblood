<?php

namespace App\Enums;

enum BloodBagStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Dispatched = 'dispatched';
    case Expired = 'expired';
}
