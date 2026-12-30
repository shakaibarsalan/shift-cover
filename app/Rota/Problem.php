<?php

namespace App\Rota;

/** Why somebody cannot take a shift, in words that can be shown to them. */
final readonly class Problem
{
    public function __construct(public Reason $reason, public string $text) {}
}
