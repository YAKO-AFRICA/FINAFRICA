<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\Assurer;
use App\Models\Beneficiaire;
use App\Models\Contrat;
use App\Models\Membre;
use App\Models\Pret;
use App\Models\TblDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** Numéro de bulletin, mode de paiement, liste commune des contrats, rapport et extractions. */
class ContratsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        $tables = ['users' => ['idmembre', 'email', 'login', 'password', 'codepartenaire', 'branche', 'remember_token', 'created_at', 'updated_at']];
        foreach ([Contrat::class, Pret::class, Adherent::class, Beneficiaire::class, Assurer::class, TblDocument::class, Membre::class] as $classe) {
            $modele = new $classe;
            $tables[$modele->getTable()] = [...$modele->getFillable(), 'created_at', 'updated_at'];
        }
        $tables += ['tblpartenaires' => ['code', 'logo'], 'tblproduit' => ['CodeProduit', 'MonLibelle'], 'tblproduitgarantie' => ['CodeProduit', 'MonLibelle'], 'agence_by_parters' => ['codePartner', 'libelle', 'codeBanque']];
        foreach ([\App\Models\Reseau::class, \App\Models\Zone::class, \App\Models\Equipe::class, \App\Models\SanteAssur::class] as $classe) {
            $tables[(new $classe)->getTable()] = [...(new $classe)->getFillable(), 'created_at', 'updated_at'];
        }

        foreach ($tables as $nom => $colonnes) {
            Schema::create($nom, function ($table) use ($colonnes) {
                $table->id();
                foreach (array_diff(array_unique($colonnes), ['id']) as $colonne) {
                    $table->text($colonne)->nullable();
                }
            });
        }
        foreach ([\App\Models\TblVille::class, \App\Models\TblProfession::class, \App\Models\TblSecteurActivite::class, \App\Models\TblSociete::class] as $classe) {
            Schema::connection((new $classe)->getConnectionName())->create((new $classe)->getTable(), fn ($table) => $table->text('MonLibelle')->nullable());
        }
        Schema::table('tblcontrat', fn ($table) => $table->unique('numBullettin'));
        (require database_path('migrations/2026_12_26_140000_create_signature_sessions_table.php'))->up();

        DB::table('tblproduit')->insert([['CodeProduit' => 'ASSCPTBNI', 'MonLibelle' => 'Assur Compte'], ['CodeProduit' => 'LOYEMP', 'MonLibelle' => 'Emprunteur']]);
        foreach ([7 => 'PAMFCI', 8 => 'PAMFCI', 9 => 'AUTRE'] as $id => $partenaire) {
            DB::table('membre')->insert(['idmembre' => $id, 'nom' => "Agent$id", 'prenom' => 'Essai', 'codepartenaire' => $partenaire, 'codeagent' => "A$id"]);
            DB::table('users')->insert(['idmembre' => $id, 'email' => "a$id@example.test", 'codepartenaire' => $partenaire]);
        }
        $this->actingAs(User::where('idmembre', 7)->first());
    }

    private function contrat(int $id, array $plus = [], string $nom = 'KONE', string $prenom = 'Awa'): void
    {
        Adherent::create(['id' => $id, 'nom' => $nom, 'prenom' => $prenom, 'mobile' => '0701020304']);
        Contrat::create($plus + ['id' => $id, 'codeadherent' => $id, 'codeproduit' => 'ASSCPTBNI', 'libelleproduit' => 'ASSURCOMPTE', 'etape' => 1,
            'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'saisiele' => '2026-12-10 09:00:00', 'prime' => '5000', 'capital' => '1000000', 'modepaiement' => 'ADF']);
    }

    private function souscrire(array $plus = [])
    {
        return $this->post('/production/store', $plus + [
            'civilite' => 'Madame', 'nom' => 'KONE', 'prenom' => 'Awa', 'datenaissance' => '1990-05-05', 'codeproduit' => 'ASSCPTBNI',
            'modepaiement' => 'VIR', 'numerocompte' => '00123', 'agence' => 'Plateau', 'primepricipale' => '5000', 'capital' => '1000000', 'periodicite' => 'A',
        ]);
    }

    /** Numéros des contrats affichés dans le tableau. */
    private function affiches(string $url): array
    {
        return $this->get($url)->assertOk()->viewData('contrats')->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    public function test_numero_de_bulletin(): void
    {
        $this->souscrire()->assertJson(['type' => 'success']);
        $this->assertSame('65011000111161', Contrat::value('numBullettin'));

        // 9 puis 10 : l'ordre du texte ne doit pas faire revenir en arrière.
        Contrat::query()->update(['numBullettin' => '65011000111169']);
        $this->souscrire();
        $this->souscrire();
        $this->assertSame(['65011000111169', '65011000111170', '65011000111171'], Contrat::orderBy('id')->pluck('numBullettin')->all());

        // Numéros suivants déjà pris par un autre produit, sur plus d'un lot de recherche.
        Contrat::create(['id' => 100, 'codeproduit' => 'ASSCPTBNI', 'numBullettin' => '6878010001017735']);
        foreach (range(0, 249) as $i) {
            Contrat::create(['id' => 200 + $i, 'codeproduit' => 'AUTRE', 'numBullettin' => (string) (6878010001017736 + $i)]);
        }
        Contrat::create(['id' => 500, 'codeproduit' => 'ASSCPTBNI']);
        $this->souscrire()->assertJson(['type' => 'success']);
        $this->assertSame('6878010001017986', Contrat::orderByDesc('id')->value('numBullettin'));
    }

    public function test_numero_pris_au_meme_moment(): void
    {
        $essais = 0;
        Contrat::creating(function (Contrat $contrat) use (&$essais) {
            if (++$essais === 1) {
                DB::table('tblcontrat')->insert(['id' => 900, 'numBullettin' => $contrat->numBullettin]);
            }
        });

        $this->souscrire()->assertJson(['type' => 'success']);
        $this->assertSame([2, 1, 1], [$essais, Contrat::count(), Adherent::count()]);
    }

    public function test_numero_toujours_pris_message_clair(): void
    {
        Contrat::creating(fn (Contrat $contrat) => DB::table('tblcontrat')->insert(['numBullettin' => $contrat->numBullettin]) && null);

        $message = $this->souscrire()->assertJson(['type' => 'error'])->json('message');
        $this->assertStringNotContainsString('SQL', $message);
        $this->assertSame([0, 0], [Contrat::count(), Adherent::count()]);
    }

    public function test_mode_de_paiement_adf(): void
    {
        $this->souscrire(['modepaiement' => 'Mobile_money', 'numMobile' => '07']);
        $champs = ['modepaiement', 'agence', 'codebanque', 'codeguichet', 'numerocompte', 'rib'];
        $this->assertSame(['ADF', null, null, null, null, null], array_values(Contrat::first()->only($champs)));

        // Ancien contrat : il passe à ADF, ses coordonnées bancaires restent en base.
        Contrat::query()->update(['modepaiement' => 'VIR', 'agence' => 'Cocody', 'numerocompte' => '00456', 'rib' => '9']);
        $this->post('/production/update/1', ['modepaiement' => 'ESP', 'numerocompte' => 'x', 'capital' => 1000000])->assertJson(['type' => 'success']);
        $this->assertSame(['ADF', 'Cocody', null, null, '00456', '9'], array_values(Contrat::first()->only($champs)));
    }

    public function test_coordonnees_bancaires_cachees_pour_adf(): void
    {
        $banque = ['agence' => 'Cocody', 'codebanque' => 'CB77', 'codeguichet' => 'CG88', 'numerocompte' => 'CPT99', 'rib' => 'RIB66'];
        $this->contrat(1, $banque);
        $this->contrat(2, $banque + ['modepaiement' => 'VIR']);

        foreach ([1 => 'assertStringNotContainsString', 2 => 'assertStringContainsString'] as $id => $verifier) {
            $pages = [
                $this->get("/production/show/$id")->assertOk()->getContent(),
                view('productions.components.bullettin.assurCompte', ['contrat' => Contrat::find($id), 'productGaranti' => collect(), 'imageSrc' => '', 'qrcode' => ''])->render(),
            ];
            foreach ($pages as $i => $page) {
                foreach ($i ? array_diff_key($banque, ['codebanque' => 1]) : $banque as $valeur) {
                    $this->$verifier($valeur, $page);
                }
            }
        }

        $edition = $this->get('/production/edit/1')->assertOk();
        foreach (array_keys($banque) as $champ) {
            $edition->assertDontSee("name=\"$champ\"", false);
        }

        $this->connecter(8, 'MANAGER');
        $csv = $this->get('/report/extraction?format=csv')->streamedContent();
        $this->assertSame([1, 1], [substr_count($csv, 'CPT99'), substr_count($csv, 'Cocody')]);
    }

    private function connecter(int $id, ?string $role): void
    {
        DB::table('membre')->where('idmembre', $id)->update(['role' => $role]);
        $this->actingAs(User::where('idmembre', $id)->first());
    }

    public function test_rapport_reserve_aux_responsables(): void
    {
        $this->contrat(1);
        $adresses = ['/report/eSouscription', '/report/extraction?format=csv', '/report/ePret'];

        foreach (['CONSEILLER', null, '', 'AUTRE'] as $role) {
            $this->connecter(7, $role);
            foreach ($adresses as $adresse) {
                $this->get($adresse)->assertForbidden();
            }
            $this->get('/production/index')->assertOk()->assertDontSee('/report/eSouscription');
        }

        foreach (['ADMINISTRATEUR', 'SUPERVISEUR', 'RESPONSABLE', 'MANAGER', ' Manager '] as $role) {
            $this->connecter(8, $role);
            $this->assertSame([1], $this->affiches('/report/eSouscription'));
            $this->get('/production/index')->assertSee('/report/eSouscription');
        }
    }

    public function test_chacun_ne_voit_que_ses_donnees(): void
    {
        $this->contrat(1);
        $this->contrat(3, ['codeproduit' => 'loyemp', 'pretconnexe' => 40]);
        Pret::create(['id' => 40, 'codeadherent' => 3, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'etat' => 1, 'unableyako' => 1, 'saisiele' => '2026-12-01']);
        $lectures = ['/production/show/1', '/production/edit/1', '/production/generate-bulletin/1', '/epret/show/40', '/epret/edit/40', '/epret/printLoanBia/40'];
        $actions = ['/production/update/1', '/production/transmettreContrat/1', '/epret/update/40', '/epret/trans-pret/40', '/epret/destroy/40'];

        $refuses = function () use ($lectures, $actions) {
            foreach ($lectures as $url) {
                $this->get($url)->assertForbidden();
            }
            foreach ($actions as $url) {
                $this->post($url)->assertForbidden();
            }
        };

        // Un collègue conseiller, puis le responsable d'un autre partenaire.
        $this->connecter(8, 'CONSEILLER');
        $refuses();
        $this->assertSame([], $this->affiches('/production/index'));
        $this->assertCount(0, $this->get('/renouvellement/index')->viewData('prets'));
        $this->connecter(9, 'MANAGER');
        $refuses();
        $this->assertSame([2, '1'], [Contrat::count(), (string) Contrat::find(1)->etape]);

        // Le manager du même partenaire consulte depuis le rapport ; ses propres listes restent les siennes.
        $this->connecter(8, 'MANAGER');
        $this->get('/production/show/1')->assertOk();
        $this->assertSame([], $this->affiches('/production/index'));
        $this->assertCount(0, $this->get('/renouvellement/index')->viewData('prets'));

        $this->connecter(7, 'CONSEILLER');
        $this->get('/production/show/1')->assertOk();
        $this->assertCount(1, $this->get('/renouvellement/index')->viewData('prets'));
        $this->get('/production/show/999')->assertNotFound();
    }

    public function test_seul_le_createur_modifie(): void
    {
        $this->contrat(1);
        $this->contrat(2, ['etape' => 2]);
        $this->contrat(3, ['codeproduit' => 'loyemp', 'pretconnexe' => 40]);
        Pret::create(['id' => 40, 'codeadherent' => 3, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'etat' => 1, 'unableyako' => 1, 'saisiele' => '2026-12-01']);
        Assurer::create(['id' => 5, 'nom' => 'KONE', 'codeadherent' => 1, 'codecontrat' => 1]);
        Beneficiaire::create(['id' => 6, 'nom' => 'YAO', 'codeadherent' => 1, 'codecontrat' => 1]);
        Beneficiaire::create(['id' => 7, 'nom' => 'YAO', 'codepret' => 40]);
        $document = TblDocument::create(['codecontrat' => 1, 'libelle' => 'RIB']);

        $actions = [
            '/production/update/1' => [], '/production/transmettreContrat/1' => [], '/epret/update/40' => [], '/epret/trans-pret/40' => [], '/epret/destroy/40' => [],
            '/production/update/adherent/1' => [], '/epret/update/adherent/3' => [], '/epret/store/benef' => ['pret_id' => 40],
            '/production/store/assure' => ['contrat' => 1], '/production/assures/update/5' => [], '/production/deleteassure/5' => [], '/shared/update/assuree/5' => [],
            '/production/store/benef' => ['contrat' => 1], '/production/update/benef/1' => [], '/production/update/benef/2' => [], '/production/delete/beneficiaire/1' => [],
            '/production/beneficiaires/addBenefType1' => [], '/production/update/benefire/9' => ['contrat_id' => 1], '/production/update/benefDeces/9' => ['contrat_id' => 1],
            '/production/store/document' => ['contrat' => 1], '/production/store/document/pret' => ['pret' => 40], "/production/destroy/document/$document->id" => [],
        ];

        foreach (['CONSEILLER', 'MANAGER', 'ADMINISTRATEUR'] as $role) {
            $this->connecter(8, $role);
            foreach ($actions as $url => $donnees) {
                $this->assertSame(403, $this->post($url, $donnees)->status(), $url);
            }
            $this->get('/production/edit/1')->assertForbidden();
            $this->get('/epret/edit/40')->assertForbidden();
            $this->get('/signature/contrat/1')->assertForbidden();
        }
        $this->assertSame(['KONE', 'YAO', 1], [Assurer::find(5)->nom, Beneficiaire::find(1)->nom, TblDocument::count()]);

        // Le responsable consulte, sans bouton d'action.
        foreach (['/production/show/1', '/epret/show/40'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Transmettre')->assertDontSee('Signature et pièces');
        }

        $this->connecter(7, 'CONSEILLER');
        $this->get('/production/show/1')->assertSee('Transmettre')->assertSee('Signature et pièces');
        $this->post('/production/update/benefire/9', ['contrat_id' => 1, 'beneficiaireauterme' => 'x'])->assertJson(['success' => true]);
        foreach (['/production/delete/beneficiaire/1', '/production/deleteassure/5', "/production/destroy/document/$document->id"] as $url) {
            $this->post($url)->assertJson(['type' => 'success']);
        }
        $this->assertSame([0, 1, 0], [Assurer::count(), Beneficiaire::count(), TblDocument::count()]);

        // Le numéro contrôlé est celui de l'adresse, pas celui du formulaire.
        $this->contrat(9, ['saisiepar' => 8]);
        $this->post('/production/update/adherent/1', ['id' => 9, 'nom' => 'PIRATE', 'prenom' => 'X', 'mobile' => '0701020304']);
        $this->assertSame('KONE', Adherent::find(9)->nom);
    }

    public function test_parametrage_et_roles(): void
    {
        foreach (['CONSEILLER', null] as $role) {
            $this->connecter(7, $role);
            foreach (['/settings/index-users', '/settings/index-zones', '/settings/index-equipe', '/settings/get-agenceByReseau'] as $url) {
                $this->get($url)->assertForbidden();
            }
            $this->post('/settings/update-users/7', ['role' => 'ADMINISTRATEUR'])->assertForbidden();
            $this->post('/settings/store-users', ['role' => 'ADMINISTRATEUR'])->assertForbidden();
            $this->get('/production/index')->assertDontSee('/settings/index-users');
            $this->get('/settings/user/profile')->assertOk();
        }
        $this->post('/settings/user/profile/update/8', ['nom' => 'X'])->assertForbidden();
        $this->post('/settings/user/profile/update/7', ['nom' => 'Agent7', 'prenom' => 'Essai'])->assertJson(['type' => 'success']);

        // Un manager gère les utilisateurs, sans toucher aux rôles ni aux administrateurs.
        DB::table('membre')->where('idmembre', 9)->update(['role' => 'ADMINISTRATEUR', 'codepartenaire' => 'PAMFCI', 'typ_membre' => '2', 'pass' => 'secret-admin']);
        DB::table('users')->update(['password' => 'ancien', 'branche' => 'B1']);
        $this->connecter(8, 'MANAGER');
        session(['activeColumns' => ['pass', 'profession']]);
        $this->get('/production/index')->assertSee('/settings/index-users');
        $this->get('/settings/index-users')->assertOk()->assertDontSee('name="role"', false)->assertDontSee('secret-admin')->assertDontSee('#EditUsers9');
        $this->post('/settings/update-users/7', ['nom' => 'Neuf', 'codePart' => 'PAMFCI', 'role' => 'MANAGER'])->assertJson(['type' => 'success']);
        $this->assertSame(['Neuf', null, 'ancien'], [...array_values(Membre::where('idmembre', 7)->first()->only(['nom', 'role'])), DB::table('users')->where('idmembre', 7)->value('password')]);
        $this->assertSame('B1', DB::table('users')->where('idmembre', 7)->value('branche'));
        foreach (['/settings/update-users/9', '/settings/destroy-users/9'] as $url) {
            $this->post($url, ['nom' => 'X'])->assertJson(['type' => 'error']);
        }
        $this->post('/settings/store-users', ['nom' => 'Nouveau', 'codePart' => 'PAMFCI', 'pass' => 'x', 'role' => 'ADMINISTRATEUR'])->assertJson(['type' => 'success']);
        $this->assertSame('CONSEILLER', Membre::where('nom', 'Nouveau')->value('role'));

        $this->actingAs(User::where('idmembre', 9)->first());
        $this->get('/settings/index-users')->assertOk()->assertSee('name="role"', false)->assertSee('#EditUsers9');
        $this->post('/settings/update-users/7', ['nom' => 'Neuf', 'codePart' => 'PAMFCI', 'role' => 'MANAGER'])->assertJson(['type' => 'success']);
        $this->assertSame('MANAGER', Membre::where('idmembre', 7)->value('role'));
        $this->post('/settings/update-users/7', ['nom' => 'Neuf', 'role' => 'CHEF'])->assertJson(['type' => 'error']);
        $this->post('/settings/update-users/9', ['nom' => 'Chef', 'role' => 'CONSEILLER'])->assertJson(['type' => 'error']);
        $this->assertSame('ADMINISTRATEUR', Membre::where('idmembre', 9)->value('role'));
    }

    public function test_liste_commune_et_filtres(): void
    {
        $this->contrat(1);
        $this->contrat(2, ['etape' => 2, 'saisiele' => '2026-12-20 23:30:00'], "N'GUESSAN", 'Marie Paule');
        $this->contrat(3, ['codeproduit' => 'loyemp', 'pretconnexe' => 40, 'saisiele' => '2026-12-15 10:00:00'], 'YAO', 'Marie');
        $this->contrat(4, ['saisiepar' => 8]);
        Pret::create(['id' => 40, 'codeadherent' => 3, 'saisiepar' => 7, 'etat' => 1]);
        Pret::create(['id' => 41, 'codeadherent' => 1, 'saisiepar' => 7, 'etat' => 1]);
        Pret::create(['id' => 42, 'codeadherent' => 1, 'saisiepar' => 8, 'etat' => 1]);

        foreach ([
            '' => [1, 2, 3], '?produit=loyemp' => [3], '?produit=ASSCPTBNI' => [1, 2], '?produit=X' => [], '?etape=2' => [2], '?etape=0' => [], '?etape=zz' => [1, 2, 3],
            '?dateFrom=2026-12-15' => [2, 3], '?dateTo=2026-12-20' => [1, 2, 3], '?dateTo=2026-12-19' => [1, 3], '?dateFrom=2026-12-20&dateTo=2026-12-15' => [2, 3], '?dateFrom=abc' => [1, 2, 3],
            '?souscripteur=marie' => [2, 3], '?souscripteur=yao+marie' => [3], '?souscripteur=marie+yao' => [3], '?souscripteur=%25' => [], '?souscripteur[]=x' => [1, 2, 3],
            '?agent=8' => [], '?souscripteur=marie&etape=2&produit=ASSCPTBNI' => [2],
        ] as $filtre => $attendus) {
            $this->assertSame($attendus, $this->affiches('/production/index' . $filtre), $filtre);
        }

        $page = $this->get('/production/index')->assertSee('/epret/show/40')->assertSee('/production/show/1')->assertSee('Assur Compte (ASSCPTBNI)');
        $this->assertSame([41], $page->viewData('pretsSansContrat')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertCount(0, $this->get('/production/index?produit=ASSCPTBNI')->viewData('pretsSansContrat'));

        // Le menu E-Prêt mène à la même page.
        $page->assertSee('/production/index?produit=loyemp')->assertDontSee('/epret/index');
        $this->get('/epret/index')->assertRedirect('/production/index?produit=loyemp');
        $this->connecter(7, 'MANAGER');
        $this->get('/report/ePret?etape=2')->assertRedirect('/report/eSouscription?produit=loyemp&etape=2');
    }

    public function test_pages_gardent_les_filtres(): void
    {
        foreach (range(1, 30) as $id) {
            $this->contrat($id);
        }
        $this->assertCount(25, $this->affiches('/production/index?produit=ASSCPTBNI'));
        $this->get('/production/index?produit=ASSCPTBNI')->assertSee('produit=ASSCPTBNI&amp;page=2', false);
        $this->assertCount(5, $this->affiches('/production/index?produit=ASSCPTBNI&page=2'));
    }

    public function test_rapport_et_extractions(): void
    {
        $this->connecter(7, 'MANAGER');
        $this->contrat(1, ['numBullettin' => '6878010001017735', 'modepaiement' => 'SOURCE', 'numerocompte' => '00123', 'branche' => 'BANKASS'], '=1+1');
        $this->contrat(2, ['etape' => 3, 'saisiepar' => 8, 'codeproduit' => 'loyemp', 'prime' => '700.5']);
        $this->contrat(3, ['partenaire' => 'AUTRE']);

        $this->assertSame([1, 2], $this->affiches('/report/eSouscription'));
        $this->assertSame([2], $this->affiches('/report/eSouscription?agent=8'));
        $page = $this->get('/report/eSouscription?produit=loyemp&etape=2')->assertSee('Extraire en Excel');
        $this->assertSame([3 => 1], $page->viewData('parStatut')->map(fn ($n) => (int) $n)->all());

        $csv = $this->get('/report/extraction?format=csv')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $lignes = array_map(fn ($l) => str_getcsv($l, ';'), explode("\n", trim(substr($csv, 3))));
        $this->assertSame([3, '2', '1'], [count($lignes), $lignes[1][0], $lignes[2][0]]);
        $this->assertSame(["'=1+1 Awa", '10/12/2026', '700,5'], [$lignes[2][5], $lignes[2][7], $lignes[1][13]]);
        $this->assertStringNotContainsString("\n3;", $csv);

        // Mêmes filtres et colonnes choisies ; un champ inconnu est ignoré.
        session(['activeColumns' => ['branche', 'password']]);
        $fichier = tempnam(sys_get_temp_dir(), 'xls');
        file_put_contents($fichier, $this->get('/report/extraction?format=xlsx&produit=ASSCPTBNI')->assertOk()->streamedContent());
        $feuille = IOFactory::createReader('Xlsx')->load($fichier)->getActiveSheet();
        unlink($fichier);
        $this->assertSame(2, $feuille->getHighestRow());
        $this->assertSame(['6878010001017735', '00123', '=1+1 Awa', 'Branche', 'BANKASS'], array_map(fn ($c) => $feuille->getCell($c)->getValue(), ['C2', 'K2', 'F2', 'U1', 'U2']));
        $this->assertSame(['10/12/2026', 's'], [$feuille->getCell('H2')->getFormattedValue(), $feuille->getCell('F2')->getDataType()]);
        $this->assertSame('U', $feuille->getHighestColumn());

        auth()->logout();
        $this->get('/report/extraction?format=csv')->assertRedirect('/login');
    }

    private function assure(array $plus = []): array
    {
        return $plus + [
            'civiliteAssur' => 'Monsieur', 'nomAssur' => 'YAO', 'prenomAssur' => 'Ali', 'datenaissanceAssur' => '2015-01-31', 'lienParente' => 'Enfant',
            'lieunaissanceAssur' => 'Bouaké', 'naturepieceAssur' => 'AT', 'numeropieceAssur' => 'AT55', 'lieuresidenceAssur' => 'Abidjan',
            'mobileAssur' => '+225 05 01 02 03 04', 'emailAssur' => 'ali@example.test',
        ];
    }

    public function test_assures_supplementaires_enregistres(): void
    {
        $minimum = ['civiliteAssur' => 'Madame', 'nomAssur' => "N'GUESSAN", 'prenomAssur' => 'Eve', 'datenaissanceAssur' => '1992-02-02', 'lienParente' => 'Conjoint', 'mobileAssur' => '', 'emailAssur' => ''];
        $this->souscrire(['estAssure' => 'Oui', 'assures' => json_encode([$this->assure(), $minimum])])->assertJson(['type' => 'success']);

        $this->assertSame(['KONE', 'YAO', "N'GUESSAN"], Assurer::orderBy('id')->pluck('nom')->all());
        $champs = ['civilite', 'prenom', 'datenaissance', 'sexe', 'filiation', 'lieunaissance', 'naturepiece', 'numeropiece', 'lieuresidence', 'mobile', 'email'];
        $this->assertSame(['Monsieur', 'Ali', '2015-01-31 00:00:00', 'M', 'Enfant', 'Bouaké', 'AT', 'AT55', 'Abidjan', '0501020304', 'ali@example.test'], array_values(Assurer::find(2)->only($champs)));
        $this->assertSame(['F', 'Conjoint', null, null], array_values(Assurer::find(3)->only(['sexe', 'filiation', 'mobile', 'email'])));

        $contrat = Contrat::first();
        $this->assertSame([5000.0, 1000000.0], [(float) $contrat->prime, (float) $contrat->capital]);
        $this->assertSame([2, 3], $contrat->assuresSupplementaires()->pluck('id')->all());

        $bulletin = fn () => view('productions.components.bullettin.assurCompte', ['contrat' => Contrat::first(), 'productGaranti' => collect(), 'imageSrc' => '', 'qrcode' => ''])->render();
        $html = $bulletin();
        foreach (['AUTRES ASSURES', 'YAO', '31/01/2015', 'Enfant', e("N'GUESSAN"), '02/02/1992', 'Conjoint'] as $texte) {
            $this->assertStringContainsString($texte, $html);
        }
        Assurer::where('id', '>', 1)->delete();
        $this->assertStringNotContainsString('AUTRES ASSURES', $bulletin());
    }

    public function test_assure_supplementaire_incomplet_rien_n_est_enregistre(): void
    {
        $refus = [
            'Civilité' => ['civiliteAssur' => ''], 'Nom' => ['nomAssur' => ' '], 'Prénoms' => ['prenomAssur' => ''], 'Date de naissance' => ['datenaissanceAssur' => '2999-01-01'],
            'Lien de parenté' => ['lienParente' => ''], 'Téléphone' => ['mobileAssur' => '0901020304'], 'email' => ['emailAssur' => 'ali@'],
        ];
        foreach ($refus as $attendu => $champs) {
            $message = $this->souscrire(['estAssure' => 'Oui', 'assures' => json_encode([$this->assure(), $this->assure($champs)])])->assertOk()->assertJson(['type' => 'error'])->json('message');
            $this->assertStringContainsString('Assuré supplémentaire n° 2', $message);
            $this->assertStringContainsString($attendu, $message);
        }
        foreach (['{abc', '"x"', '["x"]'] as $json) {
            $this->souscrire(['assures' => $json])->assertOk()->assertJson(['type' => 'error']);
        }
        $this->assertSame([0, 0, 0], [Contrat::count(), Adherent::count(), Assurer::count()]);
    }

    public function test_seul_l_assure_principal_compte_pour_la_prime(): void
    {
        $this->souscrire(['estAssure' => 'Oui', 'telephone' => '2701020304'])->assertJson(['type' => 'success']);
        Contrat::query()->update(['surprime' => 5000, 'prime' => 10000]);
        $sante = fn (int $id) => DB::table('sante_assurs')->insert(['codeAssur' => $id, 'diabete' => 'true', 'avc' => 'false']);
        $montants = fn () => array_map('floatval', array_values(Contrat::first()->only(['prime', 'surprime'])));

        // Ajout depuis la page de modification.
        $this->post('/production/store/assure', ['contrat' => 1, 'lienParente' => ''] + $this->assure())->assertJson(['type' => 'error']);
        $this->post('/production/store/assure', ['contrat' => 1] + $this->assure())->assertJson(['type' => 'success']);
        $this->assertSame(['Enfant', 'M', '0501020304'], array_values(Assurer::find(2)->only(['filiation', 'sexe', 'mobile'])));

        // Modification puis suppression : la prime ne bouge pas.
        $sante(2);
        $this->post('/production/assures/update/2', $this->assure(['civiliteAssur' => 'Madame', 'lienParente' => 'Autre', 'avc' => 'true']))->assertJson(['type' => 'success']);
        $this->assertSame(['Autre', 'F'], array_values(Assurer::find(2)->only(['filiation', 'sexe'])));
        $this->assertSame([10000.0, 5000.0], $montants());
        $this->get('/production/edit/1')->assertOk()->assertSee('nouvelAssurNom')->assertSee('assur2Lien')->assertDontSee('assur1Lien');
        $this->post('/production/deleteassure/2')->assertJson(['type' => 'success']);
        $this->assertSame([10000.0, 5000.0, 1], [...$montants(), Assurer::count()]);

        // L'assuré principal n'a pas de lien de parenté, garde son téléphone fixe et compte pour la prime.
        $sante(1);
        $this->post('/production/assures/update/1', ['lienParente' => null] + $this->assure(['avc' => 'true']))->assertJson(['type' => 'success']);
        $this->assertSame([null, '2701020304'], array_values(Assurer::find(1)->only(['filiation', 'telephone'])));
        $this->assertSame([15000.0, 10000.0], $montants());
    }

    public function test_recherche_par_numero_de_contrat_ou_de_pret(): void
    {
        $this->contrat(1);
        $this->contrat(40);
        $this->contrat(3, ['codeproduit' => 'loyemp', 'pretconnexe' => 40]);
        $this->contrat(140);
        $this->contrat(5, ['pretconnexe' => 40]); // autre produit : pretconnexe ne compte pas
        $this->contrat(6, ['saisiepar' => 8]);
        Pret::create(['id' => 40, 'codeadherent' => 3, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'etat' => 1]);
        Pret::create(['id' => 77, 'codeadherent' => 1, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'etat' => 1]);

        foreach (['1' => [1], '40' => [3, 40], '+40+' => [3, 40], '3' => [3], '4' => [], '6' => [], '1abc' => [], 'abc' => [], '77' => [], '40&produit=loyemp' => [3], '1&etape=2' => [], '' => [1, 3, 5, 40, 140]] as $numero => $attendus) {
            $this->assertSame($attendus, $this->affiches("/production/index?numero=$numero"), "numéro $numero");
        }

        // Ancien prêt sans contrat : trouvé par son numéro, liste ouverte.
        $page = $this->get('/production/index?produit=loyemp&numero=77')->assertSee('value="77"', false)->assertSee('id="prets-sans-contrat" open', false);
        $this->assertSame([77], $page->viewData('pretsSansContrat')->pluck('id')->all());
        foreach (['40', '77abc'] as $numero) {
            $this->assertCount(0, $this->get("/production/index?numero=$numero")->viewData('pretsSansContrat'));
        }

        // Même filtre dans le rapport et ses extractions.
        $this->connecter(7, 'MANAGER');
        $this->assertSame([6], $this->affiches('/report/eSouscription?numero=6'));
        $csv = trim($this->get('/report/extraction?format=csv&numero=40')->assertOk()->streamedContent());
        $this->assertCount(3, explode("\n", $csv));
    }

    public function test_bouton_modifier_sur_les_fiches(): void
    {
        $this->contrat(1);
        $this->contrat(3, ['codeproduit' => 'loyemp', 'pretconnexe' => 40]);
        Pret::create(['id' => 40, 'codeadherent' => 3, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'etat' => 1]);
        $fiches = ['/production/show/1' => '/production/edit/1', '/epret/show/40' => '/epret/edit/40'];

        foreach ([1 => 'assertSee', 4 => 'assertSee', 2 => 'assertDontSee', 3 => 'assertDontSee'] as $etape => $verifier) {
            Contrat::query()->update(['etape' => $etape]);
            foreach ($fiches as $fiche => $modifier) {
                $this->get($fiche)->assertOk()->$verifier($modifier);
            }
        }

        // Un manager consulte sans modifier.
        Contrat::query()->update(['etape' => 1]);
        $this->connecter(8, 'MANAGER');
        foreach ($fiches as $fiche => $modifier) {
            $this->get($fiche)->assertOk()->assertDontSee($modifier);
        }
    }

    public function test_dossier_transmis_refuse_par_le_serveur(): void
    {
        $this->contrat(1);
        $this->contrat(3, ['codeproduit' => 'loyemp', 'pretconnexe' => 40]);
        Pret::create(['id' => 40, 'codeadherent' => 3, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'etat' => 1]);
        Assurer::create(['id' => 5, 'nom' => 'KONE', 'codeadherent' => 1, 'codecontrat' => 1]);
        Beneficiaire::create(['id' => 1, 'nom' => 'YAO', 'codeadherent' => 1, 'codecontrat' => 1]);
        Beneficiaire::create(['id' => 2, 'nom' => 'YAO', 'codepret' => 40]);
        $document = TblDocument::create(['codecontrat' => 1, 'libelle' => 'RIB']);

        $actions = [
            '/production/update/1' => ['capital' => 9], '/epret/update/40' => [], '/production/update/adherent/1' => ['nom' => 'X'], '/epret/update/adherent/3' => ['nom' => 'X'],
            '/production/store/assure' => ['contrat' => 1] + $this->assure(), '/production/assures/update/5' => $this->assure(), '/production/deleteassure/5' => [], '/shared/update/assuree/5' => $this->assure(),
            '/production/store/benef' => ['contrat' => 1], '/production/update/benef/1' => [], '/production/update/benef/2' => [], '/production/delete/beneficiaire/1' => [], '/epret/store/benef' => ['pret_id' => 40],
            '/production/beneficiaires/addBenefType1' => [], '/production/update/benefire/9' => ['contrat_id' => 1], '/production/update/benefDeces/9' => ['contrat_id' => 1],
            '/production/store/document' => ['contrat' => 1], '/production/store/document/pret' => ['pret' => 40], "/production/destroy/document/$document->id" => [],
        ];
        $etat = fn () => array_map(fn ($t) => DB::table($t)->get()->toArray(), ['tblcontrat', 'tblprets', 'tbladherent', 'tblassure', 'tblbeneficiaire', 'tbldocuments']);
        $message = 'Ce contrat est déjà transmis. Il ne peut plus être modifié.';

        foreach ([2, 3] as $etape) {
            Contrat::query()->update(['etape' => $etape]);
            $avant = $etat();
            foreach ($actions as $url => $donnees) {
                $this->assertSame(['error', $message], [($json = $this->post($url, $donnees)->assertOk()->json())['type'], $json['message']], $url);
            }
            $this->assertEquals($avant, $etat());

            $this->followingRedirects()->get('/production/edit/1')->assertOk()->assertSee($message);
            $this->get('/production/edit/1')->assertRedirect('/production/show/1');
            $this->get('/epret/edit/40')->assertRedirect('/epret/show/40');
            $this->get('/production/edit/3')->assertRedirect('/epret/show/40');
        }

        Schema::create((new \App\Models\TblAgence)->getTable(), fn ($table) => $table->text('NOM_LONG')->nullable());

        // Saisi ou rejeté : modifiable.
        foreach ([1, 4] as $etape) {
            Contrat::query()->update(['etape' => $etape]);
            $this->get('/production/edit/1')->assertOk();
            $this->get('/epret/edit/40')->assertOk();
            $this->post('/production/update/1', ['capital' => 1000000])->assertJson(['type' => 'success']);
            $this->post('/production/store/assure', ['contrat' => 1] + $this->assure())->assertJson(['type' => 'success']);
        }

        // Un autre agent est refusé avant tout, sans apprendre l'état du dossier.
        Contrat::query()->update(['etape' => 2]);
        $this->connecter(8, 'MANAGER');
        $this->get('/production/edit/1')->assertForbidden();
        $this->post('/production/update/1')->assertForbidden();

        // Prêt rejeté sans contrat : cadenas dans la liste, message exact.
        $this->connecter(7, 'CONSEILLER');
        Pret::create(['id' => 90, 'codeadherent' => 1, 'saisiepar' => 7, 'partenaire' => 'PAMFCI', 'etat' => 4]);
        $this->get('/production/index')->assertSee('Un prêt rejeté ne peut plus être modifié')->assertDontSee('/epret/edit/90');
        $this->post('/epret/update/90')->assertJson(['message' => 'Ce prêt a été rejeté. Il ne peut plus être modifié.']);
    }
}
