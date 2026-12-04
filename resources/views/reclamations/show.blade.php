{{-- resources/views/reclamations/show.blade.php --}}
@extends('layouts.app')

@section('title', 'شكاية — ' . Str::limit($reclamation->objet, 40))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
    <li class="breadcrumb-item"><a href="{{ route('reclamations.index') }}">الشكايات</a></li>
    <li class="breadcrumb-item active">{{ Str::limit($reclamation->objet, 40) }}</li>
@endsection

@section('content')

{{-- ══════════════════════════════════════════════════════════
    (EN-TÊTE)
══════════════════════════════════════════════════════════ --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">

            {{-- الهوية --}}
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 d-flex align-items-center justify-content-center"
                     style="width:56px;height:56px">
                    <i class="bi bi-chat-left-text fs-3 text-primary"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-1">{{ $reclamation->objet }}</h4>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @php
                            $statut = $reclamation->statut?->statut_reclamation ?? '—';
                            $color  = match(true) {
                                $statut === 'قيد المعالجة' || $statut === 'En cours' => 'warning',
                                $statut === 'تمت المعالجة' || $statut === 'Clôturée' => 'success',
                                $statut === 'Reçue' || $statut === 'تم الاستلام'     => 'info',
                                default                                             => 'secondary',
                            };
                            $textColor = match($color) {
                                'warning'   => 'text-dark',
                                'info'      => 'text-dark',
                                'success'   => 'text-white',
                                'secondary' => 'text-white',
                            };
                        @endphp
                        <span class="badge bg-{{ $color }} bg-opacity-15 {{ $textColor }} border border-{{ $color }} border-opacity-25">
                            <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>
                            {{ $statut }}
                        </span>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                            {{ $reclamation->typeReclamation?->type_reclamation ?? 'نوع غير محدد' }}
                        </span>
                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                            {{ $reclamation->partieReclamant?->categorie?->categorie_partie ?? '—' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- العدادات --}}
            <div class="d-flex flex-wrap gap-4 small text-muted">
                <div class="text-center">
                    <div class="fw-semibold text-dark fs-6">{{ $reclamation->actions->count() }}</div>
                    <div>الإجراءات</div>
                </div>
                <div class="text-center">
                    <div class="fw-semibold text-dark fs-6">{{ $reclamation->documents->count() }}</div>
                    <div>المستندات</div>
                </div>
            </div>

            {{-- الأزرار --}}
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('reclamations.edit', $reclamation) }}" class="btn btn-warning btn-sm">
                    <i class="bi bi-pencil me-1"></i>تعديل
                </a>
                @role('admin')
                <x-modal-delete
                    :action="route('reclamations.destroy', $reclamation)"
                    modal-id="deleteReclamation{{ $reclamation->id }}"
                    title="حذف الشكاية"
                    :description="'شكاية بتاريخ ' . $reclamation->date_reception->format('Y/m/d')"
                />
                @endrole
            </div>
        </div>

        {{-- بيانات وصفية --}}
        <hr class="my-3">
        <div class="row g-2 small text-muted">
            <div class="col-sm-3">
                <i class="bi bi-calendar-event me-1"></i>
                <strong>تاريخ الاستلام:</strong> {{ $reclamation->date_reception?->format('Y/m/d') ?? '—' }}
            </div>
            <div class="col-sm-3">
                <i class="bi bi-clock me-1"></i>
                <strong>آخر تحديث:</strong> {{ $reclamation->updated_at->diffForHumans() }}
            </div>
        </div>
    </div>
</div>


{{-- ══════════════════════════════════════════════════════════
    (ONGLETS)
══════════════════════════════════════════════════════════ --}}
<ul class="nav nav-tabs mb-0" id="reclamationTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-info">
            <i class="bi bi-info-circle me-1"></i>المعلومات
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-suivi">
            <i class="bi bi-list-check me-1"></i>المتابعة
            <span class="badge bg-primary me-1">{{ $reclamation->actions->count() }}</span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-jugements">
            <i class="bi bi-hammer me-1"></i>الأحكام
            <span class="badge bg-success me-1">{{ $reclamation->jugements->count() }}</span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-documents">
            <i class="bi bi-paperclip me-1"></i>المستندات
            <span class="badge bg-warning text-dark me-1">{{ $reclamation->documents->count() }}</span>
        </button>
    </li>
</ul>

<div class="tab-content border border-top-0 rounded-bottom bg-white shadow-sm p-4" id="reclamationTabContent">

    <div class="tab-pane fade show active" id="tab-info">
        <div class="row g-4">
            {{-- المشتكي --}}
            <div class="{{ $reclamation->estJudiciaire() ? 'col-md-4' : 'col-md-6' }}">
                <div class="card border h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-person me-1 text-primary"></i>صاحب الشكاية
                        </h6>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted fw-semibold">الاسم</dt>
                            <dd class="col-7 fw-semibold">{{ $reclamation->partieReclamant?->nom_partie ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">النوع</dt>
                            <dd class="col-7">
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                    {{ $reclamation->partieReclamant?->categorie?->categorie_partie ?? '—' }}
                                </span>
                            </dd>

                            <dt class="col-5 text-muted fw-semibold">الهاتف</dt>
                            <dd class="col-7">
                                @if($reclamation->partieReclamant?->telephone)
                                    <a href="tel:{{ $reclamation->partieReclamant->telephone }}" class="text-decoration-none">
                                        <i class="bi bi-telephone me-1 text-muted"></i>
                                        {{ $reclamation->partieReclamant->telephone }}
                                    </a>
                                @else
                                    <span class="text-muted fst-italic">غير متوفر</span>
                                @endif
                            </dd>

                            <dt class="col-5 text-muted fw-semibold">البريد الإلكتروني</dt>
                            <dd class="col-7">
                                @if($reclamation->partieReclamant?->email)
                                    <a href="mailto:{{ $reclamation->partieReclamant->email }}" class="text-decoration-none">
                                        <i class="bi bi-envelope me-1 text-muted"></i>
                                        {{ $reclamation->partieReclamant->email }}
                                    </a>
                                @else
                                    <span class="text-muted fst-italic">غير متوفر</span>
                                @endif
                            </dd>

                            <dt class="col-5 text-muted fw-semibold">العنوان</dt>
                            <dd class="col-7">
                                {{ $reclamation->partieReclamant?->adresse ?? '—' }}
                            </dd>

                            <dt class="col-5 text-muted fw-semibold">المشتكى عليه</dt>
                            <dd class="col-7 fw-semibold">
                                @if($reclamation->partieContre)
                                    <a href="{{ route('parties.show', $reclamation->partieContre) }}" class="text-decoration-none">{{ $reclamation->partieContre->nom_partie }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>

            {{-- تفاصيل الشكاية --}}
            <div class="{{ $reclamation->estJudiciaire() ? 'col-md-4' : 'col-md-6' }}">
                <div class="card border h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-chat-left-dots me-1 text-primary"></i>تفاصيل الشكاية
                        </h6>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted fw-semibold">الموضوع</dt>
                            <dd class="col-7 fw-semibold">{{ $reclamation->objet }}</dd>

                            <dt class="col-5 text-muted fw-semibold">شكاية عدد</dt>
                            <dd class="col-7">{{ $reclamation->numero_reclamation ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">تاريخ الاستلام</dt>
                            <dd class="col-7">{{ $reclamation->date_reception?->format('Y/m/d') ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">الجهة</dt>
                            <dd class="col-7">{{ $reclamation->province?->region?->region ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">الإقليم / العمالة</dt>
                            <dd class="col-7">{{ $reclamation->province?->province ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">الجماعة</dt>
                            <dd class="col-7">{{ $reclamation->commune?->commune ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">الحالة</dt>
                            <dd class="col-7">
                                <span class="badge bg-{{ $color }} bg-opacity-15 {{ $textColor }} border border-{{ $color }} border-opacity-25">
                                    {{ $statut }}
                                </span>
                            </dd>
                        </dl>

                        {{-- تغيير الحالة بسرعة --}}
                        <hr class="my-3">
                        <form action="{{ route('reclamations.update', $reclamation) }}" method="POST">
                            @csrf @method('PUT')
                            <input type="hidden" name="objet" value="{{ $reclamation->objet }}">
                            <input type="hidden" name="date_reception" value="{{ $reclamation->date_reception?->format('Y-m-d') }}">
                            <input type="hidden" name="details" value="{{ $reclamation->details }}">
                            <input type="hidden" name="id_type_reclamation" value="{{ $reclamation->id_type_reclamation }}">
                            {{-- Changement rapide : n'exige pas les champs obligatoires (voir estChangementStatutRapide()) --}}
                            <input type="hidden" name="statut_rapide" value="1">
                            {{-- Conserver la localisation : update() la réécrit à chaque appel --}}
                            <input type="hidden" name="id_region" value="{{ $reclamation->province?->id_region }}">
                            <input type="hidden" name="id_province" value="{{ $reclamation->id_province }}">
                            <input type="hidden" name="id_commune" value="{{ $reclamation->id_commune }}">
                            <label class="form-label fw-semibold small text-muted">تغيير الحالة</label>
                            <div class="input-group input-group-sm">
                                <select name="id_statut_reclamation" class="form-select form-select-sm" required>
                                    @foreach($statuts as $s)
                                        <option value="{{ $s->id }}" @selected($reclamation->id_statut_reclamation == $s->id)>
                                            {{ $s->statut_reclamation }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if($reclamation->estJudiciaire())
            <div class="col-md-4">
                <div class="card border h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-folder2-open me-1 text-primary"></i>البيانات  القضائية
                        </h6>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted fw-semibold">درجة التقاضي</dt>
                            <dd class="col-7">{{ $reclamation->degre?->degre_juridiction ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">المحكمة</dt>
                            <dd class="col-7">{{ $reclamation->tribunal?->nom_tribunal ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">نوع القضية</dt>
                            <dd class="col-7">{{ $reclamation->typeAffaire?->affaire ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">المدعي</dt>
                            <dd class="col-7 fw-semibold">{{ $reclamation->demandeur?->nom_partie ?? '—' }}</dd>

                            <dt class="col-5 text-muted fw-semibold">المدعى عليه</dt>
                            <dd class="col-7 fw-semibold mb-0">{{ $reclamation->defendeur?->nom_partie ?? $reclamation->partieReclamant?->nom_partie ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
            @endif

            {{-- الوصف --}}
            @if($reclamation->details)
            <div class="col-12">
                <div class="card border">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-text-right me-1 text-primary"></i>وصف مفصل
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0 small lh-lg" style="white-space: pre-wrap;">{{ $reclamation->details }}</p>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>


    <div class="tab-pane fade" id="tab-suivi">

        <div class="row g-4">

            {{-- =========================
                COLONNE GAUCHE : FORMULAIRE
            ========================== --}}
            <div class="col-lg-5">

                <div class="card border h-100">

                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-plus-circle me-1 text-primary"></i>
                            إضافة إجراء متابعة
                        </h6>
                    </div>

                    <div class="card-body">

                        <form action="{{ route('reclamations.actions.store', $reclamation) }}"
                            method="POST"
                            enctype="multipart/form-data"
                            id="form-action-suivi">

                            @csrf

                            @php
                                $typeActionIhala = $typesAction->firstWhere('type_action', 'إحالة')?->id;
                                $typeActionRad   = $typesAction->firstWhere('type_action', 'رد')?->id;
                            @endphp

                            <script>
                                window._typeActionIhala = {{ $typeActionIhala ?? 'null' }};
                                window._typeActionRad   = {{ $typeActionRad   ?? 'null' }};
                            </script>

                            <div class="row g-3">

                                {{-- نوع الإجراء --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">
                                        نوع الإجراء
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select name="id_type_action"
                                            id="select-type-action"
                                            class="form-select"
                                            autocomplete="off"
                                            required>

                                        <option value="">— اختر النوع —</option>

                                        @foreach($typesAction as $type)
                                            <option value="{{ $type->id }}">
                                                {{ $type->type_action }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- التاريخ --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">
                                        التاريخ
                                        <span class="text-danger">*</span>
                                    </label>

                                    <input type="date"
                                        name="date_action"
                                        class="form-control"
                                        value="{{ date('Y-m-d') }}"
                                        required>
                                </div>

                                {{-- الملاحظات --}}
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">
                                        ملاحظات
                                    </label>

                                    <textarea name="commentaire"
                                            class="form-control"
                                            rows="3"
                                            placeholder="اكتب ملاحظاتك هنا..."></textarea>
                                </div>

                                {{-- كتلة الإحالة --}}
                                <div class="col-12" id="bloc-structure" style="display:none;">
                                    <div class="p-3 rounded-3 border border-warning bg-warning bg-opacity-10">

                                        <label class="form-label fw-semibold small text-warning-emphasis">
                                            <i class="bi bi-diagram-3 me-1"></i>
                                            الهيكل المعني بالإحالة
                                        </label>

                                        {{-- المستوى 1 --}}
                                        <select id="sel-niveau-1" class="form-select mb-2">
                                            <option value="">— اختر الهيكل الرئيسي —</option>
                                            @foreach($structures as $s)
                                                <option value="{{ $s->id }}">{{ $s->nom }}</option>
                                            @endforeach
                                        </select>

                                        {{-- المستوى 2 --}}
                                        <select id="sel-niveau-2" class="form-select mb-2" style="display:none;">
                                            <option value="">— اختر الهيكل الفرعي —</option>
                                        </select>

                                        {{-- المستوى 3 --}}
                                        <select id="sel-niveau-3" class="form-select mb-2" style="display:none;">
                                            <option value="">— اختر الهيكل الفرعي الثاني —</option>
                                        </select>

                                        {{-- الحقل الفعلي المرسل --}}
                                        <input type="hidden" id="hidden-id-structure" name="id_structure" value="">

                                        {{-- عرض الاختيار الحالي --}}
                                        <div id="struct-selected-label" class="mt-2 small text-warning-emphasis fw-semibold" style="display:none;">
                                            <i class="bi bi-check-circle me-1"></i>
                                            <span id="struct-selected-text"></span>
                                        </div>

                                    </div>
                                </div>

                                {{-- كتلة الرد --}}
                                <div class="col-12"
                                    id="bloc-reponse"
                                    style="display:none;">

                                    <div class="p-3 rounded-3 border border-success bg-success bg-opacity-10">

                                        <label class="form-label fw-semibold small text-success-emphasis">
                                            <i class="bi bi-chat-quote me-1"></i>
                                            محتوى الرد
                                            <span class="text-danger">*</span>
                                        </label>

                                        <textarea name="reponse"
                                                id="input-reponse"
                                                class="form-control"
                                                rows="4"
                                                placeholder="اكتب نص الرد المقدم للمشتكي..."></textarea>
                                    </div>
                                </div>

                                {{-- document --}}
                                <div class="col-12">

                                    <label class="form-label fw-semibold small">
                                        <i class="bi bi-paperclip me-1"></i>
                                        إرفاق مستند (اختياري)
                                    </label>

                                    <input type="file"
                                        name="document_action"
                                        class="form-control"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">

                                    <div class="form-text">
                                        PDF, Word, Excel, صور — الحد الأقصى 10 Mo
                                    </div>
                                </div>

                                {{-- bouton --}}
                                <div class="col-12 d-flex justify-content-end">

                                    <button type="submit"
                                            class="btn btn-primary px-4">

                                        <i class="bi bi-plus-lg me-1"></i>
                                        حفظ الإجراء
                                    </button>

                                </div>

                            </div>

                        </form>

                    </div>
                </div>

            </div>

            {{-- =========================
                COLONNE DROITE : HISTORIQUE
            ========================== --}}
            <div class="col-lg-7">

                <div class="card border h-100">

                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-clock-history me-1 text-secondary"></i>
                            سجل الإجراءات
                        </h6>
                    </div>

                    <div class="card-body">

                        @if($reclamation->actions->isEmpty())

                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-list-check fs-1 d-block mb-2 opacity-25"></i>
                                لا يوجد أي إجراء مسجل حالياً.
                            </div>

                        @else

                            <div class="position-relative">

                                @if($reclamation->actions->count() > 1)
                                    <div style="
                                        position:absolute;
                                        right:23px;
                                        top:40px;
                                        bottom:40px;
                                        width:2px;
                                        background: linear-gradient(to bottom, #0d6efd55, #dee2e6);
                                        z-index:0;">
                                    </div>
                                @endif

                                @foreach($reclamation->actions as $action)

                                    @php
                                        $typeActionLib = $action->typeAction?->type_action ?? '';

                                        [$iconAction, $colorAction] = match(true) {
                                            $typeActionLib === 'إحالة' => ['bi-arrow-left-circle-fill', '#fd7e14'],
                                            $typeActionLib === 'رد'    => ['bi-chat-quote-fill', '#198754'],
                                            default                    => ['bi-arrow-left-circle', '#0d6efd'],
                                        };

                                        $commentaire = $action->commentaire ?? '';
                                        $reponse     = null;

                                        if (
                                            str_contains($commentaire, '**Réponse :**') ||
                                            str_contains($commentaire, '**الرد :**')
                                        ) {
                                            $delimiter = str_contains($commentaire, '**الرد :**')
                                                ? '**الرد :**'
                                                : '**Réponse :**';

                                            $parts = explode($delimiter, $commentaire, 2);

                                            $commentaire = trim($parts[0]);
                                            $reponse     = trim($parts[1]);
                                        }
                                    @endphp

                                    <div class="d-flex gap-3 mb-3 position-relative"
                                        style="z-index:1;">

                                        {{-- icon --}}
                                        <div class="flex-shrink-0">

                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white"
                                                style="
                                                    width:48px;
                                                    height:48px;
                                                    background:{{ $colorAction }};
                                                    box-shadow:0 0 0 4px {{ $colorAction }}33;
                                                ">

                                                <i class="bi {{ $iconAction }} fs-5"></i>
                                            </div>
                                        </div>

                                        {{-- card --}}
                                        <div class="card border w-100">

                                            <div class="card-body py-3">

                                                {{-- header --}}
                                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">

                                                    <div>

                                                        <div class="fw-bold">
                                                            {{ $typeActionLib ?: '—' }}
                                                        </div>

                                                        <div class="text-muted small">

                                                            <i class="bi bi-calendar3 me-1"></i>
                                                            {{ $action->date_action?->format('Y/m/d') ?? '—' }}

                                                            @if($action->structure)
                                                                &nbsp;·&nbsp;
                                                                <i class="bi bi-diagram-3 me-1"></i>
                                                                {{ $action->structure->nom }}
                                                            @endif

                                                            @if($action->createdBy)
                                                                &nbsp;·&nbsp;
                                                                <i class="bi bi-person me-1"></i>
                                                                {{ $action->createdBy->name }}
                                                            @endif

                                                        </div>

                                                    </div>

                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modal-action-{{ $action->id }}">
                                                        <i class="bi bi-pencil me-1"></i>تعديل
                                                    </button>

                                                </div>

                                                {{-- commentaire --}}
                                                @if($commentaire)

                                                    <p class="small text-muted mb-2 lh-lg"
                                                    style="white-space: pre-wrap;">

                                                        {{ $commentaire }}

                                                    </p>

                                                @endif

                                                {{-- réponse --}}
                                                @if($reponse)

                                                    <div class="border border-success rounded-2 p-2 mt-2 bg-success bg-opacity-10">

                                                        <div class="small fw-bold text-success-emphasis mb-1">
                                                            <i class="bi bi-chat-quote me-1"></i>
                                                            الرد المقدم:
                                                        </div>

                                                        <p class="small mb-0 lh-lg"
                                                        style="white-space: pre-wrap;">

                                                            {{ $reponse }}

                                                        </p>

                                                    </div>

                                                @endif

                                                {{-- إحالة --}}
                                                @if($typeActionLib === 'إحالة' && $action->structure)

                                                    <div class="border border-warning rounded-2 p-2 mt-2 bg-warning bg-opacity-10">

                                                        <div class="small fw-bold text-warning-emphasis mb-1">
                                                            <i class="bi bi-diagram-3 me-1"></i>
                                                            تمت الإحالة إلى:
                                                        </div>

                                                        <span class="small">
                                                            {{ $action->structure->nom }}
                                                        </span>

                                                    </div>

                                                @endif

                                            </div>

                                        </div>

                                    </div>

                                @endforeach

                            </div>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="tab-pane fade" id="tab-jugements">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-hammer me-1 text-success"></i>الأحكام</h6>
            <button type="button" class="btn btn-sm btn-primary"
                    data-bs-toggle="modal" data-bs-target="#modalAjouterJugement">
                <i class="bi bi-plus-lg me-1"></i>إضافة حكم
            </button>
        </div>

        @forelse($reclamation->jugements as $jugement)
            @php $prep = $jugement->estPreparatoire(); @endphp

            <div class="card border mb-3 {{ $prep ? 'border-purple' : '' }}"
                 style="border-width:2px !important; border-color: {{ $prep ? '#7c3aed' : '#0f766e' }} !important;">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="fw-bold" style="color: {{ $prep ? '#6b21a8' : '#0f766e' }}">
                            <i class="bi bi-hammer me-1"></i>
                            حكم بتاريخ {{ $jugement->date_jugement->format('d/m/Y') }}
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge {{ $prep ? 'bg-purple' : 'bg-success' }} bg-opacity-10 border"
                                  style="color: {{ $prep ? '#6b21a8' : '#166534' }}">
                                {{ $jugement->typeJugement->type_jugement ?? '—' }}
                            </span>
                            @if($jugement->est_definitif)
                                <span class="badge bg-warning bg-opacity-25 text-dark border border-warning">
                                    <i class="bi bi-lock me-1"></i>نهائي
                                </span>
                            @endif

                            <button type="button" class="btn btn-sm btn-outline-warning"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditJugement{{ $jugement->id }}"
                                    title="تعديل">
                                <i class="bi bi-pencil"></i>
                            </button>

                            @role('admin')
                            <x-modal-delete
                                :action="route('reclamations.jugements.destroy', [$reclamation, $jugement])"
                                modal-id="deleteJugement{{ $jugement->id }}"
                                trigger-label=""
                                trigger-class="btn btn-sm btn-outline-danger"
                                trigger-icon="bi-trash"
                                title="حذف الحكم"
                                :description="'حكم بتاريخ ' . $jugement->date_jugement->format('d/m/Y')"
                                warning="هل أنت متأكد من حذف هذا الحكم؟"
                                confirm-label="نعم، حذف"
                            />
                            @endrole
                        </div>
                    </div>

                    <div class="small text-muted mb-2">
                        <i class="bi bi-person-badge me-1"></i>القاضي : {{ $jugement->juge->nom_complet ?? '—' }}
                    </div>

                    <div class="small lh-lg bg-white border rounded-2 p-2" style="white-space: pre-line;">{{ $jugement->contenu_dispositif }}</div>
                </div>
            </div>
        @empty
            <div class="text-center py-5 text-muted">
                <i class="bi bi-hammer fs-1 d-block mb-2 opacity-25"></i>
                لم يُسجَّل أي حكم لهذه الشكاية بعد.
            </div>
        @endforelse
    </div>

    <div class="tab-pane fade" id="tab-documents">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-paperclip me-1 text-primary"></i>المستندات المرفقة</h6>
        </div>

        @if($reclamation->documents->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="bi bi-file-earmark fs-1 d-block mb-2 opacity-25"></i>
                لا توجد مستندات مرفقة بهذه الشكاية.
            </div>
        @else
        <div class="row g-3">
            @foreach($reclamation->documents as $doc)
            @php
                $ext  = strtolower(pathinfo($doc->fichier_path ?? '', PATHINFO_EXTENSION));
                $icon = match($ext) {
                    'pdf'         => 'bi-file-earmark-pdf text-danger',
                    'doc','docx'  => 'bi-file-earmark-word text-primary',
                    'xls','xlsx'  => 'bi-file-earmark-excel text-success',
                    'jpg','jpeg','png' => 'bi-file-earmark-image text-warning',
                    default       => 'bi-file-earmark text-secondary',
                };
            @endphp
            <div class="col-md-4 col-lg-3">
                <div class="card border h-100 text-center">
                    <div class="card-body py-4">
                        <i class="bi {{ $icon }} fs-1 mb-2"></i>
                        <div class="small fw-bold text-truncate w-100" title="{{ $doc->titre_document }}">{{ $doc->titre_document }}</div>
                        @if($doc->typeDocument)
                            <span class="badge bg-light text-secondary border small mt-1">{{ $doc->typeDocument->type_document }}</span>
                        @endif
                        <div class="text-muted mt-1" style="font-size:.7rem">{{ $doc->date_depot?->format('Y/m/d') ?? '—' }}</div>
                    </div>
                    <div class="card-footer bg-white py-2">
                        <a href="{{ route('reclamations.documents.download', [$reclamation, $doc]) }}" class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-download me-1"></i>تحميل
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>


@php
    $champsJugement = function ($j = null) use ($typesJugement, $juges) {
        return compact('j', 'typesJugement', 'juges');
    };
@endphp

{{-- Ajouter --}}
<div class="modal fade" id="modalAjouterJugement" tabindex="-1" dir="rtl">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-bottom d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-semibold mb-0">
                    <i class="bi bi-hammer me-1 text-primary"></i>إضافة حكم
                </h5>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formAjouterJugement"
                      action="{{ route('reclamations.jugements.store', $reclamation) }}" method="POST">
                    @csrf
                    @include('reclamations._jugement_fields', $champsJugement(null))
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" form="formAjouterJugement" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>حفظ الحكم
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modifier --}}
@foreach($reclamation->jugements as $jugement)
    <div class="modal fade" id="modalEditJugement{{ $jugement->id }}" tabindex="-1" dir="rtl">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="modal-title fw-semibold mb-0">
                        <i class="bi bi-pencil me-1 text-warning"></i>
                        تعديل الحكم بتاريخ {{ $jugement->date_jugement->format('d/m/Y') }}
                    </h5>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditJugement{{ $jugement->id }}"
                          action="{{ route('reclamations.jugements.update', [$reclamation, $jugement]) }}"
                          method="POST">
                        @csrf @method('PUT')
                        @include('reclamations._jugement_fields', $champsJugement($jugement))
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" form="formEditJugement{{ $jugement->id }}" class="btn btn-warning">
                        <i class="bi bi-check-lg me-1"></i>حفظ التعديلات
                    </button>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- Erreurs de validation : on rouvre l'onglet et la modale d'ajout --}}
@if($errors->hasAny(['date_jugement', 'contenu_dispositif', 'id_type_jugement', 'id_juge']))
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tab = document.querySelector('[data-bs-target="#tab-jugements"]');
            if (tab) new bootstrap.Tab(tab).show();
            const m = document.getElementById('modalAjouterJugement');
            if (m) bootstrap.Modal.getOrCreateInstance(m).show();
        });
    </script>
    @endpush
@endif

@endsection
@push('scripts')
{{-- Modals de modification des actions (hors de la timeline pour éviter les soucis de z-index) --}}
@foreach($reclamation->actions as $action)
    @php $reouvrir = (int) old('_action_id') === $action->id; @endphp
    <div class="modal fade" id="modal-action-{{ $action->id }}" tabindex="-1" aria-hidden="true"
         @if($reouvrir) data-reopen="1" @endif>
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST"
                  action="{{ route('reclamations.actions.update', [$reclamation, $action]) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_action_id" value="{{ $action->id }}">

                <div class="modal-header">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-pencil-square me-1 text-primary"></i>تعديل الإجراء
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    @if($reouvrir && $errors->any())
                        <div class="alert alert-danger small py-2">
                            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">نوع الإجراء <span class="text-danger">*</span></label>
                        <select name="id_type_action" class="form-select" required>
                            @foreach($typesAction as $type)
                                <option value="{{ $type->id }}"
                                    @selected((int) ($reouvrir ? old('id_type_action') : $action->id_type_action) === $type->id)>
                                    {{ $type->type_action }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">التاريخ <span class="text-danger">*</span></label>
                        <input type="date" name="date_action" class="form-control" required
                               value="{{ $reouvrir ? old('date_action') : $action->date_action?->format('Y-m-d') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">الهيكل</label>
                        <select name="id_structure" class="form-select">
                            <option value="">— بدون —</option>
                            @foreach($structuresAction as $structure)
                                <option value="{{ $structure->id }}"
                                    @selected((int) ($reouvrir ? old('id_structure') : $action->id_structure) === $structure->id)>
                                    {{ $structure->nom }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold small">ملاحظات</label>
                        <textarea name="commentaire" class="form-control" rows="4"
                                  maxlength="7000">{{ $reouvrir ? old('commentaire') : $action->commentaire }}</textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg ms-1"></i>حفظ
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const m = document.querySelector('.modal[data-reopen="1"]');
        if (m) {
            const tab = document.querySelector('[data-bs-target="#tab-suivi"]');
            if (tab) new bootstrap.Tab(tab).show();
            new bootstrap.Modal(m).show();
        }
    });
</script>
@endpush
@push('scripts')
<script>
(function () {

    const hash = window.location.hash;
    if (hash) {
        const tab = document.querySelector('[data-bs-target="' + hash + '"]');
        if (tab) new bootstrap.Tab(tab).show();
    }

    const selectType   = document.getElementById('select-type-action');
    const blocStruct   = document.getElementById('bloc-structure');
    const blocReponse  = document.getElementById('bloc-reponse');
    const inputReponse = document.getElementById('input-reponse');

    const sel1         = document.getElementById('sel-niveau-1');
    const sel2         = document.getElementById('sel-niveau-2');
    const sel3         = document.getElementById('sel-niveau-3');
    const hiddenStruct = document.getElementById('hidden-id-structure');
    const labelDiv     = document.getElementById('struct-selected-label');
    const labelText    = document.getElementById('struct-selected-text');

    if (!selectType) return;

    // ── Données 3 niveaux injectées depuis PHP ────────────────────────────
    // Structure : { id: { nom, enfants: { id: { nom, enfants: {...} } } } }
    const niveau1 = {
        @foreach($structures as $s)
        {{ $s->id }}: {
            nom: "{{ addslashes($s->nom) }}",
            enfants: {
                @foreach($s->enfants as $e)
                {{ $e->id }}: {
                    nom: "{{ addslashes($e->nom) }}",
                    enfants: {
                        @foreach($e->enfants as $se)
                        {{ $se->id }}: { nom: "{{ addslashes($se->nom) }}" },
                        @endforeach
                    }
                },
                @endforeach
            }
        },
        @endforeach
    };

    // ── Utilitaire : définir la valeur finale sélectionnée ────────────────
    function setFinalValue(id, nom) {
        hiddenStruct.value = id || '';
        if (id && nom) {
            labelText.textContent = nom;
            labelDiv.style.display = '';
        } else {
            labelDiv.style.display = 'none';
        }
    }

    // ── Reset complet de la cascade ───────────────────────────────────────
    function resetCascade() {
        sel1.value = '';
        resetFrom(2);
    }

    // ── Reset à partir d'un niveau donné ─────────────────────────────────
    function resetFrom(niveau) {
        if (niveau <= 2) {
            sel2.innerHTML = '<option value="">— اختر الهيكل الفرعي —</option>';
            sel2.style.display = 'none';
        }
        if (niveau <= 3) {
            sel3.innerHTML = '<option value="">— اختر الهيكل الفرعي الثاني —</option>';
            sel3.style.display = 'none';
        }
        setFinalValue('', '');
    }

    // ── Remplir un select avec une liste d'objets {id, nom} ──────────────
    function fillSelect(sel, items, placeholder) {
        sel.innerHTML = '<option value="">' + placeholder + '</option>';
        Object.entries(items).forEach(function([id, obj]) {
            const opt = document.createElement('option');
            opt.value       = id;
            opt.textContent = obj.nom;
            sel.appendChild(opt);
        });
        sel.style.display = '';
    }

    // ── Type d'action → afficher/masquer les blocs ───────────────────────
    function updateBlocs() {
        const val     = parseInt(selectType.value, 10);
        const isIhala = window._typeActionIhala && val === window._typeActionIhala;
        const isRad   = window._typeActionRad   && val === window._typeActionRad;

        blocStruct.style.display  = isIhala ? '' : 'none';
        blocReponse.style.display = isRad   ? '' : 'none';

        if (inputReponse) inputReponse.required = isRad;
        if (!isIhala) resetCascade();
    }

    selectType.addEventListener('change', updateBlocs);
    updateBlocs();

    // ── Niveau 1 → charger niveau 2 ──────────────────────────────────────
    sel1.addEventListener('change', function () {
        resetFrom(2);

        const id  = this.value;
        if (!id) return;

        const node = niveau1[id];
        if (!node) return;

        const enfants = node.enfants || {};
        const count   = Object.keys(enfants).length;

        if (count > 0) {
            // A des enfants → afficher niveau 2, pas de valeur finale encore
            fillSelect(sel2, enfants, '— اختر الهيكل الفرعي —');
            setFinalValue('', '');
        } else {
            // Feuille niveau 1 → valeur finale = ce parent
            sel2.style.display = 'none';
            setFinalValue(id, node.nom);
        }
    });

    // ── Niveau 2 → charger niveau 3 ──────────────────────────────────────
    sel2.addEventListener('change', function () {
        resetFrom(3);

        const id1  = sel1.value;
        const id2  = this.value;
        if (!id2) {
            // L'utilisateur a remis sur "— choisir —" → valeur finale = parent niveau 1
            const node1 = niveau1[id1];
            if (node1) setFinalValue(id1, node1.nom);
            return;
        }

        const node1   = niveau1[id1];
        const node2   = node1 && node1.enfants ? node1.enfants[id2] : null;
        if (!node2) return;

        const enfants = node2.enfants || {};
        const count   = Object.keys(enfants).length;

        if (count > 0) {
            // A des sous-enfants → afficher niveau 3
            fillSelect(sel3, enfants, '— اختر الهيكل الفرعي الثاني —');
            setFinalValue('', '');
        } else {
            // Feuille niveau 2 → valeur finale = cet enfant
            sel3.style.display = 'none';
            setFinalValue(id2, node2.nom);
        }
    });

    // ── Niveau 3 → valeur finale ──────────────────────────────────────────
    sel3.addEventListener('change', function () {
        const id1  = sel1.value;
        const id2  = sel2.value;
        const id3  = this.value;

        if (!id3) {
            // Remis sur "— choisir —" → valeur finale = niveau 2
            const node2 = niveau1[id1]?.enfants?.[id2];
            if (node2) setFinalValue(id2, node2.nom);
            return;
        }

        const node3 = niveau1[id1]?.enfants?.[id2]?.enfants?.[id3];
        if (node3) setFinalValue(id3, node3.nom);
    });

})();
</script>
@endpush