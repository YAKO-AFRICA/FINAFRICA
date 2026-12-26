<?php

namespace App\Http\Requests;

use App\Models\Pret;
use App\Rules\Telephone;

class StorePretRequest extends RequeteFormulaire
{
    protected const TELEPHONES = ['mobile', 'mobile1', 'telephone', 'contactpersonneressource', 'contactpersonneressource2'];

    private const SANTE = [
        'smoking', 'alcohol', 'sport', 'accident', 'treatment', 'transSang', 'interChirugiale', 'prochaineInterChirugiale',
        'diabetes', 'hypertension', 'sickleCell', 'liverCirrhosis', 'lungDisease', 'cancer', 'anemia', 'kidneyFailure', 'stroke',
    ];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $beneficiaires = json_decode((string) $this->input('loanBeneficiaries'), true);

        $this->merge(['beneficiaires' => collect(is_array($beneficiaires) ? $beneficiaires : [])
            ->filter(fn ($b) => is_array($b))
            ->map(fn ($b) => ['telephone' => Telephone::normaliser($b['telephone'] ?? null)] + $b)
            ->values()->all()]);
    }

    public function rules(): array
    {
        return $this->reglesContactsPret() + [
            'civilite' => 'required|in:Madame,Mademoiselle,Monsieur',
            'datenaissance' => 'required|date|before:today',
            'naturepiece' => 'required|string|max:50',
            'numeropiece' => 'required|string|max:50',
            'lieuresidence' => 'required|string|max:150',
            'montant' => 'required|numeric|min:1',
            'duree' => 'required|integer|min:1',
            'prime' => 'required|numeric|min:0',
            'naturePret' => 'required|string|max:50',
            'typPret' => 'required|string|max:50',
            'loanDateMiseEnPlace' => 'nullable|date',
            'firstDateEcheance' => 'required|date',
            'lasLoanDateRembour' => 'nullable|date',
            'periodiciterRembou' => 'required|in:M,T,S,A,U',
            'periodiciterPrime' => 'required|in:M,T,S,A,U',
            'numeroclient' => 'required|string|max:50',
            'numerocompte' => 'required|string|max:50',
            'cNumerocompte' => 'required|same:numerocompte',
            'taille' => 'required|numeric|min:1',
            'poids' => 'required|numeric|min:1',
            'tensionMin' => 'required',
            'tensionMax' => 'required',
            // Garantie Yako Obsèques activée : au moins un bénéficiaire.
            'beneficiaires' => ((float) $this->input('primeObseque') > 0 ? 'required' : 'nullable') . '|array|max:20',
            'beneficiaires.*.nom' => 'required|string|max:150',
            'beneficiaires.*.prenom' => 'required|string|max:150',
            'beneficiaires.*.date_naissance' => 'required|date|before:tomorrow',
            'beneficiaires.*.telephone' => ['required', new Telephone],
            'beneficiaires.*.email' => 'nullable|email|max:150',
        ] + array_fill_keys(self::SANTE, 'required|string|max:20');
    }

    public function messages(): array
    {
        return array_fill_keys(
            array_map(fn ($c) => "$c.required", [...self::SANTE, 'tensionMin', 'tensionMax']),
            'Répondez à toutes les questions sur la santé.'
        ) + [
            'beneficiaires.required' => Pret::BENEFICIAIRE_YAKO_ABSENT,
            'montant.*' => 'Le montant du prêt est absent. Refaites la simulation.',
            'duree.*' => 'La durée du prêt est absente. Refaites la simulation.',
            'prime.*' => 'La prime est absente. Refaites la simulation.',
        ] + parent::messages();
    }
}
