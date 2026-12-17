<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>تغيير كلمة المرور — المنصة القانونية</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    @vite('resources/css/login.css')
</head>
<body>
<div class="page">

    <div class="panel-left">
        <div class="deco-ring deco-ring-1"></div>
        <div class="deco-ring deco-ring-2"></div>
        <div class="deco-ring deco-ring-3"></div>
        <div class="brand-content">
            <div class="brand-icon"><i class="bi bi-shield-lock"></i></div>
            <p class="brand-sub">التعاون الوطني</p>
            <h1 class="brand-title">تأمين الحساب</h1>
            <div class="divider-gold"></div>
            <p class="brand-quote">
                « لأسباب أمنية، يجب تغيير كلمة المرور المؤقتة قبل متابعة استعمال المنصة. »
            </p>
        </div>
    </div>

    <div class="panel-right">
        <div class="form-card">

            <div class="top-logo">
                <img src="{{ asset('images/logo.png') }}" alt="الشعار">
            </div>

            <div class="alert-session">
                <i class="bi bi-info-circle"></i>
                هذه أول زيارة لك : يرجى اختيار كلمة مرور جديدة، ثم ستتم إعادة توجيهك لتسجيل الدخول من جديد.
            </div>

            <form method="POST" action="{{ route('password.force.update') }}">
                @csrf
                @method('PUT')

                @foreach([
                    ['current_password', 'كلمة المرور الحالية (المؤقتة)', 'current-password'],
                    ['password', 'كلمة المرور الجديدة', 'new-password'],
                    ['password_confirmation', 'تأكيد كلمة المرور الجديدة', 'new-password'],
                ] as [$nom, $libelle, $auto])
                    <div class="field">
                        <label for="{{ $nom }}">{{ $libelle }}</label>
                        <div class="input-wrap has-toggle">
                            <input id="{{ $nom }}" type="password" name="{{ $nom }}" autocomplete="{{ $auto }}"
                                   required @if($loop->first) autofocus @endif>
                            <i class="bi bi-lock"></i>
                            <button type="button" class="toggle-password" tabindex="-1"
                                    aria-label="إظهار/إخفاء كلمة المرور" onclick="togglePwd('{{ $nom }}', this)">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        @error($nom)
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                        @if($nom === 'password')
                            @include('partials.password-checker', ['pwd' => 'password', 'confirm' => 'password_confirmation', 'current' => 'current_password', 'email' => auth()->user()->email, 'nom' => auth()->user()->name])
                        @endif
                    </div>
                @endforeach

                <button type="submit" class="btn-submit">
                    <i class="bi bi-check-circle"></i>
                    تغيير كلمة المرور
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center mt-3">
                @csrf
                <button type="submit" class="btn btn-link btn-sm text-muted">تسجيل الخروج</button>
            </form>

            <div class="form-footer">
                <strong> التعاون الوطني © {{ date('Y') }}</strong>
                — جميع الحقوق محفوظة
            </div>
        </div>
    </div>
</div>
</body>
</html>
