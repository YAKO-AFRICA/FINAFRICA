<?php

namespace App\Http\Controllers\Admin;

use App\Models\Contrat;
use App\Models\Pret;
use App\Services\SignatureService;
use App\Services\ContratPretService;
use App\Support\Dossier;
use App\Http\Requests\AdherentRequest;
use App\Models\Adherent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class AdherentController extends Controller
{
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
    public function store(Request $request)
    {
        //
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
    public function update(AdherentRequest $request, string $id)
    {
        $pret = Pret::where('codeadherent', $id)->first();

        if ($pret && Dossier::pret($pret)->estTransmis()) {
            return response()->json(['type' => 'error', 'urlback' => '', 'message' => 'Ce prêt est déjà transmis. Il ne peut plus être modifié.', 'code' => 422]);
        }

        DB::beginTransaction();
        try {
            $sexe = $request->civilite === "Monsieur" ? "M" : "F";
                

                $Adherent = Adherent::where('id', $id)->update([
                    'civilite' => $request->civilite,
                    'nom' => $request->nom,
                    'prenom' => $request->prenom,
                    'datenaissance' => $request->datenaissance,
                    'lieunaissance' => $request->lieunaissance,
                    'sexe' => $sexe,
                    'numeropiece' => $request->numeropiece,
                    'naturepiece' => $request->naturepiece,
                    'lieuresidence' => $request->lieuresidence,
                    'profession' => $request->profession,
                    'employeur' => $request->employeur,
                    'pays' => $request->pays,
                    'email' => $request->email,
                    'telephone' => $request->telephone,
                    'telephone1' => $request->telephone1,
                    'mobile' => $request->mobile,
                    'codemembre' => 0,
                    'mobile1' => $request->mobile1,
                    'saisieLe' => now(),
                    'saisiepar' => Auth::user()->membre->idmembre,
                    'refcontratsource' => $request->refcontratsource,
                    'cleintegration' => $request->cleintegration,
                    'id_maj' => $request->id_maj,
                    'connexe' => $request->connexe,
                    'contratconnexe' => $request->contratconnexe,
                    'capitalconnexe' => $request->capitalconnexe
                ]);

                // Le dossier peut être un contrat ou un prêt : on le retrouve par son adhérent.
                $ressources = [
                    'personneressource' => $request->personneressource,
                    'contactpersonneressource' => $request->contactpersonneressource,
                    'personneressource2' => $request->personneressource2,
                    'contactpersonneressource2' => $request->contactpersonneressource2,
                ];

                Contrat::where('codeadherent', $id)->update($ressources);
                Pret::where('codeadherent', $id)->update($ressources);

                app(ContratPretService::class)->synchroniserParAdherent($id);
                app(SignatureService::class)->invaliderParAdherent($id);

                DB::commit();
            
                return response()->json([
                    'type' => 'success',
                    'urlback' => "back",
                    'message' => "Enregistré avec succès !",
                    'code' => 200,
                ]);
            } catch (\Throwable $th) {
                DB::rollBack();
                return response()->json([
                    'type' => 'error',
                    'urlback' => '',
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
