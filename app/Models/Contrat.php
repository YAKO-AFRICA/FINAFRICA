<?php

namespace App\Models;

use App\Models\User;
use App\Models\Membre;
use App\Models\Assurer;
use App\Models\Product;
use App\Models\Adherent;
use App\Models\Document;
use App\Models\Beneficiaire;
use App\Models\AgenceByParter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Contrat extends Model
{
    use HasFactory;

    /** Mode de paiement imposé pour Assur Compte. */
    public const PAIEMENT_ASSURCOMPTE = 'ADF';

    public const MODES_PAIEMENT = [
        'ADF' => 'ADF',
        'VIR' => 'Virement bancaire',
        'ESP' => 'Espèce',
        'CHK' => 'Chèque',
        'Mobile_money' => 'Mobile money',
        'SOURCE' => 'Prélèvement à la source',
    ];

    /** Coordonnées bancaires : ni demandées, ni affichées quand le contrat est payé en ADF. */
    public const CHAMPS_BANCAIRES = ['agence', 'codebanque', 'codeguichet', 'numerocompte', 'rib'];

    public function estAdf(): bool
    {
        return $this->modepaiement === self::PAIEMENT_ASSURCOMPTE;
    }

    /** Valeur à afficher dans une liste ou une extraction. */
    public function affichable(string $champ): mixed
    {
        return $this->estAdf() && in_array($champ, self::CHAMPS_BANCAIRES, true) ? null : $this->$champ;
    }

    protected $connection = 'mysql';

    protected $table = 'tblcontrat';
    public $timestamps = false;


    protected $fillable = [
        'id',
        'dateeffet',
        'modepaiement',
        'organisme',
        'prime',
        'primepricipale',
        'surprime',
        'capital',
        'etape',
        'numerocompte',

        'agence',
        'saisiele',
        'saisiepar',
        'codeConseiller',
        'nomagent',
        'duree',
        'periodicite',
        'codeadherent',
        'estMigre',
        'codeproduit',

        'transmisle',
        'annulerle',
        'accepterle',
        'modifierle',
        'modifierpar',
        'motifrejet',
        'libelleproduit',
        'montantrente',
        'periodiciterente',
        'dureerente',

        'personneressource',
        'contactpersonneressource',
        'beneficiaireauterme',
        'beneficiaireaudeces',
        'accepterpar',
        'rejeterpar',
        'transmispar',
        'personneressource2',
        'contactpersonneressource2',
        'codebanque',
        'codeguichet',
        'rib',
        'idproposition',
        'codeproposition',
        'branche',

        'partenaire',
        'nomaccepterpar',
        'refcontratsource',
        'cleintegration',
        'codeoperation',
        'numeropolice',
        'fraisadhesion',
        'estpaye',
        'pretconnexe',
        'details',
        'nomsouscipteur',
        'typesouscipteur',
        'numBullettin',
        'Formule'

    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'saisiepar', 'idmembre');
    }

    public function adherent()
    {
        return $this->belongsTo(Adherent::class, 'codeadherent', 'id');
    }
    public function produit()
    {
        return $this->belongsTo(Product::class, 'codeproduit', 'CodeProduit');
    }
    /** Prêt archivé d'un contrat emprunteur. */
    public function pret()
    {
        return $this->belongsTo(Pret::class, 'pretconnexe', 'id');
    }
    public function assures()
    {
        return $this->hasMany(Assurer::class, 'codecontrat', 'id');
    }

    /** Tous les assurés sauf le souscripteur. */
    public function assuresSupplementaires()
    {
        return $this->assures->sortBy('id')->reject(fn (Assurer $assure) => $assure->estPrincipal())->values();
    }

    public function beneficiaires()
    {
        return $this->hasMany(Beneficiaire::class, 'codecontrat', 'id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'codecontrat', 'id');
    }

    public function agenceBanque()
    {
        return $this->belongsTo(AgenceByParter::class, 'partenaire', 'codePartner');
    }
}
