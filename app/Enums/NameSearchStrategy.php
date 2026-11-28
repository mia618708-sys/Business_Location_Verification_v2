<?php

namespace App\Enums;

enum NameSearchStrategy: string
{
    case BusinessLike = 'BUSINESS_LIKE';
    case PersonLike = 'PERSON_LIKE';
    case Unknown = 'UNKNOWN';
}
