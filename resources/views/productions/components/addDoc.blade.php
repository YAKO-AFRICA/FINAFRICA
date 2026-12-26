<div class="modal fade" id="add-doc" tabindex="-1" aria-labelledby="add-doc-titre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <form action="{{ route('prod.store.document') }}" method="POST" enctype="multipart/form-data" class="submitForm modal-content">
            @csrf
            <input type="hidden" name="contrat" value="{{ $contrat->id }}">
            <div class="modal-header">
                <h5 class="modal-title" id="add-doc-titre">Ajouter des documents</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p>
                    Pour la pièce d'identité et le bulletin signé, ouvrez
                    <a href="{{ route('signature.show', ['type' => 'contrat', 'id' => $contrat->id]) }}">Signature et pièces</a>.
                </p>
                @include('signature._facultatifs')
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="submit" class="btn btn-success px-4">Sauvegarder</button>
            </div>
        </form>
    </div>
</div>
