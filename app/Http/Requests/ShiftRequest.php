<?php

namespace App\Http\Requests;

use App\Models\Shift;
use App\Models\Team;
use App\Rota\Span;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('plan') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $team = $this->team()->id;

        return [
            'person' => ['required', 'integer', Rule::exists('users', 'id')->where('team_id', $team)],
            'skill' => ['nullable', 'integer', Rule::exists('skills', 'id')->where('team_id', $team)],
            'date' => ['required', 'date_format:Y-m-d'],
            'from' => ['required', 'date_format:H:i'],
            'to' => ['required', 'date_format:H:i', 'different:from'],
        ];
    }

    private function team(): Team
    {
        return $this->user()->team ?? abort(401);
    }

    /** The shift as it was typed in, not saved yet. */
    public function shift(): Shift
    {
        $team = $this->team();
        $span = Span::local($this->string('date'), $this->string('from'), $this->string('to'), $team->timezone);

        return (new Shift([
            'team_id' => $team->id,
            'user_id' => $this->integer('person'),
            'skill_id' => $this->filled('skill') ? $this->integer('skill') : null,
            'starts_at' => $span->start->utc(),
            'ends_at' => $span->end->utc(),
        ]))->setRelation('team', $team);
    }
}
