<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('fr');
        Paginator::defaultView('partials.pagination');

        // Super admin + admin : créer, modifier, supprimer
        Gate::define('manage', fn (User $user) => $user->canManage());

        // Super admin uniquement : gestion des utilisateurs
        Gate::define('manage-users', fn (User $user) => $user->isSuperAdmin());
    }
}
