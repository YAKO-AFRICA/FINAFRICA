<?php

namespace App\Http\Controllers\Setting;

use App\Models\User;
use App\Models\Zone;
use App\Models\Equipe;
use App\Models\Membre;
use App\Models\Reseau;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
ini_set('memory_limit', '1024M');

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {

        $membres = Membre::orderby('idmembre', 'desc')->where('typ_membre','!=','3')->where('codepartenaire','PAMFCI')->get();

        $reseaux = Reseau::where('codepartenaire','PAMFCI')->get();

        $reseauId = $reseaux->pluck('id');
        
        $zones = Zone::whereIn('codereseau', $reseauId)->get();

        $zoneId = $zones->pluck('id');
       
        $equipes = Equipe::whereIn('codezone', $zoneId)->get();
        
        $partners = Partner::where('code','PAMFCI')->get();
        // \dd($partners);
        return view('settings.users.index', compact('membres', 'reseaux', 'zones', 'equipes', 'partners'));
    }

    public function updateColumns(Request $request)
    {
        // Sauvegarde des colonnes dans la session
        $columns = $request->input('columns', []);
        session(['activeColumns' => $columns]);

        return redirect()->back()->with('success', 'Colonnes mises à jour avec succès.');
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

        if (Gate::allows('attribuer-roles') && ! in_array($request->role, Membre::ROLES, true)) {
            return $this->refus('Choisissez un rôle dans la liste.');
        }

        $id = Membre::max('idmembre') + 2;


        DB::beginTransaction();
        try {
            $membre = Membre::create([
                'idmembre' => $id,
                'codeagent' => $request->codeagent,
                'typ_membre' => 2,
                'codereseau' => $request->codereseau,
                'codepartenaire' => $request->codePart,
                'codezone' => $request->codezone,
                'codeequipe' => $request->codeequipe,
                'sexe' => $request->sexe,
                'nom' => $request->nom,
                'prenom' => $request->prenom,
                'datenaissance' => $request->datenaissance,
                'profession' => $request->profession,
                'login' => $request->login,
                'role' => Gate::allows('attribuer-roles') ? $request->role : 'CONSEILLER',
                'pass' => $request->pass,
                'email' => $request->email,
                'cel' => $request->cel,
                'tel' => $request->tel,
            ])->save();

            if($membre){
                $user = User::create([
                    'idmembre' => $id,
                    'email' => $request->email,
                    'login' => $request->login,
                    'password' => bcrypt($request->pass),
                    'codepartenaire' => $request->codePart,
                    'branche' => $request->codebranche
                ]);

                DB::commit();
                
            }

            DB::commit();

            if($membre){
                $dataResponse =[
                    'type'=>'success',
                    'urlback'=>"back",
                    'message'=>"Enregistré avec succès !",
                    'code'=>200,
                ];
                DB::commit();
            }else{
                $dataResponse =[
                    'type'=>'error',
                    'urlback'=>'',
                    'message'=>"Erreur d'enregistrement !",
                    'code'=>500,
                ];
                DB::rollBack();
            }
            

        } catch (\Throwable $th) {
            DB::rollBack();
            $dataResponse =[
                'type'=>'error',
                'urlback'=>'',
                'message'=>"Erreur système ! ". $th->getMessage(),
                'code'=>500,
            ];
        }
        return response()->json($dataResponse);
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
    public function update(Request $request, string $id)
    {

        $cible = Membre::where('idmembre', $id)->firstOrFail();

        if ($refus = $this->refusModification($cible)) {
            return $refus;
        }

        $role = $cible->role;

        if (Gate::allows('attribuer-roles') && $request->filled('role') && $request->role !== $cible->role) {
            if (! in_array($request->role, Membre::ROLES, true)) {
                return $this->refus('Choisissez un rôle dans la liste.');
            }

            // Sinon le dernier administrateur pourrait perdre l'accès aux rôles.
            if ((string) $id === (string) Auth::user()->idmembre) {
                return $this->refus('Vous ne pouvez pas changer votre propre rôle.');
            }

            $role = $request->role;
        }

        DB::beginTransaction();
        try {
            Membre::where('idmembre', $id)->update([
                'codeagent' => $request->codeagent,
                // 'typ_membre' => 2,
                'codereseau' => $request->codereseau,
                'codezone' => $request->codezone,
                'codepartenaire' => $request->codePart,
                'codeequipe' => $request->codeequipe,
                'sexe' => $request->sexe,
                'nom' => $request->nom,
                'prenom' => $request->prenom,
                'datenaissance' => $request->datenaissance,
                'profession' => $request->profession,
                'login' => $request->login,
                'role' => $role,
                'email' => $request->email,
                'cel' => $request->cel,
                'tel' => $request->tel,
            ] + ($request->filled('pass') ? ['pass' => $request->pass] : []));

            // Le formulaire n'envoie ni mot de passe ni branche : les anciens sont conservés.
            $membre = true;

            if($membre){
                $user = User::where('idmembre', $id)->update([
                    'email' => $request->email,
                    'login' => $request->login,
                    'codepartenaire' => $request->codePart,
                ] + ($request->filled('codebranche') ? ['branche' => $request->codebranche] : [])
                  + ($request->filled('pass') ? ['password' => bcrypt($request->pass)] : []));
                
            }

            DB::commit();

            if($membre){
                $dataResponse =[
                    'type'=>'success',
                    'urlback'=>"back",
                    'message'=>"Modifié avec succès !",
                    'code'=>200,
                ];
                DB::commit();
            }else{
                $dataResponse =[
                    'type'=>'error',
                    'urlback'=>'',
                    'message'=>"Erreur de modification !",
                    'code'=>500,
                ];
                DB::rollBack();
            }
            

        } catch (\Throwable $th) {
            DB::rollBack();
            $dataResponse =[
                'type'=>'error',
                'urlback'=>'',
                'message'=>"Erreur système ! ". $th->getMessage(),
                'code'=>500,
            ];
        }
        return response()->json($dataResponse);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        if ($refus = $this->refusModification(Membre::where('idmembre', $id)->firstOrFail())) {
            return $refus;
        }

        DB::beginTransaction();
        try {

            $saving= Membre::where(['idmembre'=>$id])->delete();

            $user = User::where(['idmembre'=>$id])->delete();

            if ($saving) {

                $dataResponse =[
                    'type'=>'success',
                    'urlback'=>"back",
                    'message'=>"Supprimé avec succès !",
                    'code'=>200,
                ];
                DB::commit();
            } else {
                DB::rollback();
                $dataResponse =[
                    'type'=>'error',
                    'urlback'=>'',
                    'message'=>"Erreur lors de la suppression !",
                    'code'=>500,
                ];
            }

        } catch (\Throwable $th) {
            DB::rollBack();
            $dataResponse =[
                'type'=>'error',
                'urlback'=>'',
                'message'=>"Erreur système ! $th",
                'code'=>500,
            ];
        }
        return response()->json($dataResponse);
    }



    /** Seul un administrateur modifie ou supprime un compte administrateur. */
    private function refusModification(Membre $cible): ?\Illuminate\Http\JsonResponse
    {
        return $cible->estAdministrateur() && Gate::denies('attribuer-roles')
            ? $this->refus('Seul un administrateur peut modifier ou supprimer ce compte.')
            : null;
    }

    private function refus(string $message): \Illuminate\Http\JsonResponse
    {
        return response()->json(['type' => 'error', 'urlback' => '', 'message' => $message, 'code' => 422]);
    }

    public function userProfile()
    {
        return view('settings.users.profile.index');
    }
    public function updateProfile(Request $request, string $id)
    {
        abort_unless((string) $id === (string) Auth::user()->idmembre, 403);

        DB::beginTransaction();
        try {
            $user = Membre::where('idmembre', $id)->first();
            if($request->file('photo') == null){
                $imageName = Auth::user()->membre->photo;
            }else{
                $photoProfile = $request->file('photo');
                // dd($photoProfile);
                if ($photoProfile) {
                    $imageName = $user->idmembre .'_'.  now()->format('YmdHis'). '.' . $photoProfile->getClientOriginalExtension();
                    $destinationPath = public_path('images/userProfile');
                    $photoProfile->move($destinationPath, $imageName);   
                }
            }
            $user->update([
                'nom' => $request->nom,
                'prenom' => $request->prenom,
                'cel' => $request->cel,
                'photo' => $imageName ?? '',           
            ]);
            if ($user) {
                $dataResponse = [
                    'type' => 'success',
                    'urlback' => "back",
                    'message' => "Modifié avec succès !",
                    'code' => 200,
                ];
                DB::commit();
            } else {
                DB::rollback();
                $dataResponse = [
                    'type' => 'error',
                    'urlback' => '',
                    'message' => "Erreur lors de la modification",
                    'code' => 500,
                ];
            }
        } catch (\Throwable $th) {
            DB::rollBack();
            $dataResponse =[
                'type'=>'error',
                'urlback'=>'',
                'message'=>"Erreur système ! $th",
                'code'=>500,
            ];
        }
        return response()->json($dataResponse);
    }

    public function updateMp(Request $request)
    {

        // dd($request->password);

        DB::beginTransaction();
        try {

            if ($request->password) {
                if ($request->password !== $request->confirm_password) {
                    DB::rollback();
                    $dataResponse = [
                        'type' => 'error',
                        'urlback' => '',
                        'message' => "Les mots de passe ne correspondent pas",
                        'code' => 400,
                    ];
                    return response()->json($dataResponse);
                }
                else{
                    $mp = auth()->user()->update([
                        'password' => bcrypt($request->password)
                    ]);

                    $id = auth()->user()->idmembre;
                    $membre = Membre::where('idmembre', $id)->firstOrFail();
                    if(!$membre){
                        $membre->update(['pass' => bcrypt($request->password)]);
                    }

                    if ($mp) {
                        // Déconnexion de l'utilisateur
                        auth()->logout();
    
                        $dataResponse = [
                            'type' => 'success',
                            'urlback' => "back",
                            'message' => "Modifié avec succès ! Veuillez vous reconnecter avec votre nouveau mot de passe.",
                            'code' => 200,
                        ];
                        DB::commit();
                    } else {
                        DB::rollback();
                        $dataResponse = [
                            'type' => 'error',
                            'urlback' => '',
                            'message' => "Erreur lors de la modification",
                            'code' => 500,
                        ];
                    }
    

                }

            } else {
                $dataResponse = [
                    'type' => 'error',
                    'urlback' => 'back',
                    'message' => "Le mot de passe ne doit pas être vide",
                    'code' => 400,
                ];
            }

        } catch (\Throwable $th) {
            DB::rollBack();
            $dataResponse =[
                'type'=>'error',
                'urlback'=>'',
                'message'=>"Erreur système ! $th",
                'code'=>500,
            ];
        }
        return response()->json($dataResponse); 
    }

    public function createMembreUser()
    {

        $membres = Membre::where('codepartenaire', 'PAMFCI')->get();
        $users =  User::where('codepartenaire', 'PAMFCI')->get();

        $data = [
            'membres' => $membres,
            'users' => $users,
        ];

        return view('settings.users.transformMembreToUsers', $data);
    }


    public function storeMembreUser(Request $request)
    {
        try {
            DB::beginTransaction();

            $membres = Membre::where('codepartenaire', 'PAMFCI')->get();
            Log::info("touts les membres " . $membres);

            $membres->each(function ($membre) {
                $existingUser = User::where('idmembre', $membre->idmembre)->first();

                if (!$existingUser) {
                    User::create([
                        'nom' => $membre->nom,
                        'prenom' => $membre->prenom,
                        'branche' => $membre->branche,
                        'email' => $membre->email,
                        'login' => $membre->login,
                        'password' => bcrypt("1234567"),
                        'codepartenaire' => $membre->codepartenaire,
                        'idmembre' => $membre->idmembre,
                    ]);
                }
            });

            DB::commit();

            return response()->json([
                'type' => 'success',
                'urlback' => "back",
                'message' => "Utilisateurs créés avec succès !",
                'code' => 200,
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error('Erreur création users PAMFCI : ' . $th->getMessage());

            return response()->json([
                'type' => 'error',
                'urlback' => '',
                'message' => "Erreur système !",
                'code' => 500,
            ]);
        }
    }


  
}
