@extends('layouts.main')

@section('content')
<div class="page-content">
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3"><a href="/shared/home"><i class="bx bx-home-alt"></i></a></div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Paramètres</li>
                    <li class="breadcrumb-item active" aria-current="page">Utilisateurs</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->
     <div class="card">
        <div class="card-body">
            <div class="d-lg-flex align-items-center mb-4 gap-3">
                <div class="position-relative">
                </div>
                <div class="ms-auto">
                    <form action="{{ route('setting.storeMembreUser') }}" method="post" class="submitForm">
                        @csrf
                        <button type="submit" class="btn btn-primary radius-30 mt-2 mt-lg-0">
                            <i class="bx bxs-plus-square"></i>generé les utilisateur a partir des membres
                        </button>
                    </form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table mb-0" id="example2">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Nom complet</th>
                            <th>Email</th>
                            <th>Code</th>
                            <th>Type</th>
                            <th>Branche</th>
                            <th>Partenaire</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($membres as $item)
                        <tr>
                            <td>
                                {{ $item->idmembre ?? ""}}
                            </td>
                            <td>{{ $item->nom ?? ""}} {{$item->prenom ?? ""}}</td>
                            <td>{{ $item->email ?? ""}}</td>
                            <td>{{ $item->codeagent ?? ""}}</td>
                            <td>{{ $item->typ_membre ?? ""}}</td>
                            <td>{{ $item->branche ?? ""}}</td>
                            <td>{{ $item->partenaire ?? ""}}</td>
                            <td>
                            </td>
                        </tr>
                        @empty
                            <div class="collapse col-8">Aucun utilisateur</div>
                        @endforelse
                        
                    </tbody>
                </table>
            </div>

            
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
                <table class="table mb-0" id="example2">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>idmembre</th>
                            <th>Email</th>
                            <th>Partenaire</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $item)
                        <tr>
                            <td>
                                {{ $loop->iteration }}
                            </td>
                            <td>{{ $item->idmembre ?? ""}}</td>
                            <td>{{ $item->email ?? ""}}</td>
                            <td>{{ $item->codepartenaire ?? ""}}</td>
                        </tr>
                        @empty
                            <div class="collapse col-8">Aucun utilisateur</div>
                        @endforelse
                        
                    </tbody>
                </table>
            </div>
    </div>
</div>
@endsection