<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SignatureController;
use App\Models\TblDocument;
use App\Services\ContratPretService;
use App\Services\DossierDocumentService;
use App\Services\SignatureService;
use App\Support\Dossier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DocumentController extends Controller
{
    public function __construct(private DossierDocumentService $documents, private ContratPretService $contrats)
    {
    }

    /** Affiche un document du dossier de stockage. */
    public function fichier(string $file)
    {
        $chemin = $this->documents->chemin($file);
        abort_unless(File::isFile($chemin), 404);

        $type = File::mimeType($chemin);
        $affichable = in_array($type, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);

        return response()->file($chemin, [
            'Content-Type' => $affichable ? $type : 'application/octet-stream',
            'Content-Disposition' => $affichable ? 'inline' : 'attachment',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Documents facultatifs d'un contrat. */
    public function store(Request $request)
    {
        return $this->ajouter($request, $this->contrats->dossier(Dossier::CONTRAT, (int) $request->contrat));
    }

    /** Documents facultatifs d'un prêt. */
    public function storeDocPret(Request $request)
    {
        return $this->ajouter($request, $this->contrats->dossier(Dossier::PRET, (int) $request->pret));
    }

    private function ajouter(Request $request, Dossier $dossier): JsonResponse
    {
        $regles = [];

        foreach (array_keys(DossierDocumentService::FACULTATIFS) as $cle) {
            $regles["fichiers.$cle"] = 'nullable|array|max:10';
            $regles["fichiers.$cle.*"] = SignatureController::regle('pdf,jpg,jpeg,png');
        }

        $validation = Validator::make($request->all(), $regles, SignatureController::messages());

        if ($validation->fails()) {
            return $this->erreur($validation->errors()->first());
        }

        $envoyes = array_filter((array) $request->file('fichiers'));

        if (! $envoyes) {
            return $this->erreur('Choisissez au moins un fichier.');
        }

        try {
            DB::transaction(function () use ($envoyes, $dossier) {
                foreach (DossierDocumentService::FACULTATIFS as $cle => $libelle) {
                    foreach ($envoyes[$cle] ?? [] as $fichier) {
                        $this->documents->enregistrerFichier($dossier, $libelle, $fichier, Auth::user()->idmembre);
                    }
                }
            });
        } catch (\Throwable $e) {
            $this->documents->supprimerEcrits();
            Log::error('Enregistrement des documents impossible', ['erreur' => $e]);

            return $this->erreur("Les documents n'ont pas pu être enregistrés. Réessayez.");
        }

        return $this->succes('Enregistré avec succès !');
    }

    public function destroy(string $id)
    {
        $document = TblDocument::find($id);

        if (! $document) {
            return $this->erreur('Document introuvable.');
        }

        $dossier = Dossier::duDocument($document);
        $obligatoire = in_array($document->libelle, [DossierDocumentService::PIECE, DossierDocumentService::BULLETIN_SIGNE], true);

        if ($obligatoire && $dossier?->estTransmis()) {
            return $this->erreur('Cette pièce est obligatoire et le dossier est déjà transmis.');
        }

        // Un bulletin signé n'est jamais effacé : la signature est annulée et le fichier conservé.
        if ($dossier && $document->libelle === DossierDocumentService::BULLETIN_SIGNE) {
            app(SignatureService::class)->invalider($dossier);

            return $this->succes('La signature a été annulée. Le bulletin est conservé dans les archives du dossier.');
        }

        $document->delete();

        return $this->succes('Supprimé avec succès !');
    }

    private function succes(string $message): JsonResponse
    {
        return response()->json(['type' => 'success', 'urlback' => 'back', 'message' => $message, 'code' => 200]);
    }

    private function erreur(string $message): JsonResponse
    {
        return response()->json(['type' => 'error', 'urlback' => '', 'message' => $message, 'code' => 422]);
    }
}
