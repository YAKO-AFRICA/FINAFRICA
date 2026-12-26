<?php

namespace App\Console\Commands;

use App\Models\Contrat;
use App\Models\Membre;
use App\Models\Pret;
use App\Services\ContratPretService;
use App\Support\Dossier;
use App\Support\FiltreContrats;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Crée le contrat (étape 1, non transmis) des anciens prêts qui n'en ont pas.
 * Un lot par lancement, du plus ancien prêt au plus récent : relancer la commande passe au lot suivant, sans doublon.
 */
class ConvertirPretsEnContrats extends Command
{
    private const PARTENAIRE = 'PAMFCI';

    /** Au-delà, la panne est générale (connexion, colonne manquante) : inutile d'essayer tous les prêts. */
    private const ERREURS_DE_SUITE = 20;

    protected $signature = 'prets:convertir
        {--lot=500 : Nombre de contrats à créer pendant ce lancement}
        {--executer : Crée les contrats. Sans cette option, rien n\'est modifié}';

    protected $description = 'Transforme les anciens prêts sans contrat en contrats non transmis (étape 1)';

    public function handle(ContratPretService $contrats): int
    {
        $lot = $this->option('lot');
        if (! ctype_digit((string) $lot) || (int) $lot < 1) {
            $this->error('--lot doit être un nombre entier, par exemple --lot=10.');

            return self::FAILURE;
        }
        $lot = (int) $lot;

        $connexion = DB::connection();
        $this->line('Base : ' . $connexion->getDatabaseName() . ' (serveur : ' . ($connexion->getConfig('host') ?: 'local') . ')');

        // La même liste que celle affichée dans « Mes propositions » et le rapport.
        $tous = (new FiltreContrats(new Request))->pretsSansContrat(Pret::query());
        $prets = $tous->where('partenaire', self::PARTENAIRE)->sortBy('id');
        if ($autres = $tous->count() - $prets->count()) {
            $this->warn("$autres prêt(s) sans contrat d'un autre partenaire, ou sans partenaire : non traités.");
        }

        $raisons = $this->raisons($prets);
        [$ecartes, $aConvertir] = $prets->partition(fn (Pret $pret) => isset($raisons[$pret->id]));

        if ($ecartes->isNotEmpty()) {
            $this->warn($ecartes->count() . ' prêt(s) laissé(s) de côté :');
            $this->table(['Raison', 'Prêts', 'Numéros'], $ecartes->groupBy(fn (Pret $pret) => $raisons[$pret->id])->map(fn (Collection $groupe, $raison) => [
                $raison, $groupe->count(), wordwrap($groupe->pluck('id')->join(', '), 70),
            ])->values()->all());
        }

        if ($aConvertir->isEmpty()) {
            $this->info('Aucun prêt à convertir.');

            return self::SUCCESS;
        }

        $prochains = $aConvertir->take($lot);
        $noms = Membre::whereIn('idmembre', $prochains->pluck('saisiepar')->unique()->values())->get()->keyBy('idmembre');
        $this->info($aConvertir->count() . ' prêt(s) à convertir en contrat, étape 1. Ce lancement en traite ' . $prochains->count() . ' :');
        $this->table(['Commercial', 'Prêts', 'Du n°', 'Au n°'], $prochains->groupBy('saisiepar')->map(fn (Collection $groupe, $id) => [
            trim(($noms[$id]->nom ?? '') . ' ' . ($noms[$id]->prenom ?? '')) ?: "Membre $id",
            $groupe->count(),
            $groupe->first()->id,
            $groupe->last()->id,
        ])->values()->all());

        if (! $this->option('executer')) {
            $this->line('Simulation : rien n\'a été modifié. Ajoutez --executer pour créer les contrats.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Avez-vous sauvegardé la base, et voulez-vous créer ces contrats ?')) {
            $this->line('Annulé : rien n\'a été modifié.');

            return self::SUCCESS;
        }

        return $this->convertir($aConvertir, $lot, $contrats);
    }

    /** @return array<int|string, string>  raison par numéro de prêt */
    private function raisons(Collection $prets): array
    {
        $codes = $prets->pluck('codeadherent')->filter()->unique()->values();
        $compter = fn (string $modele) => $codes->chunk(1000)->flatMap(
            fn (Collection $lot) => $modele::whereIn('codeadherent', $lot->values())->pluck('codeadherent')
        )->countBy();
        $parPret = $compter(Pret::class);
        $parContrat = $compter(Contrat::class);

        $raisons = [];
        foreach ($prets as $pret) {
            $raison = match (true) {
                (int) $pret->etat === 4 => 'Prêt rejeté',
                ! $pret->adherent => 'Adhérent introuvable',
                // Les assurés sont rattachés par adhérent : ils passeraient d'un contrat à l'autre.
                $parPret->get($pret->codeadherent, 0) > 1 || $parContrat->has($pret->codeadherent) => 'Adhérent partagé avec un autre prêt ou contrat',
                default => null,
            };

            if ($raison) {
                $raisons[$pret->id] = $raison;
            }
        }

        return $raisons;
    }

    private function convertir(Collection $prets, int $lot, ContratPretService $contrats): int
    {
        $chemin = storage_path('app/prets-convertis-' . now()->format('Y-m-d-His') . '.csv');
        $trace = @fopen($chemin, 'x');
        if (! $trace) {
            $this->error('Fichier de trace impossible à créer. Rien n\'a été modifié.');

            return self::FAILURE;
        }
        fputcsv($trace, ['pret', 'contrat', 'cree_le'], ';');

        $crees = $deSuite = 0;
        $erreurs = [];
        $debut = microtime(true);
        $barre = $this->output->createProgressBar(min($lot, $prets->count()));
        foreach ($prets as $ligne) {
            // Un prêt en erreur ne compte pas dans le lot : il ne bloque pas les suivants au prochain lancement.
            if ($crees >= $lot || $deSuite >= self::ERREURS_DE_SUITE) {
                break;
            }

            try {
                $contrat = DB::transaction(function () use ($ligne, $contrats) {
                    $pret = Pret::where('id', $ligne->id)->lockForUpdate()->firstOrFail();
                    $dossier = Dossier::pret($pret);

                    // Un agent a pu ouvrir ou transmettre ce prêt entre-temps.
                    return $dossier->aUnContrat() || $dossier->estTransmis() ? null : $contrats->synchroniser($pret);
                });

                if ($contrat) {
                    fputcsv($trace, [$ligne->id, $contrat->id, now()->format('Y-m-d H:i:s')], ';');
                    $crees++;
                    $barre->advance();
                }
                $deSuite = 0;
            } catch (\Throwable $e) {
                report($e);
                $deSuite++;
                // L'erreur d'origine, sans la requête ni les données du client.
                $erreurs[] = [$ligne->id, wordwrap(($e->getPrevious() ?? $e)->getMessage(), 90, "\n", true)];
            }
        }
        fclose($trace);
        $this->newLine(2);

        $this->info("$crees contrat(s) créé(s) en étape 1, en " . (int) ceil(microtime(true) - $debut) . " s. Détail : $chemin");
        if ($deSuite >= self::ERREURS_DE_SUITE) {
            $this->error('Arrêt : ' . self::ERREURS_DE_SUITE . ' erreurs de suite.');
        }
        if ($reste = $prets->count() - $crees - count($erreurs)) {
            $this->line("Reste $reste prêt(s). Vérifiez ce lot sur le site, puis relancez la commande pour le suivant.");
        }

        if ($erreurs) {
            $this->error(count($erreurs) . ' prêt(s) en erreur, non convertis :');
            $this->table(['N° prêt', 'Erreur'], $erreurs);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
