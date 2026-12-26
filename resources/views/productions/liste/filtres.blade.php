{{-- Filtres communs à « Mes propositions » et au rapport. $action, $filtre, $produits ; $agents et $extraction facultatifs. --}}
<form method="GET" action="{{ $action }}" class="row g-3 align-items-end mb-4" id="filtres">
    <div class="col-12 col-md-6 col-xl-2">
        <label for="numero" class="form-label">N° contrat ou prêt</label>
        <input type="search" id="numero" name="numero" class="form-control" value="{{ $filtre->numero }}" placeholder="Numéro exact" inputmode="numeric" pattern="\s*[0-9]+\s*" title="Chiffres uniquement" autocomplete="off">
    </div>
    <div class="col-12 col-md-6 col-xl-2">
        <label for="produit" class="form-label">Produit</label>
        <select id="produit" name="produit" class="form-select">
            <option value="">Tous les produits</option>
            @foreach ($produits as $code => $libelle)
                <option value="{{ $code }}" @selected($filtre->produit !== null && strcasecmp($filtre->produit, $code) === 0)>{{ $libelle }} ({{ $code }})</option>
            @endforeach
            {{-- Produit demandé par le menu, mais encore sans contrat --}}
            @if ($filtre->produit !== null && ! $produits->keys()->contains(fn ($code) => strcasecmp($code, $filtre->produit) === 0))
                <option value="{{ $filtre->produit }}" selected>{{ $filtre->produit }}</option>
            @endif
        </select>
    </div>
    <div class="col-12 col-xl-2">
        <label for="souscripteur" class="form-label">Souscripteur</label>
        <input type="search" id="souscripteur" name="souscripteur" class="form-control" value="{{ $filtre->souscripteur }}" placeholder="Nom ou prénom">
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <label for="dateFrom" class="form-label">Saisi du</label>
        <input type="date" id="dateFrom" name="dateFrom" class="form-control" value="{{ $filtre->dateFrom }}">
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <label for="dateTo" class="form-label">Au</label>
        <input type="date" id="dateTo" name="dateTo" class="form-control" value="{{ $filtre->dateTo }}">
    </div>
    <div class="col-12 col-md-4 col-xl-2">
        <label for="etape" class="form-label">Statut</label>
        <select id="etape" name="etape" class="form-select">
            <option value="">Tous</option>
            @foreach (\App\Support\FiltreContrats::STATUTS as $code => $libelle)
                <option value="{{ $code }}" @selected($filtre->etape === (string) $code)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    @isset($agents)
        <div class="col-12 col-md-6 col-xl-3">
            <label for="agent" class="form-label">Commercial</label>
            <select id="agent" name="agent" class="form-select">
                <option value="">Tous les commerciaux</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->idmembre }}" @selected($filtre->agent === (string) $agent->idmembre)>{{ $agent->nom }} {{ $agent->prenom }}</option>
                @endforeach
            </select>
        </div>
    @endisset
    <div class="col-12 col-xl d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary"><i class="bx bx-search"></i> Filtrer</button>
        <a href="{{ $action }}" class="btn btn-outline-secondary">Réinitialiser</a>
        @isset($extraction)
            <button type="submit" class="btn btn-outline-primary ms-xl-auto" formaction="{{ $extraction }}" name="format" value="xlsx"><i class="bx bx-download"></i> Extraire en Excel</button>
            <button type="submit" class="btn btn-outline-primary" formaction="{{ $extraction }}" name="format" value="csv"><i class="bx bx-download"></i> Extraire en CSV</button>
        @endisset
    </div>
</form>
