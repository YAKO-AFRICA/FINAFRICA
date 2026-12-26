<?php

namespace App\Models;

use App\Models\User;
use App\Models\Assurer;
use App\Models\Contrat;
use App\Models\Adherent;
use App\Models\Document;
use App\Models\Beneficiaire;
use App\Models\DeclarationSante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pret extends Model
{
    use HasFactory;

    protected $table = 'tblprets';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'typepret',
        'effetgarantie',
        'montantpret',
        'dateecheancedebut',
        'dateecheancefin',
        'remboursement',
        'txprimeunique',
        'numerocompte',
        'txsurprime',
        'txprimedef',
        'prime',
        'primeht',
        'montantsurprime',
        'fraisaccessoires',
        'fraismedicaux',
        'duree',
        'taille',
        'partenaire',
        'poids',
        'periodicite',
        'tension',
        'fumezvous',
        'nbcigarettejour',
        'buvezvous',
        'distraction',
        'estinfirme',
        'natureinfirmite',
        'estenarrettravail',
        'datearrettravail',
        'motifarret',
        'datereprisetravail',
        'causearrettravail',
        'datecausetravail',
        'saisiele',
        'saisiepar',
        'codeagent',
        'nomagent',
        'encotation',
        'etat',
        'codeadherent',
        'estmigre',
        'examens',
        'codebanque',
        'codeguichet',
        'agence',
        'tarificationmedicale',
        'datemiseenplace',
        'misenplacepar',
        'daterejet',
        'rejeterpar',
        'referencepret',
        'moftifrejet',
        'modifiele',
        'modifierpar',
        'primeobseque',
        'motifcotation',
        'capital',
        'beneficiaireaudeces',
        'personneressource',
        'contactpersonneressource',
        'personneressource2',
        'contactpersonneressource2',
        'rib',
        'estsportif',
        'sportpratique',
        'miseenplaceeffective',
        'motifrachat',
        'daterachat',
        'racheterpar',
        'medecin',
        'rapportmedicalok',
        'daterapportmedical',
        'primerisque',
        'primeemprunteur',
        'numeroclient',
        'typeadherent',
        'nbadherent',
        'unableyako',
        'rmedicinok',
        'datermedecin',
        'daterapport',
        'dateemis',
        'naturepret',
        'daterejetmedecin',
        'etatmedicin',
    ];

    public const BENEFICIAIRE_YAKO_ABSENT = 'La garantie Yako Obsèques est activée : ajoutez au moins un bénéficiaire pour cette garantie.';

    /** La ligne FINAFRICA, créée avec chaque prêt, n'est pas un bénéficiaire de la garantie Yako. */
    public function beneficiaireYakoAbsent(): bool
    {
        return (float) $this->primeobseque > 0
            && $this->beneficiaires()->where(fn ($q) => $q->whereNull('nom')->orWhere('nom', '!=', 'FINAFRICA'))->doesntExist();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'saisiepar', 'idmembre');
    }

    public function adherent()
    {
        return $this->belongsTo(Adherent::class, 'codeadherent', 'id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'codePret', 'id');
    }

    public function beneficiaires()
    {
        return $this->hasMany(Beneficiaire::class, 'codepret', 'id');
    }

    public function assures()
    {
        return $this->hasMany(Assurer::class, 'codeadherent', 'codeadherent');
    }

    public function sante()
    {
        return $this->hasOne(DeclarationSante::class, 'codePret', 'id');
    }

    public function contrat()
    {
        // D'anciens prêts ont pu être transmis deux fois : le dernier contrat compte.
        return $this->hasOne(Contrat::class, 'pretconnexe', 'id')->where('codeproduit', 'loyemp')->orderByDesc('id');
    }
    
}
