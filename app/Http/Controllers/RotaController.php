<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\User;
use App\Rota\Candidate;
use App\Rota\Candidates;
use App\Rota\Problem;
use App\Rota\Week;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RotaController extends Controller
{
    public function show(Request $request, #[CurrentUser] User $user, Week $week): Response
    {
        $request->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        $moment = $request->filled('week')
            ? CarbonImmutable::parse($request->string('week'), $user->team->timezone)
            : CarbonImmutable::now();

        return Inertia::render('Rota', $week->for($user, $moment));
    }

    /** Who could take a shift. Everybody hears how many, and only a manager reads why somebody cannot. */
    public function candidates(#[CurrentUser] User $user, Shift $shift, Candidates $candidates): JsonResponse
    {
        Gate::authorize('see-shift', $shift);
        $all = $candidates->for($shift);

        return new JsonResponse([
            'can' => $all->filter(fn (Candidate $c) => $c->canTakeIt())->count(),
            'of' => $all->count(),
            'people' => $user->isManager() ? $all->map(fn (Candidate $c) => [
                'name' => $c->person->name,
                'problems' => array_map(fn (Problem $p) => $p->text, $c->problems),
            ]) : null,
        ]);
    }
}
