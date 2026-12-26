<?php

namespace App\Http\Controllers\Admin;



use App\Models\Contrat;
use App\Services\BulletinService;
use App\Support\Dossier;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class BulletinController extends Controller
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
        $contrat = Contrat::find($id);
        return view('productions.components.bullettin.assurCompte', compact('contrat'));
    }

    /**
     * Bulletin PDF du contrat.
     */
    public function generate($id, BulletinService $bulletins)
    {
        return $bulletins->reponse(Dossier::trouver(Dossier::CONTRAT, $id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
