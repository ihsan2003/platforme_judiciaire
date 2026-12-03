{{--
    الطرف الآخر : recherche d'une partie existante ; si elle est introuvable, ses informations sont à saisir.
    À inclure dans une grille (.row). Le script est dans _dossier_fields.blade.php.
    Variables : $partiesAdverses, $reclamation (facultative)
    Visible seulement pour les شكايات القضائية. Si المشتكي ≠ المؤسسة, الطرف الآخر = المؤسسة : champ verrouillé.
--}}
@php
    $rc = $reclamation ?? null;
    // Partie adverse déjà enregistrée (réclamant = institution) = celle des deux parties qui n'est pas l'institution
    $autrePartieEnreg = $rc
        ? collect([$rc->demandeur, $rc->defendeur])->filter()->first(fn ($p) => ! $p->est_entraide)
        : null;
    $idAutrePartie  = old('id_autre_partie', $autrePartieEnreg?->id);
    $nomAutrePartie = old('nom_autre_partie');
@endphp
<div class="col-md-6 d-none" id="bloc-autre-partie">
    <label class="form-label fw-semibold small">
        الطرف الآخر في النزاع <span class="text-danger" id="autre-partie-etoile">*</span>
    </label>
    <select id="autre-partie-select" class="form-select form-select-sm @error('nom_autre_partie') is-invalid @enderror">
        <option value=""></option>
        @foreach(($partiesAdverses ?? collect()) as $pa)
            <option value="{{ $pa->id }}" @selected((string) $idAutrePartie === (string) $pa->id)>{{ $pa->nom_partie }}</option>
        @endforeach
    </select>
    <input type="hidden" name="id_autre_partie"  id="id_autre_partie_hidden"  value="{{ $idAutrePartie }}">
    <input type="hidden" name="nom_autre_partie" id="nom_autre_partie_hidden" value="{{ $nomAutrePartie }}">
    @error('nom_autre_partie')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

{{-- Partie introuvable dans la liste : saisie de ses informations --}}
<div id="bloc-autre-nouvelle" class="col-12 d-none">
    <div class="row g-2">
        <div class="col-12">
            <div class="alert alert-warning small py-2 mb-1">
                <i class="bi bi-person-plus ms-1"></i>
                هذا الطرف غير موجود في قائمة الأطراف : أدخل معلوماته ليتم تسجيله.
            </div>
        </div>
        <div class="col-sm-4">
            <label for="type_personne_autre" class="form-label fw-semibold small">نوع الشخص</label>
            <select name="type_personne_autre" id="type_personne_autre" class="form-select form-select-sm">
                <option value="ذاتي"    @selected(old('type_personne_autre', 'ذاتي') === 'ذاتي')>شخص ذاتي</option>
                <option value="اعتباري" @selected(old('type_personne_autre') === 'اعتباري')>شخص اعتباري</option>
            </select>
        </div>
        <div class="col-sm-4">
            <label for="telephone_autre" class="form-label fw-semibold small">الهاتف</label>
            <input type="text" name="telephone_autre" id="telephone_autre" dir="ltr"
                   class="form-control form-control-sm @error('telephone_autre') is-invalid @enderror"
                   value="{{ old('telephone_autre') }}" placeholder="06XXXXXXXX">
            @error('telephone_autre')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-4">
            <label for="email_autre" class="form-label fw-semibold small">البريد الإلكتروني</label>
            <input type="email" name="email_autre" id="email_autre" dir="ltr"
                   class="form-control form-control-sm @error('email_autre') is-invalid @enderror"
                   value="{{ old('email_autre') }}">
            @error('email_autre')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label for="adresse_autre" class="form-label fw-semibold small">العنوان</label>
            <textarea name="adresse_autre" id="adresse_autre" rows="2"
                      class="form-control form-control-sm">{{ old('adresse_autre') }}</textarea>
        </div>
    </div>
</div>
