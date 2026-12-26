{{-- Anciens prêts non transmis : leur contrat est créé à la transmission, ou quand l'agent ouvre la page de signature. --}}
@if ($pretsSansContrat->isNotEmpty())
    <details class="card" id="prets-sans-contrat" {{ $filtre->numero !== null ? 'open' : '' }}>
        <summary class="card-body">{{ $pretsSansContrat->count() }} ancien{{ $pretsSansContrat->count() > 1 ? 's prêts' : ' prêt' }} non transmis, encore sans contrat</summary>
        <div class="card-body pt-0 table-responsive" style="max-height: 400px">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>N° prêt</th><th>Souscripteur</th><th>Saisi le</th><th class="text-end">Montant</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach ($pretsSansContrat as $pret)
                        <tr>
                            <td>{{ $pret->id }}</td>
                            <td>{{ $pret->adherent->nom ?? '' }} {{ $pret->adherent->prenom ?? '' }}</td>
                            <td>{{ $pret->saisiele ? \Illuminate\Support\Carbon::parse($pret->saisiele)->format('d/m/Y') : '' }}</td>
                            <td class="text-end">{{ is_numeric($pret->montantpret) ? number_format((float) $pret->montantpret, 0, ',', ' ') : '' }}</td>
                            <td>
                                <div class="d-flex order-actions">
                                    <a href="{{ route('epret.show', $pret->id) }}" title="Voir"><i class='bx bxs-show'></i></a>
                                    @if ((int) $pret->etat === 4 && ! ($rapport ?? false))
                                        <span class="ms-3 text-muted" title="Un prêt rejeté ne peut plus être modifié"><i class='bx bxs-lock-alt'></i></span>
                                    @elseif (! ($rapport ?? false))
                                        <a href="{{ route('epret.edit', $pret->id) }}" class="ms-3" title="Modifier"><i class='bx bxs-edit'></i></a>
                                        <a class="deleteConfirmation ms-3" title="Transmettre" style="cursor: pointer" data-id="{{ $pret->id }}" data-token="{{ csrf_token() }}"
                                            data-url="{{ route('epret.transmettrePret', $pret->id) }}" data-title="Transmettre le prêt {{ $pret->id }} ?"
                                            data-message="Son contrat sera créé et transmis. Il ne pourra plus être modifié."><i class='bx bxs-send'></i></a>
                                        @include('productions.liste.supprimer-pret')
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
@endif
