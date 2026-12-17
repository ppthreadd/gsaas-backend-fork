<?php

namespace App\Enums;

enum UserRole: string
{
    case APPLICANT = 'applicant';
    case GS = 'gs';
    case GPMC = 'gpmc';
    case ADMIN = 'admin';
    
    public static function values(): array {
        return array_column(self::cases(), 'value');
    }

    public function isAdmin(): bool {
        return $this === self::ADMIN || $this === self::GS;
    }

    public function isEvaluator(): bool {
        return $this === self::GPMC || $this === self::GS;
    }
}