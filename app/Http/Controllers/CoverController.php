<?php

namespace App\Http\Controllers;

use App\Actions\AskForCover;
use App\Actions\SayNo;
use App\Actions\SayYes;
use App\Actions\TakeBack;
use App\Http\Resources\CoverRequestResource;
use App\Models\Answer;
use App\Models\CoverRequest;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** The same three steps for the page and for the API. */
class CoverController extends Controller
{
    public function store(Request $request, #[CurrentUser] User $user, Shift $shift, AskForCover $ask): RedirectResponse|JsonResponse
    {
        Gate::authorize('see-shift', $shift);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        $cover = $ask($user, $shift, $data['reason'] ?? null);
        $asked = $cover->asks()->count();

        return $request->expectsJson()
            ? CoverRequestResource::make($cover->load(['shift.team', 'shift.skill', 'asker', 'cover']))->response()->setStatusCode(201)
            : back()->with('said', $asked === 0
                ? 'Nobody can take this shift, so your manager has been told.'
                : ($asked === 1 ? 'One colleague has been asked.' : "$asked colleagues have been asked.").' The shift is yours until somebody says yes.');
    }

    public function answer(Request $request, #[CurrentUser] User $user, CoverRequest $cover, SayYes $yes, SayNo $no): RedirectResponse|JsonResponse
    {
        Gate::authorize('see-request', $cover);
        $data = $request->validate(['answer' => ['required', Rule::enum(Answer::class)]]);
        if (Answer::from($data['answer']) === Answer::Yes) {
            $yes($user, $cover);
            $said = 'Thank you! The shift is yours now.';
        } else {
            $no($user, $cover);
            $said = 'All right. You can still change your mind while the shift is open.';
        }

        return $request->expectsJson()
            ? CoverRequestResource::make($cover->fresh(['shift.team', 'shift.skill', 'asker', 'cover']))->response()
            : back()->with('said', $said);
    }

    public function destroy(Request $request, CoverRequest $cover, TakeBack $takeBack): RedirectResponse|Response
    {
        Gate::authorize('take-back', $cover);
        $takeBack($cover);

        return $request->expectsJson() ? response()->noContent() : back()->with('said', 'Good. The shift stays yours.');
    }
}
