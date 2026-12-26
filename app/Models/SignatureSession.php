<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SignatureSession extends Model
{
    public const EN_ATTENTE = 'en_attente';
    public const OUVERT = 'ouvert';
    public const SIGNE = 'signe';
    public const ANNULE = 'annule';
    public const EXPIRE = 'expire';

    protected $table = 'signature_sessions';

    protected $fillable = [
        'dossier_type',
        'dossier_id',
        'jeton_hash',
        'mode',
        'statut',
        'expire_le',
        'ouvert_le',
        'signe_le',
        'ip',
        'navigateur',
        'empreinte',
        'agent_id',
    ];

    protected $casts = [
        'expire_le' => 'datetime',
        'ouvert_le' => 'datetime',
        'signe_le' => 'datetime',
    ];

    public function estUtilisable(): bool
    {
        return in_array($this->statutReel(), [self::EN_ATTENTE, self::OUVERT], true);
    }

    /** Statut en tenant compte de l'expiration, qui n'est pas écrite en base. */
    public function statutReel(): string
    {
        $enCours = in_array($this->statut, [self::EN_ATTENTE, self::OUVERT], true);

        return $enCours && $this->expire_le?->isPast() ? self::EXPIRE : $this->statut;
    }
}
