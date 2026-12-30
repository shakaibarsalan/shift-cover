<?php

namespace App\Models;

use App\Rota\Span;
use Carbon\CarbonImmutable;
use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $team_id
 * @property int|null $user_id
 * @property int|null $skill_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property-read Team $team
 * @property-read User|null $person
 * @property-read Skill|null $skill
 * @property-read CoverRequest|null $openRequest
 *
 * @method static Builder<Shift> during(Span $window)
 */
class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory;

    protected $fillable = ['team_id', 'user_id', 'skill_id', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function span(): Span
    {
        return new Span($this->starts_at, $this->ends_at);
    }

    /** The times as the team's clock shows them, for example "Sat 2 Jan, 07:00 to 15:00". */
    public function label(): string
    {
        $timezone = $this->team->timezone;

        return $this->starts_at->setTimezone($timezone)->format('D j M, H:i').' to '.$this->ends_at->setTimezone($timezone)->format('H:i');
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }

    /** @param  Builder<Shift>  $query */
    #[Scope]
    protected function during(Builder $query, Span $window): void
    {
        $query->where('starts_at', '<', $window->end->utc())->where('ends_at', '>', $window->start->utc());
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<User, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Skill, $this> */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    /** @return HasOne<CoverRequest, $this> */
    public function openRequest(): HasOne
    {
        return $this->hasOne(CoverRequest::class)->where('status', CoverStatus::Open);
    }
}
