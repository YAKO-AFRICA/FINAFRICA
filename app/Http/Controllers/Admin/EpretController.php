<?php

namespace App\Http\Controllers\Admin;

use PDF;

use Carbon\Carbon;

use App\Models\Pret;
use App\Models\Membre;
use App\Models\Assurer;
use App\Models\Contrat;
use App\Models\Product;
use App\Models\Adherent;
use App\Models\TblVille;
use App\Models\TblAgence;
use App\Models\Profession;
use App\Models\TblSociete;
use App\Models\Beneficiaire;
use Illuminate\Http\Request;
use App\Models\TblProfession;
use App\Models\AssureGarantie;
use App\Models\ProduitGarantie;
use App\Models\DeclarationSante;
use App\Models\TblSecteurActivite;
use App\Services\BulletinService;
use App\Services\ContratPretService;
use App\Services\SignatureService;
use App\Http\Requests\StorePretRequest;
use App\Support\Dossier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use PhpOffice\PhpSpreadsheet\IOFactory;

class EpretController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function demoSimulateur()
    {
        // $user = Auth::user()->idmembre;
        // $membre = Membre::where('idmembre', $user)->with('zone')->first();
        // dd($membre);
        return view('epret.newSimule');
    }
    public function index()
    {
        return redirect()->route('prod.index', ['produit' => Dossier::PRODUIT_PRET]);
    }

    public function simulateur()    
    {

        return view('epret.simulateur');
    }

    public function storeSimulation(Request $request)
    {
        // Stockez les données dans la session
        session(['simulationData' => $request->all()]);

        return response()->json(['message' => 'Simulation data stored successfully']);
    }



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        // Le montant, la durée et la prime viennent de la simulation.
        if (! session('simulationData.montant')) {
            return redirect()->route('epret.simulateur');
        }

        $product = Product::where('CodeProduit', 'loyemp')->first();

        $productGarantie = ProduitGarantie::where('CodeProduit','loyemp')->get();
        $villes =  TblVille::select('libelleVillle')->get();
        $professions =  Profession::select('MonLibelle')->get();
        $secteurActivites =  TblSecteurActivite::select('MonLibelle')->get();
        $societes =  TblSociete::select('MonLibelle')->get();
        $agences =  TblAgence::select('NOM_LONG')->get();

        $simulationData = session('simulationData', []);


        return view('epret.create', compact('product', 'villes', 'secteurActivites', 'professions','productGarantie','societes','agences','simulationData'));
    }


    public function saveBeneficiarySession(Request $request)
    {
        // Validation des champs requis
        $validated = $request->validate([
            'nomBenef' => 'required|string|max:255',
            'prenomBenef' => 'required|string|max:255',
            'datenaissanceBenef' => 'required|date',
            'lieunaissanceBenef' => 'required|string|max:255',
            'lieuResidenceBenef' => 'required|string|max:255',
            'numPhoneBenef' => 'required|string|max:20',
            'emailBenef' => 'required|email|max:255',
            'capitalBenef' => 'required|numeric'
        ]);

        // Stocker les données dans la session
        Session::put('beneficiaryDefault', $validated);
        Log::info("Données sauvegardées dans la session : " . json_encode($validated));

        return response()->json(['success' => true, 'message' => 'Bénéficiaire sauvegardé dans la session']);
    }

    


    /**
     * Store a newly created resource in storage.
     */
        public function store(StorePretRequest $request, ContratPretService $contrats)
        {

            DB::beginTransaction();
            try {

                $sexe = $request->civilite === "Monsieur" ? "M" : "F";
                $datenaissance = Carbon::parse($request->datenaissance)->format('Y-m-d H:i:s');

                // Verrou : deux enregistrements simultanés ne doivent pas recevoir le même numéro.
                $idAdherent = (int) Adherent::query()->lockForUpdate()->max('id') + 1;
                $idPret = (int) Pret::query()->lockForUpdate()->max('id') + 1;
                $idGarantie = AssureGarantie::max('id') + 1;
                $idGarantieTwo = $idGarantie + 1;
                $idAssurer = (int) Assurer::query()->lockForUpdate()->max('id') + 1;

                $Adherent = Adherent::create([
                    'id' => $idAdherent,
                    'civilite' => $request->civilite,
                    'nom' => $request->nom,
                    'prenom' => $request->prenom,
                    'datenaissance' => $datenaissance,
                    'lieunaissance' => $request->lieunaissance,
                    'sexe' => $sexe,
                    'numeropiece' => $request->numeropiece,
                    'naturepiece' => $request->naturepiece,
                    'lieuresidence' => $request->lieuresidence,
                    'profession' => $request->profession,
                    'employeur' => $request->employeur,
                    'pays' => $request->pays,
                    'estmigre' => 0,
                    'email' => $request->email,
                    'telephone' => $request->telephone,
                    'telephone1' => $request->telephone1,
                    'mobile' => $request->mobile,
                    'codemembre' => 0,
                    'mobile1' => $request->mobile1,
                    'saisieLe' => now(),
                    'saisiepar' => Auth::user()->membre->idmembre,
                    'refcontratsource' => $request->refcontratsource,
                    'cleintegration' => "040225",
                    'id_maj' => $request->id_maj,
                    'connexe' => $request->connexe,
                    'contratconnexe' => $request->contratconnexe,
                    'capitalconnexe' => $request->capitalconnexe
                ])->save();

                Assurer::create([
                    'id' => $idAssurer,
                    'civilite' => $request->civilite,
                    'nom' => $request->nom,
                    'prenom' => $request->prenom,
                    'datenaissance' => $datenaissance,
                    'codeadherent' => $idAdherent, // codecontrat est rempli à la création du contrat
                    'lieunaissance' => $request->lieunaissance,
                    'numeropiece' => $request->numeropiece,
                    'naturepiece' => $request->naturepiece ?? null,
                    'lieuresidence' => $request->lieuresidence ?? null,
                    // 'filiation' => $assure['lienParente'],
                    'mobile' => $request->mobile ?? null,
                    'estmigre' => 0 ?? null,
                    'email' => $request->email ?? null,
                    'sexe' => $sexe,
                    'saisieLe' => now(),
                    'saisiepar' => auth::user()->membre->idmembre,
                ]);

                if($request->primeObseque != null){
                    $disableYako = 0;
                }else{
                    $disableYako = 1;
                }
                $commonData = [
                    'codeassure' => $idAssurer,
                    'codecontrat' => $idPret,
                    'estmigre' => 0,
                    'refcontratsource' => $idPret,
                    'codeoperation' => 00,
                ];
                
                $garanties = [
                    [
                        'id' => $idGarantie,
                        'codeproduitgarantie' => "DECES",
                        'idproduitparantie' => 59,
                        'monlibelle' => 'DECES',
                        'prime' => 5000,
                        'primeaccesoire' => 0,
                        'primetotal' => 5000,
                        'type' => "Mixte",
                        'capitalgarantie' => "500000",
                    ],
                    [
                        'id' => $idGarantieTwo,
                        'codeproduitgarantie' => "YKEMP",
                        'idproduitparantie' => 153,
                        'monlibelle' => 'Yako Emprunteur',
                        'prime' => 0,
                        'primeaccesoire' => 0,
                        'primetotal' => 0,
                        'type' => "Mixte",
                        'capitalgarantie' => "0",
                    ],
                ];
                
                foreach ($garanties as $garantie) {
                    AssureGarantie::create(array_merge($garantie, $commonData))->save();
                }

   

                $newPret = Pret::create([
                    'id' => $idPret,
                    'typepret' => $request->typPret,
                    'effetgarantie' => $request->loanDateMiseEnPlace,
                    'montantpret' => $request->montant,
                    'dateecheancedebut' => $request->firstDateEcheance,
                    'dateecheancefin' => $request->lasLoanDateRembour,

                    'remboursement' => $request->periodiciterRembou,
                    'numerocompte' => $request->numerocompte,

                    'txprimeunique' => $request->txprimeunique,
                    'txsurprime' => $request->txsurprime,
                    'txprimedef' => $request->txprimedef,

                    'prime' => $request->prime,

                    'primeht' => $request->prime,

                    'montantsurprime' => $request->montantsurprime,
                    'fraisaccessoires' => $request->fraisaccessoires,
                    'fraismedicaux' => $request->fraismedicaux,
                    'duree' => $request->duree,

                    'taille' => $request->taille,
                    'poids' => $request->poids,

                    'partenaire' => Auth::user()->membre->codepartenaire,
                    'periodicite' => $request->periodiciterPrime,
                    'tension' => $request->tensionMin,
                    'fumezvous' => $request->smoking,
                    'nbcigarettejour' => $request->nbcigarettejour,
                    'buvezvous' => $request->alcohol,
                    'distraction' => $request->distractions,
                    'estinfirme' => $request->accident,

                    'saisiele' => now(),
                    'saisiepar' => Auth::user()->idmembre,   
                    'codeagent' => Auth::user()->membre->codeagent,
                    'nomagent' => trim(Auth::user()->membre->nom.' '.Auth::user()->membre->prenom),

                    'encotation' => 0,

                    'etat' => 1,
                    'codeadherent' => $idAdherent,
                    'estmigre' => 0,

                    'primeobseque' => $request->primeObseque,


                    'capital' => 1000000,

                    // 'beneficiaireaudeces' => $request->beneficiaireaudeces,

                    'personneressource' => $request->personneressource,
                    'contactpersonneressource' => $request->contactpersonneressource,
                    'personneressource2' => $request->personneressource2,
                    'contactpersonneressource2' => $request->contactpersonneressource2,

                    // 'rib' => $request->rib,

                    'estsportif' => $request->sport,
                    'sportpratique' => $request->typeSport,

                    'primerisque' => $request->primeRisque,
                    'primeemprunteur' => $request->primeEmprunteur,

                    'numeroclient' => $request->numeroclient,

                    'typeadherent' => 'Individuel',

                    'unableyako' => $disableYako,

                    'naturepret' => $request->naturePret,
                    
                ]);


                $santeData = DeclarationSante::create([
                    'taille' => $request->taille,
                    'poids' => $request->poids,
                    'tensionMin' => $request->tensionMin,
                    'tensionMax' => $request->tensionMax,
                    'smoking' => $request->smoking,
                    'alcohol' => $request->alcohol,
                    'sport' => $request->sport,
                    'typeSport' => $request->typeSport,
                    'accident' => $request->accident,
                    'treatment' => $request->treatment, // trantement medical 6 dernier mois
                    'transSang' => $request->transSang, // transfusion de sang 6 dernier mois
                    'interChirugiale' => $request->interChirugiale, // intervention chirurgicaledeja subit
                    'prochaineInterChirugiale' => $request->prochaineInterChirugiale, // intervention chirurgicale prochaine
                    'diabetes' => $request->diabetes,
                    'hypertension' => $request->hypertension,
                    'sickleCell' => $request->sickleCell,
                    'liverCirrhosis' => $request->liverCirrhosis,
                    'lungDisease' => $request->lungDisease,
                    'cancer' => $request->cancer,
                    'anemia' => $request->anemia,
                    'kidneyFailure' => $request->kidneyFailure,
                    'stroke' => $request->stroke,
                    'codePret' => $idPret
                    
                ]);
                
    
                // if ($beneficiaryData) {
                    $beneficiary = new Beneficiaire();
                    // $beneficiary->id = $idBenef + 1;
                    $beneficiary->prenom = "FINAFRICA";
                    $beneficiary->nom = "FINAFRICA";
                    $beneficiary->lieuresidence = "SIEGE FINAFRICA";
                    $beneficiary->telephone = "0000000000";
                    $beneficiary->email = "0HqKk@example.com";
                    $beneficiary->codepret = $idPret;
                    $beneficiary->save();
            
                    // Session::forget('beneficiaryData');
                // }
                foreach ($request->input('beneficiaires', []) as $benefData) {
                    Beneficiaire::create([
                        'nom' => $benefData['nom'],
                        'prenom' => $benefData['prenom'],
                        'datenaissance' => Carbon::parse($benefData['date_naissance'])->format('Y-m-d'),
                        'codepret' => $idPret,
                        'codeadherent' => $idAdherent,
                        'lieunaissance' => $benefData['lieu_naissance'] ?? null,
                        'lieuresidence' => $benefData['lieu_residence'] ?? null,
                        'mobile' => $benefData['telephone'],
                        'email' => $benefData['email'] ?? null,
                        'saisieLe' => now(),
                        'saisiepar' => Auth::user()->membre->idmembre,
                    ]);
                }

                // Le contrat fait foi dès maintenant (étape 1) : c'est lui qui porte les documents et sera transmis.
                $contrat = $contrats->synchroniser(Pret::where('id', $idPret)->firstOrFail());

                DB::commit();

                return response()->json([
                    'type' => 'success',
                    'urlback' => route('signature.show', ['type' => Dossier::CONTRAT, 'id' => $contrat->id]),
                    'message' => 'Enregistré avec succès !',
                    'code' => 200,
                ]);


                
                
            } catch (\Throwable $th) {
                DB::rollBack();

                Log::error('Enregistrement du prêt impossible', ['error' => $th]);
                return response()->json([
                    'type' => 'error',
                    'urlback' => '',
                    'message' => "Le prêt n'a pas pu être enregistré. Réessayez.",
                    'code' => 500,
                ]);
            }
        }

        public function printLoanBia($idPret, BulletinService $bulletins)
        {
            return $bulletins->reponse(Dossier::trouver(Dossier::PRET, $idPret));
        }

        public function generateBu()
        {
            try {

                // $pret = Pret::where('id', '1637')->with('sante', 'beneficiaires')->first();
                $contrat = Contrat::where('id', '1')->first();

                // Chargement de la vue avec les données
                $pdf = PDF::loadView('productions.components.bullettin.assurCompte', ['contrat' => $contrat]);

                // Option 1 : Retourner directement le PDF pour téléchargement
                return $pdf->stream('bulletin_proposition.pdf');

            } catch (\Exception $e) {
                return [
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {

        set_time_limit(300);
        $productGarantie = ProduitGarantie::where('CodeProduit','loyemp')->get();

        $pret = Pret::where('id',$id)->firstOrFail();

        // dd($pret);
        
        return view('epret.show', compact('pret', 'productGarantie'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {


        $product = Product::where('CodeProduit', 'loyemp')->first();

        $pret = Pret::where('id', $id)->with('adherent', 'assures', 'beneficiaires')->first();
        $productGarantie = ProduitGarantie::where('CodeProduit',$pret->codeproduit)->get(); 
        $villes =  TblVille::get();
        $professions =  TblProfession::select('MonLibelle')->get();
        $secteurActivites =  TblSecteurActivite::select('MonLibelle')->get();
        $societes =  TblSociete::select('MonLibelle')->get();
        $agences =  TblAgence::select('NOM_LONG')->get();
        return view('epret.edit', compact('pret', 'villes', 'secteurActivites', 'professions','productGarantie','societes','agences','product'));

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id, ContratPretService $contrats)
    {
        $pret = Pret::where('id', $id)->firstOrFail();

        if (Dossier::pret($pret)->estTransmis()) {
            return response()->json(['type' => 'error', 'urlback' => '', 'message' => 'Ce prêt est déjà transmis. Il ne peut plus être modifié.', 'code' => 422]);
        }

        DB::beginTransaction();
        try {

            $newPret = Pret::where('id', $id)->update([

                'naturepret' => $request->naturePret,
                'typepret' => $request->typPret,
                'effetgarantie' => $request->loanDateMiseEnPlace,
                'dateecheancefin' => $request->lasLoanDateRembour,
                'periodicite' => $request->periodiciterPrime,
                'remboursement' => $request->periodiciterRembou,
                'dateecheancedebut' => $request->firstDateEcheance,
                // 'surprime' => $request->surprime,
                
            ]);

            $contrats->synchroniser($pret->fresh());
            app(SignatureService::class)->invaliderParAdherent($pret->codeadherent);

            DB::commit();

            return response()->json([
                'type' => 'success',
                'urlback' => '',
                'message' => "Enregistré avec succès !",
                'code' => 200,
            ]);
            
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error("Erreur système: ", ['error' => $th]);
            return response()->json([
                'type' => 'error',
                'urlback' => '',
                'message' => "Erreur système ! $th",
                'code' => 500,
            ]);
        }
    }


    public function transmettrePret($id)
    {
        return $this->resultat(
            fn () => app(ContratPretService::class)->transmettre($id, Auth::user()->idmembre),
            'Transmis avec succès !',
            route('prod.index', ['produit' => Dossier::PRODUIT_PRET])
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->resultat(
            fn () => app(ContratPretService::class)->supprimer($id),
            'Suppression effectuée avec succès !',
            'back'
        );
    }

    /** @param  callable  $action  renvoie la raison du refus, ou null */
    private function resultat(callable $action, string $succes, string $retour)
    {
        try {
            $refus = $action();
        } catch (\Throwable $e) {
            Log::error('Opération impossible sur le prêt', ['error' => $e]);
            $refus = "Une erreur est survenue. Rien n'a été modifié. Réessayez.";
        }

        return response()->json($refus
            ? ['type' => 'error', 'urlback' => '', 'message' => $refus, 'code' => 422]
            : ['type' => 'success', 'urlback' => $retour, 'message' => $succes, 'code' => 200]);
    }
}
