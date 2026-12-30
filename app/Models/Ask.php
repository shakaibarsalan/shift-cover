<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person who was asked, and what they said.
 *
 * @property int $id
 * @property int $cover_request_id
 * @property int $user_id
 * @property Answer|null $answer
 * @property CarbonImmutable|null $answered_at
 * @property-read CoverRequest $request
 * @property-read User $person
 */
class Ask extends Model
{
    protected $fillable = ['cover_request_id', 'user_id', 'answer', 'answered_at'];

    protected function casts(): array
    {
        return ['answer' => Answer::class, 'answered_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<CoverRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(CoverRequest::class, 'cover_request_id');
    }

    /** @return BelongsTo<User, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
