<a class="deleteConfirmation ms-3" title="Supprimer" style="cursor: pointer" data-type="confirmation_redirect" data-uuid="{{ $pret->id }}" data-id="{{ $pret->id }}" data-param="0"
    data-token="{{ csrf_token() }}" data-url="{{ route('epret.destroy', $pret->id) }}" data-title="Supprimer le prêt {{ $pret->id }} et son contrat ?"><i class='bx bxs-trash'></i></a>
