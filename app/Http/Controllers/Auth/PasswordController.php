<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Rules\StrongPassword;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', new StrongPassword($request->user()->email, $request->user()->name, $request->user()->password)],
        ], [
            'current_password.required'         => 'كلمة المرور الحالية مطلوبة.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.required'                 => 'كلمة المرور الجديدة مطلوبة.',
            'password.confirmed'                => 'تأكيد كلمة المرور غير متطابق.',
            'password.different'                => 'يجب أن تختلف كلمة المرور الجديدة عن آخر كلمة مرور مستعملة.',
        ]);

        $request->user()->forceFill([
            'password'             => Hash::make($validated['password']),
            'must_change_password' => false,
            'password_changed_at'  => now(),
        ])->save();

        // Reconnexion obligatoire avec le nouveau mot de passe
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'تم تغيير كلمة المرور بنجاح. يرجى تسجيل الدخول بكلمة المرور الجديدة.');
    }
}
