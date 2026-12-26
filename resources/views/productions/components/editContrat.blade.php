<form method="POST" action="{{ route('prod.contrat.update', $contrat->id)}}" class="submitForm">

    @csrf

    <div class="row">

        <div class="col-sm-12 col-md-8 col-lg-8">

            <div class="card my-3">
                <div class="card-body ">
                    <div class="mt-4">
                        <label for="modepaiement" class="form-label">Mode de paiement</label>
                        <div class="mb-3">
                            <input type="text" class="form-control" id="modepaiement" name="modepaiement" value="{{ \App\Models\Contrat::PAIEMENT_ASSURCOMPTE }}" readonly>
                        </div>
                        <div class="row mb-3" id="mode_bancaire">

                            <div class="col-12 mb-3">

                                <label for="banque" class="form-label">Ma banque ou organisme de prélèvement</label>
                                <input type="text" class="form-control" id="banque" name="organisme" value="FINAFRICA" readonly>

                            </div>

                        </div>

                        <div class="row">
                            <div class="col-sm-12 col-md-8 col-lg-8">
                                <label for="Conseiller" class="form-label">Votre conseiller client</label>
                                <input type="text" class="form-control" id="Conseiller" name="Conseiller" disabled value="{{ Auth::user()->membre->nom ?? ""}} {{ Auth::user()->membre->prenom ?? ""}}">
                            </div>

                            <div class="col-sm-12 col-md-4 col-lg-4">
                                <label for="CodeConseiller" class="form-label">Code</label>
                                <input type="text" class="form-control" id="CodeConseiller" name="codeConseiller" disabled value="{{ Auth::user()->membre->codeagent ?? ""}}">
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12 col-md-4 col-lg-4">
            <div class="card mx-0">
                <div class="card-body">
                    <label class="form-label">Je souhaite payer mes primes chaque :</label>
                    <div class="">
                        <div class="mb-3">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" name="periodicite" type="radio" value="M" id="Mois" 
                                       @if ($contrat->periodicite === 'M')
                                            checked
                                       @endif>
                                <label class="form-check-label" for="Mois">Mois</label>
                            </div>

                            <div class="form-check form-check-inline">
                                <input class="form-check-input" name="periodicite" type="radio" value="T" id="Trimestre" 
                                       @if ($contrat->periodicite === 'T')
                                            checked
                                       @endif>
                                <label class="form-check-label" for="Trimestre">Trimestre</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" name="periodicite" type="radio" value="S" id="Semestre" 
                                       @if ($contrat->periodicite === 'S')
                                            checked
                                       @endif>
                                <label class="form-check-label" for="Semestre">Semestre</label>

                            </div>
                            <div class="form-check form-check-inline">

                                <input class="form-check-input" name="periodicite" type="radio" value="A" id="Annee" 

                                       @if ($contrat->periodicite === 'A')

                                            checked

                                           

                                       @endif>

                                <label class="form-check-label" for="Annee">Année</label>

                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" name="periodicite" type="radio" value="U" id="Versement_unique" 
                                      @if ($contrat->periodicite === 'U')
                                            checked
                                      @endif>
                                <label class="form-check-label" for="Versement_unique">Versement unique</label>
                            </div>
                        </div>

                        <div class="row">

                            <div class="col-12 mb-3">

                                <label for="DateEffet" class="form-label">Mon contrat prendra effet le :</label>

                                <input type="date" class="form-control" value="{{ substr((string) $contrat->dateeffet, 0, 10) }}" id="DateEffet" name="dateEffet">

                            </div>

                            <div class="col-12 mb-3">
                                <label for="primepricipale" class="form-label">Je souhaite payer une prime de :</label>
                                <input type="number" class="form-control" id="primepricipale" name="primepricipale" min="1000" value="{{ $contrat->primepricipale ?? '--'}}"  placeholder="{{ $contrat->primepricipale ?? '--'}}">
                                {{-- <span id="primepricipale-error" class="text-danger" style="display: none;">Le montant de la prime doit être au moins de 1 000 000.</span> --}}
                            </div>

                            <div class="col-12 mb-3">
                                <label for="capital" class="form-label">Capital souscrit :</label>
                                <input type="number" class="form-control" id="capital" name="capital" min="0" value="{{ $contrat->capital ?? '--'}}"  placeholder="{{ $contrat->capital ?? '--'}}">
                            </div>

                            
                            <div class="col-12 mb-3">
                                <label for="fraisadhesion" class="form-label">Frais d'adhésion :</label>
                                <input type="number" class="form-control" id="fraisadhesion" name="fraisadhesion" min="0" value="{{ $contrat->fraisadhesion ?? '--'}}"  placeholder="{{ $contrat->fraisadhesion ?? '--'}}">
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="cerd-footer">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
    </div>
</form>

