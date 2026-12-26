<?php

namespace App\Services;

use App\Models\Pret;
use App\Models\TblDocument;
use App\Support\Dossier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DossierDocumentService
{
    public const PIECE = "Pièce d'identité (recto verso)";
    public const BULLETIN_SIGNE = 'Bulletin signé';

    /** Documents facultatifs : clé du formulaire => libellé en base. */
    public const FACULTATIFS = [
        'rib' => 'RIB',
        'photo' => 'Photo',
        'autres' => 'Autres pièces',
    ];

    private const EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /** Fichiers écrits, à supprimer si l'enregistrement en base échoue. */
    private array $ecrits = [];

    /** Accepte « 2026/12/nom.pdf » et les anciens fichiers rangés à la racine, « nom.pdf ». */
    public function chemin(string $nomFichier): string
    {
        $sousDossier = preg_match('#^\d{4}/\d{2}/(?=[^/\\\\]+$)#', $nomFichier, $m) ? $m[0] : '';

        return rtrim(config('documents.uploads_path'), '/\\') . '/' . $sousDossier . basename($nomFichier);
    }

    /** Pièces obligatoires absentes du dossier. */
    public function piecesManquantes(Dossier $dossier): array
    {
        $presentes = $dossier->documents()->pluck('libelle')->all();

        return array_values(array_diff([self::PIECE, self::BULLETIN_SIGNE], $presentes));
    }

    /** Raison pour laquelle le dossier ne peut pas être transmis, ou null. */
    public function refusTransmission(Dossier $dossier): ?string
    {
        if ($dossier->estTransmis()) {
            return 'Ce dossier est déjà transmis.';
        }

        if ($dossier->pret?->beneficiaireYakoAbsent()) {
            return Pret::BENEFICIAIRE_YAKO_ABSENT;
        }

        $manquantes = $this->piecesManquantes($dossier);

        return $manquantes ? 'Transmission impossible. Il manque : ' . implode(', ', $manquantes) . '. Ajoutez ces documents dans « Signature et pièces ».' : null;
    }

    public function document(Dossier $dossier, string $libelle): ?TblDocument
    {
        return $dossier->documents()->where('libelle', $libelle)->orderByDesc('id')->first();
    }

    public function enregistrer(Dossier $dossier, string $libelle, string $contenu, string $extension, int|string|null $agent): TblDocument
    {
        // Rangement par année et par mois : 2026/12/…
        $nom = now()->format('Y/m/') . $dossier->id() . '-' . Str::random(32) . '.' . $extension;
        $chemin = $this->chemin($nom);

        File::ensureDirectoryExists(dirname($chemin));

        if (File::put($chemin, $contenu) === false) {
            throw new \RuntimeException("Écriture impossible : $chemin");
        }

        $this->ecrits[] = $chemin;

        return TblDocument::create($dossier->rattachement() + [
            'filename' => $nom,
            'libelle' => $libelle,
            'saisiele' => now(),
            'saisiepar' => $agent,
            'source' => 'ES',
        ]);
    }

    public function enregistrerFichier(Dossier $dossier, string $libelle, UploadedFile $fichier, int|string|null $agent): TblDocument
    {
        // Extension déduite du contenu réel, jamais du nom envoyé.
        $extension = self::EXTENSIONS[$fichier->getMimeType()] ?? null;

        if (! $extension) {
            throw ValidationException::withMessages(['fichier' => 'Seuls les fichiers PDF, JPG et PNG sont acceptés.']);
        }

        return $this->enregistrer($dossier, $libelle, $fichier->getContent(), $extension, $agent);
    }

    /** Remplace la pièce d'identité, sans effacer l'ancienne. */
    public function enregistrerPiece(Dossier $dossier, string $pdf, int|string|null $agent): TblDocument
    {
        $this->archiver($dossier, self::PIECE);

        return $this->enregistrer($dossier, self::PIECE, $pdf, 'pdf', $agent);
    }

    public function archiver(Dossier $dossier, string $libelle): void
    {
        $dossier->documents()->where('libelle', $libelle)->update(['libelle' => "$libelle - remplacé"]);
    }

    public function fusionnerPiece(UploadedFile $recto, UploadedFile $verso): string
    {
        return Pdf::loadView('signature.piece', [
            'recto' => base64_encode($this->normaliserImage($recto->getContent())),
            'verso' => base64_encode($this->normaliserImage($verso->getContent())),
        ])->output();
    }

    /** Recadre, oriente et ré-encode l'image en JPEG sur fond blanc. */
    public function normaliserImage(string $contenu, int $largeurMax = 1600): string
    {
        $infos = @getimagesizefromstring($contenu);

        if (! $infos || ! in_array($infos[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw ValidationException::withMessages(['image' => 'Image illisible. Utilisez une photo JPG ou PNG.']);
        }

        if ($infos[0] * $infos[1] > 25_000_000) {
            throw ValidationException::withMessages(['image' => 'Image trop grande. Réduisez sa résolution.']);
        }

        $source = @imagecreatefromstring($contenu);

        if (! $source) {
            throw ValidationException::withMessages(['image' => 'Image illisible. Reprenez la photo.']);
        }

        $ratio = min(1, $largeurMax / max($infos[0], $infos[1]));
        $largeur = max(1, (int) round($infos[0] * $ratio));
        $hauteur = max(1, (int) round($infos[1] * $ratio));

        $image = imagecreatetruecolor($largeur, $hauteur);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $largeur, $hauteur, $infos[0], $infos[1]);

        if ($infos[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($contenu));
            $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;

            if ($angle) {
                $image = imagerotate($image, $angle, 0);
            }
        }

        ob_start();
        imagejpeg($image, null, 88);

        return ob_get_clean();
    }

    /** Vrai si l'image ne contient aucun trait. */
    public function estVierge(string $jpeg): bool
    {
        $image = imagescale(imagecreatefromstring($jpeg), 300);
        $sombres = 0;

        for ($x = 0; $x < imagesx($image); $x++) {
            for ($y = 0; $y < imagesy($image); $y++) {
                $c = imagecolorat($image, $x, $y);

                if ((($c >> 16 & 255) + ($c >> 8 & 255) + ($c & 255)) / 3 < 170 && ++$sombres >= 20) {
                    return false;
                }
            }
        }

        return true;
    }

    public function supprimerEcrits(): void
    {
        File::delete($this->ecrits);
        $this->ecrits = [];
    }

    public function validerEcrits(): void
    {
        $this->ecrits = [];
    }
}
