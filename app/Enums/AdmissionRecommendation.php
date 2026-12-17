<?php

namespace App\Enums;

enum AdmissionRecommendation: string
{
    case REGULAR = 'regular';
    case PROBATIONARY = 'probationary';
    case PROVISIONAL = 'provisional';
    case DENIED = 'denied';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function requiresAdviser(): bool
    {
        return match($this) {
            self::REGULAR, self::PROBATIONARY, self::PROVISIONAL => true,
            self::REJECTED => false,
        };
    }
}