{{-- Contrats de tous les produits. $contrats (page), $activeColumns ; $rapport : consultation seule, avec l'agent. --}}
@php($rapport = $rapport ?? false)
@php($date = fn ($valeur) => $valeur ? \Illuminate\Support\Carbon::parse($valeur)->format('d/m/Y') : '')
@php($montant = fn ($valeur) => is_numeric($valeur) ? number_format((float) $valeur, 0, ',', ' ') : $valeur)
<p class="text-secondary mb-2">{{ number_format($contrats->total(), 0, ',', ' ') }} contrat{{ $contrats->total() > 1 ? 's' : '' }}</p>
<div class="table-responsive">
    <table class="table align-middle mb-3" id="contrats">
        <thead class="table-light">
            <tr>
                <th>N° contrat</th>
                <th>Produit</th>
                <th>Souscripteur</th>
                <th>Saisi le</th>
                <th>Date effet</th>
                <th class="text-end">Prime</th>
                <th class="text-end">Capital</th>
                @if ($rapport)<th>Saisi par</th>@endif
                <th>Statut</th>
                @foreach ($activeColumns as $titre)<th>{{ $titre }}</th>@endforeach
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($contrats as $item)
                @php($pret = $item->codeproduit === \App\Support\Dossier::PRODUIT_PRET && $item->pretconnexe ? $item->pret : null)
                <tr>
                    <td>{{ $item->id }}@if ($pret)<br><small class="text-secondary">Prêt {{ $pret->id }}</small>@endif</td>
                    <td>{{ $item->libelleproduit }}<br><small class="text-secondary">{{ $item->codeproduit }}</small></td>
                    <td>{{ $item->adherent->nom ?? '' }} {{ $item->adherent->prenom ?? '' }}</td>
                    <td>{{ $date($item->saisiele) }}</td>
                    <td>{{ $date($item->dateeffet) }}</td>
                    <td class="text-end text-nowrap">{{ $montant($item->prime) }}</td>
                    <td class="text-end text-nowrap">{{ $montant($item->capital) }}</td>
                    @if ($rapport)<td>{{ $item->user->membre->nom ?? '' }} {{ $item->user->membre->prenom ?? '' }}</td>@endif
                    <td>@include('productions.liste.statut', ['etape' => $item->etape])</td>
                    @foreach ($activeColumns as $champ => $titre)<td>{{ $item->affichable($champ) }}</td>@endforeach
                    <td>
                        <div class="d-flex order-actions">
                            <a href="{{ $pret ? route('epret.show', $pret->id) : route('prod.show', $item->id) }}" title="Voir"><i class='bx bxs-show'></i></a>
                            @if (! $rapport && in_array($item->etape, [2, 3]))
                                <span class="ms-3 text-muted" title="Un contrat transmis ne peut plus être modifié"><i class='bx bxs-lock-alt'></i></span>
                            @elseif (! $rapport)
                                <a href="{{ route('prod.edit', $item->id) }}" class="ms-3" title="Modifier"><i class='bx bxs-edit'></i></a>
                                {{-- Seule la suppression d'un prêt et de son contrat existe pour l'instant. --}}
                                @if ($pret)
                                    @include('productions.liste.supprimer-pret', ['pret' => $pret])
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($activeColumns) + ($rapport ? 10 : 9) }}" class="text-center py-4">Aucun contrat ne correspond à cette recherche.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="table-responsive">{{ $contrats->links('pagination::bootstrap-4') }}</div>
