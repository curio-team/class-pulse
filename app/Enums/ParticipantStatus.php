<?php

namespace App\Enums;

enum ParticipantStatus: string
{
    case Ready = 'ready';
    case Working = 'working';
    case Stuck = 'stuck';
}
