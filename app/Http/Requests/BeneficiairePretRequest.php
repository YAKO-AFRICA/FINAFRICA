<?php

namespace App\Http\Requests;

use App\Models\Beneficiaire;
use App\Rules\Telephone;

/** Ajout ou modification d'un bénéficiaire. Les contrôles ne s'appliquent qu'aux prêts. */
class BeneficiairePretRequest extends RequeteFormulaire
{
    protected const TELEPHONES = ['mobileBenef'];

    public function rules(): array
    {
        $id = $this->route('id');

        if ($id && ! Beneficiaire::where('id', $id)->value('codepret')) {
            return [];
        }

        return [
            'nomBenef' => 'required|string|max:150',
            'prenomBenef' => 'required|string|max:150',
            'mobileBenef' => ['required', new Telephone],
            'emailBenef' => 'nullable|email|max:150',
        ];
    }
}
