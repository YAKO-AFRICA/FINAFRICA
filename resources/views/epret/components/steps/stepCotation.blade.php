<div class="container-fluid">
   

    <fieldset>
        <legend class="float-none w-auto px-2"><small>Informations sur le prêt</small></legend>

        <div class="row">
            <h6>Nature du prêt <span><span class="text-danger">*</span></span></h6>
            <div class="col">
                <input type="radio" name="naturePret" id="newPret" class="form-check-input" value="Nouveau pret" required>
                <label for="newPret" class="form-check-label">Nouveau prêt</label>
            </div>
            <div class="col">
                <input type="radio" name="naturePret" id="rachatInterne" value="Rachat interne" class="form-check-input">
                <label for="rachatInterne" class="form-check-label">Rachat interne</label>
            </div>
            <div class="col">
                <input type="radio" name="naturePret" id="rachatExterne" value="Rachat externe" class="form-check-input">
                <label for="rachatExterne" class="form-check-label">Rachat externe</label>
            </div>
        </div>

        <div class="row my-4">
            <div class="col">
                <Label class="form-label">Montant du prêt</Label>
                <input class="form-control" type="number" value="{{ $simulationData['montant'] ?? '-' }}" readonly> 
                <input class="form-control" type="hidden" name="montant" value="{{ $simulationData['montant'] ?? '-' }}"> 
            </div>
            <div class="col">
                <Label class="form-label">Durée du prêt (Mois)</Label>
                <input class="form-control" type="number"  value="{{ $simulationData['duree'] ?? '-' }}" readonly>
                <input class="form-control" type="hidden" id="dureeCotation" name="duree" value="{{ $simulationData['duree'] ?? '-' }}">
            </div>
        </div>

        <input class="form-control" type="hidden" name="prime" value="{{ $simulationData['prime'] ?? '-' }}">
        <input class="form-control" type="hidden" name="primeObseque" value="{{ $simulationData['primeObseque'] ?? '0'  }}">
        <input class="form-control" type="hidden" name="primeEmprunteur" value="{{ $simulationData['primeEmprunteur'] ?? '0'  }}">
        <input class="form-control" type="hidden" name="primeRisque" value="{{ $simulationData['primeDeRisk'] ?? '0'  }}">

        <div class="row">
            <h6>Type de prêt</h6>
            <div class="col">
                <input type="radio" name="typPret" id="consommPret" class="form-check-input" value="Prêt à la consommation" required>
                <label for="consommPret" class="form-check-label">Prêt à la consommation
                </label>
            </div>
            <div class="col">
                <input type="radio" name="typPret" id="immoPret" value="Prêt immobilier" class="form-check-input">
                <label for="immoPret" class="form-check-label">Prêt immobilier</label>
            </div>
        </div>

        <div class="row my-4">
            <fieldset class="col">
                <legend class="float-none w-auto px-2"><small>Date de la mise en place prévue</small></legend>
                <input id="loanDateMiseEnPlace" type="date" class="form-control" value="" name="loanDateMiseEnPlace">
            </fieldset>
        
            <fieldset class="col mx-2">
                <legend class="float-none w-auto px-2"><small>Première échéance de remboursement prévue <span class="text-danger">*</span></small></legend>
                <input id="firstDateEcheance" type="date" class="form-control" name="firstDateEcheance" required>
            </fieldset>
        
            <fieldset class="col">
                <legend class="float-none w-auto px-2"><small>Dernière échéance de remboursement prévue <span class="text-danger">*</span></small></legend>
                <input id="lasLoanDateRembour" type="date" class="form-control" name="lasLoanDateRembour" readonly>
            </fieldset>
        </div>  

        <div class="row mt-4">
            <div class="col-6">
                <fieldset>
                    <legend class="float-none w-auto px-2"><small>Périodicité de remboursement <span class="text-danger">*</span></small></legend>
                    
                    <div class="row">
                        {{-- <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterRembou" class="form-check-input" value="M" required>
                                <label class="form-check-label" for="periodiciterRembou">Mensuelle</label>
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterRembou" class="form-check-input" value="T" required>
                                <label class="form-check-label" for="periodiciterRembou">Trimestrielle</label>
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterRembou" class="form-check-input" value="S" required>
                                <label class="form-check-label" for="periodiciterRembou">Semestrielle</label>
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterRembou" class="form-check-input" value="A" required>
                                <label class="form-check-label" for="periodiciterRembou">Annuelle</label>
                            </div>
                        </div> --}}
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterRembou" class="form-check-input" value="U" checked required     >
                                <label class="form-check-label" for="periodiciterRembou">Versement unique</label>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </div>
            <div class="col-6">
                <fieldset>
                    <legend class="float-none w-auto px-2"><small>Périodicité de paiement de la prime <span class="text-danger">*</span></small></legend>
                    
                    <div class="row">
                        {{-- <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterPrime" class="form-check-input" value="M" required>
                                <label class="form-check-label" for="">Mensuelle</label>
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterPrime" class="form-check-input" value="T" required>
                                <label class="form-check-label" for="">Trimestrielle</label>
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterPrime" class="form-check-input" value="S" required>
                                <label class="form-check-label" for="">Semestrielle</label>
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterPrime" class="form-check-input" value="A" required>
                                <label class="form-check-label" for="">Annuelle</label>
                            </div>
                        </div> --}}
                        <div class="col">
                            <div class="form-check">
                                <input type="radio" name="periodiciterPrime" class="form-check-input" value="U" checked required>
                                <label class="form-check-label" for="">Versement unique</label>
                            </div>
                        </div>
                    </div>

                </fieldset>
            </div>
        </div>
    </fieldset>

    <div class="col-12">
        <fieldset>
            <legend class="float-none w-auto px-2"><small>N° Client/ Compte </small></legend>
            
            <div class="row">
               
                <div class="col-sm-12">
                    <label for="numClient">N° Client <span class="text-danger">*</span></label>
                    <input id="numClient" type="text" class="form-control" name="numeroclient" required >
                </div>
                <div class="col-sm-6 mt-3">
                    <label for="numerocompte">N° Compte <span class="text-danger">*</span></label>
                    <input id="numerocompte" type="text" class="form-control" name="numerocompte" required>
                </div>
                <div class="col-sm-6 mt-3">
                    <label for="cNumCompte">Confirmation du N° Compte <span class="text-danger">*</span></label>
                    <input id="cNumCompte" type="text" class="form-control" name="cNumerocompte" required>
                    <span id="error-message" class="text-danger" style="display: none;">Les numéros de compte ne correspondent pas.</span>
                </div>                

            </div>

        </fieldset>
    </div>


    
    <script>
        const dateInput = document.getElementById('loanDateMiseEnPlace');
        const today = new Date();
        const nextMonth = new Date(today.getFullYear(), today.getMonth() + 1, 1);
        dateInput.value = nextMonth.toISOString().split('T')[0];
    </script>

    <script>
        document.querySelectorAll('input[name="naturePret"]').forEach(radio => {
            radio.addEventListener('change', () => {
                if (radio.checked) {

                    document.getElementById('naturePret').innerText = radio.labels[0].textContent.trim();
                }
            });
        })
    </script>

<script>
    const firstDateEcheance = document.getElementById("firstDateEcheance");
    const duree = document.getElementById("dureeCotation");

    firstDateEcheance.addEventListener("blur", function() {
        const dateSaisie = new Date(firstDateEcheance.value);
 
        const moisAjoutes = parseInt(duree.value);
        console.log("Mois ajoutes:", moisAjoutes);
        const nouvelleDate = new Date(dateSaisie.setMonth(dateSaisie.getMonth() + moisAjoutes));
        const lasLoanDateRembour = document.getElementById("lasLoanDateRembour");
        lasLoanDateRembour.value = nouvelleDate.toISOString().split('T')[0];
    });
</script>




</div>


