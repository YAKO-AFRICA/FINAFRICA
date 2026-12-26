@extends('layouts.main')

@section('content')
<div class="page-content">
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">
            <a href="/shared/home" class="d-flex align-items-center">
                <i class="bx bx-home-alt"></i>
                <span class="ms-2">Accueil</span>
            </a>
        </div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item">
                        <a href="javascript:;" class="d-flex align-items-center">
                            <i class="bx bx-wallet"></i>
                            <span class="ms-2">E-Prêt</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="bx bx-calculator"></i>
                        Simulateur
                    </li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-secondary bg-gradient text-white">
                        <h3 class="card-title text-center mb-0">
                            <i class="bx bx-calculator"></i> Simulateur de Prêt
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Formulaire -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-light">
                        <h5 class="card-title mb-0 text-center">
                            <i class="bx bx-edit"></i> INFORMATIONS SUR LE PRÊT
                        </h5>
                    </div>
                    <div class="card-body">
                        <form id="loanSimulatorForm" class="row g-3 needs-validation" novalidate>
                            <!-- Genre -->
                            <div class="col-md-6">
                                <label for="genre" class="form-label fw-bold">
                                    <i class="bx bx-male-female"></i>  Genre <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bx bx-male-female"></i></span>
                                    <select id="genre" class="form-select" required>
                                        <option value="" disabled selected>Choisir...</option>
                                        <option value="femme">Femme</option>
                                        <option value="homme">Homme</option>
                                    </select>
                                </div>
                                <div class="invalid-feedback">Veuillez sélectionner votre genre.</div>
                            </div>
            
                            <!-- Date de naissance -->
                            <div class="col-md-6">
                                <label for="birthday" class="form-label fw-bold">
                                    <i class="bx bx-calendar"></i> Date de naissance <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bx bx-calendar-event"></i></span>
                                    <input type="date" class="form-control" id="birthday" required>
                                </div>
                                <div class="invalid-feedback">Veuillez saisir votre date de naissance.</div>
                            </div>
            
                            <!-- Montant du prêt -->
                            <div class="col-md-6">
                                <label for="loanMontant" class="form-label fw-bold">
                                    <i class="bx bx-money"></i> Montant du prêt (FCFA) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">FCFA</span>
                                    <input type="number" class="form-control" id="loanMontant" placeholder="Entrez le montant" required>
                                </div>
                                <div class="invalid-feedback">Veuillez entrer un montant valide.</div>
                                <div class="mt-2">
                                    <input type="range" class="form-range" id="loanMontantRange" min="0" max="10000000" step="10000">
                                </div>
                            </div>
            
                            <!-- Durée -->
                            <div class="col-md-6">
                                <label for="loanDuration" class="form-label fw-bold">
                                    <i class="bx bx-time"></i> Durée (mois) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bx bx-calendar"></i></span>
                                    <input type="number" class="form-control" id="loanDuration" placeholder="Entrez la durée" required>
                                </div>
                                <div class="invalid-feedback">Veuillez entrer une durée valide.</div>
                                <div class="mt-2">
                                    <input type="range" class="form-range" id="loanDurationRange" min="1" max="60" step="1">
                                </div>
                            </div>
            
                            <!-- Garantie Yako -->
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="disableYako" role="switch">
                                    <label class="form-check-label fw-bold" for="disableYako">
                                        <i class="bx bx-shield-x"></i> Désactiver la garantie Yako
                                    </label>
                                </div>
                            </div>
            
                            <!-- Boutons -->
                            <div class="col-12 d-flex justify-content-between align-items-center mt-4">
                                <button type="submit" class="btn btn-primary px-4 py-2 fw-bold">
                                    <i class="bx bx-calculator me-2"></i> Évaluer la Prime
                                </button>

                                <a href="{{ route('epret.create')}}" class="btn btn-success px-4 py-2 fw-bold disabled" id="btnStartLoan">
                                    <i class="bx bx-check-circle me-2"></i> Démarrer une Souscription
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Résultats -->
            <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-light">
                        <h5 class="card-title mb-0 text-center">
                            <i class="bx bx-line-chart"></i> RÉSULTAT DU SIMULATEUR
                        </h5>
                    </div>

                    <div class="card-body">
                        <div class="resultat" id="resultat"></div>

                        <div class="results-container">
                            <div class="result-card mb-3" id="primeObsequeCard">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                    <div>
                                        <i class="bx bx-shield-alt-2 text-warning me-2"></i>
                                        <span class="fw-bold">Prime Yako Obsèques</span>
                                    </div>
                                    <span class="fw-bold" id="primeObseque">0 Fcfa</span>
                                </div>
                            </div>
                    
                            <div class="result-card mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                    <div>
                                        <i class="bx bx-user text-primary me-2"></i>
                                        <span class="fw-bold">Prime Emprunteur</span>
                                    </div>
                                    <span class="fw-bold" id="primeEmprunteur">0 Fcfa</span>
                                </div>
                            </div>
                    
                            <div class="result-card mb-3" id="primeDeRiskCard">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                    <div>
                                        <i class="bx bx-error-circle text-danger me-2"></i>
                                        <span class="fw-bold">Prime de risque PAMF CI</span>
                                    </div>
                                    <span class="fw-bold" id="primeDeRisk">0 Fcfa</span>
                                </div>
                            </div>
                    
                            <div class="result-card total mt-4">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-success text-white rounded">
                                    <div>
                                        <i class="bx bx-credit-card me-2"></i>
                                        <span class="fw-bold fs-5">Total des primes</span>
                                    </div>
                                    <span class="fw-bold fs-4" id="totalPremium">0 Fcfa</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .card {
        border-radius: 10px;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .card-header {
        padding: 1rem 1.5rem;
    }
    
    .bg-gradient {
        background: linear-gradient(135deg, #089b0f 0%, #f3f3f3 100%);
    }
    
    .result-card {
        transition: all 0.3s ease;
    }
    
    .result-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }
    
    .result-card.total {
        position: relative;
        overflow: hidden;
    }
    
    .result-card.total::after {
        content: "TOTAL";
        position: absolute;
        top: 10px;
        right: -30px;
        background-color: rgba(255, 255, 255, 0.2);
        padding: 5px 40px;
        transform: rotate(45deg);
        font-size: 12px;
        font-weight: bold;
    }
    
    .form-range::-webkit-slider-thumb {
        background: #e29911;
    }
    
    .form-range::-moz-range-thumb {
        background: #e29911;
    }
    
    .form-range::-ms-thumb {
        background: #e29911;
    }
    
    .input-group-text {
        min-width: 45px;
        justify-content: center;
    }
    
    .disabled {
        pointer-events: none;
        opacity: 0.5;
    }
    
    #resultat {
        transition: all 0.3s ease;
    }
</style>
@endsection