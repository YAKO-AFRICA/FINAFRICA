<div class="modal fade" id="columnsModalPart" tabindex="-1" aria-labelledby="columnsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <form action="{{ route('setting.updateColumnsPart') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="columnsModalLabel">Personnaliser les colonnes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                @foreach (\App\Support\FiltreContrats::COLONNES as $champ => $titre)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="columns[]" value="{{ $champ }}" id="col-{{ $champ }}" @checked(isset($activeColumns[$champ]))>
                        <label class="form-check-label" for="col-{{ $champ }}">{{ $titre }}</label>
                    </div>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Sauvegarder</button>
            </div>
        </form>
    </div>
</div>
