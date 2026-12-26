<?php

namespace Tests\Feature;

use App\Models\Adherent;
use App\Models\Beneficiaire;
use App\Models\Contrat;
use App\Models\Pret;
use App\Models\SignatureSession;
use App\Models\TblDocument;
use App\Models\User;
use App\Services\DossierDocumentService;
use App\Services\SignatureService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use setasign\Fpdi\Fpdi;
use Tests\TestCase;

class SignatureTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::connection()->getDriverName());

        $this->dossier = storage_path('framework/testing/uploads');
        File::deleteDirectory($this->dossier);
        config(['documents.uploads_path' => $this->dossier . '/']);

        $this->creerTables();
        $this->donnees();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossier);
        parent::tearDown();
    }

    private function creerTables(): void
    {
        $tables = [
            'tblcontrat' => (new Contrat)->getFillable(),
            'tblprets' => (new Pret)->getFillable(),
            'tbladherent' => (new Adherent)->getFillable(),
            'tblbeneficiaire' => (new Beneficiaire)->getFillable(),
            'tblassure' => (new \App\Models\Assurer)->getFillable(),
            'tbldocuments' => (new TblDocument)->getFillable(),
            'tblproduitgarantie' => ['CodeProduit', 'MonLibelle'],
            'declaration_santes' => array_merge((new \App\Models\DeclarationSante)->getFillable(), ['created_at', 'updated_at']),
            'membre' => (new \App\Models\Membre)->getFillable(),
            'tblpartenaires' => ['code', 'logo'],
            'users' => ['idmembre', 'email', 'login', 'password', 'codepartenaire', 'branche', 'remember_token', 'created_at', 'updated_at'],
        ];

        foreach ($tables as $nom => $colonnes) {
            Schema::create($nom, function ($table) use ($colonnes) {
                $table->id();
                foreach (array_diff($colonnes, ['id']) as $colonne) {
                    $table->text($colonne)->nullable();
                }
            });
        }

        (require database_path('migrations/2026_12_26_140000_create_signature_sessions_table.php'))->up();
    }

    private function donnees(): void
    {
        foreach ([7, 8] as $membre) {
            DB::table('membre')->insert(['idmembre' => $membre, 'nom' => 'Agent', 'codepartenaire' => 'PAMFCI', 'codeagent' => 'A7']);
            DB::table('users')->insert(['idmembre' => $membre, 'email' => "a$membre@example.test", 'codepartenaire' => 'PAMFCI']);
        }

        foreach ([1 => 'KONE', 2 => 'YAO'] as $id => $nom) {
            Adherent::create(['id' => $id, 'nom' => $nom, 'prenom' => 'Awa', 'mobile' => '0700000000']);
        }

        // Même numéro volontairement : un prêt et un contrat ne doivent jamais se mélanger.
        Contrat::create(['id' => 50, 'codeproduit' => 'ASSCPTBNI', 'codeadherent' => 1, 'etape' => 1, 'saisiepar' => 7, 'prime' => 5000, 'capital' => 1000000, 'numBullettin' => '65011']);
        Pret::create(['id' => 50, 'codeadherent' => 2, 'etat' => 1, 'saisiepar' => 7, 'prime' => 5000, 'primeemprunteur' => 5000, 'primerisque' => 5000, 'primeobseque' => 5000, 'montantpret' => 1000000, 'duree' => 24, 'codeagent' => 'A7']);
        Beneficiaire::create(['nom' => 'YAO', 'prenom' => 'Ali', 'codepret' => 50]);
    }

    private function agent(int $membre = 7): User
    {
        return User::where('idmembre', $membre)->first();
    }

    private function signature(bool $vierge = false): UploadedFile
    {
        $image = imagecreatetruecolor(600, 200);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        if (! $vierge) {
            imagesetthickness($image, 5);
            imageline($image, 40, 150, 300, 30, imagecolorallocate($image, 0, 0, 0));
            imageline($image, 300, 30, 560, 160, imagecolorallocate($image, 0, 0, 0));
        }
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent('signature.png', ob_get_clean());
    }

    private function envoi(array $plus = []): array
    {
        return $plus + [
            'accord' => '1',
            'signature' => $this->signature(),
            'recto' => UploadedFile::fake()->image('piece.jpg', 800, 500),
            'verso' => UploadedFile::fake()->image('piece.jpg', 800, 500),
        ];
    }

    private function jeton(string $type = 'contrat'): string
    {
        $url = $this->actingAs($this->agent())->postJson("/signature/$type/50/qr")->assertOk()->json('url');
        auth()->logout();

        return basename($url);
    }

    private function libelles(string $colonne = 'codecontrat'): array
    {
        return TblDocument::where($colonne, 50)->orderBy('id')->pluck('libelle')->all();
    }

    private function pages(string $contenu): int
    {
        return (new Fpdi)->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($contenu));
    }

    /** @dataProvider types */
    public function test_parcours_complet_par_qr_code(string $type, string $colonne, string $cgu, string $transmission): void
    {
        $this->actingAs($this->agent())->post($transmission)->assertJson(['type' => 'error']);

        $jeton = $this->jeton($type);
        $session = SignatureSession::first();
        $this->assertStringNotContainsString($jeton, json_encode($session->getAttributes()));

        $this->get("/s/$jeton")->assertOk()->assertSee('Lu et approuvé')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertSame('ouvert', $session->fresh()->statut);
        $brouillon = $this->get("/s/$jeton/bulletin")->assertOk()->getContent();

        $this->post("/s/$jeton", $this->envoi(), ['Accept' => 'application/json'])->assertOk();

        $this->assertSame([DossierDocumentService::PIECE, DossierDocumentService::BULLETIN_SIGNE], $this->libelles($colonne));
        $signe = TblDocument::where('libelle', DossierDocumentService::BULLETIN_SIGNE)->first();
        $contenu = File::get($this->dossier . '/' . $signe->filename);
        $this->assertSame(hash('sha256', $contenu), $session->fresh()->empreinte);
        $this->assertSame($this->pages($brouillon), $this->pages($contenu));
        $this->assertGreaterThan($this->pages(File::get(public_path("root/cgu/$cgu"))), $this->pages($contenu));

        if ($sortie = env('SORTIE_PDF')) {
            File::put("$sortie/$type.pdf", $contenu);
            File::put("$sortie/$type-piece.pdf", File::get($this->dossier . '/' . TblDocument::where('libelle', DossierDocumentService::PIECE)->first()->filename));
        }

        // Jeton à usage unique
        $this->post("/s/$jeton", $this->envoi(), ['Accept' => 'application/json'])->assertStatus(422);
        $this->get("/s/$jeton")->assertOk()->assertSee('enregistrée');
        $this->get("/s/$jeton/bulletin")->assertStatus(410);

        $agent = $this->actingAs($this->agent());
        $agent->get("/signature/$type/50")->assertOk()->assertSee('Transmettre');
        $agent->getJson("/signature/$type/50/statut/{$session->id}")->assertJson(['statut' => 'signe']);
        $agent->post($transmission)->assertJson(['type' => 'success']);
        $agent->post($transmission)->assertJson(['type' => 'error', 'message' => 'Ce dossier est déjà transmis.']);
        $this->assertSame($type === 'pret' ? 2 : 1, Contrat::count());
    }

    public static function types(): array
    {
        return [
            'Assur Compte' => ['contrat', 'codecontrat', 'CguPamfci.pdf', '/production/transmettreContrat/50'],
            'Emprunteur' => ['pret', 'codePret', 'CguLoyemp.pdf', '/epret/trans-pret/50'],
        ];
    }

    /** @dataProvider types */
    public function test_bulletin_signe_fige_et_page_agent(string $type, string $colonne, string $cgu, string $transmission): void
    {
        $url = $type === 'pret' ? '/epret/printLoanBia/50' : '/production/generate-bulletin/50';
        $agent = $this->actingAs($this->agent());

        $agent->get("/signature/$type/50")->assertOk()->assertSee('Afficher le QR code');
        $agent->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $agent->post("/signature/$type/50/signer", $this->envoi(['mode' => 'ecran']), ['Accept' => 'application/json'])->assertOk();

        $this->assertSame($agent->get($url)->getContent(), $agent->get($url)->getContent());
        $this->assertSame(1, SignatureSession::where('statut', 'signe')->where('mode', 'ecran')->count());
    }

    public function test_jeton_faux_expire_ou_annule(): void
    {
        $this->get('/s/' . str_repeat('a', 64))->assertStatus(410);

        $jeton = $this->jeton();
        $this->travel(31)->minutes();
        $this->get("/s/$jeton")->assertStatus(410);
        $this->post("/s/$jeton", $this->envoi(), ['Accept' => 'application/json'])->assertStatus(422);
        $this->travelBack();

        $ancien = $this->jeton();
        $nouveau = $this->jeton();
        $this->get("/s/$ancien")->assertStatus(410);
        $this->get("/s/$nouveau")->assertOk();
        $this->assertSame([], $this->libelles());
    }

    public function test_envois_incomplets_refuses_sans_laisser_de_fichier(): void
    {
        $jeton = $this->jeton();
        $json = ['Accept' => 'application/json'];

        $this->post("/s/$jeton", $this->envoi(['signature' => $this->signature(true)]), $json)->assertStatus(422);
        $this->post("/s/$jeton", collect($this->envoi())->except('accord')->all(), $json)->assertStatus(422);
        $this->post("/s/$jeton", collect($this->envoi())->except('verso')->all(), $json)->assertStatus(422);
        $this->post("/s/$jeton", collect($this->envoi())->except(['recto', 'verso'])->all(), $json)->assertStatus(422);
        $this->post("/s/$jeton", $this->envoi(['recto' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')]), $json)->assertStatus(422);

        $this->assertSame([], $this->libelles());
        $this->assertSame([], File::exists($this->dossier) ? File::allFiles($this->dossier) : []);
        $this->post("/s/$jeton", $this->envoi(), $json)->assertOk();
    }

    public function test_mode_papier_et_piece_en_pdf(): void
    {
        $agent = $this->actingAs($this->agent());
        $pdf = fn () => UploadedFile::fake()->createWithContent('scan.pdf', File::get(public_path('root/cgu/CguPamfci.pdf')));
        $json = ['Accept' => 'application/json'];

        $agent->post('/signature/contrat/50/signer', ['mode' => 'papier', 'piece_pdf' => $pdf()], $json)->assertStatus(422);
        $agent->post('/signature/contrat/50/signer', ['mode' => 'papier', 'piece_pdf' => $pdf(), 'bulletin_signe' => $pdf()], $json)->assertOk();
        $this->assertCount(2, $this->libelles());
        $this->assertSame([], $this->libelles('codePret'));
    }

    public function test_modification_annule_la_signature_du_bon_dossier(): void
    {
        $agent = $this->actingAs($this->agent());
        $json = ['Accept' => 'application/json'];
        $agent->post('/signature/contrat/50/signer', $this->envoi(['mode' => 'ecran']), $json)->assertOk();
        $agent->post('/signature/pret/50/signer', $this->envoi(['mode' => 'image']), $json)->assertOk();

        // Adhérent du prêt : le contrat de même numéro ne doit pas bouger.
        $agent->post('/epret/update/adherent/2', ['nom' => 'YAO', 'prenom' => 'Awa', 'mobile' => '0700000000', 'contrat_id' => 50, 'personneressource' => 'Paul', 'contactpersonneressource' => '0500000000', 'personneressource2' => 'Marie', 'contactpersonneressource2' => '2700000000'])->assertJson(['type' => 'success']);
        $this->assertNull(Contrat::find(50)->personneressource);
        $this->assertSame('Paul', Pret::find(50)->personneressource);
        $this->assertContains(DossierDocumentService::BULLETIN_SIGNE, $this->libelles());
        $this->assertNotContains(DossierDocumentService::BULLETIN_SIGNE, $this->libelles('codePret'));
        $this->assertContains(DossierDocumentService::PIECE, $this->libelles('codePret'));
        $this->assertCount(4, File::allFiles($this->dossier));

        // La pièce est déjà là : seule la signature est redemandée.
        $agent->post('/signature/pret/50/signer', collect($this->envoi(['mode' => 'ecran']))->except(['recto', 'verso'])->all(), $json)->assertOk();

        $agent->post('/production/update/50', ['capital' => 1000000, 'prime' => 5000])->assertJson(['type' => 'success']);
        $this->assertNotContains(DossierDocumentService::BULLETIN_SIGNE, $this->libelles());

        $beneficiaire = Beneficiaire::create(['nom' => 'X', 'codepret' => 50]);
        $agent->post("/production/delete/beneficiaire/$beneficiaire->id")->assertJson(['type' => 'success']);
        $this->assertNotContains(DossierDocumentService::BULLETIN_SIGNE, $this->libelles('codePret'));
    }

    public function test_acces_reserves(): void
    {
        $this->get('/storage/documents/a.pdf')->assertRedirect('/login');
        $this->get('/signature/contrat/50')->assertRedirect('/login');

        $autre = $this->actingAs($this->agent(8));
        $autre->get('/signature/contrat/50')->assertForbidden();
        $autre->postJson('/signature/contrat/50/qr')->assertForbidden();
        $autre->get('/storage/documents/..%2F..%2F..%2F.env')->assertNotFound();
        $autre->get('/storage/documents/..%5C..%5C..%5C.env')->assertNotFound();
        $autre->get('/storage/documents/2026/12/..%2F..%2F..%2F.env')->assertNotFound();
        $autre->get('/storage/documents/2026/12/..%5C..%5C..%5C.env')->assertNotFound();
    }

    public function test_documents_facultatifs(): void
    {
        $agent = $this->actingAs($this->agent());
        $image = fn () => UploadedFile::fake()->image('photo.jpg');

        $agent->post('/production/store/document', ['contrat' => 50, 'fichiers' => ['photo' => [$image(), $image()], 'rib' => [$image()]]])->assertJson(['type' => 'success']);
        $this->assertSame(['RIB', 'Photo', 'Photo'], $this->libelles());
        $this->assertCount(3, File::allFiles($this->dossier));

        $agent->post('/production/store/document', ['contrat' => 50, 'fichiers' => ['rib' => [UploadedFile::fake()->createWithContent('a.php', '<?php echo 1;')]]])->assertJson(['type' => 'error']);
        $this->assertCount(3, $this->libelles());

        $nom = TblDocument::first()->filename;
        $this->assertMatchesRegularExpression('#^' . now()->format('Y/m') . '/50-\w{32}\.jpg$#', $nom);
        $this->assertFileExists("$this->dossier/$nom");
        $agent->get("/storage/documents/$nom")->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // Anciens fichiers, rangés à la racine.
        File::copy("$this->dossier/$nom", "$this->dossier/ancien.jpg");
        $agent->get('/storage/documents/ancien.jpg')->assertOk();
    }

    public function test_supprimer_le_bulletin_signe_annule_la_signature(): void
    {
        $agent = $this->actingAs($this->agent());
        $agent->post('/signature/contrat/50/signer', $this->envoi(['mode' => 'ecran']), ['Accept' => 'application/json'])->assertOk();
        $id = TblDocument::where('libelle', DossierDocumentService::BULLETIN_SIGNE)->value('id');

        $agent->post("/production/destroy/document/$id")->assertJson(['type' => 'success']);
        $this->assertSame(1, SignatureSession::where('statut', 'annule')->count());
        $this->assertNotNull(TblDocument::find($id));
        $agent->post('/production/transmettreContrat/50')->assertJson(['type' => 'error']);
    }
}
