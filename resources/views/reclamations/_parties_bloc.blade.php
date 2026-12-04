{{--
    Bloc « أطراف الشكاية » (création et modification) : UN SEUL champ de recherche pour ajouter
    le المشتكي (المدعي) et le المشتكى عليه (المدعى عليه), comme l'ajout d'une partie à un dossier :
    1. on RECHERCHE la partie (nom ou رقم التعريف) dans la table parties ;
    2. si elle est introuvable, on renseigne ses informations (dont فئة الطرف) ;
    3. on choisit sa صفة (المشتكي / المشتكى عليه) puis on l'ajoute : elle apparaît dans la liste ci-dessous.
    Les champs réellement envoyés au serveur sont des <input hidden> remplis par le script
    (id_partie_*, nom_partie_*, identifiant_*, type_personne_*, id_categorie_*, telephone_*, email_*, adresse_*).
    Variables : $categories, $institution, $reclamation (facultative)
--}}
@php
    $rec = $reclamation ?? null;

    // En création, l'institution est généralement le المشتكي : présélectionnée
    $defautReclamant = (! $rec && ! old('nom_partie_reclamant') && ! old('id_partie_reclamant')) ? $institution?->id : null;
    $idsInitiaux = [
        'reclamant' => old('id_partie_reclamant', $rec?->id_partie_reclamant ?? $defautReclamant),
        'contre'    => old('id_partie_contre', $rec?->id_partie_contre),
    ];
    $nomsCategories = $categories->pluck('categorie_partie', 'id');

    // État initial de chaque rôle (partie existante, nouvelle partie saisie avant une erreur de validation, ou vide)
    $etat = [];
    foreach ($idsInitiaux as $suf => $id) {
        $partie = $id ? \App\Models\Partie::with('categorie')->find($id) : null;
        $idCat  = old("id_categorie_{$suf}", $partie?->id_categorie_partie);

        if ($partie) {
            $etat[$suf] = [
                'id' => $partie->id, 'nom' => $partie->nom_partie, 'identifiant' => $partie->identifiant_unique,
                'nouvelle' => false, 'id_categorie' => $idCat, 'categorie' => $nomsCategories[$idCat] ?? null,
            ];
        } elseif (old("nom_partie_{$suf}")) {
            $etat[$suf] = [
                'id' => null, 'nom' => old("nom_partie_{$suf}"), 'identifiant' => old("identifiant_{$suf}"),
                'nouvelle' => true, 'id_categorie' => $idCat, 'categorie' => $nomsCategories[$idCat] ?? null,
                'type_personne' => old("type_personne_{$suf}", 'ذاتي'), 'telephone' => old("telephone_{$suf}"),
                'email' => old("email_{$suf}"), 'adresse' => old("adresse_{$suf}"),
            ];
        } else {
            $etat[$suf] = null;
        }
    }

    $champsErreur = [];
    foreach (['reclamant', 'contre'] as $suf) {
        foreach (['id_partie', 'nom_partie', 'id_categorie', 'telephone', 'email'] as $f) {
            foreach ($errors->get("{$f}_{$suf}") as $m) { $champsErreur[] = $m; }
        }
    }
@endphp

<div id="parties-bloc">

    @if($champsErreur)
        <div class="alert alert-danger small py-2">
            @foreach(array_unique($champsErreur) as $m)<div>{{ $m }}</div>@endforeach
        </div>
    @endif

    {{-- Valeurs envoyées au serveur (remplies par le script) --}}
    @foreach(['reclamant', 'contre'] as $suf)
        @foreach(['id_partie', 'nom_partie', 'identifiant', 'type_personne', 'id_categorie', 'telephone', 'email', 'adresse'] as $f)
            <input type="hidden" name="{{ $f }}_{{ $suf }}" id="h-{{ $f }}-{{ $suf }}">
        @endforeach
    @endforeach

    {{-- Un seul champ de recherche --}}
    <div class="p-3 rounded-3 border bg-light">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="p-recherche" class="form-control" autocomplete="off"
                   placeholder="البحث عن طرف موجود مسبقاً (الاسم أو رقم التعريف)">
            <button class="btn btn-outline-secondary" type="button" id="p-nouveau">
                <i class="bi bi-plus-lg me-1"></i>طرف جديد
            </button>
        </div>
        <div id="p-resultats" class="list-group mt-1 shadow-sm"
             style="display:none;max-height:220px;overflow-y:auto;position:relative;z-index:1060"></div>

        {{-- Brouillon : partie choisie ou à créer + صفة --}}
        <div id="p-brouillon" class="d-none mt-3">
            <div id="p-bandeau" class="alert alert-success py-2 px-3 small mb-2 d-none">
                <i class="bi bi-check-circle me-1"></i>
                <strong id="p-bandeau-nom"></strong>
                <span class="badge bg-secondary bg-opacity-10 text-secondary border me-1" id="p-bandeau-cat"></span>
            </div>

            {{-- Partie introuvable : informations à saisir --}}
            <div id="p-champs" class="row g-2 d-none">
                <div class="col-12">
                    <div class="alert alert-warning small py-2 mb-1">
                        <i class="bi bi-person-plus ms-1"></i>طرف غير موجود : أدخل معلوماته ليتم تسجيله.
                    </div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold small">رقم التعريف</label>
                    <input type="text" id="p-identifiant" class="form-control form-control-sm">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold small">الاسم / التسمية الاجتماعية <span class="text-danger">*</span></label>
                    <input type="text" id="p-nom" class="form-control form-control-sm">
                </div>
                <div class="col-sm-4">
                    <label class="form-label fw-semibold small">نوع الشخص</label>
                    <select id="p-type-personne" class="form-select form-select-sm">
                        <option value="ذاتي">ذاتي</option>
                        <option value="اعتباري">اعتباري</option>
                    </select>
                </div>
                <div class="col-sm-4">
                    <label class="form-label fw-semibold small">الهاتف</label>
                    <input type="text" id="p-telephone" dir="ltr" placeholder="06XXXXXXXX" class="form-control form-control-sm">
                </div>
                <div class="col-sm-4">
                    <label class="form-label fw-semibold small">البريد الإلكتروني</label>
                    <input type="email" id="p-email" dir="ltr" class="form-control form-control-sm">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">العنوان</label>
                    <textarea id="p-adresse" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>

            <div class="row g-2 mt-1">
                {{-- فئة الطرف : partie nouvelle, ou existante sans catégorie --}}
                <div class="col-sm-6 d-none" id="p-bloc-categorie">
                    <label class="form-label fw-semibold small">فئة الطرف</label>
                    <select id="p-categorie" class="form-select form-select-sm">
                        <option value="">— اختر —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->categorie_partie }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6">
                    <label class="form-label fw-semibold small">الصفة <span class="text-danger">*</span></label>
                    <select id="p-role" class="form-select form-select-sm">
                        <option value="reclamant">المشتكي</option>
                        <option value="contre">المشتكى عليه</option>
                    </select>
                </div>
            </div>

            <div id="p-erreur" class="text-danger small mt-2 d-none"></div>

            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-primary btn-sm" id="p-ajouter">
                    <i class="bi bi-check-lg me-1"></i>إضافة إلى الشكاية
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="p-annuler">
                    <i class="bi bi-x-lg me-1"></i>إلغاء
                </button>
            </div>
        </div>
    </div>

    {{-- Parties ajoutées --}}
    <table class="table table-sm align-middle mt-3 mb-0">
        <tbody>
        @foreach(['reclamant' => 'المشتكي', 'contre' => 'المشتكى عليه'] as $suf => $label)
            <tr data-ligne="{{ $suf }}">
                <th class="text-muted fw-semibold small" style="width:120px">
                    {{ $label }}
                    <span class="text-danger {{ $suf === 'reclamant' ? '' : 'd-none' }}" id="etoile-{{ $suf }}">*</span>
                </th>
                <td data-role="contenu"></td>
                <td class="text-end" style="width:50px">
                    <button type="button" class="btn btn-sm btn-outline-danger d-none" data-role="retirer" title="إزالة">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

@push('scripts')
<script>
(function () {
    const URL_RECHERCHE = @json(route('reclamations.parties.search'));
    const CATEGORIES = @json($nomsCategories);
    const SUFFIXES = ['reclamant', 'contre'];
    const CHAMPS = ['id_partie', 'nom_partie', 'identifiant', 'type_personne', 'id_categorie', 'telephone', 'email', 'adresse'];
    const etat = @json($etat);   // { reclamant: {...}|null, contre: {...}|null }

    const $ = (id) => document.getElementById(id);
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const recherche = $('p-recherche'), liste = $('p-resultats'), brouillon = $('p-brouillon');
    const bandeau = $('p-bandeau'), champs = $('p-champs'), blocCat = $('p-bloc-categorie');
    const selCat = $('p-categorie'), selRole = $('p-role'), erreur = $('p-erreur');
    let courant = null;      // partie en cours d'ajout : { existante: {...} } ou { nouvelle: true }
    let timer = null;

    /* ── Valeurs envoyées au serveur + liste affichée ── */
    const hid = (f, suf) => document.getElementById(`h-${f}-${suf}`);

    function majFormulaire(suf) {
        const e = etat[suf];
        CHAMPS.forEach(f => { hid(f, suf).value = ''; });
        if (e) {
            if (e.id) {
                hid('id_partie', suf).value = e.id;
            } else {
                hid('nom_partie', suf).value = e.nom ?? '';
                hid('identifiant', suf).value = e.identifiant ?? '';
                hid('type_personne', suf).value = e.type_personne ?? 'ذاتي';
                hid('telephone', suf).value = e.telephone ?? '';
                hid('email', suf).value = e.email ?? '';
                hid('adresse', suf).value = e.adresse ?? '';
            }
            hid('id_categorie', suf).value = e.id_categorie ?? '';
        }

        const ligne = document.querySelector(`[data-ligne="${suf}"]`);
        const contenu = ligne.querySelector('[data-role="contenu"]');
        const btn = ligne.querySelector('[data-role="retirer"]');
        if (e) {
            contenu.innerHTML = `<span class="fw-semibold">${esc(e.nom)}</span>`
                + (e.identifiant ? ` <span class="text-muted small font-monospace">(${esc(e.identifiant)})</span>` : '')
                + (e.categorie ? ` <span class="badge bg-secondary bg-opacity-10 text-secondary border">${esc(e.categorie)}</span>` : '')
                + (e.nouvelle ? ' <span class="badge bg-warning bg-opacity-25 text-warning-emphasis border">جديد</span>' : '');
            btn.classList.remove('d-none');
        } else {
            contenu.innerHTML = '<span class="text-muted fst-italic small">— لم يتم تحديده —</span>';
            btn.classList.add('d-none');
        }
    }

    SUFFIXES.forEach(suf => {
        majFormulaire(suf);
        document.querySelector(`[data-ligne="${suf}"] [data-role="retirer"]`).addEventListener('click', () => {
            etat[suf] = null; majFormulaire(suf);
        });
    });

    /* ── Brouillon ── */
    const fermerListe = () => { liste.style.display = 'none'; liste.innerHTML = ''; };

    function ouvrirBrouillon(p, nom) {
        erreur.classList.add('d-none');
        ['p-identifiant', 'p-nom', 'p-telephone', 'p-email', 'p-adresse'].forEach(id => { $(id).value = ''; });
        $('p-type-personne').value = 'ذاتي';
        selCat.value = '';

        if (p) {                       // partie existante
            courant = { existante: p };
            $('p-bandeau-nom').textContent = p.nom_partie + (p.identifiant_unique ? ` (${p.identifiant_unique})` : '');
            $('p-bandeau-cat').textContent = p.id_categorie_partie ? (CATEGORIES[p.id_categorie_partie] ?? '') : '';
            bandeau.classList.remove('d-none');
            champs.classList.add('d-none');
            blocCat.classList.toggle('d-none', !!p.id_categorie_partie);    // proposer la catégorie si elle manque
        } else {                       // partie introuvable : on saisit ses informations
            courant = { nouvelle: true };
            bandeau.classList.add('d-none');
            champs.classList.remove('d-none');
            blocCat.classList.remove('d-none');
            if (nom) $('p-nom').value = nom;
        }
        selRole.value = etat.reclamant ? 'contre' : 'reclamant';   // le premier ajouté est le المشتكي
        brouillon.classList.remove('d-none');
        fermerListe(); recherche.value = '';
        if (!p) $('p-nom').focus();
    }

    function fermerBrouillon() { courant = null; brouillon.classList.add('d-none'); }

    $('p-ajouter').addEventListener('click', () => {
        if (!courant) return;
        const suf = selRole.value;
        const idCat = selCat.value || null;
        let e;

        if (courant.existante) {
            const p = courant.existante;
            const idCategorie = p.id_categorie_partie || idCat;
            e = { id: p.id, nom: p.nom_partie, identifiant: p.identifiant_unique, nouvelle: false,
                  id_categorie: idCategorie, categorie: idCategorie ? (CATEGORIES[idCategorie] ?? null) : null };
        } else {
            const nom = $('p-nom').value.trim();
            if (!nom) { return montrerErreur('يرجى إدخال اسم الطرف.'); }
            e = { id: null, nom, identifiant: $('p-identifiant').value.trim(), nouvelle: true,
                  type_personne: $('p-type-personne').value, telephone: $('p-telephone').value.trim(),
                  email: $('p-email').value.trim(), adresse: $('p-adresse').value.trim(),
                  id_categorie: idCat, categorie: idCat ? (CATEGORIES[idCat] ?? null) : null };
        }

        if (suf === 'reclamant' && !e.id_categorie && (e.nouvelle || !courant.existante.id_categorie_partie)) {
            return montrerErreur('يرجى اختيار فئة الطرف (نوع المشتكي) للمشتكي.');
        }

        etat[suf] = e;
        majFormulaire(suf);
        fermerBrouillon();
    });

    function montrerErreur(m) { erreur.textContent = m; erreur.classList.remove('d-none'); }

    $('p-annuler').addEventListener('click', fermerBrouillon);
    $('p-nouveau').addEventListener('click', () => ouvrirBrouillon(null, ''));

    /* ── Recherche AJAX ── */
    function rendre(parties, terme) {
        liste.innerHTML = '';
        parties.forEach(p => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'list-group-item list-group-item-action py-2 px-3 text-end';
            b.innerHTML = `<div class="fw-semibold small">${esc(p.nom_partie)}</div>
                <div class="text-muted" style="font-size:.75rem"><span class="font-monospace">${esc(p.identifiant_unique)}</span></div>`;
            b.addEventListener('click', () => ouvrirBrouillon(p, ''));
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
        creer.addEventListener('click', () => ouvrirBrouillon(null, terme));
        liste.appendChild(creer);
        liste.style.display = 'block';
    }

    recherche.addEventListener('input', () => {
        clearTimeout(timer);
        const terme = recherche.value.trim();
        if (terme.length < 2) { fermerListe(); return; }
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
    document.addEventListener('click', e => {
        if (!recherche.contains(e.target) && !liste.contains(e.target)) fermerListe();
    });
})();
</script>
@endpush
