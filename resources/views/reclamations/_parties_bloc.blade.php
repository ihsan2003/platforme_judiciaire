{{--
    Bloc « أطراف الشكاية » (création et modification) : المشتكي et الطرف الآخر sont des PARTIES.
    Chaque champ est une recherche dans la table parties ; si la partie est introuvable, on la crée en
    saisissant ses informations. Le type du المشتكي est propre à la réclamation.
    Variables : $parties, $typesReclamant, $institution, $reclamation (facultative)
--}}
@php
    $rec = $reclamation ?? null;
    $colParty = $colParties ?? 'col-md-6'; // pleine largeur (col-12) dans la page de modification
    $defautReclamant = (! $rec && ! old('nom_partie_reclamant')) ? $institution?->id : null; // l'institution est généralement le المشتكي

    $champs = [
        'reclamant' => [
            'label' => 'المشتكي', 'requis' => true,
            'id'    => old('id_partie_reclamant', $rec?->id_partie_reclamant ?? $defautReclamant),
            'nom'   => old('nom_partie_reclamant'),
        ],
        'contre' => [
            'label' => 'الطرف الآخر', 'requis' => false,
            'id'    => old('id_partie_contre', $rec?->id_partie_contre),
            'nom'   => old('nom_partie_contre'),
        ],
    ];
@endphp

<div class="row g-3">
    @foreach($champs as $suf => $c)
        <div class="{{ $colParty }}">
            <label class="form-label fw-semibold small">
                {{ $c['label'] }}
                <span class="text-danger {{ $c['requis'] ? '' : 'd-none' }}" id="etoile-{{ $suf }}">*</span>
            </label>
            <select id="partie-select-{{ $suf }}"
                    class="form-select @error("nom_partie_{$suf}") is-invalid @enderror @error("id_partie_{$suf}") is-invalid @enderror">
                <option value=""></option>
                @foreach($parties as $p)
                    <option value="{{ $p->id }}" @selected((string) $c['id'] === (string) $p->id)>{{ $p->nom_partie }}</option>
                @endforeach
            </select>
            <input type="hidden" name="id_partie_{{ $suf }}"  id="id_partie_{{ $suf }}_hidden"  value="{{ $c['id'] }}">
            <input type="hidden" name="nom_partie_{{ $suf }}" id="nom_partie_{{ $suf }}_hidden" value="{{ $c['nom'] }}">
            @error("nom_partie_{$suf}")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @error("id_partie_{$suf}")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    @endforeach

    {{-- نوع المشتكي (propre à la réclamation) --}}
    <div class="{{ $colParty }}">
        <label for="id_type_reclamant" class="form-label fw-semibold small">
            نوع المشتكي <span class="text-danger">*</span>
        </label>
        <select name="id_type_reclamant" id="id_type_reclamant"
                class="form-select @error('id_type_reclamant') is-invalid @enderror" required>
            <option value="">— اختر —</option>
            @foreach($typesReclamant as $type)
                <option value="{{ $type->id }}" @selected(old('id_type_reclamant', $rec?->id_type_reclamant) == $type->id)>
                    {{ $type->type_reclamant }}
                </option>
            @endforeach
        </select>
        @error('id_type_reclamant')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Informations d'une partie introuvable dans la liste --}}
    @foreach($champs as $suf => $c)
        <div id="bloc-nouvelle-{{ $suf }}" class="col-12 d-none">
            <div class="row g-2 border rounded-3 p-2 bg-light">
                <div class="col-12">
                    <div class="alert alert-warning small py-2 mb-1">
                        <i class="bi bi-person-plus ms-1"></i>
                        {{ $c['label'] }} غير موجود في قائمة الأطراف : أدخل معلوماته ليتم تسجيله.
                    </div>
                </div>
                <div class="col-sm-4">
                    <label class="form-label fw-semibold small">نوع الشخص</label>
                    <select name="type_personne_{{ $suf }}" class="form-select form-select-sm">
                        <option value="ذاتي"    @selected(old("type_personne_{$suf}", 'ذاتي') === 'ذاتي')>شخص ذاتي</option>
                        <option value="اعتباري" @selected(old("type_personne_{$suf}") === 'اعتباري')>شخص اعتباري</option>
                    </select>
                </div>
                <div class="col-sm-4">
                    <label class="form-label fw-semibold small">الهاتف</label>
                    <input type="text" name="telephone_{{ $suf }}" dir="ltr" placeholder="06XXXXXXXX"
                           class="form-control form-control-sm @error("telephone_{$suf}") is-invalid @enderror"
                           value="{{ old("telephone_{$suf}") }}">
                    @error("telephone_{$suf}")<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-sm-4">
                    <label class="form-label fw-semibold small">البريد الإلكتروني</label>
                    <input type="email" name="email_{{ $suf }}" dir="ltr"
                           class="form-control form-control-sm @error("email_{$suf}") is-invalid @enderror"
                           value="{{ old("email_{$suf}") }}">
                    @error("email_{$suf}")<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">العنوان</label>
                    <textarea name="adresse_{{ $suf }}" rows="2" class="form-control form-control-sm">{{ old("adresse_{$suf}") }}</textarea>
                </div>
            </div>
        </div>
    @endforeach
</div>

@push('scripts')
<script>
(function () {
    const idsParties  = new Set(@json($parties->pluck('id')->map(fn ($i) => (string) $i)));
    const idsInstitution = new Set(@json($parties->where('est_entraide', true)->pluck('id')->map(fn ($i) => (string) $i)));

    function brancher(suffixe) {
        const champId  = document.getElementById(`id_partie_${suffixe}_hidden`);
        const champNom = document.getElementById(`nom_partie_${suffixe}_hidden`);
        const blocNouv = document.getElementById(`bloc-nouvelle-${suffixe}`);

        const ts = new TomSelect(`#partie-select-${suffixe}`, {
            create: input => ({ value: input, text: input }),
            persist: false,
            maxOptions: 1000,
            placeholder: 'ابحث عن طرف موجود أو اكتب اسما جديدا...',
            render: {
                option_create: (data, escape) => `<div class="create">➕ إضافة طرف جديد باسم "${escape(data.input)}"</div>`,
                no_results: () => '<div class="no-results">لا توجد نتائج</div>',
            },
            onItemAdd(value) {
                const existe = idsParties.has(String(value));
                champId.value  = existe ? value : '';
                champNom.value = existe ? '' : value;
                blocNouv.classList.toggle('d-none', existe);
                document.dispatchEvent(new CustomEvent('parties:change'));
            },
            onItemRemove() {
                champId.value = champNom.value = '';
                blocNouv.classList.add('d-none');
                document.dispatchEvent(new CustomEvent('parties:change'));
            },
        });

        // Retour après erreur de validation : nouvelle partie saisie mais non enregistrée
        if (!champId.value && champNom.value) {
            ts.addOption({ value: champNom.value, text: champNom.value });
            ts.setValue(champNom.value, true);
            blocNouv.classList.remove('d-none');
        }
        return ts;
    }

    const tsReclamant = brancher('reclamant');
    const tsContre    = brancher('contre');

    // Exposé pour le bloc « dossier » (صفة المشتكي par défaut)
    window.reclamantEstInstitution = () => idsInstitution.has(String(document.getElementById('id_partie_reclamant_hidden').value));
})();
</script>
@endpush
