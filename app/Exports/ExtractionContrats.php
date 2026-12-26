<?php

namespace App\Exports;

use App\Models\Contrat;
use App\Support\FiltreContrats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Extraction des contrats filtrés du rapport d'activité, en Excel ou en CSV. */
class ExtractionContrats
{
    /** Au-delà, un fichier Excel demande trop de mémoire : seul le CSV est proposé. */
    public const MAX_EXCEL = 5000;

    /** [titre, type]. Les numéros restent du texte pour garder leurs zéros et tous leurs chiffres. */
    private const COLONNES = [
        'id' => ['N° contrat', 'texte'],
        'pretconnexe' => ['N° prêt', 'texte'],
        'numBullettin' => ['N° bulletin', 'texte'],
        'codeproduit' => ['Code produit', 'texte'],
        'libelleproduit' => ['Produit', 'texte'],
        'souscripteur' => ['Souscripteur', 'texte'],
        'telephone' => ['Téléphone', 'texte'],
        'saisiele' => ['Date de saisie', 'date'],
        'dateeffet' => ['Date d\'effet', 'date'],
        'modepaiement' => ['Mode de paiement', 'texte'],
        'numerocompte' => ['N° compte', 'texte'],
        'agence' => ['Agence', 'texte'],
        'duree' => ['Durée', 'nombre'],
        'prime' => ['Prime', 'nombre'],
        'capital' => ['Capital', 'nombre'],
        'statut' => ['Statut', 'texte'],
        'transmisle' => ['Transmis le', 'date'],
        'accepterle' => ['Accepté le', 'date'],
        'agent' => ['Saisi par', 'texte'],
        'codeConseiller' => ['Code conseiller', 'texte'],
    ];

    private array $colonnes;

    public function __construct(private Builder $contrats, array $colonnesChoisies = [])
    {
        $this->colonnes = self::COLONNES + array_map(fn (string $titre) => [$titre, 'texte'], $colonnesChoisies);
    }

    public function csv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            set_time_limit(300);
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF"); // accents corrects dans Excel
            fputcsv($sortie, array_column($this->colonnes, 0), ';');

            foreach ($this->lignes() as $ligne) {
                fputcsv($sortie, array_map(fn ($valeur) => $this->celluleCsv($valeur), $ligne), ';');
            }

            fclose($sortie);
        }, $this->nom('csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function excel(): StreamedResponse
    {
        set_time_limit(300);
        $classeur = new Spreadsheet();
        $feuille = $classeur->getActiveSheet()->setTitle('Souscriptions');
        $types = array_column($this->colonnes, 1);
        $derniere = Coordinate::stringFromColumnIndex(count($this->colonnes));

        $feuille->fromArray(array_column($this->colonnes, 0));
        $numero = 1;

        foreach ($this->lignes() as $ligne) {
            $numero++;

            foreach (array_values($ligne) as $i => $valeur) {
                if ($valeur === null || $valeur === '') {
                    continue;
                }

                $type = is_string($valeur) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC;
                $valeur = $valeur instanceof Carbon ? Date::PHPToExcel($valeur->copy()->startOfDay()) : $valeur;
                $feuille->setCellValueExplicit([$i + 1, $numero], $valeur, $type);
            }
        }

        foreach ($types as $i => $type) {
            $lettre = Coordinate::stringFromColumnIndex($i + 1);
            $feuille->getColumnDimension($lettre)->setWidth(match ($type) { 'date' => 14, 'nombre' => 12, default => 22 });

            if ($type !== 'texte' && $numero > 1) {
                $feuille->getStyle("{$lettre}2:{$lettre}{$numero}")->getNumberFormat()->setFormatCode($type === 'date' ? 'dd/mm/yyyy' : '#,##0');
            }
        }

        $feuille->getStyle("A1:{$derniere}1")->getFont()->setBold(true);
        $feuille->setAutoFilter("A1:{$derniere}{$numero}");
        $feuille->freezePane('A2');

        return response()->streamDownload(
            fn () => (new Xlsx($classeur))->save('php://output'),
            $this->nom('xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function lignes(): \Generator
    {
        foreach ($this->contrats->with('adherent', 'user.membre')->lazyByIdDesc(500, 'id') as $contrat) {
            yield array_map(
                fn (string $champ, array $colonne) => $this->valeur($contrat, $champ, $colonne[1]),
                array_keys($this->colonnes),
                $this->colonnes
            );
        }
    }

    private function valeur(Contrat $contrat, string $champ, string $type): string|int|float|Carbon|null
    {
        $valeur = match ($champ) {
            'souscripteur' => trim(($contrat->adherent->nom ?? '') . ' ' . ($contrat->adherent->prenom ?? '')),
            'telephone' => ($contrat->adherent->mobile ?? null) ?: ($contrat->adherent->telephone ?? null),
            'agent' => trim(($contrat->user->membre->nom ?? '') . ' ' . ($contrat->user->membre->prenom ?? '')),
            'statut' => FiltreContrats::STATUTS[(int) $contrat->etape] ?? $contrat->etape,
            'modepaiement' => Contrat::MODES_PAIEMENT[$contrat->modepaiement] ?? $contrat->modepaiement,
            default => $contrat->affichable($champ),
        };

        if ($valeur === null || $valeur === '') {
            return null;
        }

        if ($type === 'date') {
            try {
                $date = Carbon::parse($valeur);

                return $date->year > 1900 ? $date : null;
            } catch (\Throwable) {
                return (string) $valeur;
            }
        }

        return $type === 'nombre' && is_numeric($valeur) ? $valeur + 0 : (string) $valeur;
    }

    private function celluleCsv(string|int|float|Carbon|null $valeur): string
    {
        if ($valeur instanceof Carbon) {
            return $valeur->format('d/m/Y');
        }

        if (is_float($valeur)) {
            return str_replace('.', ',', (string) $valeur);
        }

        // Une saisie qui commence par ces signes serait exécutée comme une formule par Excel.
        return is_string($valeur) && preg_match('/^[=+\-@\t\r]/', $valeur) ? "'" . $valeur : (string) $valeur;
    }

    private function nom(string $extension): string
    {
        return 'souscriptions_' . now()->format('Y-m-d_His') . '.' . $extension;
    }
}
