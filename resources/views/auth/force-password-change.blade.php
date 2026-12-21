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
    <style>
        /* Page compacte : tout tient dans l'écran à 100 %, et défilement possible si l'écran est vraiment petit */
        html, body { overflow: auto; height: auto; }
        .page { height: auto; min-height: 100vh; }
        .panel-right { padding: 1rem 1.5rem; }
        .form-card { max-width: 440px; }
        .top-logo { margin-bottom: .8rem; }   /* logo à sa taille normale (140 px) ; seule la marge est réduite */
        .btn-logout{display:inline-flex;align-items:center;gap:.4rem;padding:.4rem 1.1rem;border:1.5px solid #dde3eb;border-radius:999px;
                    background:#fff;color:#6b7785;font-family:'Cairo',sans-serif;font-size:.8rem;font-weight:600;cursor:pointer;transition:.2s}
        .btn-logout:hover{border-color:#c0392b;color:#c0392b;background:rgba(192,57,43,.06)}
        .field { margin-bottom: .7rem; }
        .field label { margin-bottom: .25rem; }
        .input-wrap input { padding-top: .5rem; padding-bottom: .5rem; }
        .btn-submit { padding: .65rem; margin-top: .6rem; }
        .form-footer { margin-top: .8rem; }
        .panel-right { position: relative; }
        .logout-corner { position: absolute; top: 1rem; left: 1.25rem; margin: 0; }
        .welcome{margin-bottom:.6rem;text-align:center}
        .welcome h2{font-size:1.15rem;font-weight:700;margin:0 0 .25rem;color:#1b2a41}
        .welcome p{font-size:.78rem;color:#6b7785;margin:0;line-height:1.7}
        .steps{display:flex;align-items:center;justify-content:center;gap:.4rem;margin:0 0 .8rem;font-size:.7rem}
        .step{display:flex;flex-direction:column;align-items:center;gap:.25rem;color:#9aa5b1;min-width:84px;text-align:center}
        .step b{width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;
                background:#e5e9ee;color:#7b8794;font-size:.8rem}
        .step.done{color:#198754}.step.done b{background:#198754;color:#fff}
        .step.active{color:#1b2a41;font-weight:700}.step.active b{background:#c9a24d;color:#fff;box-shadow:0 0 0 4px rgba(201,162,77,.25)}
        .step-line{flex:0 0 28px;height:2px;background:#e5e9ee;margin-bottom:1rem}
        .step-line.done{background:#198754}
        .brand-tips{list-style:none;padding:0;margin:1.2rem 0 0;text-align:right;font-size:.85rem;line-height:2;color:rgba(255,255,255,.85)}
        .brand-tips li i{color:#c9a24d;margin-inline-end:.5rem}
    </style>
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
            <ul class="brand-tips">
                <li><i class="bi bi-person-lock"></i>كلمة المرور شخصية، لا تشاركها مع أي أحد</li>
                <li><i class="bi bi-eye-slash"></i>لا تدوّنها في مكان ظاهر</li>
                <li><i class="bi bi-arrow-repeat"></i>لا تستعمل كلمة مرور سبق استعمالها في موقع آخر</li>
                <li><i class="bi bi-magic"></i>يمكنك اقتراح كلمة مرور قوية بنقرة واحدة</li>
            </ul>
        </div>
    </div>

    <div class="panel-right">
        <form method="POST" action="{{ route('logout') }}" class="logout-corner">
            @csrf
            <button type="submit" class="btn-logout"><i class="bi bi-box-arrow-right"></i>تسجيل الخروج</button>
        </form>

        <div class="form-card">

            <div class="top-logo">
                <img src="{{ asset('images/logo.png') }}" alt="الشعار">
            </div>

            <div class="welcome">
                <h2>مرحباً {{ auth()->user()->name }}</h2>
                @if(!empty($expire))
                    <p>انتهت صلاحية كلمة مرورك (تجديد إلزامي كل 6 أشهر) : اختر كلمة مرور جديدة للمتابعة.</p>
                @else
                    <p>هذه أول زيارة لك : اختر كلمة مرور خاصة بك تعوّض كلمة المرور المؤقتة.</p>
                @endif
            </div>

            <div class="steps" aria-label="مراحل التفعيل">
                <div class="step done"><b><i class="bi bi-check-lg"></i></b>تسجيل الدخول</div>
                <div class="step-line done"></div>
                <div class="step active"><b>2</b>كلمة مرور جديدة</div>
                <div class="step-line"></div>
                <div class="step"><b>3</b>إعادة الدخول</div>
            </div>

            <form method="POST" action="{{ route('password.force.update') }}">
                @csrf
                @method('PUT')

                @foreach([
                    ['current_password', !empty($expire) ? 'كلمة المرور الحالية' : 'كلمة المرور المؤقتة', 'current-password'],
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


            <div class="form-footer">
                <strong> التعاون الوطني © {{ date('Y') }}</strong>
                — جميع الحقوق محفوظة
            </div>

        </div>
    </div>
</div>
</body>
</html>
