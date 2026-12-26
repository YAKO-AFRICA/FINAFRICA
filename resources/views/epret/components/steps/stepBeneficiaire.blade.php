<div class="card">
    @if (($simulationData['primeObseque'] ?? 0) > 0)
    <div class="card">
        <div class="card-header row">
            <div class="col-12 col-md">
                <strong>Garantie Yako Obsèques <span class="text-danger">*</span></strong><br>
                <small class="text-secondary">Au moins un bénéficiaire est obligatoire.</small>
            </div>
            <div class="col-12 col-md-auto">
                <button type="button" class="btn btn-outline-primary" id="addBenefBtn" data-bs-toggle="modal" data-bs-target="#addLoanBenefModal">
                    <i class="bx bx-plus"></i> Ajouter un bénéficiaire
                </button>
            </div>
        </div>
        <div class="card-body overflow-auto">
            <table class="table table-striped" id="loanYakobeneficiariesTable">
                <thead>
                    <tr>
                        <th>Nom & Prénoms</th>
                        <th>Né(e) le</th>
                        <th>Lieu de naissance</th>
                        <th>Lieu de résidence</th>
                        <th>Capital</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    
                </tbody>
                
            </table>
        </div>
    </div>
    @else
    <p class="p-3 mb-0">La garantie Yako Obsèques n'est pas activée : aucun bénéficiaire à ajouter.</p>
    @endif
</div>

<!-- Modal d'ajout -->
<div class="modal fade" id="addLoanBenefModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un nouveau bénéficiaire</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                {{-- Pas de <form> ici : on est déjà dans celui du prêt. --}}
                <div id="storeBeneficiaryPret">

                    

                    <div class="row mb-3">
                        <div class="col-lg-6">
                            <label for="nomBenef" class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" id="nomBenef" class="form-control">
                        </div>
                        <div class="col-lg-6">
                            <label for="prenomBenef" class="form-label">Prénoms <span class="text-danger">*</span></label>
                            <input type="text" id="prenomBenef" class="form-control">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-lg-6">
                            <label for="datenaissanceBenef" class="form-label">Date de naissance <span class="text-danger">*</span></label>
                            <input type="date" id="datenaissanceBenef" class="form-control">
                        </div>
                        <div class="col-lg-6">
                            <label for="lieunaissanceBenef" class="form-label">Lieu de naissance</label>
                            <select id="lieunaissanceBenef" class="form-select">
                                <option value="" disabled selected>Sélectionner</option>
                                @foreach($villes as $ville)
                                    <option value="{{ $ville->libelleVillle }}">{{ $ville->libelleVillle }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-lg-6">
                            <label for="numPhoneBenef" class="form-label">Téléphone <span class="text-danger">*</span></label>
                            <input type="text" id="numPhoneBenef" class="form-control" data-telephone="tous">
                        </div>
                        <div class="col-lg-6">
                            <label for="emailBenef" class="form-label">Email</label>
                            <input type="email" id="emailBenef" class="form-control">
                        </div>
                    </div>

                    <input type="hidden" id="capitalBenef" value="1000000">

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="button" id="submitBenefPretBtn" class="btn btn-primary">Ajouter</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>




<script>
    let loanBeneficiaries = [];
    
    function renderLoanBeneficiariesTable() {
        // Envoyé avec le prêt : ce qui est affiché est exactement ce qui sera enregistré.
        document.getElementById('loanBeneficiariesHidden').value = JSON.stringify(loanBeneficiaries);

        const tbody = document.querySelector('#loanYakobeneficiariesTable tbody');
        tbody.innerHTML = '';
        loanBeneficiaries.forEach((benef, index) => {
            const row = tbody.insertRow();
            [benef.nom + ' ' + benef.prenom, benef.date_naissance, benef.lieu_naissance, benef.lieu_residence, benef.capital, benef.telephone, benef.email]
                .forEach(valeur => row.insertCell().textContent = valeur);
            const bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.className = 'btn btn-sm btn-danger';
            bouton.textContent = 'Supprimer';
            bouton.onclick = () => removeLoanBeneficiary(index);
            row.insertCell().append(bouton);
        });
    }
    
    document.getElementById('submitBenefPretBtn').addEventListener('click', function() {
        const nom = document.getElementById('nomBenef').value.trim();
        const prenom = document.getElementById('prenomBenef').value.trim();
        const date_naissance = document.getElementById('datenaissanceBenef').value;
        const champTelephone = document.getElementById('numPhoneBenef');
        const champEmail = document.getElementById('emailBenef');
        const telephone = Telephone.normaliser(champTelephone.value);
        
        // Validation des champs obligatoires
        if (!nom || !prenom || !date_naissance || !telephone) {
        swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: 'Les champs Nom, Prénoms, Date de naissance et Numéro de téléphone sont obligatoires',
        })
            
            return; 
        }
        
        if (!Telephone.controler(champTelephone, true) || !champEmail.checkValidity()) {
            return swal.fire({ icon: 'error', title: 'Vérifiez les contacts', text: champTelephone.validationMessage || "L'adresse email n'est pas valide." });
        }

        // Récupérer les autres champs
        const lieu_naissance = document.getElementById('lieunaissanceBenef').value;
        const email = document.getElementById('emailBenef').value.trim();
        const capital = document.getElementById('capitalBenef').value;
       
        // Créer l'objet bénéficiaire
        const benef = {
            nom,
            prenom,
            date_naissance,
            lieu_naissance,
            lieu_residence: lieu_naissance,
            telephone,
            email,
            capital
        };

        // Ajouter le bénéficiaire au tableau
        loanBeneficiaries.push(benef);
        
        // Rendre le tableau
        renderLoanBeneficiariesTable();
        
        // Reset du formulaire
        document.querySelectorAll('#storeBeneficiaryPret input:not([type=hidden]), #storeBeneficiaryPret select').forEach(c => c.value = '');
        
        // Fermer le modal après enregistrement réussi
        var modal = bootstrap.Modal.getInstance(document.getElementById('addLoanBenefModal'));
        if (modal) {
            modal.hide();
        } else {
            // Si aucune instance existe, en créer une et la fermer
            modal = new bootstrap.Modal(document.getElementById('addLoanBenefModal'));
            modal.hide();
        }
        
        // Optionnel : Afficher un message de succès
        // alert('Bénéficiaire ajouté avec succès !');
        swal.fire({
            icon: 'success',
            title: 'Bénéficiaire ajouté avec succès !',
            showConfirmButton: false,
            timer: 1500
        })
    });
    
    function removeLoanBeneficiary(index) {
        if (confirm('Êtes-vous sûr de vouloir supprimer ce bénéficiaire ?')) {
            loanBeneficiaries.splice(index, 1);
            renderLoanBeneficiariesTable();
        }
    }
    
    // Désactiver tout SweetAlert qui pourrait être attaché au modal
    document.getElementById('addLoanBenefModal').addEventListener('shown.bs.modal', function() {
        // Swal.hide();
    }, {once: true});
</script>




