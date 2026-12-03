@php
    $r = $reclamation ?? null;

    $typeCourant = old('id_type_reclamation', $r?->id_type_reclamation);
    $visible     = $idTypeJudiciaire && (string) $typeCourant === (string) $idTypeJudiciaire;

    $selDegre      = old('id_degre', $r?->id_degre);
    $selTribunal   = old('id_tribunal', $r?->id_tribunal);
    $selAffaire    = old('id_type_affaire', $r?->id_type_affaire);
    // صفة المشتكي : مدعي / مدعى عليه. Enregistrée : المدعي = le المشتكي ? Défaut : مدعي si le المشتكي est l'institution
    $roleEnreg = $r?->id_demandeur
        ? ((int) $r->id_demandeur === (int) $r->id_partie_reclamant ? 'demandeur' : 'defendeur')
        : null;
    $selRole = old('role_reclamant', $roleEnreg);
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

                {{-- صفة المشتكي : المشتكي et الطرف الآخر sont choisis dans « أطراف الشكاية » ; l'autre prend le rôle opposé --}}
                <div class="col-12 mt-2">
                    <label for="role_reclamant" class="form-label fw-semibold small">صفة المشتكي في الدعوى</label>
                    <select name="role_reclamant" id="role_reclamant"
                            class="form-select form-select-sm @error('role_reclamant') is-invalid @enderror">
                        <option value="demandeur" @selected($selRole === 'demandeur')>المدعي (الطرف الآخر : المدعى عليه)</option>
                        <option value="defendeur" @selected($selRole === 'defendeur')>المدعى عليه (الطرف الآخر : المدعي)</option>
                    </select>
                    @error('role_reclamant')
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

    /* ── صفة المشتكي : valeur par défaut selon le المشتكي (l'institution est généralement المدعي) ── */
    const selRole = document.getElementById('role_reclamant');
    let roleModifie = {{ $selRole ? 'true' : 'false' }};   // une valeur déjà choisie/enregistrée n'est plus écrasée
    selRole.addEventListener('change', () => { roleModifie = true; });

    function majRoleParDefaut() {
        if (roleModifie || typeof window.reclamantEstInstitution !== 'function') return;
        selRole.value = window.reclamantEstInstitution() ? 'demandeur' : 'defendeur';
    }
    document.addEventListener('parties:change', majRoleParDefaut);

    /* الطرف الآخر est obligatoire pour les شكايات القضائية (l'étoile suit le type de réclamation) */
    function majEtoileContre() {
        const etoile = document.getElementById('etoile-contre');
        if (etoile) etoile.classList.toggle('d-none', bloc.classList.contains('d-none'));
    }
    if (selType) selType.addEventListener('change', majEtoileContre);
    majEtoileContre();
    // Les scripts du bloc des parties s'exécutent plus tard : valeur par défaut une fois la page chargée
    document.addEventListener('DOMContentLoaded', majRoleParDefaut);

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