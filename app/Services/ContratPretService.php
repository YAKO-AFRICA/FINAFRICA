<?php

namespace App\Services;

use App\Models\AssureGarantie;
use App\Models\Assurer;
use App\Models\Beneficiaire;
use App\Models\Contrat;
use App\Models\DeclarationSante;
use App\Models\Pret;
use App\Models\TblDocument;
use App\Support\Dossier;
use Illuminate\Support\Facades\DB;

/**
 * Le contrat d'un prêt est créé dès l'enregistrement du prêt (étape 1), suit ses modifications,
 * puis passe à l'étape 2 à la transmission. Il est relié au prêt par « pretconnexe ».
 */
class ContratPretService
{
    public function __construct(
        private DossierDocumentService $documents,
        private SignatureService $signatures,
    ) {
    }

    /** Dossier d'un contrat ou d'un prêt. Un ancien prêt non transmis reçoit son contrat ici, avant tout document. */
    public function dossier(string $type, int|string $id): Dossier
    {
        $dossier = Dossier::trouver($type, $id);

        if ($dossier->aUnContrat() || $dossier->estTransmis()) {
            return $dossier;
        }

        DB::transaction(fn () => $this->synchroniser(Pret::where('id', $dossier->pret->id)->lockForUpdate()->firstOrFail()));

        return Dossier::trouver($type, $id);
    }

    /** Crée le contrat s'il manque (anciens prêts), sinon le met à jour. À appeler dans une transaction. */
    public function synchroniser(Pret $pret): Contrat
    {
        $contrat = $this->contrat($pret);

        if ($contrat && in_array((int) $contrat->etape, [2, 3], true)) {
            return $contrat;
        }

        if ($contrat) {
            Contrat::where('id', $contrat->id)->update($this->valeurs($pret));
        } else {
            // Verrou : deux enregistrements simultanés ne doivent pas recevoir le même numéro.
            $id = (int) Contrat::query()->lockForUpdate()->max('id') + 1;

            Contrat::create($this->valeurs($pret) + [
                'id' => $id,
                'etape' => 1,
                'estMigre' => 0,
                'estpaye' => 0,
                'saisiele' => $pret->saisiele,
                'saisiepar' => $pret->saisiepar,
                'refcontratsource' => $pret->id,
                'pretconnexe' => $pret->id,
            ]);
        }

        $contrat = $this->contrat($pret);
        $this->rattacher($pret, $contrat->id);

        return $contrat;
    }

    public function synchroniserParAdherent(int|string $codeAdherent): void
    {
        Pret::where('codeadherent', $codeAdherent)->get()
            ->reject(fn (Pret $p) => Dossier::pret($p)->estTransmis())
            ->each(fn (Pret $p) => $this->synchroniser($p));
    }

    /** Transmet le contrat ; le prêt archivé suit son état. Renvoie la raison du refus, ou null. */
    public function transmettre(int|string $idPret, int|string|null $agent): ?string
    {
        return DB::transaction(function () use ($idPret, $agent) {
            $pret = Pret::where('id', $idPret)->lockForUpdate()->first();

            if (! $pret) {
                return 'Prêt introuvable.';
            }

            if (Dossier::pret($pret)->estTransmis()) {
                return 'Ce dossier est déjà transmis.';
            }

            // Contrôle avant toute écriture : un refus ne crée pas le contrat d'un ancien prêt.
            if ($refus = $this->documents->refusTransmission(Dossier::pret($pret))) {
                return $refus;
            }

            $contrat = $this->synchroniser($pret);
            $dossier = Dossier::contrat($contrat);

            Contrat::where('id', $contrat->id)->update([
                'etape' => 2,
                'transmisle' => now(),
                'transmispar' => $agent,
            ]);
            Pret::where('id', $pret->id)->update(['etat' => 2]);

            $this->signatures->annulerEnCours($dossier);

            return null;
        });
    }

    /**
     * Supprime un prêt non transmis, son contrat et leurs lignes liées. Renvoie la raison du refus, ou null.
     * Les numéros étant réutilisés (max + 1), une ligne oubliée se rattacherait au dossier suivant.
     */
    public function supprimer(int|string $idPret): ?string
    {
        return DB::transaction(function () use ($idPret) {
            $pret = Pret::where('id', $idPret)->lockForUpdate()->first();

            if (! $pret) {
                return 'Prêt introuvable.';
            }

            if (Dossier::pret($pret)->estTransmis()) {
                return 'Ce prêt est déjà transmis. Il ne peut plus être supprimé.';
            }

            $dossier = Dossier::pret($pret);
            $this->signatures->invalider($dossier);
            $dossier->documents()->delete();

            if ($pret->codeadherent) {
                $assures = Assurer::where('codeadherent', $pret->codeadherent)->pluck('id');
                AssureGarantie::whereIn('codeassure', $assures)->delete();
                Assurer::whereIn('id', $assures)->delete();
            }

            Beneficiaire::where('codepret', $pret->id)->delete();
            DeclarationSante::where('codePret', $pret->id)->delete();
            TblDocument::where('codePret', $pret->id)->delete();
            Contrat::where('pretconnexe', $pret->id)->where('codeproduit', Dossier::PRODUIT_PRET)->delete();
            Pret::where('id', $pret->id)->delete();

            return null;
        });
    }

    private function contrat(Pret $pret): ?Contrat
    {
        return $pret->contrat()->first();
    }

    private function rattacher(Pret $pret, int|string $idContrat): void
    {
        Beneficiaire::where('codepret', $pret->id)->update(['codecontrat' => $idContrat, 'codeadherent' => $pret->codeadherent]);
        TblDocument::where('codePret', $pret->id)->update(['codecontrat' => $idContrat]);

        if ($pret->codeadherent) {
            Assurer::where('codeadherent', $pret->codeadherent)->update(['codecontrat' => $idContrat]);
        }
    }

    private function valeurs(Pret $pret): array
    {
        $adherent = $pret->adherent()->first();

        return [
            'dateeffet' => $pret->effetgarantie,
            'modepaiement' => 'SOURCE',
            'organisme' => 'FINAFRICA',
            'prime' => $pret->prime,
            'primepricipale' => $pret->prime,
            'capital' => $pret->montantpret,
            'fraisadhesion' => $pret->primerisque,
            'numerocompte' => $pret->numerocompte,
            'codeadherent' => $pret->codeadherent,
            'codeConseiller' => $pret->codeagent,
            'nomagent' => $pret->nomagent,
            'duree' => $pret->duree,
            'periodicite' => 'U',
            'codeproduit' => Dossier::PRODUIT_PRET,
            'libelleproduit' => 'loyale emprunteur finafrica',
            'branche' => 'BANKASS',
            'partenaire' => 'PAMFCI',
            'nomsouscipteur' => trim(($adherent->prenom ?? '') . ' ' . ($adherent->nom ?? '')),
            'personneressource' => $pret->personneressource,
            'contactpersonneressource' => $pret->contactpersonneressource,
            'personneressource2' => $pret->personneressource2,
            'contactpersonneressource2' => $pret->contactpersonneressource2,
        ];
    }
}
