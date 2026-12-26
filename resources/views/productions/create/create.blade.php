@extends('layouts.main')

@section('content')

<style>
    fieldset {
    border: 1px solid #ddd; /* Bordure grise */
    padding: 1rem; /* Espacement interne */
    margin-bottom: 1rem; /* Espacement externe */
    border-radius: 5px; /* Coins arrondis */
    }

    legend {
        font-size: 1rem;
        padding: 0 10px; /* Espacement autour du texte de la légende */
        color: #333; /* Couleur du texte */
    }

    .input-group-text select {
        width: 100px; /* Largeur ajustée pour le sélecteur */
    }


    .select2-container .select2-selection--single {

        height: 37px !important;
    }
</style>

<div id="stepper1{{ $product->CodeProduit }}" class="bs-stepper">
    <div class="card">
        <div class="card-header">
            <div class="d-lg-flex flex-lg-row align-items-lg-center justify-content-lg-between" role="tablist">
                <div class="step" data-target="#test-l-1">
                    <div class="step-trigger etape" role="tab" id="stepper1trigger1" aria-controls="test-l-1"> 
                        <div class="bs-stepper-circle">1</div>
                        <div class="text-center">
                            <p class="mb-0 steper-sub-title">Adhérent</p>
                        </div> 
                    </div> 
                </div>
                <div class="bs-stepper-line align-self-center"></div>
                <div class="step" data-target="#test-l-2">
                    <div class="step-trigger etape" role="tab" id="stepper1trigger2" aria-controls="test-l-2">
                        <div class="bs-stepper-circle">2</div>
                        <div class="text-center">
                            <p class="mb-0 steper-sub-title">Assuré(e)s</p>
                        </div>
                    </div>
                </div>
                <div class="bs-stepper-line align-self-center"></div>
                <div class="step" data-target="#test-l-3">
                    <div class="step-trigger etape" role="tab" id="stepper1trigger3" aria-controls="test-l-3">
                        <div class="bs-stepper-circle">3</div>
                        <div class="text-center">
                            <p class="mb-0 steper-sub-title">Bénéficiaires</p>
                        </div>
                    </div>
                </div>
                <div class="bs-stepper-line align-self-center"></div>
                <div class="step" data-target="#test-l-4">
                    <div class="step-trigger etape" role="tab" id="stepper1trigger4" aria-controls="test-l-4">
                        <div class="bs-stepper-circle">4</div>
                        <div class="text-center">
                            <p class="mb-0 steper-sub-title">Paiement & Périodicité</p>
                        </div>
                    </div>
                </div>

                <div class="bs-stepper-line align-self-center"></div>
                <div class="step" data-target="#test-l-5">
                    <div class="step-trigger etape" role="tab" id="stepper1trigger6" aria-controls="test-l-5">
                        <div class="bs-stepper-circle">5</div>
                        <div class="text-center">
                            <p class="mb-0 steper-sub-title">Résumé</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="bs-stepper-content">
                {{-- <form method="POST" action="{{ route('prod.store')}}" enctype="multipart/form-data" class="submitForm form"> --}}
                    <form id="productionForm" enctype="multipart/form-data" class="submitForm form">
                        @csrf
                    
                        @include('productions.create.steps.stepAdherent', ['CodeProduit' => $product->CodeProduit])

                        @include('productions.create.steps.stepAssurer', ['CodeProduit' => $product->CodeProduit])

                        @include('productions.create.steps.stepBeneficiaire', ['CodeProduit' => $product->CodeProduit])
                    
                        <input type="hidden" id="assuresInput" name="assures">
                        <input type="hidden" id="beneficiariesInput" name="beneficiaires">

                        <input type="hidden" id="codeproduitvalue" name="codeproduit" value="{{ $product->CodeProduit }}">
                    
                        @include('productions.create.steps.stepPaiementPrime', ['CodeProduit' => $product->CodeProduit])

                        @include('productions.create.steps.stepResume', ['CodeProduit' => $product->CodeProduit])

                    </form>
                    
                    
                    
        </div>
    </div>
</div>


{{-- <script>
    document.getElementById('Date_naissance').addEventListener('change', function () {
        const ageMin = parseInt('{{ $product->AgeMiniAdh }}', 10); // Remplacez par les valeurs dynamiques de Laravel
        const ageMax = parseInt('{{ $product->AgeMaxiAdh }}', 10); // Remplacez par les valeurs dynamiques de Laravel

        const birthDate = new Date(this.value); // Récupérer la date saisie
        const today = new Date(); // Date actuelle

        // Calcul de l'âge
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        // Ajuster l'âge si l'anniversaire n'est pas encore passé cette année
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        // Vérifier si l'âge est hors des limites
        if (age < ageMin || age > ageMax) {
            alert(`L'âge doit être compris entre ${ageMin} et ${ageMax} ans.`);
            this.value = ''; // Réinitialiser l'entrée
        }
    });
</script> --}}

<script>
    document.getElementById('Date_naissance').addEventListener('blur', function () {
        const ageMin = parseInt('{{ $product->AgeMiniAdh }}', 10);
        const ageMax = parseInt('{{ $product->AgeMaxiAdh }}', 10);
        const errorBlock = document.querySelector('.date-error');

        const birthDate = new Date(this.value);
        const today = new Date();

        // Vérifie si une date valide est saisie
        if (isNaN(birthDate.getTime())) {
            return;
        }

        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        if (age < ageMin || age > ageMax) {
            errorBlock.innerHTML = `L'âge doit être compris entre ${ageMin} et ${ageMax} ans.`;
            this.value = '';
        }else{
            errorBlock.innerHTML = '';
        }

    });
</script>


<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("productionForm");
    const btn = document.getElementById("btn-next");

    btn.addEventListener("click", function (event) {
        event.preventDefault();

        if (btn.disabled) return;
        btn.disabled = true;

        Swal.fire({
            title: 'Enregistrement du contrat en cours…',
            text: 'Merci de patienter, ne fermez pas la page.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => Swal.showLoading(),
        });

        axios.post('{{ route("prod.store") }}', new FormData(form))
        .then(function (response) {
            if (response.data.type !== "success") {
                throw new Error(response.data.message || "Erreur lors de l'enregistrement.");
            }

            window.location.href = response.data.urlback;
        })
        .catch(function (error) {
            console.error(error);
            btn.disabled = false;
            Swal.fire({
                icon: 'error',
                title: 'Contrat non enregistré',
                text: error.response ? 'Une erreur est survenue. Actualisez la page, puis réessayez.' : error.message,
            });
        });
    });
});

</script>

<script>
    async function loadCountries() {
        const baseUrl = "https://api.first.org/data/v1/countries";
        let countries = [];
        let limit = 100;
        let offset = 0;
        let total = 0;

        do {
            const response = await fetch(`${baseUrl}?limit=${limit}&offset=${offset}`);
            const data = await response.json();

            Object.entries(data.data).forEach(([code, info]) => {
                countries.push(info.country);
            });

            total = data.total;
            offset += limit;

        } while (offset < total);

        const data = sessionStorage.getItem('souscriptionData');
        const souscription = data ? JSON.parse(data) : {};

        document.querySelectorAll('.apiCountry').forEach(select => {
            // Option par défaut
            let defaultOption = document.createElement('option');
            defaultOption.value = "";
            defaultOption.textContent = "Sélectionner un pays";
            defaultOption.disabled = true;
            defaultOption.selected = true;
            select.appendChild(defaultOption);

            
            listToShow = countries.sort();
            

            listToShow.forEach(country => {
                let option = document.createElement('option');
                option.value = country;
                option.textContent = country;
                select.appendChild(option);
            });
        });


    }

    // Exécuter après chargement du DOM
    document.addEventListener('DOMContentLoaded', loadCountries);
</script>



    @include('productions.assurer.addModal', ['CodeProduit' => $product->CodeProduit])   
    {{-- @include('users.components.searchModal') --}}
    @include('productions.beneficiaires.add')
    <script src="{{ asset('assets/root/telephone.js') }}"></script>

@endsection
