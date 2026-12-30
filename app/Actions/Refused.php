<?php

namespace App\Actions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** The request was understood, but by now the answer is no. The message is meant for the person who asked. */
final class Refused extends RuntimeException
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? new JsonResponse(['message' => $this->getMessage()], 409)
            : back()->withErrors(['refused' => $this->getMessage()]);
    }

    /** Not an error of the program, so not for the log. */
    public function report(): bool
    {
        return true;
    }
}
