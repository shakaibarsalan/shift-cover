<?php

namespace App\Models;

enum Role: string
{
    case Manager = 'manager';
    case Member = 'member';
}
