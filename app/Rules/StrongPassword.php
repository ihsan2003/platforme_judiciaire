<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Politique de mot de passe de la plateforme (à garder identique à partials/password-checker.blade.php) :
 *  - 12 caractères minimum ; majuscule, minuscule, chiffre et caractère spécial ; sans espace ;
 *  - ne contient pas « Entraide », un nom de province/préfecture, l'e-mail ni le nom de l'utilisateur ;
 *  - différent du dernier mot de passe utilisé (hash actuel de l'utilisateur).
 */
class StrongPassword implements ValidationRule
{
    public const MIN = 12;
    public const MOT_INTERDIT = 'entraide';

    public function __construct(
        private ?string $email = null,
        private ?string $nom = null,
        private ?string $ancienHash = null,
    ) {}

    /** Noms des provinces / préfectures (minuscules), mis en cache. */
    public static function provinces(): array
    {
        return Cache::remember('provinces_interdites_mdp', 3600, fn () => DB::table('provinces')
            ->pluck('province')
            ->map(fn ($p) => mb_strtolower(trim((string) $p)))
            ->filter(fn ($p) => mb_strlen($p) >= 3)
            ->unique()->values()->all());
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = (string) $value;
        $erreurs = [];

        if (mb_strlen($v) < self::MIN)            $erreurs[] = 'يجب أن تحتوي كلمة المرور على ' . self::MIN . ' حرفاً على الأقل.';
        if (! preg_match('/[a-z]/', $v))           $erreurs[] = 'يجب أن تحتوي على حرف صغير (a-z) واحد على الأقل.';
        if (! preg_match('/[A-Z]/', $v))           $erreurs[] = 'يجب أن تحتوي على حرف كبير (A-Z) واحد على الأقل.';
        if (! preg_match('/\d/', $v))              $erreurs[] = 'يجب أن تحتوي على رقم واحد على الأقل.';
        if (! preg_match('/[^A-Za-z0-9\s]/u', $v)) $erreurs[] = 'يجب أن تحتوي على رمز خاص واحد على الأقل (مثل ! @ # $ %).';
        if (preg_match('/\s/u', $v))               $erreurs[] = 'يجب ألا تحتوي على مسافات.';

        $minuscule = mb_strtolower($v);

        if (str_contains($minuscule, self::MOT_INTERDIT)) {
            $erreurs[] = 'يجب ألا تحتوي على كلمة « Entraide ».';
        }
        foreach (self::provinces() as $province) {
            if (str_contains($minuscule, $province)) {
                $erreurs[] = 'يجب ألا تحتوي على اسم إقليم أو عمالة.';
                break;
            }
        }

        $local = $this->email ? mb_strtolower($this->email) : null;
        if ($local && (str_contains($minuscule, $local) || (mb_strlen($loc = explode('@', $local)[0]) >= 3 && str_contains($minuscule, $loc)))) {
            $erreurs[] = 'يجب ألا تحتوي على بريدك الإلكتروني.';
        }
        $nom = $this->nom ? mb_strtolower(trim($this->nom)) : null;
        if ($nom && mb_strlen($nom) >= 3 && str_contains($minuscule, $nom)) {
            $erreurs[] = 'يجب ألا تحتوي على اسمك.';
        }

        if ($this->ancienHash && Hash::check($v, $this->ancienHash)) {
            $erreurs[] = 'يجب أن تختلف كلمة المرور الجديدة عن آخر كلمة مرور مستعملة.';
        }

        foreach ($erreurs as $e) {
            $fail($e);
        }
    }
}
