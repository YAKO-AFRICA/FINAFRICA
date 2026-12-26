<?php

namespace App\Models;

use App\Models\Contrat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Assurer extends Model
{
    use HasFactory;

    protected $table = 'tblassure';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'civilite',
        'nom',
        'prenom',
        'datenaissance',
        'codecontrat',
        'codeadherent',
        'lieunaissance',
        'filiation',
        'estmigre',
        'sexe',
        'numeropiece',
        'naturepiece',
        'lieuresidence',
        'part',
        'profession',
        'employeur',
        'pays',
        'email',
        'bp',
        'telephone',
        'telephone1',   
        'mobile',
        'mobile1',
        'saisieLe',
        'saisiepar',
        'modifierle',
        'modifierpar',
        'refcontratsource',
        'cleintegration',
        'id_maj',
        'isinc',
        'codeoperation',
    ];
    public function contrat()
    {
        return $this->belongsTo(Contrat::class, 'codecontrat', 'id');
    }

    /** Le souscripteur, enregistré en premier et sans lien de parenté. Lui seul compte pour la prime. */
    public function estPrincipal(): bool
    {
        return blank($this->filiation)
            && ! self::where('codeadherent', $this->codeadherent)->where('id', '<', $this->id)->exists();
    }

    // public function sante()
    // {
    //     return $this->belongsTo(SanteAssur::class, 'id', 'codeAssur');
    // }
}
