<?php

namespace App\Http\Middleware;

use App\Models\Contrat;
use App\Models\Pret;
use App\Support\Dossier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un contrat ou un prêt n'est accessible qu'à son commercial, ou à un responsable du même partenaire.
 * « dossier:type,modifier » le réserve à son commercial ; « dossier:type,modifier,ouvert » refuse aussi un dossier transmis.
 */
class AccesDossier
{
    public function handle(Request $request, Closure $next, string $type, string $action = 'acceder', ?string $etat = null): Response
    {
        $id = $request->route('id') ?? $request->route('idPret');
        $dossier = ($type === 'pret' ? Pret::query() : Contrat::query())->where('id', $id)->firstOrFail();

        Gate::authorize("$action-dossier", $dossier);

        $dossier = $dossier instanceof Pret ? Dossier::pret($dossier) : Dossier::contrat($dossier);

        if ($etat === 'ouvert' && $refus = $dossier->refusModification()) {
            // Page : retour à la fiche. Formulaire : format attendu par custom.js.
            return $request->isMethod('GET')
                ? redirect($dossier->urlFiche())->with('avertissement', $refus)
                : response()->json(['type' => 'error', 'success' => false, 'urlback' => '', 'message' => $refus, 'code' => 422]);
        }

        return $next($request);
    }
}
