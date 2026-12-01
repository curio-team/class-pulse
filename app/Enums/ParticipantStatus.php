<?php

namespace App\Enums;

enum ParticipantStatus: string
{
    case Ready = 'ready';
    case Working = 'working';
    case Stuck = 'stuck';

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'Klaar',
            self::Working => 'Bezig',
            self::Stuck => 'Vast',
        };
    }
}
