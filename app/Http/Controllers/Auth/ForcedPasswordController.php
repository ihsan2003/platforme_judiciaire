<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Rules\StrongPassword;
use Illuminate\View\View;

/** Changement obligatoire du mot de passe à la première connexion. */
class ForcedPasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'different:current_password', new StrongPassword($user->email, $user->name)],
        ], [
            'current_password.required'         => 'كلمة المرور الحالية مطلوبة.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.required'                 => 'كلمة المرور الجديدة مطلوبة.',
            'password.confirmed'                => 'تأكيد كلمة المرور غير متطابق.',
            'password.different'                => 'يجب أن تختلف كلمة المرور الجديدة عن الحالية.',
        ]);

        $user->forceFill([
            'password'             => Hash::make($request->password),
            'must_change_password' => false,
        ])->save();

        // Reconnexion obligatoire avec le nouveau mot de passe
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'تم تغيير كلمة المرور بنجاح. يرجى تسجيل الدخول بكلمة المرور الجديدة.');
    }
}
