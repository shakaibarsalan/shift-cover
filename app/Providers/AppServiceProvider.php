<?php

namespace App\Providers;

use App\Models\CoverRequest;
use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        JsonResource::withoutWrapping();
        // Outside production a query that hides in a loop is an error and not a slow page.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Other teams' shifts do not exist for you, so the answer is 404 and not 403.
        Gate::define('see-shift', fn (User $user, Shift $shift) => $shift->team_id === $user->team_id
            ? Response::allow() : Response::denyAsNotFound());
        Gate::define('see-request', fn (User $user, CoverRequest $request) => $request->shift->team_id === $user->team_id
            ? Response::allow() : Response::denyAsNotFound());
        Gate::define('take-back', fn (User $user, CoverRequest $request) => $request->asked_by === $user->id
            ? Response::allow() : Response::denyAsNotFound());
        Gate::define('plan', fn (User $user) => $user->isManager());

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower($request->string('email')).'|'.$request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
    }
}
