<?php

namespace App\Http\Middleware;

use App\Models\Adherent;
use App\Models\Assurer;
use App\Models\Beneficiaire;
use App\Models\Contrat;
use App\Models\Pret;
use App\Models\TblDocument;
use App\Support\Dossier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adhérent, assurés, bénéficiaires et documents : seul le créateur du dossier peut les modifier, avant la transmission.
 * « proprietaire:type » lit le numéro dans l'adresse, « proprietaire:type,champ » dans le formulaire.
 */
class ProprietaireDossier
{
    public function handle(Request $request, Closure $next, string $type, ?string $champ = null): Response
    {
        $id = $champ ? $request->input($champ) : $request->route('id');
        abort_unless(is_scalar($id), 404);

        $dossiers = $this->dossiers($type, $id);
        abort_if($dossiers->isEmpty(), 404);
        $dossiers->each(fn (Contrat|Pret|Adherent $dossier) => Gate::authorize('modifier-dossier', $dossier));

        foreach ($dossiers->reject(fn ($dossier) => $dossier instanceof Adherent) as $dossier) {
            $dossier = $dossier instanceof Pret ? Dossier::pret($dossier) : Dossier::contrat($dossier);

            if ($refus = $dossier->refusModification()) {
                return response()->json(['type' => 'error', 'success' => false, 'urlback' => '', 'message' => $refus, 'code' => 422]);
            }
        }

        return $next($request);
    }

    private function dossiers(string $type, int|string|null $id): Collection
    {
        $modele = match ($type) {
            'contrat' => Contrat::class,
            'pret' => Pret::class,
            'adherent' => Adherent::class,
            'assure' => Assurer::class,
            'beneficiaire' => Beneficiaire::class,
            'document' => TblDocument::class,
        };
        $ligne = $modele::where('id', $id)->firstOrFail();

        return match ($type) {
            'contrat', 'pret' => collect([$ligne]),
            'adherent' => $this->parAdherent($id),
            'document' => collect([Dossier::duDocument($ligne)?->modele])->filter(),
            default => $this->parLigne($ligne),
        };
    }

    /** L'adhérent d'abord : le numéro de contrat d'une ancienne ligne de prêt n'est pas fiable. */
    private function parLigne(Assurer|Beneficiaire $ligne): Collection
    {
        if ($ligne->codepret) {
            return Pret::where('id', $ligne->codepret)->get();
        }

        $dossiers = $ligne->codeadherent ? $this->parAdherent($ligne->codeadherent) : collect();

        return $dossiers->isEmpty() && $ligne->codecontrat ? Contrat::where('id', $ligne->codecontrat)->get() : $dossiers;
    }

    private function parAdherent(int|string $id): Collection
    {
        $dossiers = Contrat::where('codeadherent', $id)->get()->toBase()->concat(Pret::where('codeadherent', $id)->get());

        return $dossiers->isEmpty() ? Adherent::where('id', $id)->get()->toBase() : $dossiers;
    }
}
