<?php

namespace App\Enums;

enum ServerSelectionType: string
{
    case Manual = 'manual';
    case RoundRobin = 'round_robin';

    public function title(): string
    {
        return __('telegram.server_selection_type.' . $this->value);
    }

    public function next(): self
    {
        return match ($this) {
            self::Manual => self::RoundRobin,
            self::RoundRobin => self::Manual,
        };
    }
}
