<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Politique de mot de passe de la plateforme (à garder identique à partials/password-checker.blade.php) :
 * 10 caractères minimum, minuscule, majuscule, chiffre, symbole, sans espace,
 * et sans contenir la partie locale de l'e-mail ni le nom de l'utilisateur.
 */
class StrongPassword implements ValidationRule
{
    public const MIN = 10;

    public function __construct(
        private ?string $email = null,
        private ?string $nom = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = (string) $value;
        $erreurs = [];

        if (mb_strlen($v) < self::MIN)          $erreurs[] = 'يجب أن تحتوي كلمة المرور على ' . self::MIN . ' أحرف على الأقل.';
        if (! preg_match('/[a-z]/', $v))         $erreurs[] = 'يجب أن تحتوي على حرف صغير (a-z) واحد على الأقل.';
        if (! preg_match('/[A-Z]/', $v))         $erreurs[] = 'يجب أن تحتوي على حرف كبير (A-Z) واحد على الأقل.';
        if (! preg_match('/\d/', $v))            $erreurs[] = 'يجب أن تحتوي على رقم واحد على الأقل.';
        if (! preg_match('/[^A-Za-z0-9\s]/u', $v)) $erreurs[] = 'يجب أن تحتوي على رمز خاص واحد على الأقل (مثل ! @ # $ %).';
        if (preg_match('/\s/u', $v))             $erreurs[] = 'يجب ألا تحتوي على مسافات.';

        $minuscule = mb_strtolower($v);
        $local = $this->email ? mb_strtolower(explode('@', $this->email)[0]) : null;
        if ($local && mb_strlen($local) >= 3 && str_contains($minuscule, $local)) {
            $erreurs[] = 'يجب ألا تحتوي على اسم بريدك الإلكتروني.';
        }
        $nom = $this->nom ? mb_strtolower(trim($this->nom)) : null;
        if ($nom && mb_strlen($nom) >= 3 && str_contains($minuscule, $nom)) {
            $erreurs[] = 'يجب ألا تحتوي على اسمك.';
        }

        foreach ($erreurs as $e) {
            $fail($e);
        }
    }
}
