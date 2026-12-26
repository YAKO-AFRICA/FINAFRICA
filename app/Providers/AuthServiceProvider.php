<?php

namespace App\Providers;

use App\Models\Adherent;
use App\Models\Contrat;
use App\Models\Pret;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('voir-rapport', fn (User $user) => (bool) $user->membre?->estResponsable());

        Gate::define('voir-parametres', fn (User $user) => (bool) $user->membre?->estResponsable());

        Gate::define('attribuer-roles', fn (User $user) => (bool) $user->membre?->estAdministrateur());

        // Un responsable consulte les dossiers de ses commerciaux ; seul le créateur les modifie.
        Gate::define('modifier-dossier', fn (User $user, Contrat|Pret|Adherent $dossier) => $user->idmembre
            && (string) $dossier->saisiepar === (string) $user->idmembre);

        Gate::define('acceder-dossier', fn (User $user, Contrat|Pret $dossier) => Gate::forUser($user)->allows('modifier-dossier', $dossier)
            || (Gate::forUser($user)->allows('voir-rapport') && $user->codepartenaire && $dossier->partenaire === $user->codepartenaire));
    }
}
