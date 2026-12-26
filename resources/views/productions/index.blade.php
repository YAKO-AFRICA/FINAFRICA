@extends('layouts.main')

@section('content')
<div class="page-content">
    <div class="page-breadcrumb d-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3"><a href="/shared/home"><i class="bx bx-home-alt"></i></a></div>
        <div class="ps-3">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item active">Productions</li>
                <li class="breadcrumb-item active" aria-current="page">Mes propositions</li>
            </ol>
        </div>
        <button type="button" class="btn btn-outline-primary ms-auto" data-bs-toggle="modal" data-bs-target="#columnsModalPart">Colonnes</button>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                <a href="{{ route('prod.stepProduct') }}" class="btn btn-primary"><i class="bx bxs-plus-square"></i> Nouvelle proposition</a>
                <a href="{{ route('epret.simulateur') }}" class="btn btn-primary"><i class="bx bxs-plus-square"></i> Nouveau prêt</a>
            </div>
            @include('productions.liste.filtres', ['action' => route('prod.index')])
            @include('productions.liste.tableau')
        </div>
    </div>
    @include('productions.liste.prets-sans-contrat')
</div>
@include('productions.liste.colonnes')
@endsection
