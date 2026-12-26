<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\AssureGarantie;
use App\Models\Assurer;
use App\Models\Beneficiaire;
use App\Models\Contrat;
use App\Models\DeclarationSante;
use App\Models\Membre;
use App\Models\Pret;
use App\Models\SignatureSession;
use App\Models\TblDocument;
use App\Models\User;
use App\Rules\Telephone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PretTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        $this->dossier = storage_path('framework/testing/uploads-pret');
        config(['documents.uploads_path' => $this->dossier . '/']);

        $tables = ['users' => ['idmembre', 'email', 'login', 'password', 'codepartenaire', 'branche', 'remember_token', 'created_at', 'updated_at']];
        foreach ([Contrat::class, Pret::class, Adherent::class, Beneficiaire::class, Assurer::class, AssureGarantie::class, TblDocument::class, DeclarationSante::class, Membre::class] as $classe) {
            $modele = new $classe;
            $tables[$modele->getTable()] = [...$modele->getFillable(), 'created_at', 'updated_at'];
        }

        $tables += ['tblpartenaires' => ['code', 'logo'], 'tblproduitgarantie' => ['CodeProduit', 'MonLibelle'], 'tblproduit' => ['CodeProduit', 'MonLibelle'], 'agence_by_parters' => ['codePartner']];

        foreach ($tables as $nom => $colonnes) {
            Schema::create($nom, function ($table) use ($colonnes) {
                $table->id();
                foreach (array_diff(array_unique($colonnes), ['id']) as $colonne) {
                    $table->text($colonne)->nullable();
                }
            });
        }

        (require database_path('migrations/2026_12_26_140000_create_signature_sessions_table.php'))->up();

        DB::table('membre')->insert(['idmembre' => 7, 'nom' => 'Agent', 'prenom' => 'Essai', 'codepartenaire' => 'PAMFCI', 'codeagent' => 'A7']);
        DB::table('users')->insert(['idmembre' => 7, 'email' => 'a7@example.test']);

        // Un contrat existe déjà : le prêt et son contrat n'auront pas le même numéro.
        Contrat::create(['id' => 50, 'codeproduit' => 'ASSCPTBNI', 'codeadherent' => 99, 'etape' => 1, 'saisiepar' => 7]);
        $this->actingAs(User::first());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossier);
        parent::tearDown();
    }

    private function saisie(array $plus = []): array
    {
        $sante = array_fill_keys(['smoking', 'alcohol', 'sport', 'accident', 'treatment', 'transSang', 'interChirugiale', 'prochaineInterChirugiale',
            'diabetes', 'hypertension', 'sickleCell', 'liverCirrhosis', 'lungDisease', 'cancer', 'anemia', 'kidneyFailure', 'stroke'], 'Non');

        return $plus + $sante + [
            'civilite' => 'Madame', 'nom' => 'KONÉ', 'prenom' => "Awa N'Guessan", 'datenaissance' => '1990-05-05', 'naturepiece' => 'CNI', 'numeropiece' => 'C1',
            'lieuresidence' => 'Abidjan', 'mobile' => '+225 07 01 02 03 04',
            'personneressource' => 'Paul Yao', 'contactpersonneressource' => '05 01 02 03 04',
            'personneressource2' => 'Marie Yao', 'contactpersonneressource2' => '27.20.30.40.50',
            'montant' => '1000000', 'duree' => '24', 'prime' => '5000', 'primeRisque' => '700', 'primeEmprunteur' => '4300', 'primeObseque' => '0',
            'naturePret' => 'Nouveau pret', 'typPret' => 'Prêt à la consommation', 'loanDateMiseEnPlace' => '2027-01-01', 'firstDateEcheance' => '2027-02-01', 'lasLoanDateRembour' => '2029-02-01',
            'periodiciterRembou' => 'M', 'periodiciterPrime' => 'U', 'numeroclient' => '1', 'numerocompte' => '123', 'cNumerocompte' => '123',
            'taille' => '170', 'poids' => '70', 'tensionMin' => '8', 'tensionMax' => '12',
            'loanBeneficiaries' => json_encode([['nom' => 'KONÉ', 'prenom' => 'Ali', 'date_naissance' => '2015-01-01', 'telephone' => '+2250102030405', 'email' => '']]),
        ];
    }

    private function signer(int $pret): void
    {
        $pdf = fn () => UploadedFile::fake()->createWithContent('scan.pdf', File::get(public_path('root/cgu/CguPamfci.pdf')));
        $this->post("/signature/pret/$pret/signer", ['mode' => 'papier', 'piece_pdf' => $pdf(), 'bulletin_signe' => $pdf()], ['Accept' => 'application/json'])->assertOk();
    }

    public function test_numeros_de_telephone(): void
    {
        $valide = function (string $numero, bool $mobile = false) {
            return validator(['t' => Telephone::normaliser($numero)], ['t' => ['required', new Telephone($mobile)]])->passes();
        };

        foreach (['0701020304', '05 01 02 03 04', '+2250101020304', '002252720304050', '22525 20 30 40 50'] as $numero) {
            $this->assertTrue($valide($numero), $numero);
        }
        foreach (['', '07010203', '07010203045', '0901020304', 'abcdefghij', '07010203a4', "0701020304\n1", '+33612345678'] as $numero) {
            $this->assertFalse($valide($numero), $numero);
        }
        $this->assertFalse($valide('2720304050', true));
    }

    public function test_contacts_obligatoires(): void
    {
        $refus = [
            'mobile' => '123', 'personneressource' => '', 'contactpersonneressource' => 'Paul', 'personneressource2' => '',
            'contactpersonneressource2' => '', 'telephone' => '12', 'email' => 'x', 'cNumerocompte' => '999', 'montant' => '-', 'stroke' => '',
            'loanBeneficiaries' => json_encode([['nom' => 'A', 'prenom' => 'B', 'date_naissance' => '2015-01-01', 'telephone' => '1']]),
        ];

        foreach ($refus as $champ => $valeur) {
            $reponse = $this->post('/epret/store', $this->saisie([$champ => $valeur]))->assertOk()->assertJson(['type' => 'error']);
            $attendu = $champ === 'loanBeneficiaries' ? 'beneficiaires.0.telephone' : $champ;
            $this->assertSame([$attendu], array_keys($reponse->json('erreurs')));
        }

        $this->assertSame([0, 1, 0], [Pret::count(), Contrat::count(), Adherent::count()]);
    }

    public function test_le_contrat_est_cree_avec_le_pret(): void
    {
        $url = $this->post('/epret/store', $this->saisie())->assertJson(['type' => 'success'])->json('urlback');

        $pret = Pret::first();
        $contrat = $pret->contrat;
        $this->assertSame([1, 51], [(int) $pret->id, (int) $contrat->id]);
        $this->assertStringEndsWith("/signature/contrat/$contrat->id", $url);
        $this->assertSame(['1', 'loyemp', '1000000', 'A7', "Awa N'Guessan KONÉ", '0501020304', '2720304050'], [
            (string) $contrat->etape, $contrat->codeproduit, $contrat->capital, $contrat->codeConseiller, $contrat->nomsouscipteur,
            $contrat->contactpersonneressource, $contrat->contactpersonneressource2,
        ]);
        $this->assertNull($contrat->transmisle);
        $this->assertSame('0701020304', Adherent::first()->mobile);
        $this->assertSame([51, 51], Beneficiaire::pluck('codecontrat')->map(fn ($c) => (int) $c)->all());
        $this->assertSame('0102030405', Beneficiaire::orderByDesc('id')->value('mobile'));
        $this->assertSame(51, (int) Assurer::value('codecontrat'));

        // Les documents sont rattachés au contrat dès leur envoi, le prêt n'est qu'une trace.
        $this->signer(1);
        $this->assertSame([['1', '51'], ['1', '51']], TblDocument::get()->map(fn ($d) => [(string) $d->codePret, (string) $d->codecontrat])->all());

        // Par le contrat, on retrouve le même dossier.
        TblDocument::query()->update(['codePret' => null]);
        foreach (['/signature/contrat/51', '/signature/pret/1'] as $page) {
            $this->get($page)->assertOk()->assertSee('Reçu')->assertDontSee('À fournir')->assertSee('contrat n° 51')->assertSee('/production/generate-bulletin/51');
        }
        $this->get('/production/generate-bulletin/51')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(['contrat', 51], [SignatureSession::first()->dossier_type, (int) SignatureSession::first()->dossier_id]);
        $this->get('/production/edit/51')->assertRedirect('/epret/edit/1');
        $this->post('/production/update/51', ['capital' => 1])->assertJson(['type' => 'error']);

        // Une modification suit dans le contrat et annule la signature.
        $this->post('/epret/update/1', ['naturePret' => 'Nouveau pret', 'loanDateMiseEnPlace' => '2027-03-01'])->assertJson(['type' => 'success']);
        $this->assertSame('2027-03-01', $contrat->fresh()->dateeffet);
        $this->post('/epret/trans-pret/1')->assertJson(['type' => 'error']);

        // La transmission, même demandée depuis le contrat, fait avancer les deux sans créer de doublon.
        $this->signer(1);
        $this->post('/production/transmettreContrat/51')->assertJson(['type' => 'success']);
        $this->assertSame(['2', '2', 2], [(string) $contrat->fresh()->etape, (string) $pret->fresh()->etat, Contrat::count()]);
        $this->assertNotNull($contrat->fresh()->transmisle);
        $this->assertSame('7', (string) $contrat->fresh()->transmispar);

        foreach (['/epret/trans-pret/1', '/epret/destroy/1', '/epret/update/1', '/production/delete/beneficiaire/1'] as $action) {
            $this->post($action)->assertJson(['type' => 'error']);
        }

        // Rejeté : le dossier redevient modifiable et se transmet à nouveau, avec le même contrat.
        Contrat::where('id', 51)->update(['etape' => 4]);
        $this->post('/epret/trans-pret/1')->assertJson(['type' => 'success']);
        $this->assertSame(2, Contrat::count());
    }

    public function test_beneficiaire_obligatoire_avec_la_garantie_yako(): void
    {
        foreach (['[]', '', 'abc'] as $vide) {
            $reponse = $this->post('/epret/store', $this->saisie(['primeObseque' => '5000', 'loanBeneficiaries' => $vide]))->assertJson(['type' => 'error']);
            $this->assertSame(['beneficiaires'], array_keys($reponse->json('erreurs')));
            $this->assertStringContainsString('Yako Obsèques', $reponse->json('message'));
        }
        $this->assertSame(0, Pret::count());

        // Garantie désactivée : facultatif.
        $this->post('/epret/store', $this->saisie(['loanBeneficiaries' => '[]']))->assertJson(['type' => 'success']);
        $this->post('/epret/store', $this->saisie(['primeObseque' => '5000']))->assertJson(['type' => 'success']);

        // Le bénéficiaire retiré ensuite : plus de transmission, même avec les documents.
        $this->post('/production/delete/beneficiaire/' . Beneficiaire::where('codepret', 2)->where('nom', '!=', 'FINAFRICA')->value('id'))->assertJson(['type' => 'success']);
        $this->signer(2);
        $this->assertStringContainsString('Yako Obsèques', $this->post('/epret/trans-pret/2')->assertJson(['type' => 'error'])->json('message'));
        $this->post('/epret/store/benef', ['pret_id' => 2, 'nomBenef' => 'YAO', 'prenomBenef' => 'Ali', 'mobileBenef' => '0701020304'])->assertJson(['type' => 'success']);
        $this->signer(2);
        $this->post('/epret/trans-pret/2')->assertJson(['type' => 'success']);
        $this->signer(1);
        $this->post('/epret/trans-pret/1')->assertJson(['type' => 'success']);
    }

    public function test_demande_sans_simulation(): void
    {
        $this->get('/epret/create')->assertRedirect('/epret/simulateur');
    }

    public function test_ancien_pret_sans_contrat(): void
    {
        Adherent::create(['id' => 3, 'nom' => 'YAO', 'prenom' => 'Jean']);
        Pret::create(['id' => 9, 'codeadherent' => 3, 'etat' => 1, 'saisiepar' => 7, 'montantpret' => 5]);

        $this->signer(9);
        $this->assertSame('1', (string) Pret::find(9)->contrat->etape);
        $this->post('/epret/trans-pret/9')->assertJson(['type' => 'success']);
        $this->assertSame(['51', '2'], [(string) Pret::find(9)->contrat->id, (string) Pret::find(9)->contrat->etape]);
        $this->assertSame(['51', '51'], TblDocument::pluck('codecontrat')->map('strval')->all());
    }

    public function test_suppression_du_pret_et_de_son_contrat(): void
    {
        $this->post('/epret/store', $this->saisie())->assertJson(['type' => 'success']);
        $this->signer(1);
        $this->post('/epret/destroy/1')->assertJson(['type' => 'success']);

        $this->assertSame([50], Contrat::pluck('id')->all());
        foreach ([Pret::class, Beneficiaire::class, Assurer::class, AssureGarantie::class, DeclarationSante::class, TblDocument::class] as $classe) {
            $this->assertSame(0, $classe::count(), $classe);
        }

        // Le numéro est réutilisé : le nouveau prêt repart sans signature ni pièce.
        $this->post('/epret/store', $this->saisie())->assertJson(['type' => 'success']);
        $this->post('/epret/trans-pret/1')->assertJson(['type' => 'error']);
    }

    private function ancienPret(int $id, array $plus = []): void
    {
        Adherent::create(['id' => $id, 'nom' => "CLIENT$id", 'prenom' => 'Jean']);
        Assurer::create(['id' => $id, 'codeadherent' => $id, 'nom' => "CLIENT$id"]);
        Pret::create($plus + ['id' => $id, 'codeadherent' => $id, 'etat' => 1, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'saisiele' => '2025-03-04 10:00:00', 'montantpret' => 1000000, 'prime' => 5000]);
    }

    private function convertir(): \Illuminate\Testing\PendingCommand
    {
        return $this->artisan('prets:convertir --executer')->expectsConfirmation('Avez-vous sauvegardé la base, et voulez-vous créer ces contrats ?', 'yes');
    }

    private function supprimerTraces(): void
    {
        File::delete(File::glob(storage_path('app/prets-convertis-' . now()->format('Y-m-d') . '-*.csv')));
    }

    public function test_conversion_des_anciens_prets(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2001-01-01 08:00:00'); // nom de trace propre au test
        $this->ancienPret(10);
        $this->ancienPret(11, ['etat' => null, 'saisiepar' => 8]);
        Beneficiaire::create(['nom' => 'YAO', 'codepret' => 10]);
        TblDocument::create(['libelle' => 'RIB', 'filename' => 'rib.pdf', 'codePret' => 10]);
        // Non convertis : transmis, mis en place, rejeté, déjà lié, autre partenaire, sans adhérent, adhérent partagé.
        $this->ancienPret(20, ['etat' => 2]);
        $this->ancienPret(21, ['etat' => 3]);
        $this->ancienPret(22, ['etat' => 4]);
        $this->ancienPret(23);
        Contrat::create(['id' => 51, 'codeproduit' => 'loyemp', 'pretconnexe' => 23, 'etape' => 1, 'codeadherent' => 23]);
        $this->ancienPret(24, ['partenaire' => 'AUTRE']);
        $this->ancienPret(25, ['codeadherent' => 999]);
        $this->ancienPret(26);
        $this->ancienPret(27, ['codeadherent' => 26]);
        Adherent::create(['id' => 99, 'nom' => 'DEJA CLIENT']);
        $this->ancienPret(28, ['codeadherent' => 99]);

        $avant = [Contrat::all()->toArray(), Assurer::all()->toArray(), Pret::all()->toArray()];
        $etat = fn () => [Contrat::all()->toArray(), Assurer::all()->toArray(), Pret::all()->toArray()];

        $this->artisan('prets:convertir')->expectsOutputToContain('Simulation')->assertExitCode(0)->run();
        $this->assertSame($avant, $etat());
        $this->artisan('prets:convertir --executer')->expectsConfirmation('Avez-vous sauvegardé la base, et voulez-vous créer ces contrats ?', 'no')->assertExitCode(0)->run();
        $this->assertSame($avant, $etat());

        $this->convertir()
            ->expectsTable(['Raison', 'Prêts', 'Numéros'], [['Prêt rejeté', 1, '22'], ['Adhérent introuvable', 1, '25'], ['Adhérent partagé avec un autre prêt ou contrat', 3, '26, 27, 28']])
            ->expectsOutputToContain('2 contrat(s) créé(s)')->assertExitCode(0)->run();

        $this->assertSame([50, 51, 52, 53], Contrat::orderBy('id')->pluck('id')->all());
        $lire = fn (int $id) => array_map('strval', array_values(Contrat::find($id)->only(['pretconnexe', 'etape', 'saisiepar', 'saisiele', 'codeproduit', 'codeadherent', 'transmisle'])));
        $this->assertSame(['10', '1', '7', '2025-03-04 10:00:00', 'loyemp', '10', ''], $lire(52));
        $this->assertSame(['11', '1', '8', '2025-03-04 10:00:00', 'loyemp', '11', ''], $lire(53));
        $this->assertSame(['52', '52', '52'], array_map('strval', [Beneficiaire::value('codecontrat'), TblDocument::value('codecontrat'), Assurer::find(10)->codecontrat]));
        $this->assertSame([10, 11], Assurer::whereNotNull('codecontrat')->pluck('id')->all());
        $this->assertSame($avant[2], Pret::all()->toArray());

        $trace = File::get(storage_path('app/prets-convertis-2001-01-01-080000.csv'));
        $this->assertStringContainsString('10;52;', $trace);
        $this->assertStringContainsString('11;53;', $trace);

        // Second lancement : aucun doublon. La liste à part ne montre plus que les prêts écartés.
        $this->artisan('prets:convertir --executer')->expectsOutputToContain('Aucun prêt à convertir')->assertExitCode(0)->run();
        $this->assertSame(4, Contrat::count());
        $reste = (new \App\Support\FiltreContrats(new \Illuminate\Http\Request))->pretsSansContrat(Pret::where('partenaire', 'PAMFCI'));
        $this->assertSame([22, 25, 26, 27, 28], $reste->pluck('id')->sort()->values()->all());
        $this->supprimerTraces();
    }

    public function test_conversion_une_erreur_n_arrete_pas_les_autres(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2001-01-02 08:00:00');
        foreach ([10, 11, 12] as $id) {
            $this->ancienPret($id);
        }
        // Erreur après la création du contrat : tout ce prêt doit être annulé.
        Contrat::created(fn (Contrat $contrat) => (int) $contrat->pretconnexe === 11 ? throw new \RuntimeException('Panne simulée') : null);

        $this->convertir()->expectsTable(['N° prêt', 'Erreur'], [[11, 'Panne simulée']])->assertExitCode(1)->run();

        $this->assertSame(['10', '12'], Contrat::where('codeproduit', 'loyemp')->orderBy('id')->pluck('pretconnexe')->map('strval')->all());
        $this->assertSame([10, 12], Assurer::whereNotNull('codecontrat')->pluck('id')->all());
        $this->supprimerTraces();
    }

    public function test_conversion_par_lots(): void
    {
        foreach (range(10, 16) as $id) {
            $this->ancienPret($id, ['saisiepar' => 7 + $id % 2]);
        }
        Contrat::created(fn (Contrat $contrat) => (int) $contrat->pretconnexe === 10 ? throw new \RuntimeException('Panne simulée') : null);
        $convertis = fn () => Contrat::where('codeproduit', 'loyemp')->orderBy('id')->pluck('pretconnexe')->map(fn ($id) => (int) $id)->all();
        $lancer = function (string $heure, string $lot = '--lot=2') {
            \Illuminate\Support\Carbon::setTestNow("2001-01-03 $heure");

            return $this->artisan("prets:convertir --executer $lot")->expectsConfirmation('Avez-vous sauvegardé la base, et voulez-vous créer ces contrats ?', 'yes');
        };

        // Un lot par lancement, plus ancien d'abord, commerciaux mélangés ; le prêt en erreur ne bloque pas la suite.
        $lancer('08:00:00')->expectsOutputToContain('7 prêt(s) à convertir en contrat, étape 1. Ce lancement en traite 2')->expectsOutputToContain('Reste 4')->assertExitCode(1)->run();
        $this->assertSame([11, 12], $convertis());
        $lancer('08:01:00')->expectsOutputToContain('Reste 2')->run();
        $this->assertSame([11, 12, 13, 14], $convertis());
        $lancer('08:02:00', '')->doesntExpectOutputToContain('Reste')->run(); // 500 par défaut
        $this->assertSame([11, 12, 13, 14, 15, 16], $convertis());

        foreach (['0', 'abc', '-5', ''] as $lot) {
            $this->artisan("prets:convertir --executer --lot=$lot")->expectsOutputToContain('nombre entier')->assertExitCode(1)->run();
        }
        $this->supprimerTraces();
    }

    public function test_conversion_arretee_si_tout_echoue(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2001-01-04 08:00:00');
        foreach (range(10, 40) as $id) {
            $this->ancienPret($id);
        }
        $essais = 0;
        Contrat::creating(function () use (&$essais) {
            $essais++;
            throw new \RuntimeException('Base indisponible');
        });

        $this->convertir()->expectsOutputToContain('20 erreurs de suite')->assertExitCode(1)->run();
        $this->assertSame([20, 1], [$essais, Contrat::count()]);
        $this->supprimerTraces();
    }

    public function test_transmission_directe_d_un_ancien_pret(): void
    {
        $this->ancienPret(10);
        $this->ancienPret(11, ['etat' => 4]);
        $this->get('/production/index')->assertOk()->assertSee('/epret/trans-pret/10')->assertDontSee('/epret/trans-pret/11');
        $this->get('/epret/show/10')->assertOk()->assertSee('/epret/trans-pret/10');

        // Refus : rien n'est créé, le prêt reste dans la liste. Un seul document ne suffit pas.
        foreach ([[], ["Pièce d'identité (recto verso)"]] as $documents) {
            foreach ($documents as $libelle) {
                TblDocument::create(['codePret' => 10, 'libelle' => $libelle, 'filename' => 'a.pdf']);
            }
            $message = $this->post('/epret/trans-pret/10')->assertJson(['type' => 'error'])->json('message');
            $this->assertStringContainsString('Bulletin signé', $message);
            $this->assertSame([50], Contrat::pluck('id')->all());
            $this->assertSame('1', (string) Pret::find(10)->etat);
        }

        // Garantie Yako sans bénéficiaire : refusé aussi, sans rien créer.
        TblDocument::create(['codePret' => 10, 'libelle' => 'Bulletin signé', 'filename' => 'b.pdf']);
        Pret::where('id', 10)->update(['primeobseque' => 5000]);
        $this->post('/epret/trans-pret/10')->assertJson(['type' => 'error', 'message' => Pret::BENEFICIAIRE_YAKO_ABSENT]);
        $this->assertSame(1, Contrat::count());

        // Dossier complet : contrat créé et transmis en une fois.
        Pret::where('id', 10)->update(['primeobseque' => 0]);
        $this->post('/epret/trans-pret/10')->assertJson(['type' => 'success']);
        $contrat = Pret::find(10)->contrat;
        $this->assertSame(['2', '7', '2'], [(string) $contrat->etape, (string) $contrat->transmispar, (string) Pret::find(10)->etat]);
        $this->assertNotNull($contrat->transmisle);
        $this->assertSame([(string) $contrat->id], TblDocument::pluck('codecontrat')->map(fn ($id) => (string) $id)->unique()->values()->all());

        $this->post('/epret/trans-pret/10')->assertJson(['type' => 'error', 'message' => 'Ce dossier est déjà transmis.']);
        $this->assertSame(2, Contrat::count());
        $this->get('/production/index')->assertDontSee('/epret/trans-pret/10');
    }
}
