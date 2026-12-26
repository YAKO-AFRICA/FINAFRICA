<div id="test-l-4" role="tabpanel" class="bs-stepper-pane" aria-labelledby="stepper1trigger4">
    <h5 class="mb-1">Informations relatives aux modes de paiement et la périodicité</h5>
    <p class="mb-4">Veuillez entrer les informations relatives aux modes de paiement et la périodicité en tenant compte
        des champs obligatoires.</p>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-body">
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
        <div class="col-12 col-lg-4">

            <div class="card mx-0">
                <div class="card-body">
                    <label for="" class="form-label">Je souhaite payer mes primes chaque :</label>
                    <div class="mb-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" name="periodicite" type="radio" value="M"
                                id="Mois" disabled>
                            <label class="form-check-label" for="Mois">
                                Mois
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" name="periodicite" type="radio" value="T"
                                id="Trimestre" disabled>
                            <label class="form-check-label" for="Trimestre">
                                Trimestre
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" name="periodicite" type="radio" value="S"
                                id="Semestre" disabled>
                            <label class="form-check-label" for="Semestre">
                                Semestre
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" name="periodicite" type="radio" value="A"
                                id="Annee" checked>
                            <label class="form-check-label" for="Annee">
                                Année
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" name="periodicite" type="radio" value="U"
                                id="Versement_unique" disabled>
                            <label class="form-check-label" for="Versement_unique">
                                Versement unique
                            </label>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="DateEffet" class="form-label">Mon contrat prendra effet le :</label>
                            <input type="date" class="form-control" id="DateEffet" name="dateEffet">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="primepricipale" class="form-label">Je souhaite payer une prime de :</label>
                            <input type="number" class="form-control" id="primepricipale" name="primepricipale" value="5000" readonly>
                        </div>

                        <div class="col-12 mb-3">
                            <label for="capital" class="form-label">Capital souscrit :</label>
                            <input type="number" class="form-control" id="capital" name="capital" value="1000000" readonly>
                        </div>

                        <div class="col-12 mb-3">
                            <label for="duree" class="form-label">Durée de cotisation :</label>
                            <input type="number" class="form-control" id="duree" name="duree">
                        </div>
                        {{-- <div class="col-12 mb-3">
                            <label for="fraisadhesion" class="form-label">Frais d'adhésion :</label>
                            <input type="number" class="form-control" id="fraisadhesion" name="fraisadhesion" value="2500" readonly >
                        </div> --}}

                    </div>
                </div>
            </div>
        </div>
    </div><!---end row-->

    <div class="barre-etapes">
        <button type="button" class="btn btn-outline-secondary btn-previous-form"><i class='bx bx-left-arrow-alt me-2'></i>Précédent</button>
        <button type="button" class="btn btn-primary btn-suite btn-next-form">Suivant<i class='bx bx-right-arrow-alt ms-2'></i></button>
    </div>

    {{-- <script>
        document.getElementById("primepricipale").addEventListener("input", function() {
            const primeInput = document.getElementById("primepricipale");
            const primeError = document.getElementById("primepricipale-error");
    
            // Vérifiez si la valeur est inférieure au minimum autorisé
            if (parseInt(primeInput.value) < parseInt(primeInput.min)) {
                primeError.style.display = "block";
            } else {
                primeError.style.display = "none";
            }
        });
    </script> --}}


</div>
