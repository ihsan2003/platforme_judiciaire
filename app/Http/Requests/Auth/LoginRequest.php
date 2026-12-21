<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_TENTATIVES = 5;
    private const DUREE_VERROUILLAGE = 900;   // 15 minutes

    /**
     * التحقق من صلاحية تنفيذ الطلب.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * قواعد التحقق من صحة بيانات تسجيل الدخول.
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * رسائل التحقق باللغة العربية.
     */
    public function messages(): array
    {
        return [
            'email.required' =>
                'البريد الإلكتروني إلزامي.',

            'email.string' =>
                'يجب أن يكون البريد الإلكتروني نصاً.',

            'email.email' =>
                'يرجى إدخال عنوان بريد إلكتروني صحيح.',

            'password.required' =>
                'كلمة المرور إلزامية.',

            'password.string' =>
                'يجب أن تكون كلمة المرور نصاً.',
        ];
    }

    /**
     * محاولة التحقق من بيانات تسجيل الدخول.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(
            $this->only('email', 'password'),
            $this->boolean('remember')
        )) {
            // 5 échecs dans la fenêtre de 15 min → compte verrouillé 15 min à partir du 5e échec
            RateLimiter::hit($this->throttleKey(), self::DUREE_VERROUILLAGE);
            if (RateLimiter::attempts($this->throttleKey()) >= self::MAX_TENTATIVES) {
                RateLimiter::clear($this->throttleKey());
                Cache::put($this->lockKey(), now()->addSeconds(self::DUREE_VERROUILLAGE)->timestamp, self::DUREE_VERROUILLAGE);
                $this->ensureIsNotRateLimited();
            }

            throw ValidationException::withMessages([
                'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Cache::forget($this->lockKey());
    }

    /**
     * التحقق من عدم تجاوز الحد المسموح لمحاولات تسجيل الدخول.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $finVerrouillage = Cache::get($this->lockKey());
        if (! $finVerrouillage || $finVerrouillage <= now()->timestamp) {
            return;
        }

        event(new Lockout($this));

        $reste = max(1, $finVerrouillage - now()->timestamp);
        $temps = sprintf('%02d:%02d', intdiv($reste, 60), $reste % 60);

        // Permet à la page de connexion d'afficher un compte à rebours en direct
        session()->flash('lock_seconds', $reste);   // secondes restantes (évite tout décalage d'horloge)

        throw ValidationException::withMessages([
            'email' => "تم قفل الحساب مؤقتاً بسبب تجاوز " . self::MAX_TENTATIVES . " محاولات فاشلة. الوقت المتبقي لفك القفل : {$temps}",
        ]);
    }

    /**
     * إنشاء المفتاح المستخدم لتحديد عدد محاولات تسجيل الدخول.
     */
    public function throttleKey(): string
    {
        // Par compte (adresse e-mail), indépendamment de l'adresse IP
        return Str::transliterate(Str::lower($this->string('email')));
    }

    private function lockKey(): string
    {
        return 'login-lock:' . $this->throttleKey();
    }
}