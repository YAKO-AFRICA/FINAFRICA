<p class="mb-3">Relisez les informations avec le client avant de soumettre la demande.</p>

<div class="resume">
    <div class="card">
        <div class="card-header"><h6>Prêt</h6><button type="button" class="btn btn-sm btn-outline-primary" data-retour="3"><i class="bx bx-edit"></i> Modifier</button></div>
        <div class="card-body">
                <dl>
                    <div><dt>Montant du prêt</dt><dd data-resume="montant" data-format="fcfa"></dd></div>
                    <div><dt>Durée (mois)</dt><dd data-resume="duree"></dd></div>
                    <div><dt>Prime totale</dt><dd>{{ number_format((float) ($simulationData['primeFinal'] ?? 0), 0, ',', ' ') }} FCFA</dd></div>
                    <div><dt>Nature du prêt</dt><dd data-resume="naturePret"></dd></div>
                    <div><dt>Type de prêt</dt><dd data-resume="typPret"></dd></div>
                    <div><dt>Mise en place prévue</dt><dd data-resume="loanDateMiseEnPlace"></dd></div>
                    <div><dt>Première échéance</dt><dd data-resume="firstDateEcheance"></dd></div>
                    <div><dt>Dernière échéance</dt><dd data-resume="lasLoanDateRembour"></dd></div>
                    <div><dt>Périodicité de remboursement</dt><dd data-resume="periodiciterRembou"></dd></div>
                    <div><dt>Périodicité de paiement de la prime</dt><dd data-resume="periodiciterPrime"></dd></div>
                    <div><dt>N° client</dt><dd data-resume="numeroclient"></dd></div>
                    <div><dt>N° de compte</dt><dd data-resume="numerocompte"></dd></div>
                </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6>Adhérent</h6><button type="button" class="btn btn-sm btn-outline-primary" data-retour="4"><i class="bx bx-edit"></i> Modifier</button></div>
        <div class="card-body">
                <dl>
                    <div><dt>Civilité</dt><dd data-resume="civilite"></dd></div>
                    <div><dt>Nom</dt><dd data-resume="nom"></dd></div>
                    <div><dt>Prénoms</dt><dd data-resume="prenom"></dd></div>
                    <div><dt>Date de naissance</dt><dd data-resume="datenaissance"></dd></div>
                    <div><dt>Lieu de naissance</dt><dd data-resume="lieunaissance"></dd></div>
                    <div><dt>Lieu de résidence</dt><dd data-resume="lieuresidence"></dd></div>
                    <div><dt>Nature de la pièce</dt><dd data-resume="naturepiece"></dd></div>
                    <div><dt>N° de la pièce</dt><dd data-resume="numeropiece"></dd></div>
                    <div><dt>Profession</dt><dd data-resume="profession"></dd></div>
                    <div><dt>Secteur d'activité</dt><dd data-resume="employeur"></dd></div>
                    <div><dt>Mobile</dt><dd data-resume="mobile"></dd></div>
                    <div><dt>Mobile 2</dt><dd data-resume="mobile1"></dd></div>
                    <div><dt>Téléphone</dt><dd data-resume="telephone"></dd></div>
                    <div><dt>Email</dt><dd data-resume="email"></dd></div>
                </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6>Personnes à contacter en cas de besoin</h6><button type="button" class="btn btn-sm btn-outline-primary" data-retour="4"><i class="bx bx-edit"></i> Modifier</button></div>
        <div class="card-body">
                <dl>
                    <div><dt>1re personne</dt><dd data-resume="personneressource"></dd></div>
                    <div><dt>Contact</dt><dd data-resume="contactpersonneressource"></dd></div>
                    <div><dt>2e personne</dt><dd data-resume="personneressource2"></dd></div>
                    <div><dt>Contact</dt><dd data-resume="contactpersonneressource2"></dd></div>
                </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6>État de santé</h6><button type="button" class="btn btn-sm btn-outline-primary" data-retour="2"><i class="bx bx-edit"></i> Modifier</button></div>
        <div class="card-body">
                <dl>
                    <div><dt>Taille (cm)</dt><dd data-resume="taille"></dd></div>
                    <div><dt>Poids (kg)</dt><dd data-resume="poids"></dd></div>
                    <div><dt>Tension minimale</dt><dd data-resume="tensionMin"></dd></div>
                    <div><dt>Tension maximale</dt><dd data-resume="tensionMax"></dd></div>
                    <div><dt>Fumeur</dt><dd data-resume="smoking"></dd></div>
                    <div><dt>Consommation d'alcool</dt><dd data-resume="alcohol"></dd></div>
                    <div><dt>Activité sportive régulière</dt><dd data-resume="sport"></dd></div>
                    <div><dt>Sport pratiqué</dt><dd data-resume="typeSport"></dd></div>
                    <div><dt>Distractions</dt><dd data-resume="distractions"></dd></div>
                </dl>
                <hr>
                <dl class="reponses">
                    <div><dt>Déjà victime d'un accident</dt><dd data-resume="accident" data-alerte></dd></div>
                    <div><dt>Traitement médical ces 6 derniers mois</dt><dd data-resume="treatment" data-alerte></dd></div>
                    <div><dt>Transfusion de sang</dt><dd data-resume="transSang" data-alerte></dd></div>
                    <div><dt>Interventions chirurgicales déjà subies</dt><dd data-resume="interChirugiale" data-alerte></dd></div>
                    <div><dt>Intervention chirurgicale à venir</dt><dd data-resume="prochaineInterChirugiale" data-alerte></dd></div>
                    <div><dt>Diabète</dt><dd data-resume="diabetes" data-alerte></dd></div>
                    <div><dt>Hypertension artérielle</dt><dd data-resume="hypertension" data-alerte></dd></div>
                    <div><dt>Drépanocytose</dt><dd data-resume="sickleCell" data-alerte></dd></div>
                    <div><dt>Cirrhose de foie</dt><dd data-resume="liverCirrhosis" data-alerte></dd></div>
                    <div><dt>Affections pulmonaires</dt><dd data-resume="lungDisease" data-alerte></dd></div>
                    <div><dt>Cancer</dt><dd data-resume="cancer" data-alerte></dd></div>
                    <div><dt>Anémie</dt><dd data-resume="anemia" data-alerte></dd></div>
                    <div><dt>Insuffisance rénale</dt><dd data-resume="kidneyFailure" data-alerte></dd></div>
                    <div><dt>Déjà victime d'un AVC</dt><dd data-resume="stroke" data-alerte></dd></div>
                </dl>
        </div>
    </div>

    @if (($simulationData['primeObseque'] ?? 0) > 0)
    <div class="card">
        <div class="card-header"><h6>Bénéficiaires de la garantie Yako Obsèques</h6><button type="button" class="btn btn-sm btn-outline-primary" data-retour="1"><i class="bx bx-edit"></i> Modifier</button></div>
        <div class="card-body table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Nom et prénoms</th><th>Né(e) le</th><th>Lieu de naissance</th><th>Lieu de résidence</th><th>Capital</th><th>Téléphone</th><th>Email</th></tr></thead>
                <tbody data-resume-lignes="#loanYakobeneficiariesTable"></tbody>
            </table>
        </div>
    </div>
    @endif
</div>
