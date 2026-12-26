<?php

namespace App\Http\Requests;

use App\Rules\Telephone;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Formulaire envoyé en AJAX par la classe « submitForm ».
 * Les erreurs partent au format attendu par custom.js, qui n'affiche rien pour un statut 422.
 */
abstract class RequeteFormulaire extends FormRequest
{
    /** Champs à nettoyer avant le contrôle (espaces, +225). */
    protected const TELEPHONES = [];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (static::TELEPHONES as $champ) {
            if (is_string($this->input($champ))) {
                $this->merge([$champ => Telephone::normaliser($this->input($champ))]);
            }
        }
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'type' => 'error',
            'urlback' => '',
            'message' => $validator->errors()->first(),
            'erreurs' => $validator->errors()->toArray(),
            'code' => 422,
        ]));
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'regex' => 'Le champ « :attribute » doit contenir un nom, sans chiffre.',
            'email' => "L'adresse email n'est pas valide.",
            'date' => 'Le champ « :attribute » doit être une date valide.',
            'before' => 'Le champ « :attribute » doit être une date passée.',
            'numeric' => 'Le champ « :attribute » doit être un nombre.',
            'integer' => 'Le champ « :attribute » doit être un nombre entier.',
            'max' => 'Le champ « :attribute » est trop long.',
            'min' => 'Le champ « :attribute » est trop court ou trop petit.',
            'in' => 'Le champ « :attribute » contient une valeur inconnue.',
            'same' => 'Les numéros de compte ne correspondent pas.',
        ];
    }

    /** Identité et contacts exigés pour un prêt. */
    protected function reglesContactsPret(): array
    {
        $nom = ['required', 'string', 'min:2', 'max:150', "regex:/^\p{L}[\p{L}\s'’.\-]+$/u"];

        return [
            'nom' => $nom,
            'prenom' => $nom,
            'mobile' => ['required', new Telephone(true)],
            'mobile1' => ['nullable', new Telephone(true)],
            'telephone' => ['nullable', new Telephone],
            'email' => 'nullable|email|max:150',
            'personneressource' => $nom,
            'contactpersonneressource' => ['required', new Telephone],
            'personneressource2' => $nom,
            'contactpersonneressource2' => ['required', new Telephone],
        ];
    }

    public function attributes(): array
    {
        return [
            'civilite' => 'Civilité',
            'nom' => 'Nom',
            'prenom' => 'Prénoms',
            'datenaissance' => 'Date de naissance',
            'numeropiece' => 'Numéro de la pièce',
            'naturepiece' => 'Nature de la pièce',
            'lieuresidence' => 'Lieu de résidence',
            'mobile' => 'Mobile',
            'mobile1' => 'Mobile 2',
            'telephone' => 'Téléphone',
            'personneressource' => 'Nom de la 1re personne à contacter',
            'contactpersonneressource' => 'Contact de la 1re personne à contacter',
            'personneressource2' => 'Nom de la 2e personne à contacter',
            'contactpersonneressource2' => 'Contact de la 2e personne à contacter',
            'montant' => 'Montant du prêt',
            'duree' => 'Durée du prêt',
            'prime' => 'Prime',
            'naturePret' => 'Nature du prêt',
            'typPret' => 'Type de prêt',
            'loanDateMiseEnPlace' => 'Date de mise en place',
            'firstDateEcheance' => 'Première échéance',
            'lasLoanDateRembour' => 'Dernière échéance',
            'periodiciterRembou' => 'Périodicité du remboursement',
            'periodiciterPrime' => 'Périodicité de la prime',
            'numeroclient' => 'N° client',
            'numerocompte' => 'N° compte',
            'cNumerocompte' => 'Confirmation du N° compte',
            'taille' => 'Taille',
            'poids' => 'Poids',
            'beneficiaires.*.nom' => 'Nom du bénéficiaire',
            'beneficiaires.*.prenom' => 'Prénoms du bénéficiaire',
            'beneficiaires.*.date_naissance' => 'Date de naissance du bénéficiaire',
            'beneficiaires.*.telephone' => 'Téléphone du bénéficiaire',
            'beneficiaires.*.email' => 'Email du bénéficiaire',
            'nomBenef' => 'Nom du bénéficiaire',
            'prenomBenef' => 'Prénoms du bénéficiaire',
            'mobileBenef' => 'Téléphone du bénéficiaire',
        ];
    }
}
