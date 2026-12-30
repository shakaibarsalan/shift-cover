<?php

namespace App\Models;

enum CoverStatus: string
{
    case Open = 'open';
    case Covered = 'covered';
    case Withdrawn = 'withdrawn';
    /** The shift has started and nobody had said yes. */
    case Unfilled = 'unfilled';
}
