@php($modifier = fn (int $etapes) => new \Illuminate\Support\HtmlString('<button type="button" class="btn btn-sm btn-outline-primary" data-retour="' . $etapes . '"><i class="bx bx-edit"></i> Modifier</button>'))
<div id="test-l-5" role="tabpanel" class="bs-stepper-pane" aria-labelledby="stepper1trigger6">
    <h5 class="mb-1">Résumé des informations</h5>
    <p class="mb-4">Relisez les informations avec le client avant d'enregistrer le contrat.</p>

    <div class="resume">
        <div class="card">
            <div class="card-header"><h6>Contrat et prime</h6>{{ $modifier(1) }}</div>
            <div class="card-body">
                <dl>
                    <div><dt>Produit</dt><dd>{{ $product->MonLibelle ?? '—' }}</dd></div>
                    <div><dt>Date d'effet</dt><dd data-resume="dateEffet"></dd></div>
                    <div><dt>Durée de cotisation</dt><dd data-resume="duree"></dd></div>
                    <div><dt>Prime principale</dt><dd data-resume="primepricipale" data-format="fcfa"></dd></div>
                    <div><dt>Capital souscrit</dt><dd data-resume="capital" data-format="fcfa"></dd></div>
                    <div><dt>Périodicité</dt><dd data-resume="periodicite"></dd></div>
                    <div><dt>Mode de paiement</dt><dd data-resume="modepaiement"></dd></div>
                    <div><dt>Organisme payeur</dt><dd data-resume="organisme"></dd></div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h6>Adhérent</h6>{{ $modifier(4) }}</div>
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
            <div class="card-header"><h6>Personnes à contacter en cas de besoin</h6>{{ $modifier(4) }}</div>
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
            <div class="card-header"><h6>Assuré(e)s</h6>{{ $modifier(3) }}</div>
            <div class="card-body">
                <dl class="mb-3">
                    <div><dt>Le souscripteur est-il l'assuré ?</dt><dd data-resume="estAssure"></dd></div>
                    <div><dt>Garanties</dt><dd>{{ $productGarantie->pluck('MonLibelle')->filter()->join(', ') ?: '—' }}</dd></div>
                </dl>
                <div class="table-responsive d-none" id="resumeAssures">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Autre(s) assuré(s)</th><th>Né(e) le</th><th>Lien de parenté</th><th>Lieu de naissance</th><th>Lieu de résidence</th><th>Pièce</th><th>Téléphone</th><th>Email</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h6>Bénéficiaires</h6>{{ $modifier(2) }}</div>
            <div class="card-body">
                <dl class="mb-3">
                    <div><dt>En cas d'invalidité absolue et définitive</dt><dd id="display-beneficiaire-terme">—</dd></div>
                    <div><dt>En cas de décès avant le terme</dt><dd id="display-beneficiaire-deces">—</dd></div>
                </dl>
                <div class="table-responsive" data-resume-bloc>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Nom et prénoms</th><th>Né(e) le</th><th>Lieu de naissance</th><th>Lieu de résidence</th><th>Filiation</th><th>Téléphone</th><th>Email</th><th>Taux</th></tr></thead>
                        <tbody data-resume-lignes="#beneficiariesTable"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="barre-etapes">
        <button type="button" class="btn btn-outline-secondary btn-previous-form"><i class='bx bx-left-arrow-alt me-2'></i>Précédent</button>
        <button type="button" class="btn btn-success btn-suite" id="btn-next"><i class='bx bx-check me-2'></i>Enregistrer</button>
    </div>
</div>

<script>
    // Choix cochés à l'étape Bénéficiaires.
    document.addEventListener('DOMContentLoaded', function () {
        const choix = {
            'display-beneficiaire-terme': ['addBeneficiary', 'conjoint1', 'enfants', 'Autres1'],
            'display-beneficiaire-deces': ['conjoint2', 'enfants2', 'Autres2'],
        };

        for (const [cible, cases] of Object.entries(choix)) {
            const champs = cases.map(id => document.getElementById(id));
            const actualiser = () => {
                document.getElementById(cible).textContent = champs.filter(c => c.checked)
                    .map(c => c.closest('.form-check').querySelector('label').textContent.trim()).join(' ; ') || '—';
            };
            champs.forEach(c => c.addEventListener('change', actualiser));
        }
    });
</script>
