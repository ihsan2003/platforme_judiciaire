@php
    $r = $reclamation ?? null;

    $typeCourant = old('id_type_reclamation', $r?->id_type_reclamation);
    $visible     = $idTypeJudiciaire && (string) $typeCourant === (string) $idTypeJudiciaire;

    $selDegre      = old('id_degre', $r?->id_degre);
    $selTribunal   = old('id_tribunal', $r?->id_tribunal);
    $selAffaire    = old('id_type_affaire', $r?->id_type_affaire);
    // المدعي / المدعى عليه : 2 valeurs seulement, toujours opposées l'une à l'autre
    //   'institution' = la partie est_entraide, 'reclamant' = le réclamant (المشتكي)
    //   Défauts : المدعي = institution, المدعى عليه = réclamant
    $roleDemandeurEnreg = $r?->id_demandeur
        ? ((int) $r->id_demandeur === (int) ($institution?->id) ? 'institution' : 'reclamant')
        : 'institution';
    $selDemandeur = old('role_demandeur', $roleDemandeurEnreg);
    $selDefendeur = old('role_defendeur', $selDemandeur === 'institution' ? 'reclamant' : 'institution');
    $libInstitution = $institution?->nom_partie ?? 'المؤسسة';
    // Partie adverse déjà enregistrée (cas : le réclamant est l'institution) = celle des deux parties qui n'est pas l'institution
    $autrePartieEnreg = $r
        ? collect([$r->demandeur, $r->defendeur])->filter()->first(fn ($p) => ! $p->est_entraide)
        : null;
    $nomAutrePartie = old('nom_autre_partie', $autrePartieEnreg?->nom_partie);
@endphp

<div class="mb-2 d-none" id="bloc-dossier">
    <div class="row g-3">

                {{-- شكاية عدد (réclamations judiciaires uniquement) --}}
                <div class="col-12 pt-2">
                    <label for="numero_reclamation" class="form-label fw-semibold small">شكاية عدد</label>
                    <input type="text"
                           name="numero_reclamation"
                           id="numero_reclamation"
                           maxlength="50"
                           class="form-control form-control-sm @error('numero_reclamation') is-invalid @enderror"
                           value="{{ old('numero_reclamation', $r?->numero_reclamation) }}"
                           placeholder="مثال : 116/3123/2024">
                    @error('numero_reclamation')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- درجة التقاضي --}}
                <div class="col-12 pt-2">
                    <label for="id_degre" class="form-label fw-semibold small">
                        درجة التقاضي <span class="text-danger">*</span>
                    </label>
                    <select name="id_degre" id="id_degre"
                            class="form-select form-select-sm @error('id_degre') is-invalid @enderror">
                        <option value="">— اختر الدرجة —</option>
                        @foreach($degres as $degre)
                            <option value="{{ $degre->id }}"
                                @selected((string) $selDegre === (string) $degre->id)>
                                {{ $degre->degre_juridiction }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_degre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- المحكمة --}}
                <div class="col-12 mt-2">
                    <label for="id_tribunal" class="form-label fw-semibold small">
                        المحكمة <span class="text-danger">*</span>
                    </label>
                    <select name="id_tribunal" id="id_tribunal"
                            class="form-select form-select-sm @error('id_tribunal') is-invalid @enderror">
                        <option value="">— اختر المحكمة —</option>
                        @foreach($tribunaux as $tribunal)
                            <option value="{{ $tribunal->id }}"
                                @selected((string) $selTribunal === (string) $tribunal->id)>
                                {{ $tribunal->nom_tribunal }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_tribunal')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                {{-- نوع القضية --}}
                <div class="col-12 mt-2">
                    <label for="id_type_affaire" class="form-label fw-semibold small">
                        نوع القضية (الشعبة) <span class="text-danger">*</span>
                    </label>
                    <select name="id_type_affaire" id="id_type_affaire"
                            class="form-select form-select-sm @error('id_type_affaire') is-invalid @enderror">
                        <option value="">— اختر النوع —</option>
                        @foreach($typesAffaire as $affaire)
                            <option value="{{ $affaire->id }}"
                                @selected((string) $selAffaire === (string) $affaire->id)>
                                {{ $affaire->affaire }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_type_affaire')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- الطرف الآخر : affiché seulement quand le réclamant est l'institution (التعاون الوطني) --}}
                <div class="col-12 mt-2 d-none" id="bloc-autre-partie">
                    <div class="alert alert-info small py-2 mb-2">
                        <i class="bi bi-info-circle ms-1"></i>
                        المشتكي هو المؤسسة نفسها : أدخل اسم الطرف الآخر في النزاع، وحدّد أدناه صفة كل طرف.
                    </div>
                    <label for="nom_autre_partie" class="form-label fw-semibold small">
                        الطرف الآخر في النزاع <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="nom_autre_partie" id="nom_autre_partie" maxlength="255"
                           class="form-control form-control-sm @error('nom_autre_partie') is-invalid @enderror"
                           value="{{ $nomAutrePartie }}"
                           placeholder="اسم الشخص أو الشركة أو الجهة">
                    @error('nom_autre_partie')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                {{-- المدعي --}}
                <div class="col-6 mt-2">
                    <label for="role_demandeur" class="form-label fw-semibold small">المدعي</label>
                    <select name="role_demandeur" id="role_demandeur"
                            class="form-select form-select-sm @error('role_demandeur') is-invalid @enderror">
                        <option value="institution" @selected($selDemandeur === 'institution')>{{ $libInstitution }}</option>
                        <option value="reclamant"   @selected($selDemandeur === 'reclamant')>المشتكي</option>
                    </select>
                    @error('role_demandeur')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                {{-- المدعى عليه --}}
                <div class="col-6 mt-2">
                    <label for="role_defendeur" class="form-label fw-semibold small">المدعى عليه</label>
                    <select name="role_defendeur" id="role_defendeur"
                            class="form-select form-select-sm @error('role_defendeur') is-invalid @enderror">
                        <option value="institution" @selected($selDefendeur === 'institution')>{{ $libInstitution }}</option>
                        <option value="reclamant"   @selected($selDefendeur === 'reclamant')>المشتكي</option>
                    </select>
                    @error('role_defendeur')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

            </div>
</div>


@push('scripts')
<script>
(function () {
    const bloc          = document.getElementById('bloc-dossier');
    const selType       = document.querySelector('select[name="id_type_reclamation"]');
    const idJudiciaire  = @json($idTypeJudiciaire);
    const selDegre      = document.getElementById('id_degre');
    const tribunaux     = @json($tribunaux);

    /* ── Afficher le bloc seulement pour le type « منازعات قضائية » ── */
    function basculerBloc() {
        const actif = idJudiciaire !== null && selType && String(selType.value) === String(idJudiciaire);
        bloc.classList.toggle('d-none', !actif);
    }
    if (selType) {
        selType.addEventListener('change', basculerBloc);
    }
    basculerBloc();

    /* ── Listes de recherche ── */
    const opts = { allowEmptyOption: true, maxOptions: 1000, closeAfterSelect: true };
    const tsTribunal  = new TomSelect('#id_tribunal',  { ...opts, placeholder: 'ابحث عن المحكمة...' });

    /* ── المدعي / المدعى عليه : toujours opposés (institution ⇄ المشتكي) ── */
    const roleDem = document.getElementById('role_demandeur');
    const roleDef = document.getElementById('role_defendeur');
    const opposé  = v => v === 'institution' ? 'reclamant' : 'institution';

    /* ── Réclamant = l'institution : on saisit la partie adverse à la place du « réclamant » ── */
    const blocAutre   = document.getElementById('bloc-autre-partie');
    const champAutre  = document.getElementById('nom_autre_partie');
    const nomsInstitution = @json(array_values(array_filter([$institution?->nom_partie, 'التعاون الوطني'])));

    function nomReclamantCourant() {
        const sel = document.getElementById('reclamant-select');
        if (!sel) return '';
        const ts = sel.tomselect;
        if (ts) {
            const v = ts.getValue();
            return v ? (ts.options[v]?.text ?? '') : '';
        }
        return sel.options[sel.selectedIndex]?.text ?? '';
    }

    function majPartieAdverse() {
        const nom = nomReclamantCourant().trim();
        const estInstitution = nom !== '' && nomsInstitution.some(n => nom.includes(n.trim()));

        blocAutre.classList.toggle('d-none', !estInstitution);
        champAutre.required = estInstitution && !bloc.classList.contains('d-none');

        // Les 2 listes proposent « المشتكي » ou « الطرف الآخر » pour la valeur « reclamant »
        [roleDem, roleDef].forEach(sel => {
            const opt = sel.querySelector('option[value="reclamant"]');
            if (opt) opt.textContent = estInstitution ? 'الطرف الآخر' : 'المشتكي';
        });
    }

    function brancherPartieAdverse() {
        const sel = document.getElementById('reclamant-select');
        if (sel) sel.addEventListener('change', majPartieAdverse);
        if (selType) selType.addEventListener('change', majPartieAdverse);
        majPartieAdverse();
    }
    // Les scripts de la page (TomSelect du réclamant) s'exécutent après celui-ci : on attend la fin du chargement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', brancherPartieAdverse);
    } else {
        brancherPartieAdverse();
    }
    roleDem.addEventListener('change', () => { roleDef.value = opposé(roleDem.value); });
    roleDef.addEventListener('change', () => { roleDem.value = opposé(roleDef.value); });

    /* ── Les tribunaux proposés dépendent de la درجة choisie ── */
    function filtrerTribunaux() {
        const degre   = selDegre.value;
        const courant = tsTribunal.getValue();

        tsTribunal.clear(true);
        tsTribunal.clearOptions();

        tribunaux
            .filter(t => !degre || !t.id_degre || String(t.id_degre) === degre)
            .forEach(t => tsTribunal.addOption({ value: String(t.id), text: t.nom_tribunal }));

        tsTribunal.refreshOptions(false);

        if (courant && tsTribunal.options[courant]) {
            tsTribunal.setValue(courant, true);
        }
    }
    selDegre.addEventListener('change', filtrerTribunaux);
    filtrerTribunaux();
})();
</script>
@endpush