<?php

namespace App\Http\Controllers;

use App\Models\SignatureSession;
use App\Services\ContratPretService;
use App\Services\DossierDocumentService;
use App\Services\SignatureService;
use App\Support\Dossier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SignatureController extends Controller
{
    public function __construct(
        private SignatureService $signatures,
        private DossierDocumentService $documents,
        private ContratPretService $contrats,
    ) {
    }

    public function show(string $type, string $id)
    {
        $dossier = $this->dossier($type, $id);

        return view('signature.show', [
            'dossier' => $dossier,
            'manquantes' => $this->documents->piecesManquantes($dossier),
            'piece' => $this->documents->document($dossier, DossierDocumentService::PIECE),
            'bulletin' => $this->documents->document($dossier, DossierDocumentService::BULLETIN_SIGNE),
            'session' => SignatureSession::where('dossier_type', $dossier->type)->where('dossier_id', $dossier->id())
                ->where('statut', SignatureSession::SIGNE)->latest('id')->first(),
            'facultatifs' => $dossier->documents()
                ->whereIn('libelle', DossierDocumentService::FACULTATIFS)->get(),
        ]);
    }

    public function qr(string $type, string $id)
    {
        [$session, $jeton] = $this->signatures->creerQr($this->dossier($type, $id), Auth::user()->idmembre);

        $base = config('documents.signature_url');
        $url = $base
            ? rtrim($base, '/') . route('signature.mobile', $jeton, false)
            : route('signature.mobile', $jeton);

        return response()->json([
            'session' => $session->id,
            'url' => $url,
            'svg' => (string) QrCode::format('svg')->size(240)->margin(1)->generate($url),
            'minutes' => config('documents.qr_validite_minutes'),
        ]);
    }

    public function statut(string $type, string $id, string $session)
    {
        $dossier = $this->dossier($type, $id);

        $session = SignatureSession::where('id', $session)
            ->where('dossier_type', $dossier->type)->where('dossier_id', $dossier->id())->firstOrFail();

        return response()->json(['statut' => $session->statutReel()]);
    }

    public function annuler(string $type, string $id)
    {
        $this->signatures->annulerEnCours($this->dossier($type, $id));

        return response()->json(['message' => 'QR code annulé.']);
    }

    public function signer(Request $request, string $type, string $id)
    {
        $dossier = $this->dossier($type, $id);

        $request->validate([
            'mode' => 'required|in:ecran,image,papier',
            'accord' => 'accepted_if:mode,ecran,image',
            'signature' => 'required_unless:mode,papier|nullable|' . self::regle('jpg,jpeg,png'),
            'bulletin_signe' => 'required_if:mode,papier|nullable|' . self::regle('pdf,jpg,jpeg,png'),
        ] + self::reglesPiece(), self::messages());

        $this->signatures->signerAvecAgent($dossier, $request->mode, $request, Auth::user()->idmembre);

        return response()->json(['message' => 'Bulletin signé enregistré.']);
    }

    public function piece(Request $request, string $type, string $id)
    {
        $dossier = $this->dossier($type, $id);
        $request->validate(self::reglesPiece(), self::messages());
        $this->signatures->ajouterPiece($dossier, $request, Auth::user()->idmembre);

        return response()->json(['message' => "Pièce d'identité enregistrée."]);
    }

    public function recommencer(string $type, string $id)
    {
        $dossier = $this->dossier($type, $id);
        abort_if($dossier->estTransmis(), 422, 'Ce dossier est déjà transmis.');
        $this->signatures->invalider($dossier);

        return response()->json(['message' => 'La signature a été annulée.']);
    }

    /** Seul l'agent qui a saisi le dossier peut le faire signer. */
    private function dossier(string $type, string $id): Dossier
    {
        $dossier = Dossier::trouver($type, $id);
        abort_unless($dossier->appartientA(Auth::user()->idmembre), 403, "Ce dossier a été saisi par un autre agent.");

        return $this->contrats->dossier($type, $id);
    }

    public static function reglesPiece(): array
    {
        return [
            'recto' => 'nullable|required_with:verso|' . self::regle('jpg,jpeg,png'),
            'verso' => 'nullable|required_with:recto|' . self::regle('jpg,jpeg,png'),
            'piece_pdf' => 'nullable|' . self::regle('pdf'),
        ];
    }

    public static function regle(string $types): string
    {
        return "file|mimes:$types|max:" . config('documents.taille_max_ko');
    }

    public static function messages(): array
    {
        return [
            'accord.*' => 'Le client doit cocher « Lu et approuvé ».',
            'signature.required_unless' => 'La signature est obligatoire.',
            'signature.required' => 'La signature est obligatoire.',
            'bulletin_signe.required_if' => 'Joignez le bulletin signé.',
            'recto.required_with' => 'Ajoutez aussi le recto de la pièce.',
            'verso.required_with' => 'Ajoutez aussi le verso de la pièce.',
            'mimes' => 'Type de fichier refusé. Types acceptés : :values.',
            'max' => 'Un fichier dépasse la taille maximale de 10 Mo.',
            'uploaded' => "Un fichier n'a pas pu être envoyé. Il est peut-être trop lourd.",
        ];
    }
}
