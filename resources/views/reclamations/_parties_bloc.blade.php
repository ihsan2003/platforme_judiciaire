{{--
    Bloc « أطراف الشكاية » (création et modification), même principe que l'ajout d'une partie à un dossier :
    1. on RECHERCHE d'abord la partie (nom ou رقم التعريف) dans la table parties ;
    2. la صفة est donnée par le champ : المشتكي = المدعي, المشتكى عليه = المدعى عليه ;
    3. si la partie est introuvable, on renseigne ses informations pour l'ajouter.
    La فئة (شركة, مرفق عمومي, مرتفق…) est un attribut de la PARTIE (parties.id_categorie_partie).
    Variables : $categories, $institution, $reclamation (facultative), $colParties (facultative)
--}}
@php
    $rec = $reclamation ?? null;
    $colParty = $colParties ?? 'col-md-6'; // pleine largeur (col-12) dans la page de modification

    // En création, l'institution est généralement le المشتكي : présélectionnée
    $defautReclamant = (! $rec && ! old('nom_partie_reclamant') && ! old('id_partie_reclamant')) ? $institution?->id : null;

    $champs = [
        'reclamant' => [
            'label' => 'المشتكي', 'role' => 'المدعي', 'requis' => true,
            'id'    => old('id_partie_reclamant', $rec?->id_partie_reclamant ?? $defautReclamant),
        ],
        'contre' => [
            'label' => 'المشتكى عليه', 'role' => 'المدعى عليه', 'requis' => false, // obligatoire pour les شكايات القضائية (étoile gérée en JS)
            'id'    => old('id_partie_contre', $rec?->id_partie_contre),
        ],
    ];
@endphp

<div class="row g-3">
    @foreach($champs as $suf => $c)
        @php
            $selection = $c['id'] ? \App\Models\Partie::find($c['id']) : null;
            $nouvelle  = ! $selection && old("nom_partie_{$suf}");
            $selCategorie = old("id_categorie_{$suf}", $selection?->id_categorie_partie);
            // فئة : visible pour une partie nouvelle, ou existante mais sans catégorie
            $montrerCategorie = $nouvelle || ($selection && ! $selection->id_categorie_partie);
        @endphp
        <div class="{{ $colParty }}" data-partie-bloc="{{ $suf }}">
            <div class="p-3 rounded-3 border bg-light h-100">
                <label class="form-label fw-semibold small mb-2">
                    {{ $c['label'] }} <span class="text-muted fw-normal">({{ $c['role'] }})</span>
                    <span class="text-danger {{ $c['requis'] ? '' : 'd-none' }}" id="etoile-{{ $suf }}">*</span>
                </label>

                {{-- Recherche d'une partie existante --}}
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control" data-role="recherche" autocomplete="off"
                           placeholder="البحث عن طرف موجود مسبقاً (الاسم أو رقم التعريف)">
                    <button class="btn btn-outline-secondary" type="button" data-role="nouveau">
                        <i class="bi bi-plus-lg me-1"></i>طرف جديد
                    </button>
                </div>
                <div class="list-group mt-1 shadow-sm" data-role="resultats"
                     style="display:none;max-height:220px;overflow-y:auto;position:relative;z-index:1060"></div>

                {{-- Partie choisie --}}
                <div class="alert alert-success py-2 px-3 mt-2 small mb-0 {{ $selection ? '' : 'd-none' }}" data-role="bandeau">
                    <i class="bi bi-check-circle me-1"></i>
                    <strong data-role="bandeau-nom">{{ $selection?->nom_partie }}{{ $selection?->identifiant_unique ? ' ('.$selection->identifiant_unique.')' : '' }}</strong>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border me-1" data-role="bandeau-categorie">{{ $selection?->categorie?->categorie_partie }}</span>
                    <a href="#" class="me-2 text-danger small" data-role="changer">(تغيير)</a>
                </div>

                <input type="hidden" name="id_partie_{{ $suf }}" data-role="id" value="{{ $selection?->id }}">
                @error("id_partie_{$suf}")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @error("nom_partie_{$suf}")<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                {{-- فئة الطرف : partie nouvelle, ou existante sans catégorie --}}
                <div class="mt-2 {{ $montrerCategorie ? '' : 'd-none' }}" data-role="categorie">
                    <label class="form-label fw-semibold small">
                        فئة الطرف (نوع المشتكي)
                        @if($suf === 'reclamant')<span class="text-danger">*</span>@endif
                    </label>
                    <select name="id_categorie_{{ $suf }}" class="form-select form-select-sm @error("id_categorie_{$suf}") is-invalid @enderror">
                        <option value="">— اختر —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) $selCategorie === (string) $cat->id)>{{ $cat->categorie_partie }}</option>
                        @endforeach
                    </select>
                    @error("id_categorie_{$suf}")<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                {{-- Informations : seulement pour une partie introuvable --}}
                <div class="row g-2 mt-1 {{ $nouvelle ? '' : 'd-none' }}" data-role="champs">
                    <div class="col-12">
                        <div class="alert alert-warning small py-2 mb-1">
                            <i class="bi bi-person-plus ms-1"></i>
                            طرف غير موجود : أدخل معلوماته ليتم تسجيله.
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-semibold small">رقم التعريف</label>
                        <input type="text" name="identifiant_{{ $suf }}" class="form-control form-control-sm"
                               value="{{ old("identifiant_{$suf}") }}">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-semibold small">الاسم / التسمية الاجتماعية <span class="text-danger">*</span></label>
                        <input type="text" name="nom_partie_{{ $suf }}" data-role="nom" class="form-control form-control-sm"
                               value="{{ old("nom_partie_{$suf}") }}">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label fw-semibold small">نوع الشخص</label>
                        <select name="type_personne_{{ $suf }}" class="form-select form-select-sm">
                            <option value="ذاتي"    @selected(old("type_personne_{$suf}", 'ذاتي') === 'ذاتي')>ذاتي</option>
                            <option value="اعتباري" @selected(old("type_personne_{$suf}") === 'اعتباري')>اعتباري</option>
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
        </div>
    @endforeach

</div>

@push('scripts')
<script>
(function () {
    const URL_RECHERCHE = @json(route('reclamations.parties.search'));
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.querySelectorAll('[data-partie-bloc]').forEach(function (bloc) {
        const q = (r) => bloc.querySelector(`[data-role="${r}"]`);
        const input = q('recherche'), liste = q('resultats'), bandeau = q('bandeau'), bandeauNom = q('bandeau-nom');
        const champId = q('id'), champs = q('champs'), champNom = q('nom');
        const blocCategorie = q('categorie'), bandeauCategorie = q('bandeau-categorie');
        const selCategorie = blocCategorie.querySelector('select');
        let timer = null;

        const fermer = () => { liste.style.display = 'none'; liste.innerHTML = ''; };

        function viderChamps() {
            champs.querySelectorAll('input:not([type=hidden]), textarea').forEach(el => { el.value = ''; });
            const type = champs.querySelector('select'); if (type) type.selectedIndex = 0;
        }

        function choisir(p) {            // partie existante
            champId.value = p.id;
            viderChamps();
            champs.classList.add('d-none');
            bandeauNom.textContent = p.nom_partie + (p.identifiant_unique ? ` (${p.identifiant_unique})` : '');
            // Sa catégorie est déjà connue ? sinon on propose de la renseigner
            const connue = !!p.id_categorie_partie;
            const nomCat = connue ? (Array.from(selCategorie.options).find(o => o.value == p.id_categorie_partie)?.text ?? '') : '';
            bandeauCategorie.textContent = nomCat;
            selCategorie.value = '';
            blocCategorie.classList.toggle('d-none', connue);
            bandeau.classList.remove('d-none');
            fermer(); input.value = '';
        }

        function nouvelle(nom) {         // partie introuvable : on saisit ses informations
            champId.value = '';
            bandeau.classList.add('d-none');
            viderChamps();
            champs.classList.remove('d-none');
            bandeauCategorie.textContent = '';
            selCategorie.value = '';
            blocCategorie.classList.remove('d-none');
            if (nom) champNom.value = nom;
            fermer(); input.value = '';
            champNom.focus();
        }

        function rendre(parties, terme) {
            liste.innerHTML = '';
            parties.forEach(p => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'list-group-item list-group-item-action py-2 px-3 text-end';
                b.innerHTML = `<div class="fw-semibold small">${esc(p.nom_partie)}</div>
                    <div class="text-muted" style="font-size:.75rem"><span class="font-monospace">${esc(p.identifiant_unique)}</span></div>`;
                b.addEventListener('click', () => choisir(p));
                liste.appendChild(b);
            });
            if (!parties.length) {
                const info = document.createElement('div');
                info.className = 'list-group-item py-2 px-3 text-muted small text-end';
                info.textContent = 'لم يتم العثور على أي طرف.';
                liste.appendChild(info);
            }
            const creer = document.createElement('button');
            creer.type = 'button';
            creer.className = 'list-group-item list-group-item-action py-2 px-3 text-primary text-end';
            creer.innerHTML = `<i class="bi bi-plus-circle me-1"></i>إنشاء « ${esc(terme)} »`;
            creer.addEventListener('click', () => nouvelle(terme));
            liste.appendChild(creer);
            liste.style.display = 'block';
        }

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const terme = input.value.trim();
            if (terme.length < 2) { fermer(); return; }
            timer = setTimeout(async () => {
                try {
                    const res = await fetch(`${URL_RECHERCHE}?q=${encodeURIComponent(terme)}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    if (!res.ok) throw new Error();
                    rendre(await res.json(), terme);
                } catch (e) {}
            }, 280);
        });

        document.addEventListener('click', e => { if (!bloc.contains(e.target)) fermer(); });
        q('nouveau').addEventListener('click', () => nouvelle(''));
        q('changer').addEventListener('click', e => {
            e.preventDefault();
            champId.value = '';
            bandeau.classList.add('d-none');
            blocCategorie.classList.add('d-none');
            input.focus();
        });
    });
})();
</script>
@endpush
