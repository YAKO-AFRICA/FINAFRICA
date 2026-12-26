{{-- État de la signature et accès à la page « Signature et pièces ». Attend $dossier. --}}
@php($manquantes = app(\App\Services\DossierDocumentService::class)->piecesManquantes($dossier))
@if (!$dossier->estTransmis())
    <a href="{{ $dossier->urlSignature() }}" class="btn {{ $manquantes ? 'btn-warning' : 'btn-success' }} p-1 px-3 me-3"
        title="{{ $manquantes ? 'Il manque : ' . implode(', ', $manquantes) : 'Dossier complet' }}">
        <i class="bx bx-pen"></i> Signature et pièces
        @if ($manquantes)
            ({{ count($manquantes) }} à compléter)
        @endif
    </a>
@endif
