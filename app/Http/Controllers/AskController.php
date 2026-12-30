<?php

namespace App\Http\Controllers;

use App\Actions\SayNo;
use App\Actions\SayYes;
use App\Models\Answer;
use App\Models\Ask;
use App\Models\CoverStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The link in the email. It is signed, so it works on a phone where nobody is logged in, for this one question only. */
class AskController extends Controller
{
    public function show(Request $request, Ask $ask): Response
    {
        $ask->load(['person', 'request.shift.team', 'request.shift.skill', 'request.asker', 'request.cover']);
        $cover = $ask->request;

        return Inertia::render('Answer', [
            'to' => $request->fullUrl(),
            'name' => $ask->person->name,
            'team' => $cover->shift->team->name,
            'shift' => $cover->shift->label(),
            'skill' => $cover->shift->skill?->name,
            'asker' => $cover->asker->name,
            'reason' => $cover->reason,
            'answer' => $ask->answer?->value,
            'closed' => match (true) {
                $cover->status === CoverStatus::Covered && $cover->covered_by === $ask->user_id => null,
                $cover->status === CoverStatus::Covered => "{$cover->cover?->name} said yes first.",
                $cover->status === CoverStatus::Withdrawn => "{$cover->asker->name} can come after all.",
                default => null,
            },
        ]);
    }

    public function store(Request $request, Ask $ask, SayYes $yes, SayNo $no): RedirectResponse
    {
        $data = $request->validate(['answer' => ['required', Rule::enum(Answer::class)]]);
        Answer::from($data['answer']) === Answer::Yes
            ? $yes($ask->person, $ask->request)
            : $no($ask->person, $ask->request);

        return back();
    }
}
