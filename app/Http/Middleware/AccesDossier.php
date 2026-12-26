<?php

namespace App\Http\Middleware;

use App\Models\Contrat;
use App\Models\Pret;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un contrat ou un prêt n'est accessible qu'à son commercial, ou à un responsable du même partenaire.
 * « dossier:type,modifier » le réserve à son commercial.
 */
class AccesDossier
{
    public function handle(Request $request, Closure $next, string $type, string $action = 'acceder'): Response
    {
        $id = $request->route('id') ?? $request->route('idPret');
        $dossier = ($type === 'pret' ? Pret::query() : Contrat::query())->where('id', $id)->firstOrFail();

        Gate::authorize("$action-dossier", $dossier);

        return $next($request);
    }
}
