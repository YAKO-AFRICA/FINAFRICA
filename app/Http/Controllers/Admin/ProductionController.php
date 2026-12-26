<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;

use App\Models\Assurer;
use App\Models\Contrat;
use App\Models\Pret;
use App\Models\Product;
use App\Models\Adherent;
use App\Models\Document;
use App\Models\TblVille;
use App\Models\TblAgence;
use App\Models\Profession;
use App\Models\TblSociete;
use Illuminate\Support\Str;
use App\Models\Beneficiaire;
use Illuminate\Http\Request;
use App\Models\ReseauProduct;
use App\Models\TblProfession;
use App\Models\AgenceByParter;
use App\Models\ProduitGarantie;
use App\Models\TblSecteurActivite;
use App\Http\Requests\AssurerRequest;
use App\Services\DossierDocumentService;
use App\Services\SignatureService;
use App\Support\Dossier;
use App\Support\FiltreContrats;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class ProductionController extends Controller
{

    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $filtre = new FiltreContrats($request);
        $mesContrats = fn () => Contrat::where('saisiepar', Auth::user()->idmembre);

        return view('productions.index', [
            'filtre' => $filtre,
            'contrats' => $filtre->page($mesContrats()),
            'produits' => FiltreContrats::produits($mesContrats()),
            'pretsSansContrat' => $filtre->pretsSansContrat(Pret::where('saisiepar', Auth::user()->idmembre)),
            'activeColumns' => FiltreContrats::colonnesChoisies(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function stepProduct()
    {

        $productByReseau = ReseauProduct::select('CodeProduit')
            ->where('codereseau', Auth::user()->membre->codereseau)
            ->get();

        $codeProduits = $productByReseau->pluck('CodeProduit')->toArray();

        $products = Product::whereIn('CodeProduit', $codeProduits)->get();

        // dd($products);
        return view('productions.create.steps.stepProduct', compact('products'));
    }

    public function addAssureToSession(Request $request)
    {
        // Récupérer les assurés actuels dans la session ou initialiser un tableau vide
        $assures = session()->get('assures', []);
        
        // Ajouter les informations du nouvel assuré
        $assures[] = $request->only(['civiliteAssur', 'nomAssur', 'prenomAssur', 'datenaissanceAssur', 'lieunaissanceAssur', 'naturepieceAssur', 'numeropieceAssur', 'lieuresidenceAssur', 'lienParente', 'mobileAssur', 'emailAssur']);
        
        // Stocker les informations mises à jour dans la session
        session()->put('assures', $assures);

        return response()->json(['message' => 'Assuré ajouté avec succès', 'assures' => $assures]);
    }

    public function getAssuresFromSession()
    {
        $assures = session()->get('assures', []);
        return response()->json($assures);
    }

    public function create($codeProduit)
    {

        $product = Product::where('CodeProduit', $codeProduit)->first();

        $productGarantie = ProduitGarantie::where('CodeProduit',$codeProduit)->get();
        $villes =  TblVille::select('libelleVillle')->get();
        $professions =  Profession::select('MonLibelle')->get();
        $secteurActivites =  TblSecteurActivite::select('MonLibelle')->get();
        $societes =  TblSociete::select('MonLibelle')->get();
        $agences =  AgenceByParter::where('codePartner', Auth::user()->membre->codepartenaire)->get();


        return view ('productions.create.create', compact('product', 'villes', 'secteurActivites', 'professions','productGarantie','societes','agences'));
    }

  
    /**
     * Store a newly created resource in storage.
     */

    public function store(Request $request)
    {
        [$assures, $refus] = AssurerRequest::depuisJson($request->input('assures'));
        if ($refus) {
            return response()->json(['type' => 'error', 'urlback' => '', 'message' => $refus, 'code' => 422]);
        }

        // Si un autre enregistrement prend le même numéro au même moment, on recommence avec le suivant.
        for ($essai = 1; $essai < 5; $essai++) {
            try {
                return $this->enregistrer($request, $assures);
            } catch (UniqueConstraintViolationException $e) {
                Log::warning('Numéro déjà pris, nouvel essai', ['essai' => $essai, 'erreur' => $e->getMessage()]);
            }
        }

        try {
            return $this->enregistrer($request, $assures);
        } catch (UniqueConstraintViolationException $e) {
            Log::error('Numéro déjà pris après 5 essais', ['error' => $e]);

            return response()->json(['type' => 'error', 'urlback' => '', 'message' => 'Enregistrement impossible pour le moment. Veuillez réessayer.', 'code' => 500]);
        }
    }

    /** @param  array  $assures  assurés supplémentaires déjà contrôlés ; ils ne changent ni la prime ni le capital */
    private function enregistrer(Request $request, array $assures)
    {
        DB::beginTransaction();
        try {

                $numeroBulletin = RefgenerateBulletin(Contrat::class,'ASSCPTBNI', 'numBullettin', '6501100011116');

                // Gestion de la civilité pour l'adhérent et l'assuré
                $sexe = $request->civilite === "Monsieur" ? "M" : "F";

                $datenaissance = Carbon::parse($request->datenaissance)->format('Y-m-d H:i:s');

                // creation id 
                $idAdherent = Adherent::max('id') + 1;
                $idAssure = Assurer::max('id') + 1;
                $idBenef = Beneficiaire::max('id') + 1;
                $idContrat = Contrat::max('id') + 1;
                $idDocument = Document::max('id') + 1;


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
                    'cleintegration' => $request->cleintegration,
                    'id_maj' => $request->id_maj,
                    'connexe' => $request->connexe,
                    'contratconnexe' => $request->contratconnexe,
                    'capitalconnexe' => $request->capitalconnexe
                ])->save();

                if ($request->estAssure === "Oui") {
                    Assurer::create([
                        'id' => $idAssure,
                        'civilite' => $request->civilite,
                        'nom' => $request->nom,
                        'prenom' => $request->prenom,
                        'datenaissance' => $datenaissance,
                        'lieunaissance' => $request->lieunaissance,
                        'codecontrat' => $idContrat,
                        'codeadherent' => $idAdherent,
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
                        'saisiepar' => auth::user()->membre->idmembre,
                    ])->save();
                }

                foreach ($assures as $assure) {
                    // Sans les champs vides : la base garde ses valeurs par défaut.
                    Assurer::create(array_filter($assure, fn ($valeur) => $valeur !== null) + [
                        'id' => Assurer::max('id') + 1,
                        'codecontrat' => $idContrat,
                        'codeadherent' => $idAdherent,
                        'saisieLe' => now(),
                        'saisiepar' => Auth::user()->membre->idmembre,
                    ]);
                }

                // Récupérer et enregistrer les bénéficiaires
                $beneficiaires = json_decode($request->input('beneficiaires'), true);

                if ($request->addBeneficiary === "adherent") {
                    $benefauterm = "adherent";
                    $datenaissanceBenef = Carbon::parse($request->datenaissanceBenef)->format('Y-m-d H:i:s');
                    
                    Beneficiaire::create([
                        'id' => $idBenef,
                        'civilite' => $request->civilite,
                        'nom' => $request->nom,
                        'prenom' => $request->prenom,
                        'datenaissance' => $datenaissanceBenef,
                        'codecontrat' => $idContrat,
                        'codeadherent' => $idAdherent,
                        'lieunaissance' => $request->lieunaissance,
                        'numeropiece' => $request->numeropiece,
                        'naturepiece' => $request->naturepiece,
                        'lieuresidence' => $request->lieuresidence,
                        'filiation' => $request->lienParente,
                        'mobile' => $request->mobile,
                        'email' => $request->email,
                        'saisieLe' => now(),
                        'saisiepar' => Auth::user()->membre->idmembre,
                    ])->save();
                }else{
                    $benefauterm = "autre";
                }

                if ($beneficiaires) {

                    foreach ($beneficiaires as $beneficiaire) {
                        $datenaissanceBeneficiaire = isset($beneficiaire['dateNaissance']) ? Carbon::parse($beneficiaire['dateNaissance'])->format('Y-m-d H:i:s') : null;
                        $idBenefInsert = Beneficiaire::max('id') + 1;
                        Beneficiaire::create([
                            'id' => $idBenefInsert,
                            'civilite' => $beneficiaire['civilite'] ?? null,
                            'nom' => $beneficiaire['nom'],
                            'prenom' => $beneficiaire['prenom'],
                            'datenaissance' => $datenaissanceBeneficiaire,
                            'codecontrat' => $idContrat,
                            'codeadherent' => $idAdherent,
                            'lieunaissance' => $beneficiaire['lieuNaissance'],
                            'numeropiece' => $beneficiaire['numeropiece'] ?? null,
                            'naturepiece' => $beneficiaire['naturepiece'] ?? null,
                            'lieuresidence' => $beneficiaire['lieuResidence'],
                            'filiation' => $beneficiaire['lienParente'],
                            'mobile' => $beneficiaire['telephone'],
                            'email' => $beneficiaire['email'],
                            'saisieLe' => now(),
                            'saisiepar' => Auth::user()->membre->idmembre,
                        ]);
                    }
                }

                // ajout du contrat
                $product = Product::where('CodeProduit', $request->codeproduit)->first();

                $contratData = Contrat::create([
                    'id' => $idContrat,
                    'dateeffet' => $request->dateEffet,
                    'modepaiement' => Contrat::PAIEMENT_ASSURCOMPTE,
                    'organisme' => $request->organisme,
                    'periodicite' => $request->periodicite,
                    
                    'codeConseiller' => Auth::user()->membre->codeagent,
                    'nomagent' => Auth::user()->membre->nom,

                    // 'prime' => $request->prime,

                    'primepricipale' => number_format($request->primepricipale, 2, ".", ""),
                    'prime' => $request->primepricipale,
                    'fraisadhesion' => $request->fraisadhesion,

                    'surprime' => $request->surprime,
                    // 'capital' => $request->capital,
                    'capital' => number_format($request->capital, 2, ".", ""),
                    'etape' => 1,
                    
                    'saisiele' => now(),
                    'saisiepar' => Auth::user()->membre->idmembre,
                    
                    'duree' => $request->duree,
                    
                    'codeadherent' => $idAdherent,
                    'estMigre' => 0,
                    'codeproduit' => $request->codeproduit,
                    'numBullettin' => $numeroBulletin,

                    // 'transmisle' => now(),
                    // 'annulerle' => null,
                    // 'accepterle' => null,
                    // 'modifierle' => null,
                    // 'modifierpar' => null,
                    // 'motifrejet' => null,
                    'libelleproduit' => "ASSURCOMPTE FINAFRICA",
                    // 'montantrente' => $request->montantrente,
                    // 'periodiciterente' => $request->periodiciterente,
                    // 'dureerente' => $request->dureerente,

                    'personneressource' => $request->personneressource,
                    'contactpersonneressource' => $request->contactpersonneressource,
                    'beneficiaireauterme' => $benefauterm,
                    'beneficiaireaudeces' => $request->audecesContrat,
                    // 'accepterpar' => $idContrat,
                    // 'rejeterpar' => $idAdherent,
                    // 'transmispar' => $request->saisiepar,
                    'personneressource2' => $request->personneressource2,
                    'contactpersonneressource2' => $request->contactpersonneressource2,
                    // 'idproposition' => now(),
                    // 'codeproposition' => now(),
                    'branche' => Auth::user()->membre->branche,
                    
                    'partenaire' => Auth::user()->membre->codepartenaire,
                    // 'nomaccepterpar' => now(),
                    // 'refcontratsource' => now(),
                    // 'cleintegration' => "12012025",
                    // 'codeoperation' => now(),
                    // 'numeropolice' => now(),
                    
                    'estpaye' => 0,
                    // 'pretconnexe' => now(),
                    // 'details' => now(),
                    'nomsouscipteur' => $idAdherent,
                    'typesouscipteur' => Auth::user()->membre->branche,
                ])->save();


                DB::commit();
    
                return response()->json([
                    'type' => 'success',
                    'urlback' => route('signature.show', ['type' => Dossier::CONTRAT, 'id' => $idContrat]),
                    'message' => "Enregistré avec succès !",
                    'code' => 200,
                ]);
                
            } catch (UniqueConstraintViolationException $e) {
                DB::rollBack();

                throw $e;
            } catch (\Throwable $th) {
                DB::rollBack();

                Log::error("Erreur système: ", ['error' => $th]);
                return response()->json([
                    'type' => 'error',
                    'urlback' => '',
                    'message' => "L'enregistrement a échoué. Vérifiez les informations saisies, puis réessayez.",
                    'code' => 500,
                ]);
            }
    }

    public function transmettreContrat($id)
    {
        // Contrat issu d'un prêt : le prêt et le contrat sont transmis ensemble.
        if (($pret = Contrat::where('id', $id)->first()) && $pret = Dossier::pretDuContrat($pret)) {
            return app(EpretController::class)->transmettrePret($pret->id);
        }

        DB::beginTransaction();
        try {
                $contrat = Contrat::where('id', $id)->lockForUpdate()->first();

                if ($contrat && $refus = app(DossierDocumentService::class)->refusTransmission(Dossier::contrat($contrat))) {
                    DB::rollBack();

                    return response()->json(['type' => 'error', 'urlback' => '', 'message' => $refus, 'code' => 422]);
                }

                if ($contrat) {
                    $contrat->update(
                        [
                            'transmisle' => now(),
                            'etape' => 2,
                            'transmispar' => Auth::user()->membre->idmembre
                        ]
                    );

                    app(SignatureService::class)->annulerEnCours(Dossier::contrat($contrat));

                    DB::commit();
                
                    return response()->json([
                        'type' => 'success',
                        'urlback' => \route('prod.index'),
                        'message' => "Transmis avec succès !",
                        'code' => 200,
                    ]);
                } else {
                    return response()->json([
                        'type' => 'error',
                        'urlback' => 'back',
                        'message' => "Erreur de transmission !",
                        'code' => 200,
                    ]);
                }
       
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
     * Display the specified resource.
     */
    public function show(string $id)
    {

        set_time_limit(300);
        $CodeProduit = Contrat::where('id', $id)->first()->codeproduit;
        $productGarantie = ProduitGarantie::where('CodeProduit',$CodeProduit)->get();

        $contrat = Contrat::where('id', $id)->first();

        return view('productions.show', compact('contrat', 'productGarantie'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $contrat = Contrat::where('id', $id)->with('adherent', 'assures', 'beneficiaires', 'produit','agenceBanque')->firstOrFail();

        // Contrat issu d'un prêt : il se modifie depuis le prêt.
        if ($pret = Dossier::pretDuContrat($contrat)) {
            return redirect()->route('epret.edit', $pret->id);
        }

        $productGarantie = ProduitGarantie::where('CodeProduit',$contrat->codeproduit)->get(); 
        $product = Product::where('CodeProduit',$contrat->codeproduit)->first(); 
        $villes =  TblVille::get();
        $professions =  TblProfession::select('MonLibelle')->get();
        $secteurActivites =  TblSecteurActivite::select('MonLibelle')->get();
        $societes =  TblSociete::select('MonLibelle')->get();
        $agences =  AgenceByParter::where('codePartner', Auth::user()->membre->codepartenaire)->get();

        return view('productions.edit', compact('contrat', 'product', 'villes', 'secteurActivites', 'professions','productGarantie','societes','agences'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        if (Dossier::pretDuContrat(Contrat::where('id', $id)->firstOrFail())) {
            return response()->json(['type' => 'error', 'urlback' => '', 'message' => 'Ce contrat vient d\'un prêt. Modifiez le prêt.', 'code' => 422]);
        }

        DB::beginTransaction();
        try {

            Contrat::where('id', $id)->update([
                'dateeffet' => $request->dateEffet,
                'modepaiement' => Contrat::PAIEMENT_ASSURCOMPTE,
                'organisme' => $request->organisme,
                'periodicite' => $request->periodicite,

                'primepricipale' => $request->primepricipale,
                'prime' => $request->primepricipale,

                'fraisadhesion' => $request->fraisadhesion,

                // 'surprime' => $request->surprime,
                
                'capital' => number_format($request->capital, 2, ".", ""),
                
                'duree' => $request->duree,
                
                // 'codeproduit' => $request->codeproduit,

                'modifierle' => now(),
                'modifierpar' => Auth::user()->membre->idmembre,

                'personneressource' => $request->personneressource,
                'contactpersonneressource' => $request->contactpersonneressource,
                'personneressource2' => $request->personneressource2,
                'contactpersonneressource2' => $request->contactpersonneressource2,

                // 'transmisle' => now(),
                // 'annulerle' => null,
                // 'accepterle' => null,
               
                // 'motifrejet' => null,
                // 'montantrente' => $request->montantrente,
                // 'periodiciterente' => $request->periodiciterente,
                // 'dureerente' => $request->dureerente,

            
                // 'beneficiaireauterme' => $benefauterm,
                // 'beneficiaireaudeces' => $request->audecesContrat,

                // 'accepterpar' => $idContrat,
                // 'rejeterpar' => $idAdherent,
                // 'transmispar' => $request->saisiepar,
                // 'capital' => $request->capital,
                
            ]);

            app(SignatureService::class)->invaliderParAdherent(Contrat::where('id', $id)->value('codeadherent'));

            DB::commit();
            
            return response()->json([
                'type' => 'success',
                'urlback' => '',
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


// $files = $request->file('files');
//                 $libelles = $request->input('libelles');  // Récupérer les libellés

                
//                 foreach ($files as $key => $file) {
//                     $imageName = Str::uuid() . '.' . $file->getClientOriginalExtension();
//                     $destinationPath = public_path('documents/files');
//                     $file->move($destinationPath, $imageName);
//                     $filePath = 'documents/files/' . $imageName;

//                     // \dd($libelles[$key]);

//                     Document::create([
//                         'codecontrat' => $idContrat,
//                         'filename' => $imageName,
//                         'libelle' => $libelles[$key],
//                         'saisiele' => now(),
//                         'saisiepar' => Auth::user()->membre->idmembre,
//                         'source' => "ES",
//                     ])->save();
//                 }