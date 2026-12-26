{{-- Souscription : l'assuré est gardé dans la page, puis envoyé avec le contrat (voir stepAssurer). --}}
<div class="modal fade" id="createPropositionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un assuré</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form id="formAssure">
                <div class="modal-body">
                    @include('productions.assurer.champs', ['assure' => null, 'prefixe' => 'assur'])
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Retour</button>
                    <button type="submit" class="btn btn-two px-4" id="btn-ajouter">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>
