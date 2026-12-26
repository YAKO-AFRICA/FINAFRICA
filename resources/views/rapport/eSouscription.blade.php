@extends('layouts.main')

@section('content')
<div class="page-content">
    <div class="page-breadcrumb d-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3"><a href="/shared/home"><i class="bx bx-home-alt"></i></a></div>
        <div class="ps-3">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item active">Rapport</li>
                <li class="breadcrumb-item active" aria-current="page">Souscriptions</li>
            </ol>
        </div>
        <button type="button" class="btn btn-outline-primary ms-auto" data-bs-toggle="modal" data-bs-target="#columnsModalPart">Colonnes</button>
    </div>

    @if (session('erreurExtraction'))
        <div class="alert alert-warning" role="alert">{{ session('erreurExtraction') }}</div>
    @endif

    <div class="card">
        <div class="card-body pb-0">
            @include('productions.liste.filtres', ['action' => route('report.eSouscription'), 'extraction' => route('report.extraction')])
        </div>
    </div>

    {{-- Totaux de la recherche, tous statuts confondus --}}
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5">
        @foreach (['Total' => $parStatut->sum(), 'Non transmis' => ($parStatut[0] ?? 0) + ($parStatut[1] ?? 0), 'Transmis' => $parStatut[2] ?? 0, 'Accepté' => $parStatut[3] ?? 0, 'Rejeté' => $parStatut[4] ?? 0] as $titre => $total)
            <div class="col">
                <div class="card radius-10">
                    <div class="card-body">
                        <p class="mb-0 text-secondary">{{ $titre }}</p>
                        <h4 class="my-1">{{ number_format($total, 0, ',', ' ') }}</h4>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            @include('productions.liste.tableau', ['rapport' => true])
        </div>
    </div>
    @include('productions.liste.prets-sans-contrat', ['rapport' => true])
</div>
@include('productions.liste.colonnes')
@endsection
