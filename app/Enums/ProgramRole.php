<?php

namespace App\Enums;

enum ProgramRole: string {
    case MEMBER = 'member';
    case CO_CHAIR = 'co-chair';
    case CHAIR = 'chair';
    
    public static function values(): array {
        return array_column(self::cases(), 'value');
    }

    public static function leadership(): array {
        return [self::CO_CHAIR->value, self::CHAIR->value];
    }

    public function isLeadership(): bool {
        return in_array($this, [
            self::CHAIR,
            self::CO_CHAIR
        ]);
    }
}