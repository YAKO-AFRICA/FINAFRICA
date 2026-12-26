<fieldset class="mb-3" data-bloc-piece>
    <legend class="fs-6 fw-bold">Pièce d'identité</legend>
    <div class="row g-3">
        @foreach (['recto' => 'Recto (face avant)', 'verso' => 'Verso (face arrière)'] as $face => $titre)
            <div class="col-sm-6">
                <label class="depot">
                    <input type="file" data-piece="{{ $face }}" accept=".jpg,.jpeg,.png">
                    <i class="bx bx-id-card"></i>
                    <strong>{{ $titre }}</strong>
                    <span class="nom">Cliquez ou déposez une photo (JPG, PNG)</span>
                </label>
            </div>
        @endforeach
        <div class="col-12">
            <details>
                <summary>La pièce est déjà dans un PDF</summary>
                <label class="depot mt-2">
                    <input type="file" data-piece="pdf" accept=".pdf">
                    <i class="bx bxs-file-pdf"></i>
                    <strong>PDF avec les deux faces</strong>
                    <span class="nom">Cliquez ou déposez le PDF</span>
                </label>
            </details>
        </div>
    </div>
</fieldset>
