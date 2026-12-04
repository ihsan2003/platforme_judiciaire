@extends('layouts.app')

@section('title', 'ملف قضائي جديد')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
    <li class="breadcrumb-item"><a href="{{ route('dossiers.index') }}">الملفات</a></li>
    <li class="breadcrumb-item active">ملف جديد</li>
@endsection

@section('content')

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-folder-plus text-primary me-2"></i>إضافة ملف قضائي جديد
            </h4>
            <p class="text-muted small mb-0">قم بإدخال معلومات الملف بدقة لضمان المتابعة.</p>
        </div>
        <a href="{{ route('dossiers.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-right me-1"></i>العودة إلى القائمة
        </a>
    </div>

    <form action="{{ route('dossiers.store') }}" method="POST" id="dossierForm">
    @csrf

        <div class="row g-4">

            {{-- Informations principales --}}
            <div class="col-12 col-md-8">

                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-folder2-open me-2 text-primary"></i>
                            معلومات الملف الأساسية
                        </h6>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-3">

                            {{-- الشعبة --}}
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold small">
                                    الشعبة
                                    <span class="text-danger">*</span>
                                </label>

                                <select
                                    name="id_type_affaire"
                                    id="id_type_affaire"
                                    class="form-select @error('id_type_affaire') is-invalid @enderror"
                                    required
                                >
                                    <option value="" data-code="">— اختر الشعبة —</option>

                                    @foreach($typesAffaire as $type)
                                        <option
                                            value="{{ $type->id }}"
                                            data-code="{{ $type->code }}"
                                            @selected(old('id_type_affaire') == $type->id)
                                        >
                                            {{ $type->affaire }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('id_type_affaire')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- المحكمة (الدرجة الأولى) + رقم الملف بهذه المحكمة --}}
                            <div class="col-12">
                                <div class="p-3 bg-light rounded border">
                                    <div class="small fw-semibold mb-2">
                                        <i class="bi bi-bank me-1 text-primary"></i>
                                        المحكمة{{ $premierDegre ? ' — ' . $premierDegre->degre_juridiction : '' }}
                                        <span class="text-danger">*</span>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="small mb-1">الجهة</label>
                                            <select id="create_region" class="form-select form-select-sm">
                                                <option value="">— اختر الجهة —</option>
                                                @foreach($regions as $region)
                                                    <option value="{{ $region->id }}">{{ $region->region }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="small mb-1">الإقليم / العمالة</label>
                                            <select id="create_province" class="form-select form-select-sm" disabled>
                                                <option value="">— اختر الجهة أولاً —</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="small mb-1">الجماعة الترابية</label>
                                            <select id="create_commune" name="id_commune" class="form-select form-select-sm" disabled>
                                                <option value="">— اختر الإقليم أولاً —</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="small mb-1">المحكمة <span class="text-danger">*</span></label>
                                            <div class="position-relative" id="tribunal-combobox">
                                                <input type="text" id="create_tribunal_search"
                                                       class="form-control form-control-sm @error('id_tribunal') is-invalid @enderror"
                                                       placeholder="ابحث عن المحكمة واخترها..." autocomplete="off"
                                                       role="combobox" aria-expanded="false" aria-controls="create_tribunal_list">
                                                <input type="hidden" id="create_tribunal" name="id_tribunal" value="{{ old('id_tribunal') }}">
                                                <ul id="create_tribunal_list" class="list-group position-absolute w-100 shadow-sm d-none"
                                                    role="listbox" style="max-height:240px;overflow-y:auto;z-index:1050;"></ul>
                                            </div>
                                            @error('id_tribunal')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            <div class="invalid-feedback" id="tribunal-client-error">يرجى اختيار محكمة من القائمة.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="small mb-1">الغرفة</label>
                                            <select id="create_chambre" name="id_chambre"
                                                    class="form-select form-select-sm @error('id_chambre') is-invalid @enderror" disabled>
                                                <option value="">— اختر المحكمة أولاً —</option>
                                            </select>
                                            @error('id_chambre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="small fw-semibold mb-2">رقم الملف بالمحكمة</div>
                                <x-numero-dossier format="standard" :use-old="true" />
                                @error('numero_dossier_tribunal')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- موضوع النزاع --}}
                            <div class="col-12 mb-3">
                                <label for="objet_litige" class="form-label fw-semibold small">موضوع النزاع</label>
                                <textarea
                                    name="objet_litige"
                                    id="objet_litige"
                                    rows="3"
                                    class="form-control @error('objet_litige') is-invalid @enderror">{{ old('objet_litige') }}</textarea>
                                @error('objet_litige')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- الإجراء المتخذ من طرف المصلحة --}}
                            <div class="col-12 mb-3">
                                <label for="action_service" class="form-label fw-semibold small">الإجراء المتخذ من طرف المصلحة</label>
                                <textarea
                                    name="action_service"
                                    id="action_service"
                                    rows="3"
                                    class="form-control @error('action_service') is-invalid @enderror">{{ old('action_service') }}</textarea>
                                @error('action_service')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>
                    </div>
                </div>

            </div>

            {{-- Dates --}}
            <div class="col-12 col-md-4">

                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-calendar3 me-2 text-success"></i>
                            التواريخ
                        </h6>
                    </div>

                    <div class="card-body p-4">

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">
                                تاريخ فتح الملف
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="date"
                                name="date_ouverture"
                                class="form-control"
                                value="{{ old('date_ouverture', date('Y-m-d')) }}"
                                required>
                        </div>

                        <div>
                            <label class="form-label fw-semibold small">
                                تاريخ الإغلاق
                            </label>

                            <input
                                type="date"
                                name="date_cloture"
                                class="form-control"
                                value="{{ old('date_cloture') }}">
                        </div>

                    </div>

                </div>

                <div class="d-grid gap-2">

                    <button type="submit"
                            class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>
                        إنشاء الملف
                    </button>

                    <a href="{{ route('dossiers.index') }}"
                    class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg me-2"></i>
                        إلغاء
                    </a>

                </div>

            </div>

        </div>

    </form>

@endsection

@push('scripts')
    @vite('resources/js/numero-dossier.js')
    <script>
    /* Cascade Région > Province > Commune (indépendante du tribunal) */
    (function () {
        const selRegion   = document.getElementById('create_region');
        const selProvince = document.getElementById('create_province');
        const selCommune  = document.getElementById('create_commune');
        if (!selRegion || !selProvince || !selCommune) return;

        const reset = (sel, ph) => { sel.innerHTML = `<option value="">${ph}</option>`; sel.disabled = true; };
        const remplir = (sel, items, ph, label) => {
            sel.innerHTML = `<option value="">${ph}</option>` +
                items.map(i => `<option value="${i.id}">${i[label]}</option>`).join('');
            sel.disabled = false;
        };

        selRegion.addEventListener('change', async function () {
            reset(selProvince, '— جاري التحميل... —');
            reset(selCommune, '— اختر الإقليم أولاً —');
            if (!this.value) { reset(selProvince, '— اختر الجهة أولاً —'); return; }
            try {
                const data = await (await fetch(`/api/regions/${this.value}/provinces`)).json();
                remplir(selProvince, data, '— اختر الإقليم —', 'province');
            } catch { reset(selProvince, '— خطأ —'); }
        });

        selProvince.addEventListener('change', function () {
            reset(selCommune, '— جاري التحميل... —');
            if (!this.value) { reset(selCommune, '— اختر الإقليم أولاً —'); return; }
            fetch(`/api/provinces/${this.value}/communes`).then(r => r.json()).then(data => {
                if (!data.length) { reset(selCommune, '— لا توجد جماعات لهذا الإقليم —'); return; }
                remplir(selCommune, data, '— اختر الجماعة —', 'commune');
            }).catch(() => reset(selCommune, '— خطأ —'));
        });
    })();

    /* Tribunal : champ de recherche + sélection (indépendant de la province / commune) */
    (function () {
        const tribunaux  = @json($tribunaux);
        const input      = document.getElementById('create_tribunal_search');
        const hidden     = document.getElementById('create_tribunal');
        const list       = document.getElementById('create_tribunal_list');
        const selChambre = document.getElementById('create_chambre');
        const errClient  = document.getElementById('tribunal-client-error');
        if (!input || !hidden || !list) return;

        // Normalisation arabe : sans tashkil, variantes de l'alif et ى/ي, ة/ه
        const norm = s => (s || '').toString().toLowerCase()
            .replace(/[\u064B-\u0652\u0640]/g, '')
            .replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه')
            .replace(/\s+/g, ' ').trim();
        const esc = s => (s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        let actifs = [];
        let index  = -1;

        const reset = (sel, ph) => { sel.innerHTML = `<option value="">${ph}</option>`; sel.disabled = true; };
        async function chargerChambres(idTribunal, preselect = '') {
            if (!selChambre) return;
            if (!idTribunal) { reset(selChambre, '— اختر المحكمة أولاً —'); return; }
            reset(selChambre, '— جاري التحميل... —');
            try {
                const data = await (await fetch(`/api/tribunaux/${idTribunal}/chambres`)).json();
                if (!data.length) { reset(selChambre, '— لا توجد غرف لهذه المحكمة —'); return; }
                selChambre.innerHTML = '<option value="">— بدون غرفة —</option>' +
                    data.map(i => `<option value="${i.id}">${esc(i.chambre)}</option>`).join('');
                selChambre.disabled = false;
                if (preselect) selChambre.value = preselect;
            } catch { reset(selChambre, '— خطأ —'); }
        }

        function afficher() {
            const q = norm(input.value);
            actifs = tribunaux.filter(t => !q || norm(t.nom).includes(q) || norm(t.province).includes(q));
            index = actifs.length ? 0 : -1;
            list.innerHTML = actifs.length
                ? actifs.map((t, i) => `<li class="list-group-item list-group-item-action py-1 small${i === index ? ' active' : ''}"
                        role="option" data-i="${i}" style="cursor:pointer;">
                        ${esc(t.nom)}${t.province ? ` <span class="${i === index ? '' : 'text-muted'}">— ${esc(t.province)}</span>` : ''}</li>`).join('')
                : '<li class="list-group-item py-1 small text-muted">لا توجد نتائج</li>';
            list.classList.remove('d-none');
            input.setAttribute('aria-expanded', 'true');
        }
        function masquer() { list.classList.add('d-none'); input.setAttribute('aria-expanded', 'false'); }
        function surligner() {
            list.querySelectorAll('[data-i]').forEach((li, i) => {
                li.classList.toggle('active', i === index);
                if (i === index) li.scrollIntoView({ block: 'nearest' });
            });
        }
        function choisir(t) {
            input.value  = t.nom;
            hidden.value = t.id;
            input.classList.remove('is-invalid');
            errClient.style.display = 'none';
            masquer();
            chargerChambres(t.id);
        }

        input.addEventListener('focus', afficher);
        input.addEventListener('input', function () {
            // Toute modification du texte invalide la sélection précédente
            if (hidden.value) { hidden.value = ''; chargerChambres(''); }
            afficher();
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (list.classList.contains('d-none')) afficher(); else { index = Math.min(index + 1, actifs.length - 1); surligner(); } }
            else if (e.key === 'ArrowUp') { e.preventDefault(); index = Math.max(index - 1, 0); surligner(); }
            else if (e.key === 'Enter') { if (!list.classList.contains('d-none') && actifs[index]) { e.preventDefault(); choisir(actifs[index]); } }
            else if (e.key === 'Escape') { masquer(); }
        });
        list.addEventListener('mousedown', function (e) {
            const li = e.target.closest('[data-i]');
            if (li) { e.preventDefault(); choisir(actifs[+li.dataset.i]); }
        });
        input.addEventListener('blur', function () {
            masquer();
            // Texte saisi sans sélection : on le vide pour éviter toute ambiguïté
            if (!hidden.value) input.value = '';
        });

        // Valeur précédente (erreur de validation) ou sélection existante
        if (hidden.value) {
            const t = tribunaux.find(x => String(x.id) === String(hidden.value));
            if (t) { input.value = t.nom; chargerChambres(t.id, @json(old('id_chambre'))); }
        } else {
            reset(selChambre, '— اختر المحكمة أولاً —');
        }

        // Le tribunal est obligatoire : bloque l'envoi tant qu'aucun choix n'est fait dans la liste
        input.closest('form')?.addEventListener('submit', function (e) {
            if (!hidden.value) {
                e.preventDefault();
                input.classList.add('is-invalid');
                errClient.style.display = 'block';
                input.focus();
            }
        });
    })();
    </script>
@endpush

@push('styles')
<style>
    .form-control:focus, .form-select:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.1); }
</style>
@endpush
