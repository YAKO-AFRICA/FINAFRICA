<?php

namespace App\Http\Requests;

use App\Models\Pret;

/** Modification d'un adhérent. Les contacts ne sont exigés que pour un prêt. */
class AdherentRequest extends RequeteFormulaire
{
    protected const TELEPHONES = ['mobile', 'mobile1', 'telephone', 'contactpersonneressource', 'contactpersonneressource2'];

    public function rules(): array
    {
        return Pret::where('codeadherent', $this->route('id'))->exists() ? $this->reglesContactsPret() : [];
    }
}
