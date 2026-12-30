<?php

namespace App\Rota;

use App\Models\User;

/** Somebody who could be asked, and what stands against it. */
final readonly class Candidate
{
    /** @param  list<Problem>  $problems */
    public function __construct(public User $person, public array $problems) {}

    public function canTakeIt(): bool
    {
        return $this->problems === [];
    }
}
