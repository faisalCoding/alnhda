<?php

namespace App\Enums;

/**
 * How soon an incoming request deserves a call back.
 */
enum RequestPriority: string
{
    case High = 'high';
    case Normal = 'normal';
    case Low = 'low';

    public function label(): string
    {
        return match ($this) {
            self::High => 'عاجل',
            self::Normal => 'عادي',
            self::Low => 'منخفض',
        };
    }
}
