<?php

namespace App\Http\Controllers;

use App\Models\SignatureSession;
use App\Services\BulletinService;
use App\Services\DossierDocumentService;
use App\Services\SignatureService;
use App\Support\Dossier;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Pages publiques ouvertes par le client avec le QR code. Le jeton tient lieu d'accès.
 */
class SignatureMobileController extends Controller
{
    public function __construct(private SignatureService $signatures)
    {
    }

    public function show(string $jeton, DossierDocumentService $documents)
    {
        $session = $this->signatures->parJeton($jeton);

        if (! $session?->estUtilisable()) {
            $signe = $session?->statut === SignatureSession::SIGNE;

            return $this->proteger(response()->view('signature.mobile-fin', ['signe' => $signe], $signe ? 200 : 410));
        }

        $this->signatures->marquerOuvert($session);
        $dossier = Dossier::trouver($session->dossier_type, $session->dossier_id);

        return $this->proteger(response()->view('signature.mobile', [
            'jeton' => $jeton,
            'dossier' => $dossier,
            'pieceRequise' => ! $documents->document($dossier, DossierDocumentService::PIECE),
        ]));
    }

    public function bulletin(string $jeton, BulletinService $bulletins)
    {
        $session = $this->signatures->parJeton($jeton);
        abort_unless($session?->estUtilisable(), 410, 'Ce lien n\'est plus valable.');

        return $this->proteger($bulletins->reponse(Dossier::trouver($session->dossier_type, $session->dossier_id)));
    }

    public function signer(Request $request, string $jeton)
    {
        $session = $this->signatures->parJeton($jeton);
        abort_unless($session, 410, 'Ce lien n\'est plus valable.');

        $request->validate([
            'accord' => 'accepted',
            'signature' => 'required|' . SignatureController::regle('jpg,jpeg,png'),
        ] + collect(SignatureController::reglesPiece())->except('piece_pdf')->all(), SignatureController::messages());

        $request->files->remove('piece_pdf');
        $this->signatures->signerParQr($session, $request);

        return response()->json(['message' => 'Merci, votre signature est enregistrée.']);
    }

    private function proteger(Response $reponse): Response
    {
        return $reponse->withHeaders([
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
