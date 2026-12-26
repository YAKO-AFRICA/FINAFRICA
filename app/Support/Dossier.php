<?php

namespace App\Support;

use App\Models\Contrat;
use App\Models\Pret;
use App\Models\TblDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Dossier à signer et à transmettre : toujours un contrat, qui porte les documents.
 * Un contrat emprunteur garde un lien vers son prêt, conservé comme archive de la saisie.
 */
class Dossier
{
    public const CONTRAT = 'contrat';

    /** Seulement pour un ancien prêt dont le contrat n'existe pas encore (voir ContratPretService::dossier). */
    public const PRET = 'pret';

    /** Code produit du contrat créé à partir d'un prêt. */
    public const PRODUIT_PRET = 'loyemp';

    private function __construct(
        public readonly string $type,
        public readonly Model $modele,
        public readonly ?Pret $pret = null,
    ) {
    }

    public static function contrat(Contrat $contrat): self
    {
        return new self(self::CONTRAT, $contrat, self::pretDuContrat($contrat));
    }

    public static function pretDuContrat(Contrat $contrat): ?Pret
    {
        return $contrat->codeproduit === self::PRODUIT_PRET && $contrat->pretconnexe
            ? Pret::where('id', $contrat->pretconnexe)->first()
            : null;
    }

    /** Le dossier d'un prêt est celui de son contrat. */
    public static function pret(Pret $pret): self
    {
        return $pret->contrat
            ? new self(self::CONTRAT, $pret->contrat, $pret)
            : new self(self::PRET, $pret, $pret);
    }

    public static function trouver(string $type, int|string $id, bool $verrouiller = false): self
    {
        if ($type === self::PRET) {
            $dossier = self::pret(Pret::where('id', $id)->firstOrFail());
            [$type, $id] = [$dossier->type, $dossier->id()];
        }

        $requete = $type === self::PRET ? Pret::query() : Contrat::query();

        if ($verrouiller) {
            $requete->lockForUpdate();
        }

        $modele = $requete->where('id', $id)->firstOrFail();

        return $type === self::PRET ? self::pret($modele) : self::contrat($modele);
    }

    public static function duDocument(TblDocument $document): ?self
    {
        if ($contrat = $document->codecontrat ? Contrat::where('id', $document->codecontrat)->first() : null) {
            return self::contrat($contrat);
        }

        $pret = $document->codePret ? Pret::where('id', $document->codePret)->first() : null;

        return $pret ? self::pret($pret) : null;
    }

    public function id(): int|string
    {
        return $this->modele->id;
    }

    /** Produit Emprunteur (contrat issu d'un prêt). */
    public function estPret(): bool
    {
        return $this->pret !== null;
    }

    public function aUnContrat(): bool
    {
        return $this->type === self::CONTRAT;
    }

    /** L'étape du contrat fait foi. Un contrat rejeté (4) peut être corrigé puis transmis à nouveau. */
    public function estTransmis(): bool
    {
        return $this->aUnContrat()
            ? in_array((int) $this->modele->etape, [2, 3], true)
            : in_array((int) $this->modele->etat, [2, 3, 4], true);
    }

    /** Raison pour laquelle le dossier ne se modifie plus, ou null. */
    public function refusModification(): ?string
    {
        return match (true) {
            ! $this->estTransmis() => null,
            ! $this->aUnContrat() && (int) $this->modele->etat === 4 => 'Ce prêt a été rejeté. Il ne peut plus être modifié.',
            default => 'Ce contrat est déjà transmis. Il ne peut plus être modifié.',
        };
    }

    public function appartientA(int|string|null $idMembre): bool
    {
        return $idMembre !== null && (string) $this->modele->saisiepar === (string) $idMembre;
    }

    /** Colonnes de tbldocuments : le contrat fait foi, le numéro du prêt n'est qu'une trace. */
    public function rattachement(): array
    {
        return ($this->aUnContrat() ? ['codecontrat' => $this->id()] : [])
            + ($this->pret ? ['codePret' => $this->pret->id] : []);
    }

    public function documents(): Builder
    {
        return TblDocument::where($this->aUnContrat() ? 'codecontrat' : 'codePret', $this->id());
    }

    public function client(): string
    {
        $adherent = $this->modele->adherent;

        return trim(($adherent->nom ?? '') . ' ' . ($adherent->prenom ?? ''));
    }

    public function produit(): string
    {
        return $this->estPret() ? 'Emprunteur' : 'Assur Compte';
    }

    /** Lignes affichées au client avant la signature. */
    public function resume(): array
    {
        $fcfa = fn ($montant) => number_format((float) $montant, 0, ',', ' ') . ' FCFA';

        if ($this->estPret()) {
            $pret = $this->pret;

            return [
                'Client' => $this->client(),
                'Produit' => $this->produit(),
                'Montant du prêt' => $fcfa($pret->montantpret),
                'Durée' => $pret->duree . ' mois',
                'Prime totale' => $fcfa($pret->primeemprunteur + $pret->primerisque + $pret->primeobseque),
            ];
        }

        return [
            'Client' => $this->client(),
            'Produit' => $this->produit(),
            'Bulletin n°' => $this->modele->numBullettin,
            'Capital' => $fcfa($this->modele->capital),
            'Prime annuelle' => $fcfa($this->modele->prime),
        ];
    }

    public function urlBulletin(): string
    {
        return $this->aUnContrat()
            ? route('prod.generate.bulletin', $this->id())
            : route('epret.printLoanBia', $this->id());
    }

    public function urlFiche(): string
    {
        return $this->estPret() ? route('epret.show', $this->pret->id) : route('prod.show', $this->id());
    }

    public function urlTransmission(): string
    {
        return $this->aUnContrat()
            ? route('prod.transmettreContrat', $this->id())
            : route('epret.transmettrePret', $this->id());
    }

    public function urlSignature(string $route = 'show'): string
    {
        return route("signature.$route", ['type' => $this->type, 'id' => $this->id()]);
    }
}
