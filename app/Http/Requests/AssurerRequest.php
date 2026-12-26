<?php

namespace App\Http\Requests;

use App\Models\Assurer;
use App\Rules\Telephone;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

/** Assuré ajouté ou modifié. Les mêmes règles servent à la liste envoyée par la souscription. */
class AssurerRequest extends RequeteFormulaire
{
    protected const TELEPHONES = ['mobileAssur'];

    /** Champ du formulaire => colonne de tblassure. */
    private const CHAMPS = [
        'civiliteAssur' => 'civilite',
        'nomAssur' => 'nom',
        'prenomAssur' => 'prenom',
        'datenaissanceAssur' => 'datenaissance',
        'lieunaissanceAssur' => 'lieunaissance',
        'naturepieceAssur' => 'naturepiece',
        'numeropieceAssur' => 'numeropiece',
        'lieuresidenceAssur' => 'lieuresidence',
        'lienParente' => 'filiation',
        'mobileAssur' => 'mobile',
        'emailAssur' => 'email',
    ];

    public function rules(): array
    {
        $id = $this->route('id');

        return self::regles($id && Assurer::find($id)?->estPrincipal());
    }

    public function attributes(): array
    {
        return self::LIBELLES;
    }

    private const LIBELLES = [
        'civiliteAssur' => 'Civilité',
        'nomAssur' => 'Nom',
        'prenomAssur' => 'Prénoms',
        'datenaissanceAssur' => 'Date de naissance',
        'lieunaissanceAssur' => 'Lieu de naissance',
        'naturepieceAssur' => 'Nature de la pièce',
        'numeropieceAssur' => 'Numéro de la pièce',
        'lieuresidenceAssur' => 'Lieu de résidence',
        'lienParente' => 'Lien de parenté',
        'mobileAssur' => 'Téléphone',
        'emailAssur' => 'Email',
    ];

    /** L'assuré principal est le souscripteur : il n'a pas de lien de parenté. */
    private static function regles(bool $principal = false): array
    {
        $nom = ['required', 'string', 'min:2', 'max:150', "regex:/^\p{L}[\p{L}\s'’.\-]+$/u"];

        return [
            'civiliteAssur' => 'required|in:Madame,Mademoiselle,Monsieur',
            'nomAssur' => $nom,
            'prenomAssur' => $nom,
            'datenaissanceAssur' => 'required|date|before:today',
            'lieunaissanceAssur' => 'nullable|string|max:150',
            'naturepieceAssur' => 'nullable|in:CNI,AT,Passport',
            'numeropieceAssur' => 'nullable|string|max:50',
            'lieuresidenceAssur' => 'nullable|string|max:150',
            'lienParente' => $principal ? 'exclude' : 'required|in:Conjoint,Enfant,Autre',
            'mobileAssur' => ['nullable', new Telephone],
            'emailAssur' => 'nullable|email|max:150',
        ];
    }

    /** Valeurs à enregistrer dans tblassure. */
    public function colonnes(): array
    {
        return self::versColonnes($this->validated());
    }

    private static function versColonnes(array $saisie): array
    {
        $colonnes = [];
        foreach (self::CHAMPS as $champ => $colonne) {
            if (array_key_exists($champ, $saisie)) {
                $colonnes[$colonne] = $saisie[$champ];
            }
        }

        $colonnes['datenaissance'] = Carbon::parse($colonnes['datenaissance'])->format('Y-m-d H:i:s');
        $colonnes['sexe'] = $colonnes['civilite'] === 'Monsieur' ? 'M' : 'F';

        return $colonnes;
    }

    /**
     * Assurés supplémentaires envoyés en JSON par la souscription.
     *
     * @return array{0: array, 1: string|null}  lignes à enregistrer, ou message de refus
     */
    public static function depuisJson(?string $json): array
    {
        if (blank($json)) {
            return [[], null];
        }

        $liste = json_decode($json, true);
        if (! is_array($liste)) {
            return [[], 'La liste des assurés supplémentaires est illisible. Actualisez la page, puis réessayez.'];
        }

        $lignes = [];
        foreach (array_values($liste) as $i => $saisie) {
            $saisie = array_map(fn ($valeur) => is_string($valeur) && trim($valeur) !== '' ? trim($valeur) : null, (array) $saisie);
            $saisie['mobileAssur'] = Telephone::normaliser($saisie['mobileAssur'] ?? null);

            $controle = Validator::make($saisie, self::regles(), (new self)->messages(), self::LIBELLES);
            if ($controle->fails()) {
                return [[], 'Assuré supplémentaire n° ' . ($i + 1) . ' : ' . $controle->errors()->first()];
            }

            $lignes[] = self::versColonnes($controle->validated());
        }

        return [$lignes, null];
    }
}
