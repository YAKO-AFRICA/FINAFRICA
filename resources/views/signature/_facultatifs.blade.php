@foreach (\App\Services\DossierDocumentService::FACULTATIFS as $cle => $libelle)
    <div class="mb-3">
        <label class="form-label" for="fichiers-{{ $cle }}">{{ $libelle }}</label>
        <input type="file" id="fichiers-{{ $cle }}" name="fichiers[{{ $cle }}][]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple onchange="previewFiles(event, 'apercu-{{ $cle }}')">
        <div id="apercu-{{ $cle }}" class="mt-2 preview-area"></div>
    </div>
@endforeach
