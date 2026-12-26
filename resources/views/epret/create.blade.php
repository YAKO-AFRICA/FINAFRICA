@extends('layouts.main')

@section('content')
<div class="page-content">
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3"><a href="/shared/home"><i class="bx bx-home-alt"></i></a></div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item active" aria-current="page">E-Prêt</li>
                    <li class="breadcrumb-item active" aria-current="page">Demande de prêt</li>
                </ol>
            </nav>
        </div>
        <div class="ms-auto">
            <div class="btn-group">

            </div>
        </div>
    </div>
    <!--end breadcrumb-->
    <style>
      
        .stepper {
            margin-bottom: 5px;
        }
        .step {
        }

        .step .circle {
            width: 30px;
            height: 30px;
            line-height: 30px;
            border: 2px solid #ccc;
            border-radius: 50%;
            background-color: #f5f5f5;
            color: #aaa;
            margin-bottom: 5px;
            transition: all 0.3s ease;
        }

        .step.active .circle {
            border-color: #08641f;
            background-color: #08641f;
            color: white;
        }

        .step.active div {
            font-weight: bold;
            color: #08641f;
        }

        select.is-invalid + .select2 .select2-selection { border-color: #dc3545 !important; }
    </style>


    <div class="container-fluid">
        <div class="card p-3">
           <div class="row">
            <div class="col-12 col-lg-8" id="formContainerPret">

                <form id="multiStepForm" method="POST" class="submitForm">
                    @csrf
                    
                    <div class="form-step active">
                        <h3>Informations sur l'adhérent</h3>
                        
                        @include('epret.components.steps.stepAdherent')
                    </div>

                    <div class="form-step">
                        <h3>Détails de la cotation</h3>

                        @include('epret.components.steps.stepCotation')

                    </div>

                    <div class="form-step">
                        <h3>Questionnaire sur l'état de santé</h3>
                        
                        @include('epret.components.steps.stepSante')
                    </div>

                    <div class="form-step">
                        <h3>Bénéficiaires</h3>
                        <input type="hidden" id="loanBeneficiariesHidden" value="" name="loanBeneficiaries">
                        
                        @include('epret.components.steps.stepBeneficiaire')
                        
                    </div>

                    <div class="form-step">
                        <h3>Résumé</h3>

                        

                        @include('epret.components.steps.stepResume')
                    </div>

                    <div class="barre-etapes">
                        <button type="button" id="prevBtn" class="btn btn-outline-secondary"><i class='bx bx-left-arrow-alt me-2'></i>Précédent</button>
                        <button type="button" id="nextBtn" class="btn btn-primary btn-suite">Suivant<i class='bx bx-right-arrow-alt ms-2'></i></button>
                        <button type="submit" id="submit" class="btn btn-success btn-suite"><i class='bx bx-check me-2'></i>Soumettre</button>
                    </div>
                </form>

                
            </div>
            <div class="col-12 col-lg-4 mt-4 mt-lg-0">
                <div class="sticky-container">
                    <div class="card ">
                        <div class="card-header text-center">
                            <h5 class="text-uppercase">Résultat du simulateur</h5>
                        </div>
                        <div class="card-body">


                            @if(session()->has('simulationData'))
                                @php
                                    $simulationData = session('simulationData');
                                @endphp
                            @endif


                            <div class="result-container alert bg-light-success">
                                <dl class="row">
                                    <dt class="col-sm-7 p-0 m-0 font-weight-bold">Nature du prêt :</dt>
                                    <dd class="col-sm-5 p-0 m-0 font-weight-bold" id="naturePret">Consommation</dd>
                            
                                    <dt class="col-sm-7 p-0 my-2 font-weight-bold">Nom Complet:</dt>
                                    <dd class="col-sm-5 p-0 my-2 font-weight-bold" id="FullName">-</dd>
                            
                                    <dt class="col-sm-7 p-0 m-0 font-weight-bold">Né(e) :</dt>
                                    <dd class="col-sm-5 p-0 m-0 font-weight-bold" id="bithdayEmprunteur">{{ $simulationData['dateNaissance'] ?? '-' }}</dd>
                            
                                    <dt class="col-sm-7 p-0 my-2 font-weight-bold">Age :</dt>
                                    <dd class="col-sm-5 p-0 my-2 font-weight-bold" id="ageEmprunteur">{{ $simulationData['age'] ?? '-' }} ans</dd>

                                    <dt class="col-sm-7 p-0 m-0 font-weight-bold">Montant du prêt :</dt>
                                    <dd class="col-sm-5 p-0 m-0 font-weight-bold" id="MontantEmprunteur">{{ $simulationData['montant'] ?? '-' }} Fcfa</dd>

                                    <dt class="col-sm-7 p-0 my-2 font-weight-bold">Durée (mois) :</dt>
                                    <dd class="col-sm-5 p-0 my-2 font-weight-bold" id="delayEmprunteur">{{ $simulationData['duree'] ?? '-' }}</dd>

                                    <dt class="col-sm-7 font-weight-bold p-0 m-0">Prime de risque FINAFRICA :</dt>
                                    <dd class="col-sm-5 font-weight-bold p-0 m-0" id="primeDeRisk">{{ number_format($simulationData['primeDeRisk'] ?? '0', 2) }} Fcfa</dd>

                                    <dt class="col-sm-7 p-0 my-2 font-weight-bold">Prime :</dt>
                                    <dd class="col-sm-5 my-2 p-0 font-weight-bold" id="primeEmprunteur">{{ number_format($simulationData['prime'] ?? '0', 2) }} Fcfa</dd>

                                    <dt class="col-sm-7 p-0 m-0 font-weight-bold">Prime Yako Obsèques :</dt>
                                    <dd class="col-sm-5 p-0 m-0 font-weight-bold" id="primeObseque">{{ number_format($simulationData['primeObseque'] ?? '0', 2)  }} Fcfa</dd>

                                    

                                    <hr>

                                    <div class="">
                                        <div class="card shadow position-relative">
                                            <div class="ribbon position-absolute top-0 start-0 bg-danger text-white px-3  py-1">
                                                Total
                                            </div>
                                            <!-- Contenu principal -->
                                            <div class="card-body text-center mt-3">
                                                <p class="display-6 fw-bold" id="totalPremium" style="color: #076633">{{ number_format($simulationData['primeFinal'] ?? '0', 2) }} Fcfa</p>
                                            </div>
                                        </div>
                                    </div>

                                </dl>
                                
                            </div>
                        </div>
                    </div>
                
                    <div class="card mt-4">
                        <div class="stepper p-3">
                            <div class="step active" data-step="1">
                                <div class="circle">1</div>
                                <div>Informations sur l'adhérent</div>
                            </div>
                            <div class="step" data-step="2">
                                <div class="circle">2</div>
                                <div>Détails de la cotation</div>
                            </div>
                            <div class="step" data-step="3">
                                <div class="circle">3</div>
                                <div>Questionnaire sur l'état de santé</div>
                            </div>
                            <div class="step" data-step="4">
                                <div class="circle">4</div>
                                <div>Bénéficiaires</div>
                            </div>
                            <div class="step" data-step="5">
                                <div class="circle">5</div>
                                <div>Résumé</div>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
            
           </div>
        </div>
    </div>

    <script src="{{ asset('assets/root/telephone.js') }}"></script>
      <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            
            const form = document.getElementById("multiStepForm");
            const formSteps = document.querySelectorAll(".form-step");
            const stepperSteps = document.querySelectorAll(".stepper .step");
            const prevBtn = document.getElementById("prevBtn");
            const nextBtn = document.getElementById("nextBtn");
            const submitBtn = document.getElementById("submit");
            let currentStep = 0;

            // Met à jour l'affichage des étapes du formulaire et du stepper
            function updateFormAndStepper() {
                // Mettre à jour les étapes du formulaire
                formSteps.forEach((step, index) => {
                    step.classList.toggle("active", index === currentStep);
                });

                // Mettre à jour le stepper
                stepperSteps.forEach((step, index) => {
                    step.classList.toggle("active", index <= currentStep);
                });

                // Gérer la visibilité des boutons
                prevBtn.style.display = currentStep > 0 ? "inline-block" : "none";
                nextBtn.style.display = currentStep < formSteps.length - 1 ? "inline-block" : "none";
                submitBtn.style.display = currentStep === formSteps.length - 1 ? "inline-block" : "none";
            }

            const libelle = champ => champ.closest('[class*="col-"]')?.querySelector('.form-label')?.textContent.replace('*', '').trim();

            // Valide les champs d'une étape : obligatoires, téléphones, email, dates.
            function validateStep(index) {
                const champs = [...formSteps[index].querySelectorAll('input, select, textarea')].filter(c => !c.closest('.modal'));
                const invalides = champs.filter(c => !c.checkValidity());

                champs.forEach(c => c.classList.toggle('is-invalid', invalides.includes(c)));

                // Garantie Yako Obsèques activée : au moins un bénéficiaire.
                if (formSteps[index].querySelector('#loanYakobeneficiariesTable') && !loanBeneficiaries.length) {
                    swal.fire({ icon: 'error', title: 'Bénéficiaire obligatoire', text: @json(\App\Models\Pret::BENEFICIAIRE_YAKO_ABSENT) });
                    return false;
                }

                if (!invalides.length) return true;

                const noms = [...new Set(invalides.map(libelle).filter(Boolean))];
                const liste = noms.slice(0, 5).join(', ') + (noms.length > 5 ? '…' : '');
                swal.fire({
                    icon: 'error',
                    title: 'Des informations manquent ou sont incorrectes',
                    text: liste ? 'À vérifier : ' + liste : 'Vérifiez les champs signalés en rouge.',
                });
                return false;
            }

            function afficherErreurs(reponse) {
                const nom = Object.keys(reponse.erreurs || {})[0];
                const champ = nom && form.querySelector('[name="' + nom + '"]:not([type=hidden])');
                if (champ) {
                    currentStep = [...formSteps].findIndex(e => e.contains(champ));
                    updateFormAndStepper();
                    champ.classList.add('is-invalid');
                }
                swal.fire({ icon: 'error', title: 'Le prêt n\'est pas enregistré', text: reponse.message || 'Une erreur est survenue. Réessayez.' });
            }

            // Gestion du bouton "Suivant"
            nextBtn.addEventListener("click", function () {
                if (validateStep(currentStep)) {
                    currentStep++;
                    updateFormAndStepper();
                }
            });

            // Gestion du bouton "Précédent"
            prevBtn.addEventListener("click", function () {
                currentStep--;
                updateFormAndStepper();
            });

             // Gestion du bouton "Submit" pour envoyer le formulaire
            submitBtn.addEventListener("click", function (e) {
                e.preventDefault();
               

                const fautive = [...formSteps].findIndex((etape, i) => !validateStep(i));
                if (fautive !== -1) {
                    currentStep = fautive;
                    return updateFormAndStepper();
                }

                // Un double clic créerait deux prêts.
                submitBtn.disabled = true;
                Swal.fire({
                    title: 'Enregistrement du prêt en cours…',
                    text: 'Merci de patienter, ne fermez pas la page.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading(),
                });

                axios.post('/epret/store', new FormData(form), {
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') },
                })
                .then((response) => {
                    if (response.data.type === 'success') {
                        return window.location.href = response.data.urlback;
                    }
                    submitBtn.disabled = false;
                    afficherErreurs(response.data);
                })
                .catch(() => {
                    submitBtn.disabled = false;
                    afficherErreurs({ message: 'Connexion impossible ou session expirée. Réessayez.' });
                });
            });

            // Initialiser l'affichage des étapes
            updateFormAndStepper();
        });
    </script>





    

    <script>
        function updateFullName() {
            const firstNameValue = document.getElementById("FisrtName").value.trim();
            const lastNameValue = document.getElementById("LastName").value.trim();
            const fullName = firstNameValue && lastNameValue ? `${firstNameValue} ${lastNameValue}` : "-";
            document.getElementById("FullName").textContent = fullName;
        }

        // Ajout des événements sur les deux champs
        document.getElementById("FisrtName").addEventListener("input", updateFullName);
        document.getElementById("LastName").addEventListener("input", updateFullName);
    </script>




</div>


    {{-- <multi-step-form></multi-step-form> --}}

    {{-- <script>
        window.villes = @json($villes); // Encode les données en JSON
    </script> --}}
    
@endsection

    



    

