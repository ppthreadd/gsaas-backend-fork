<?php

namespace App\Enums;

enum AcademicTermStatus: string
{
    case CLOSED = 'closed';
    case ACTIVE = 'active';
    case FUTURE = 'future';
}
