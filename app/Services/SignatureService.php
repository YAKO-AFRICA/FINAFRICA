<?php

namespace App\Services;

use App\Models\Contrat;
use App\Models\Pret;
use App\Models\SignatureSession;
use App\Support\Dossier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SignatureService
{
    public function __construct(
        private BulletinService $bulletins,
        private DossierDocumentService $documents,
    ) {
    }

    /** Ouvre une session QR code et renvoie le jeton, qui n'est jamais stocké en clair. */
    public function creerQr(Dossier $dossier, int|string $agent): array
    {
        return DB::transaction(function () use ($dossier, $agent) {
            $dossier = Dossier::trouver($dossier->type, $dossier->id(), true);
            $this->exigerModifiable($dossier);

            if ($this->documents->document($dossier, DossierDocumentService::BULLETIN_SIGNE)) {
                $this->refuser('Ce dossier est déjà signé.');
            }

            $this->annulerEnCours($dossier);

            $jeton = Str::random(64);
            $session = SignatureSession::create([
                'dossier_type' => $dossier->type,
                'dossier_id' => $dossier->id(),
                'jeton_hash' => hash('sha256', $jeton),
                'mode' => 'qr',
                'statut' => SignatureSession::EN_ATTENTE,
                'expire_le' => now()->addMinutes(config('documents.qr_validite_minutes')),
                'agent_id' => $agent,
            ]);

            return [$session, $jeton];
        });
    }

    public function parJeton(string $jeton): ?SignatureSession
    {
        return SignatureSession::where('jeton_hash', hash('sha256', $jeton))->first();
    }

    public function marquerOuvert(SignatureSession $session): void
    {
        SignatureSession::where('id', $session->id)
            ->where('statut', SignatureSession::EN_ATTENTE)
            ->update(['statut' => SignatureSession::OUVERT, 'ouvert_le' => now()]);
    }

    /** Signature depuis le téléphone du client. Le jeton ne sert qu'une fois. */
    public function signerParQr(SignatureSession $session, Request $requete): void
    {
        $this->executer(function () use ($session, $requete) {
            $dossier = Dossier::trouver($session->dossier_type, $session->dossier_id, true);
            $session = SignatureSession::where('id', $session->id)->lockForUpdate()->firstOrFail();

            if (! $session->estUtilisable()) {
                $this->refuser('Ce lien de signature n\'est plus valable. Demandez un nouveau QR code.');
            }

            $this->finaliser($dossier, $session, $requete, $session->agent_id);
        });
    }

    /** Signature avec le commercial : mode ecran, image ou papier. */
    public function signerAvecAgent(Dossier $dossier, string $mode, Request $requete, int|string $agent): void
    {
        $this->executer(function () use ($dossier, $mode, $requete, $agent) {
            $dossier = Dossier::trouver($dossier->type, $dossier->id(), true);

            $session = new SignatureSession([
                'dossier_type' => $dossier->type,
                'dossier_id' => $dossier->id(),
                'mode' => $mode,
                'agent_id' => $agent,
            ]);

            $this->finaliser($dossier, $session, $requete, $agent);
        });
    }

    public function ajouterPiece(Dossier $dossier, Request $requete, int|string $agent): void
    {
        $this->executer(function () use ($dossier, $requete, $agent) {
            $dossier = Dossier::trouver($dossier->type, $dossier->id(), true);
            $this->exigerModifiable($dossier);
            $this->enregistrerPiece($dossier, $requete, $agent);
        });
    }

    /** Annule la signature et les QR codes en cours. L'ancien bulletin est conservé. */
    public function invalider(Dossier $dossier): void
    {
        SignatureSession::where('dossier_type', $dossier->type)
            ->where('dossier_id', $dossier->id())
            ->where('statut', '!=', SignatureSession::ANNULE)
            ->update(['statut' => SignatureSession::ANNULE]);

        $this->documents->archiver($dossier, DossierDocumentService::BULLETIN_SIGNE);
    }

    /** À appeler après toute modification des données imprimées sur le bulletin. */
    public function invaliderParAdherent(int|string|null $codeAdherent): void
    {
        if ($codeAdherent) {
            $this->invaliderTous(
                Contrat::where('codeadherent', $codeAdherent),
                Pret::where('codeadherent', $codeAdherent),
            );
        }
    }

    /** @param  object|null  $beneficiaire  ligne de tblbeneficiaire */
    public function invaliderParBeneficiaire(?object $beneficiaire): void
    {
        if ($beneficiaire?->codeadherent) {
            $this->invaliderParAdherent($beneficiaire->codeadherent);
        } elseif ($beneficiaire) {
            $this->invaliderTous(
                Contrat::where('id', $beneficiaire->codecontrat),
                Pret::where('id', $beneficiaire->codepret),
            );
        }
    }

    public function annulerEnCours(Dossier $dossier): void
    {
        SignatureSession::where('dossier_type', $dossier->type)
            ->where('dossier_id', $dossier->id())
            ->whereIn('statut', [SignatureSession::EN_ATTENTE, SignatureSession::OUVERT])
            ->update(['statut' => SignatureSession::ANNULE]);
    }

    private function invaliderTous(Builder $contrats, Builder $prets): void
    {
        $contrats->get()->map(fn ($c) => Dossier::contrat($c))
            ->concat($prets->get()->map(fn ($p) => Dossier::pret($p)))
            ->reject(fn (Dossier $d) => $d->estTransmis())
            ->each(fn (Dossier $d) => $this->invalider($d));
    }

    private function finaliser(Dossier $dossier, SignatureSession $session, Request $requete, int|string|null $agent): void
    {
        $this->exigerModifiable($dossier);

        if ($this->documents->document($dossier, DossierDocumentService::BULLETIN_SIGNE)) {
            $this->refuser('Ce dossier est déjà signé.');
        }

        $pieceFournie = $requete->hasFile('recto') || $requete->hasFile('verso') || $requete->hasFile('piece_pdf');

        if ($pieceFournie || ! $this->documents->document($dossier, DossierDocumentService::PIECE)) {
            $this->enregistrerPiece($dossier, $requete, $agent);
        }

        $date = now();

        if ($session->mode === 'papier') {
            $document = $this->documents->enregistrerFichier(
                $dossier, DossierDocumentService::BULLETIN_SIGNE, $requete->file('bulletin_signe'), $agent
            );
        } else {
            $image = $this->documents->normaliserImage($requete->file('signature')->getContent(), 900);

            if ($this->documents->estVierge($image)) {
                $this->refuser('La signature est vide.');
            }

            $document = $this->documents->enregistrer(
                $dossier,
                DossierDocumentService::BULLETIN_SIGNE,
                $this->bulletins->generer($dossier, ['image' => $image, 'date' => $date]),
                'pdf',
                $agent
            );
        }

        $session->fill([
            'statut' => SignatureSession::SIGNE,
            'signe_le' => $date,
            'ip' => $requete->ip(),
            'navigateur' => Str::limit((string) $requete->userAgent(), 1000),
            'empreinte' => hash_file('sha256', $this->documents->chemin($document->filename)),
        ])->save();

        $this->annulerEnCours($dossier);
    }

    private function enregistrerPiece(Dossier $dossier, Request $requete, int|string|null $agent): void
    {
        if ($requete->hasFile('piece_pdf')) {
            $pdf = $requete->file('piece_pdf')->getContent();
        } elseif ($requete->hasFile('recto') && $requete->hasFile('verso')) {
            $pdf = $this->documents->fusionnerPiece($requete->file('recto'), $requete->file('verso'));
        } else {
            $this->refuser("Ajoutez le recto et le verso de la pièce d'identité.");
        }

        $this->documents->enregistrerPiece($dossier, $pdf, $agent);
    }

    /** Transaction en base ; les fichiers écrits sont supprimés en cas d'échec. */
    private function executer(callable $action): void
    {
        try {
            DB::transaction($action);
            $this->documents->validerEcrits();
        } catch (\Throwable $e) {
            $this->documents->supprimerEcrits();
            throw $e;
        }
    }

    private function exigerModifiable(Dossier $dossier): void
    {
        if ($dossier->estTransmis()) {
            $this->refuser('Ce dossier est déjà transmis.');
        }
    }

    private function refuser(string $message): never
    {
        throw ValidationException::withMessages(['signature' => $message]);
    }
}
