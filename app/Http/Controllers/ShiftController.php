<?php

namespace App\Http\Controllers;

use App\Actions\PlanShift;
use App\Http\Requests\ShiftRequest;
use App\Http\Resources\ShiftResource;
use App\Models\Shift;
use App\Models\User;
use App\Rota\Span;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ShiftController extends Controller
{
    /** For the API: my own shifts, four weeks from today or from a date. */
    public function index(Request $request, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d']]);
        $team = $user->team;
        $from = CarbonImmutable::parse($request->string('from', 'today'), $team->timezone)->startOfDay();
        $shifts = $user->shifts()
            ->during(new Span($from, $from->addWeeks(4)))
            ->with(['skill', 'openRequest'])
            ->orderBy('starts_at')
            ->get()
            ->each(fn (Shift $shift) => $shift->setRelation('team', $team));

        return ShiftResource::collection($shifts);
    }

    public function store(ShiftRequest $request, PlanShift $plan): RedirectResponse
    {
        $plan($request->shift());

        return back()->with('said', 'The shift is on the rota.');
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        Gate::authorize('see-shift', $shift);
        Gate::authorize('plan');
        $shift->delete();

        return back()->with('said', 'The shift is off the rota.');
    }
}
