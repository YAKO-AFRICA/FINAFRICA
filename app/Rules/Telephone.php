<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Numéro de Côte d'Ivoire : 10 chiffres.
 * Mobile : 01, 05, 07. Fixe : 21, 25, 27. Même règle côté navigateur : assets/root/telephone.js.
 */
class Telephone implements ValidationRule
{
    public function __construct(private bool $mobileSeulement = false)
    {
    }

    /** Retire les séparateurs et l'indicatif +225. */
    public static function normaliser(?string $numero): ?string
    {
        $numero = preg_replace('/[\s.\-()]+/', '', (string) $numero);
        $numero = preg_replace('/^(?:\+|00)?225(?=\d{10}$)/', '', $numero);

        return $numero === '' ? null : $numero;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $prefixes = $this->mobileSeulement ? '0[157]' : '(?:0[157]|2[157])';

        if (! is_string($value) || ! preg_match("/^{$prefixes}\d{8}$/D", $value)) {
            $fail($this->mobileSeulement
                ? 'Le champ « :attribute » doit être un numéro mobile de 10 chiffres commençant par 01, 05 ou 07.'
                : 'Le champ « :attribute » doit être un numéro de 10 chiffres commençant par 01, 05, 07, 21, 25 ou 27.');
        }
    }
}
