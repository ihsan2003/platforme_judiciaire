{{-- resources/views/reclamations/create_ar.blade.php --}}
@extends('layouts.app')

@section('title', 'شكاية جديدة')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">الرئيسية</a>
    </li>

    <li class="breadcrumb-item">
        <a href="{{ route('reclamations.index') }}">الشكايات</a>
    </li>

    <li class="breadcrumb-item active">
        شكاية جديدة
    </li>
@endsection

@section('content')

<div dir="rtl">

<div class="d-flex align-items-center justify-content-between mb-4">


    <div>
        <h4 class="fw-bold mb-1">
            <i class="bi bi-chat-left-text text-primary ms-2"></i>
            شكاية جديدة
        </h4>

        <p class="text-muted small mb-0">
            اختر المشتكي والطرف الآخر، وأدخل معلوماتهما فقط إذا لم يكونا موجودين.
        </p>
    </div>

    <a href="{{ route('reclamations.index') }}"
       class="btn btn-outline-secondary btn-sm">
        العودة إلى القائمة
        <i class="bi bi-arrow-right ms-1"></i>
    </a>

</div>

<form action="{{ route('reclamations.store') }}"
      method="POST"
      enctype="multipart/form-data">

@csrf

<div class="row g-4">
    <div class="col-lg-8">

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white border-bottom py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-people ms-2 text-primary"></i>
                    أطراف الشكاية
                </h6>
            </div>

            <div class="card-body">
                @include('reclamations._parties_bloc')
            </div>

        </div>

        @include('reclamations._localisation')

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white border-bottom py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-chat-left-dots ms-2 text-primary"></i>
                    تفاصيل الشكاية
                </h6>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-sm-12">

                        <label class="form-label fw-semibold small">
                            الموضوع <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="objet"
                               class="form-control @error('objet') is-invalid @enderror"
                               value="{{ old('objet') }}"
                               placeholder="موضوع النزاع"
                               required>

                        @error('objet')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>


                    <div class="col-12">

                        <label class="form-label fw-semibold small">
                            الوصف التفصيلي
                        </label>

                        <textarea name="details"
                                  class="form-control @error('details') is-invalid @enderror"
                                  rows="5"
                                  placeholder="تفاصيل الشكاية ...">{{ old('details') }}</textarea>

                        @error('details')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white border-bottom py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-sliders ms-2 text-primary"></i>
                    الإعدادات
                </h6>
            </div>

            <div class="card-body">

                <div class="mb-2">

                    <div>

                        <label class="form-label fw-semibold small">
                            نوع الشكاية <span class="text-danger">*</span>
                        </label>

                        <select name="id_type_reclamation"
                                class="form-select @error('id_type_reclamation') is-invalid @enderror"
                                required>

                            <option value="">
                                — اختر —
                            </option>

                            @foreach($typesReclamation as $type)

                                <option value="{{ $type->id }}"
                                    @selected(old('id_type_reclamation') == $type->id)>

                                    {{ $type->type_reclamation }}

                                </option>

                            @endforeach

                        </select>

                        @error('id_type_reclamation')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    @include('reclamations._dossier_fields')

                    <div class="mt-2">

                        <label class="form-label fw-semibold small">
                            تاريخ الاستلام <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="date_reception"
                               class="form-control @error('date_reception') is-invalid @enderror"
                               value="{{ old('date_reception', date('Y-m-d')) }}"
                               required>

                        @error('date_reception')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="mt-2">
                        <label class="form-label fw-semibold small">
                            الحالة الأولية
                        </label>

                        <select name="id_statut_reclamation"
                                class="form-select @error('id_statut_reclamation') is-invalid @enderror">

                            <option value="">
                                — اختر —
                            </option>

                            @foreach($statuts as $statut)

                                <option value="{{ $statut->id }}"
                                    @selected(old('id_statut_reclamation') == $statut->id)>

                                    {{ $statut->statut_reclamation }}

                                </option>

                            @endforeach

                        </select>

                        @error('id_statut_reclamation')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                </div>

                <div class="mb-2">
                    <label class="form-label fw-semibold small">
                        نوع الوثيقة (اختياري)
                    </label>
                    <select name="id_type_document"
                            class="form-select @error('id_type_document') is-invalid @enderror">
                        <option value=""> — اختر —</option>
                        @foreach($typesDocuments as $type)
                            <option value="{{ $type->id }}"
                                @selected(old('id_type_document') == $type->id)>
                                {{ $type->type_document }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_type_document')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                    <div class="form-text">
                        يرجى اختيار نوع الوثيقة في حال إرفاق ملف.
                    </div>
                </div>

                <div>

                    <label class="form-label fw-semibold small">
                        وثيقة مرفقة (اختياري)
                    </label>

                    <input type="file"
                           name="document"
                           class="form-control @error('document') is-invalid @enderror"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">

                    @error('document')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="form-text">
                        PDF ،Word ،Excel ،صور — الحد الأقصى 10 Mo
                    </div>

                </div>

            </div>

        </div>

        <div class="d-grid gap-2 mt-3">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg ms-1"></i>
                حفظ الشكاية
            </button>

            <a href="{{ route('reclamations.index') }}"
            class="btn btn-outline-secondary">
                <i class="bi bi-x-lg ms-1"></i>
                إلغاء
            </a>

        </div>

    </div>

</div>


</form>

</div>

@endsection

