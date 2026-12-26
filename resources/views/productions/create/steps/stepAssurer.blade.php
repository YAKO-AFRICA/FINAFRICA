<div id="test-l-2" role="tabpanel" class="bs-stepper-pane" aria-labelledby="stepper1trigger2">
    <h5 class="mb-1">Informations de l'assuré(e)</h5>
    <p class="mb-4">Veuillez entrer les informations relatives à l'assuré(e) en tenant compte des champs obligatoires.</p>

    <div class="row g-3 mb-3">
        

        @if (Auth::user()->membre->codepartenaire == 'FINAFRICA')
        <div class="col-12 col-lg-6">
            <label for="" class="form-label">Le souscripteur est-il l'assuré ?</label>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="estAssure" id="Oui" value="Oui" checked>
                <label class="form-check-label" for="Oui">Oui</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="estAssure" id="Non" value="Non" disabled>
                <label class="form-check-label" for="Non">Non</label>
            </div>
        </div>
        @else
        <div class="col-12 col-lg-6">
            <label for="" class="form-label">Le souscripteur est-il l'assuré ?</label>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="estAssure" id="Oui" value="Oui" checked>
                <label class="form-check-label" for="Oui">Oui</label>
            </div>
            <div class="form-check form-check-inline" >
                <input class="form-check-input" type="radio" name="estAssure" id="Non" value="Non" disabled>
                <label class="form-check-labe" for="Non">Non</label>
            </div>
        </div>
        @endif


        {{-- @if ($CodeProduit != "ASSCPTBNI" && Auth::user()->codepartenaire == "FINAFRICA") --}}
        <div class="col-12 col-lg-6 d-flex justify-content-center align-items-center">
            <!-- Button trigger modal -->
            <button type="button" class="btn" data-bs-toggle="modal"
                data-bs-target="#createPropositionModal"><i class="fadeIn animated bx bx-plus"></i>Ajouter un(e) autre
                assuré(e)</button>
            <!-- Modal -->
        </div>
        {{-- @endif --}}
        
        
    </div>
    
    <table class="table mb-0 table-striped">
        <thead>
            <tr>
                <th scope="col">Assuré(e)</th>
                <th scope="col">Garanties</th>
                <th scope="col">Garanties complémentaires</th>
                <th scope="col">Action</th>
            </tr>
        </thead>
        
        <tbody>
        </tbody>

        <tfoot>
            {{-- <tr id="conditional-tr" style="display: none;"> --}}
            <tr id="conditional-tr">
                <td id="display-nom-prenom"></td>
                <td>
                    <ul>
                        @foreach ($productGarantie as $item)
                            <li>{{ $item->MonLibelle }}</li>
                        @endforeach
                    </ul>
                </td>
                <td>Pas de garantie</td>
                <td></td>
            </tr>
        </tfoot>
        
    </table>
    <template id="ligneAssure">
        <tr>
            <td data-nom></td>
            <td>
                <ul>
                    @foreach ($productGarantie as $item)
                        <li>{{ $item->MonLibelle }}</li>
                    @endforeach
                </ul>
            </td>
            <td>Pas de garantie</td>
            <td><button type="button" class="btn p-0 text-danger" aria-label="Retirer cet assuré"><i class="bx bx-x fs-4"></i></button></td>
        </tr>
    </template>

    <div class="barre-etapes">
        <button type="button" class="btn btn-outline-secondary btn-previous-form"><i class='bx bx-left-arrow-alt me-2'></i>Précédent</button>
        <button type="button" class="btn btn-primary btn-suite btn-next-form">Suivant<i class='bx bx-right-arrow-alt ms-2'></i></button>
    </div>
    <!---end row-->

</div>

<script>
    // step assure js code 
    document.getElementById('FisrtName').addEventListener('input', updateDisplay);
    document.getElementById('LastName').addEventListener('input', updateDisplay);

    function updateDisplay() {
        const nom = document.getElementById('FisrtName').value;
        const prenom = document.getElementById('LastName').value;
        document.getElementById('display-nom-prenom').textContent = nom && prenom ? `${nom} ${prenom}` : ' ';
    }
    
    document.getElementById('Oui').addEventListener('change', toggleRowDisplay);
    document.getElementById('Non').addEventListener('change', toggleRowDisplay);

    function toggleRowDisplay() {
        const isAssureOui = document.getElementById('Oui').checked;
        const row = document.getElementById('conditional-tr');
        row.style.display = isAssureOui ? 'table-row' : 'none';
    }
</script>

<script>
    // Assurés supplémentaires : gardés ici, envoyés en JSON avec le contrat dans #assuresInput.
    document.addEventListener('DOMContentLoaded', function() {
        const assures = [];
        const formulaire = document.getElementById('formAssure');
        const corps = document.querySelector('#test-l-2 tbody');
        const modele = document.getElementById('ligneAssure');
        const pieces = { CNI: 'CNI', AT: 'Attestation', Passport: 'Passeport' };

        // Le navigateur a déjà contrôlé les champs obligatoires et le téléphone.
        formulaire.addEventListener('submit', function(e) {
            e.preventDefault();
            assures.push(Object.fromEntries(new FormData(formulaire)));
            afficherAssures();
            formulaire.reset();
            bootstrap.Modal.getOrCreateInstance('#createPropositionModal').hide();
        });

        function afficherAssures() {
            document.getElementById('assuresInput').value = JSON.stringify(assures);

            corps.replaceChildren(...assures.map((assure, index) => {
                const ligne = modele.content.cloneNode(true);
                ligne.querySelector('[data-nom]').textContent = `${assure.nomAssur} ${assure.prenomAssur} (${assure.lienParente})`;
                ligne.querySelector('button').addEventListener('click', () => {
                    assures.splice(index, 1);
                    afficherAssures();
                });
                return ligne;
            }));

            const resume = document.getElementById('resumeAssures');
            resume.classList.toggle('d-none', !assures.length);
            resume.querySelector('tbody').replaceChildren(...assures.map(assure => {
                const ligne = document.createElement('tr');
                [
                    `${assure.nomAssur} ${assure.prenomAssur}`,
                    assure.datenaissanceAssur.split('-').reverse().join('/'),
                    assure.lienParente,
                    assure.lieunaissanceAssur,
                    assure.lieuresidenceAssur,
                    [pieces[assure.naturepieceAssur], assure.numeropieceAssur].filter(Boolean).join(' '),
                    assure.mobileAssur,
                    assure.emailAssur,
                ].forEach(valeur => ligne.insertCell().textContent = valeur || '—');
                return ligne;
            }));
        }

        afficherAssures();
    });
</script>
