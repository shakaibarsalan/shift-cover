<?php

namespace App\Rota;

enum Reason: string
{
    case Skill = 'skill';
    case Busy = 'busy';
    case Rest = 'rest';
    case Hours = 'hours';
}
