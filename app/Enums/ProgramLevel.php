<?php

namespace App\Enums;

enum ProgramLevel: string {
    case NON_DEGREE = 'non-degree';
    case GRADUATE_DIPLOMA = 'diploma';
    case MASTERS = 'masters';
    case DOCTORATE = 'doctorate';
}