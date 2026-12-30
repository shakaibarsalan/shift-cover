<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Somebody cannot work a shift and asks the others. The shift stays theirs until one of the others says yes.
 *
 * @property int $id
 * @property int $shift_id
 * @property int $asked_by
 * @property string|null $reason
 * @property CoverStatus $status
 * @property int|null $covered_by
 * @property CarbonImmutable|null $settled_at
 * @property CarbonImmutable|null $manager_told_at
 * @property-read Shift $shift
 * @property-read User $asker
 * @property-read User|null $cover
 * @property-read Collection<int, Ask> $asks
 */
class CoverRequest extends Model
{
    protected $fillable = ['shift_id', 'asked_by', 'reason', 'status', 'covered_by', 'settled_at', 'manager_told_at'];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return [
            'status' => CoverStatus::class,
            'settled_at' => 'immutable_datetime',
            'manager_told_at' => 'immutable_datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === CoverStatus::Open;
    }

    /** @return BelongsTo<Shift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /** @return BelongsTo<User, $this> */
    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asked_by');
    }

    /** @return BelongsTo<User, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'covered_by');
    }

    /** @return HasMany<Ask, $this> */
    public function asks(): HasMany
    {
        // Every ask knows its request without another query.
        return $this->hasMany(Ask::class)->chaperone('request');
    }
}
