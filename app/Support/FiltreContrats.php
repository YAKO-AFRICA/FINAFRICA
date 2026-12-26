<?php

namespace App\Support;

use App\Models\Contrat;
use App\Models\Pret;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Filtres communs à « Mes propositions », au rapport d'activité et à ses extractions. */
class FiltreContrats
{
    public const STATUTS = [
        0 => 'Saisie non achevée',
        1 => 'Non transmis',
        2 => 'Transmis',
        3 => 'Accepté',
        4 => 'Rejeté',
    ];

    /** Colonnes que l'utilisateur peut ajouter au tableau et aux extractions. */
    public const COLONNES = [
        'modepaiement' => 'Mode de paiement',
        'organisme' => 'Organisme',
        'numBullettin' => 'N° bulletin',
        'primepricipale' => 'Prime principale',
        'surprime' => 'Surprime',
        'fraisadhesion' => 'Frais d\'adhésion',
        'numerocompte' => 'N° compte',
        'agence' => 'Agence',
        'codebanque' => 'Code banque',
        'codeguichet' => 'Code guichet',
        'rib' => 'RIB',
        'codeConseiller' => 'Code conseiller',
        'nomagent' => 'Nom agent',
        'duree' => 'Durée',
        'periodicite' => 'Périodicité',
        'codeadherent' => 'Code adhérent',
        'transmisle' => 'Transmis le',
        'transmispar' => 'Transmis par',
        'accepterle' => 'Accepté le',
        'accepterpar' => 'Accepté par',
        'nomaccepterpar' => 'Nom accepté par',
        'annulerle' => 'Annulé le',
        'rejeterpar' => 'Rejeté par',
        'modifierle' => 'Modifié le',
        'modifierpar' => 'Modifié par',
        'personneressource' => 'Personne ressource',
        'contactpersonneressource' => 'Contact ressource',
        'personneressource2' => 'Personne ressource 2',
        'contactpersonneressource2' => 'Contact ressource 2',
        'beneficiaireauterme' => 'Bénéficiaire au terme',
        'beneficiaireaudeces' => 'Bénéficiaire au décès',
        'idproposition' => 'Id proposition',
        'codeproposition' => 'Code proposition',
        'branche' => 'Branche',
        'partenaire' => 'Partenaire',
        'refcontratsource' => 'Réf. contrat source',
        'cleintegration' => 'Clé intégration',
        'codeoperation' => 'Code opération',
        'numeropolice' => 'N° police',
        'estMigre' => 'Est migré',
        'estpaye' => 'Est payé',
        'pretconnexe' => 'N° prêt',
        'details' => 'Détails',
    ];

    public readonly ?string $numero;
    public readonly ?string $produit;
    public readonly ?string $etape;
    public readonly ?string $souscripteur;
    public readonly ?string $agent;
    public readonly ?string $dateFrom;
    public readonly ?string $dateTo;

    public function __construct(Request $request)
    {
        $etape = $this->texte($request, 'etape');
        $dates = [$this->date($request, 'dateFrom'), $this->date($request, 'dateTo')];

        // Dates saisies à l'envers : on les remet dans l'ordre.
        if ($dates[0] && $dates[1] && $dates[0] > $dates[1]) {
            $dates = array_reverse($dates);
        }

        $this->numero = $this->texte($request, 'numero');
        $this->produit = $this->texte($request, 'produit');
        $this->etape = isset(self::STATUTS[$etape]) ? $etape : null;
        $this->souscripteur = $this->texte($request, 'souscripteur');
        $this->agent = $this->texte($request, 'agent');
        [$this->dateFrom, $this->dateTo] = $dates;
    }

    /** Tous les filtres sauf le statut, pour compter les contrats par statut. */
    public function sansStatut(Builder $contrats): Builder
    {
        return $this->communs($contrats)
            ->when($this->numero !== null, fn (Builder $q) => $this->numeroValide()
                ? $q->where(fn (Builder $c) => $c->where('id', $this->numero)
                    ->orWhere(fn (Builder $p) => $p->where('codeproduit', Dossier::PRODUIT_PRET)->where('pretconnexe', $this->numero)))
                : $q->whereIn('id', []))
            ->when($this->produit !== null, fn (Builder $q) => $q->where('codeproduit', $this->produit));
    }

    public function appliquer(Builder $contrats): Builder
    {
        return $this->sansStatut($contrats)
            ->when($this->etape !== null, fn (Builder $q) => $q->where('etape', $this->etape));
    }

    public function page(Builder $contrats): LengthAwarePaginator
    {
        return $this->appliquer($contrats)
            ->with('adherent', 'pret', 'user.membre')
            ->orderByDesc('saisiele')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
    }

    /** Anciens prêts jamais transmis, enregistrés avant que le contrat ne soit créé dès la saisie. */
    public function pretsSansContrat(Builder $prets): Collection
    {
        $estPret = $this->produit === null || strcasecmp($this->produit, Dossier::PRODUIT_PRET) === 0;

        if (! $estPret || in_array($this->etape, ['2', '3'], true) || ($this->numero !== null && ! $this->numeroValide())) {
            return collect();
        }

        $prets = $this->communs($prets)
            ->when($this->numero !== null, fn (Builder $q) => $q->where('id', $this->numero))
            ->where(fn (Builder $q) => $q->whereNull('etat')->orWhereNotIn('etat', [2, 3]))
            ->when($this->etape !== null, fn (Builder $q) => $q->where('etat', $this->etape))
            ->with('adherent')
            ->orderByDesc('saisiele')
            ->get();

        $rattaches = $prets->pluck('id')->chunk(1000)->flatMap(
            fn (Collection $ids) => Contrat::where('codeproduit', Dossier::PRODUIT_PRET)->whereIn('pretconnexe', $ids->values())->pluck('pretconnexe')
        )->flip();

        return $prets->reject(fn (Pret $pret) => $rattaches->has($pret->id))->values();
    }

    /** Produits présents dans ces contrats : [code => libellé]. */
    public static function produits(Builder $contrats): Collection
    {
        $codes = $contrats->whereNotNull('codeproduit')->where('codeproduit', '!=', '')->distinct()->pluck('codeproduit');
        $libelles = Product::whereIn('CodeProduit', $codes)->pluck('MonLibelle', 'CodeProduit')
            ->mapWithKeys(fn ($libelle, $code) => [strtoupper($code) => $libelle]);

        return $codes->mapWithKeys(fn ($code) => [$code => $libelles[strtoupper($code)] ?? $code])->sort();
    }

    /** Colonnes choisies dans « Personnaliser les colonnes » : [champ => titre]. */
    public static function colonnesChoisies(): array
    {
        return array_intersect_key(self::COLONNES, array_flip((array) session('activeColumns', [])));
    }

    /** Sans ce contrôle, MySQL lirait « 52abc » comme 52. */
    private function numeroValide(): bool
    {
        return ctype_digit((string) $this->numero);
    }

    private function communs(Builder $requete): Builder
    {
        return $requete
            ->when($this->agent !== null, fn (Builder $q) => $q->where('saisiepar', $this->agent))
            ->when($this->dateFrom, fn (Builder $q) => $q->where('saisiele', '>=', $this->dateFrom))
            // Jour de fin compris, quelle que soit l'heure de saisie.
            ->when($this->dateTo, fn (Builder $q) => $q->where('saisiele', '<', Carbon::parse($this->dateTo)->addDay()->toDateString()))
            ->when($this->souscripteur !== null, function (Builder $q) {
                // Chaque mot doit être dans le nom ou le prénom, dans n'importe quel ordre.
                $q->whereHas('adherent', function (Builder $adherent) {
                    foreach (preg_split('/\s+/u', $this->souscripteur) as $mot) {
                        $motif = '%' . addcslashes($mot, '%_\\') . '%';
                        $adherent->where(fn (Builder $a) => $a->where('nom', 'like', $motif)->orWhere('prenom', 'like', $motif));
                    }
                });
            });
    }

    private function texte(Request $request, string $champ): ?string
    {
        $valeur = $request->query($champ);
        $valeur = is_string($valeur) ? trim($valeur) : '';

        return $valeur === '' ? null : $valeur;
    }

    private function date(Request $request, string $champ): ?string
    {
        $valeur = $this->texte($request, $champ);

        return $valeur && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valeur, $d) && checkdate((int) $d[2], (int) $d[3], (int) $d[1])
            ? $valeur
            : null;
    }
}
