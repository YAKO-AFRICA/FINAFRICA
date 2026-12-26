<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ExtractionContrats;
use App\Http\Controllers\Controller;
use App\Models\Contrat;
use App\Models\Membre;
use App\Models\Pret;
use App\Support\Dossier;
use App\Support\FiltreContrats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RapportController extends Controller
{
    public function eSouscription(Request $request)
    {
        $filtre = new FiltreContrats($request);

        return view('rapport.eSouscription', [
            'filtre' => $filtre,
            'contrats' => $filtre->page($this->contrats()),
            'parStatut' => $filtre->sansStatut($this->contrats())->selectRaw('etape, COUNT(*) as total')->groupBy('etape')->pluck('total', 'etape'),
            'produits' => FiltreContrats::produits($this->contrats()),
            'pretsSansContrat' => $filtre->pretsSansContrat(Pret::where('partenaire', $this->partenaire())),
            'agents' => Membre::where('codepartenaire', $this->partenaire())->orderBy('nom')->get(['idmembre', 'nom', 'prenom']),
            'activeColumns' => FiltreContrats::colonnesChoisies(),
        ]);
    }

    /** Ancienne adresse du rapport des prêts : tout est dans le rapport des souscriptions. */
    public function ePret(Request $request)
    {
        return redirect()->route('report.eSouscription', ['produit' => Dossier::PRODUIT_PRET] + $request->query());
    }

    public function extraction(Request $request)
    {
        $contrats = (new FiltreContrats($request))->appliquer($this->contrats());
        $extraction = new ExtractionContrats(clone $contrats, FiltreContrats::colonnesChoisies());

        if ($request->query('format') === 'csv') {
            return $extraction->csv();
        }

        if (($total = $contrats->count()) > ExtractionContrats::MAX_EXCEL) {
            return redirect()->route('report.eSouscription', $request->except('format'))->with('erreurExtraction', sprintf(
                'L\'extraction Excel est limitée à %d lignes et votre recherche en contient %d. Réduisez la période ou choisissez CSV.',
                ExtractionContrats::MAX_EXCEL,
                $total
            ));
        }

        return $extraction->excel();
    }

    private function contrats(): Builder
    {
        return Contrat::where('partenaire', $this->partenaire());
    }

    private function partenaire(): string
    {
        return (string) Auth::user()->codepartenaire;
    }
}
