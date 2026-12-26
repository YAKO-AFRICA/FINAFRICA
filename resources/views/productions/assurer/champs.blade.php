{{-- Champs d'un assuré, communs à la souscription, à l'ajout et à la modification.
     $prefixe : rend les identifiants uniques dans la page. $assure : null pour un ajout. --}}
@php
    $principal = $assure?->estPrincipal() ?? false;
    $regleNom = "\p{L}[\p{L}\s'’.\-]+";
    $lieux = $villes->pluck('libelleVillle')->filter();
@endphp

<div class="mb-3">
    <span class="form-label d-block">Civilité <span class="text-danger">*</span></span>
    @foreach (['Madame', 'Mademoiselle', 'Monsieur'] as $civilite)
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="civiliteAssur" id="{{ $prefixe }}{{ $civilite }}" value="{{ $civilite }}" @checked($assure?->civilite === $civilite) required>
            <label class="form-check-label" for="{{ $prefixe }}{{ $civilite }}">{{ $civilite }}</label>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <label for="{{ $prefixe }}Nom" class="form-label">Nom <span class="text-danger">*</span></label>
        <input type="text" name="nomAssur" id="{{ $prefixe }}Nom" class="form-control" value="{{ $assure?->nom }}" placeholder="Nom" autocomplete="off" maxlength="150" pattern="{{ $regleNom }}" title="Au moins 2 lettres, sans chiffre" required>
    </div>
    <div class="col-12 col-lg-6">
        <label for="{{ $prefixe }}Prenom" class="form-label">Prénoms <span class="text-danger">*</span></label>
        <input type="text" name="prenomAssur" id="{{ $prefixe }}Prenom" class="form-control" value="{{ $assure?->prenom }}" placeholder="Prénoms" autocomplete="off" maxlength="150" pattern="{{ $regleNom }}" title="Au moins 2 lettres, sans chiffre" required>
    </div>
    <div class="col-12 col-lg-6">
        <label for="{{ $prefixe }}Naissance" class="form-label">Date de naissance <span class="text-danger">*</span></label>
        <input type="date" name="datenaissanceAssur" id="{{ $prefixe }}Naissance" class="form-control" value="{{ $assure?->datenaissance ? \Carbon\Carbon::parse($assure->datenaissance)->format('Y-m-d') : '' }}" max="{{ now()->subDay()->format('Y-m-d') }}" required>
    </div>
    @unless ($principal)
        <div class="col-12 col-lg-6">
            <label for="{{ $prefixe }}Lien" class="form-label">Lien de parenté <span class="text-danger">*</span></label>
            <select name="lienParente" id="{{ $prefixe }}Lien" class="form-select" required>
                <option value="">Sélectionner le lien de parenté</option>
                @foreach (['Conjoint', 'Enfant', 'Autre'] as $lien)
                    <option value="{{ $lien }}" @selected($assure?->filiation === $lien)>{{ $lien }}</option>
                @endforeach
            </select>
        </div>
    @endunless
    @foreach (['lieunaissance' => 'Lieu de naissance', 'lieuresidence' => 'Lieu de résidence'] as $champ => $libelle)
        <div class="col-12 col-lg-6">
            <label for="{{ $prefixe }}{{ $champ }}" class="form-label">{{ $libelle }}</label>
            <select name="{{ $champ }}Assur" id="{{ $prefixe }}{{ $champ }}" class="form-select">
                <option value="">Sélectionner le lieu</option>
                @if ($assure?->$champ && ! $lieux->contains($assure->$champ))
                    <option value="{{ $assure->$champ }}" selected>{{ $assure->$champ }}</option>
                @endif
                @foreach ($lieux as $lieu)
                    <option value="{{ $lieu }}" @selected($assure?->$champ === $lieu)>{{ $lieu }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
    <div class="col-12 col-lg-6">
        <span class="form-label d-block">Nature de la pièce</span>
        @foreach (['CNI' => 'CNI', 'AT' => 'Attestation', 'Passport' => 'Passeport'] as $valeur => $libelle)
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="naturepieceAssur" id="{{ $prefixe }}{{ $valeur }}" value="{{ $valeur }}" @checked($assure?->naturepiece === $valeur)>
                <label class="form-check-label" for="{{ $prefixe }}{{ $valeur }}">{{ $libelle }}</label>
            </div>
        @endforeach
    </div>
    <div class="col-12 col-lg-6">
        <label for="{{ $prefixe }}Piece" class="form-label">Numéro de la pièce</label>
        <input type="text" name="numeropieceAssur" id="{{ $prefixe }}Piece" class="form-control" value="{{ $assure?->numeropiece }}" placeholder="Numéro de la pièce d'identité" autocomplete="off" maxlength="50">
    </div>
    <div class="col-12 col-lg-6">
        <label for="{{ $prefixe }}Mobile" class="form-label">Téléphone</label>
        <input type="text" name="mobileAssur" id="{{ $prefixe }}Mobile" class="form-control" value="{{ $assure?->mobile }}" autocomplete="off" data-telephone="tous">
    </div>
    <div class="col-12 col-lg-6">
        <label for="{{ $prefixe }}Email" class="form-label">Email</label>
        <input type="email" name="emailAssur" id="{{ $prefixe }}Email" class="form-control" value="{{ $assure?->email }}" placeholder="Email" autocomplete="off" maxlength="150">
    </div>
</div>
