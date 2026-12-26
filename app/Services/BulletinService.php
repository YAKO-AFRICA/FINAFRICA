<?php

namespace App\Services;

use App\Support\Dossier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class BulletinService
{
    public function __construct(private DossierDocumentService $documents)
    {
    }

    /**
     * Bulletin suivi des conditions générales du produit.
     *
     * @param  array|null  $signature  ['image' => contenu JPEG, 'date' => Carbon]
     */
    public function generer(Dossier $dossier, ?array $signature = null): string
    {
        $vue = $dossier->estPret()
            ? 'epret.components.bulletin.adhesion'
            : 'productions.components.bullettin.assurCompte';

        $bulletin = Pdf::loadView($vue, [
            ...($dossier->estPret() ? ['pret' => $dossier->pret] : ['contrat' => $dossier->modele]),
            'signature' => $signature ? 'data:image/jpeg;base64,' . base64_encode($signature['image']) : null,
            'signeLe' => $signature ? $signature['date']->format('d/m/Y à H:i') : null,
        ])->output();

        $cgu = public_path('root/cgu/' . ($dossier->estPret() ? 'CguLoyemp.pdf' : 'CguPamfci.pdf'));

        $final = new Fpdi();

        foreach ([StreamReader::createByString($bulletin), $cgu] as $source) {
            $pages = $final->setSourceFile($source);

            for ($i = 1; $i <= $pages; $i++) {
                $modele = $final->importPage($i);
                $taille = $final->getTemplateSize($modele);
                $final->AddPage($taille['orientation'], [$taille['width'], $taille['height']]);
                $final->useTemplate($modele);
            }
        }

        return $final->Output('S');
    }

    /** Le bulletin signé tel quel s'il existe, sinon un bulletin à signer. */
    public function reponse(Dossier $dossier): Response
    {
        $type = 'application/pdf';
        $signe = $this->documents->document($dossier, DossierDocumentService::BULLETIN_SIGNE);

        if ($signe) {
            $chemin = $this->documents->chemin($signe->filename);
            abort_unless(File::exists($chemin), 404, 'Le fichier du bulletin signé est introuvable.');

            $contenu = File::get($chemin);
            $type = File::mimeType($chemin);
        } else {
            $contenu = $this->generer($dossier);
        }

        return response($contenu, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'inline; filename="bulletin_' . $dossier->type . '_' . $dossier->id() . '.' . pathinfo($signe->filename ?? 'x.pdf', PATHINFO_EXTENSION) . '"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
