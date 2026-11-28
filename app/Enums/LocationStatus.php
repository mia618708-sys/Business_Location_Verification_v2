<?php

namespace App\Enums;

enum LocationStatus: string
{
    case Pending = 'PENDING';
    case Found = 'FOUND';
    case NotFound = 'NOT_FOUND';
}
