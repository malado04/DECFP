<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Le super-admin a tous les droits.
        Gate::before(fn (User $user) => $user->hasRole('super-admin') ? true : null);

        // Accès aux données d'un centre (candidats, sessions, notes, documents).
        Gate::define('access-centre', fn (User $user, $centreId) => $centreId !== null && $user->canAccessCentre($centreId));

        // Déverrouiller une note validée.
        Gate::define('unlock-scores', fn (User $user) => $user->hasAnyRole(['ministere']));

        // Règle de mot de passe commune (création de compte, réinitialisation).
        Password::defaults(fn () => Password::min(12)->letters()->mixedCase()->numbers());
    }
}
