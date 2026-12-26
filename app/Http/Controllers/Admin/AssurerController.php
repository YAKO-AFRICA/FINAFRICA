<?php

namespace App\Http\Controllers\Admin;

use App\Models\Assurer;
use App\Models\Contrat;
use App\Models\SanteAssur;
use App\Http\Requests\AssurerRequest;
use App\Services\SignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class AssurerController extends Controller
{
    private const PATHOLOGIES = ['diabete', 'avc', 'cancer', 'insuffRenal', 'hypertension'];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AssurerRequest $request)
    {
        DB::beginTransaction();
        try {
            $contrat = Contrat::where('id', $request->contrat)->first();

            // Un assuré supplémentaire ne change ni la prime, ni la surprime, ni le capital.
            Assurer::create(array_filter($request->colonnes(), fn ($valeur) => $valeur !== null) + [
                'id' => Assurer::max('id') + 1,
                'codecontrat' => $contrat->id,
                'codeadherent' => $contrat->codeadherent,
                'saisieLe' => now(),
                'saisiepar' => Auth::user()->membre->idmembre,
            ]);

            app(SignatureService::class)->invaliderParAdherent($contrat->codeadherent);

            DB::commit();

            return $this->succes('Enregistré avec succès !');
        } catch (\Throwable $th) {
            return $this->echec($th);
        }
    }

    private function succes(string $message)
    {
        return response()->json(['type' => 'success', 'urlback' => 'back', 'message' => $message, 'code' => 200]);
    }

    private function echec(\Throwable $th)
    {
        DB::rollBack();
        report($th);

        return response()->json(['type' => 'error', 'urlback' => '', 'message' => 'Une erreur est survenue. Veuillez réessayer.', 'code' => 500]);
    }
    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AssurerRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $assure = Assurer::findOrFail($id);

            // Seul l'assuré principal compte pour la prime.
            if ($assure->estPrincipal() && $request->hasAny(self::PATHOLOGIES)) {
                $this->ajusterSurprime($request, $assure);
            }

            $assure->update($request->colonnes());

            app(SignatureService::class)->invaliderParAdherent($assure->codeadherent);

            DB::commit();

            return $this->succes('Modification enregistrée avec succès !');
        } catch (\Throwable $th) {
            return $this->echec($th);
        }
    }

    /** Chaque pathologie ajoutée ou retirée change la surprime de 5000. */
    private function ajusterSurprime(Request $request, Assurer $assure): void
    {
        $sante = SanteAssur::where('codeAssur', $assure->id)->first();
        $contrat = Contrat::where('id', $assure->codecontrat)->first();
        if (! $sante || ! $contrat) {
            return;
        }

        $pathologies = $request->only(self::PATHOLOGIES);
        $surprime = 0;
        foreach ($pathologies as $pathologie => $valeur) {
            $surprime += 5000 * (($valeur === 'true') <=> ($sante->$pathologie === 'true'));
        }

        SanteAssur::where('codeAssur', $assure->id)->update($pathologies);

        if ($surprime !== 0) {
            $contrat->update([
                'surprime' => $contrat->surprime + $surprime,
                'prime' => $contrat->primepricipale + $contrat->surprime + $surprime,
            ]);
        }
    }

    public function updateAssur(AssurerRequest $request, string $id)
    {
        return $this->update($request, $id);
    }

    public function deleteAssure(string $id)
    {
        DB::beginTransaction();
        try {
            // Récupérer l'assuré
            $assure = Assurer::where('id', $id)->first();
    
            if (!$assure) {
                return response()->json([
                    'type' => 'success',
                    'urlback' => 'back',
                    'message' => "Assuré introuvable !",
                    'code' => 200,
                ]);
            }
    
            // Récupérer le contrat associé
            $contrat = Contrat::where('id', $assure->codecontrat)->first();
    
            // Récupérer les pathologies associées
            $sante = SanteAssur::where('codeAssur', $id)->first();
    
            if ($sante) {
                // Calculer la surprime à retirer
                $surprime = 0;
    
                $pathologies = [
                    'diabete' => $sante->diabete,
                    'avc' => $sante->avc,
                    'cancer' => $sante->cancer,
                    'insuffRenal' => $sante->insuffRenal,
                    'hypertension' => $sante->hypertension,
                ];
    
                foreach ($pathologies as $pathologie => $value) {
                    if ($value === 'true') {
                        $surprime += 5000;
                    }
                }
    
                // Seul l'assuré principal compte pour la prime.
                if ($contrat && $assure->estPrincipal()) {
                    $contrat->update([
                        'surprime' => max(0, $contrat->surprime - $surprime),
                        'prime' => max(0, $contrat->primepricipale + $contrat->surprime - $surprime),
                    ]);
                }
    
                // Supprimer les données de santé
                $sante->delete();
            }
    
            // Supprimer l'assuré
            $assure->delete();

            app(SignatureService::class)->invaliderParAdherent($assure->codeadherent);

            DB::commit();
    
            return response()->json([
                'type' => 'success',
                'urlback' => 'back',
                'message' => "Suppression enregistrée avec succès !",
                'code' => 200,
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'type' => 'error',
                'urlback' => 'back',
                'message' => "Erreur système ! $th",
                'code' => 500,
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
