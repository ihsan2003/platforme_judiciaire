{{-- resources/views/reclamations/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'تعديل الشكاية — ' . $reclamation->objet)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
    <li class="breadcrumb-item"><a href="{{ route('reclamations.index') }}">الشكايات</a></li>
    <li class="breadcrumb-item active">تعديل</li>
@endsection

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-12">
        
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-pencil-square me-2 text-primary"></i>تعديل بيانات الشكاية</h4>
                <p class="text-muted small mb-0">يرجى تحديث المعلومات الضرورية في النموذج أدناه.</p>
            </div>
            <a href="{{ route('reclamations.show', $reclamation) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-right ms-1"></i>العودة للشكاية
            </a>
        </div>

        <form action="{{ route('reclamations.update', $reclamation) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-4">
                <div class="col-md-8">
                    @include('reclamations._localisation')
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <div class="mb-4">
                                <label class="form-label fw-semibold small">الموضوع <span class="text-danger">*</span></label>
                                <input type="text" name="objet" class="form-control @error('objet') is-invalid @enderror" 
                                       value="{{ old('objet', $reclamation->objet) }}" required placeholder="أدخل موضوع الشكاية...">
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold small">التفاصيل / الوصف <span class="text-danger">*</span></label>
                                <textarea name="details" class="form-control @error('details') is-invalid @enderror" 
                                          rows="8" required placeholder="اشرح تفاصيل الشكاية هنا...">{{ old('details', $reclamation->details) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body pt-0">
                            <div class="mb-3 mt-3">
                                @include('reclamations._parties_bloc', ['colParties' => 'col-12'])
                            </div>

                            <div>
                                <label class="form-label fw-semibold small">نوع الشكاية <span class="text-danger">*</span></label>
                                <select name="id_type_reclamation" class="form-select @error('id_type_reclamation') is-invalid @enderror" required>
                                    @foreach($typesReclamation as $type)
                                        <option value="{{ $type->id }}" @selected(old('id_type_reclamation', $reclamation->id_type_reclamation) == $type->id)>
                                            {{ $type->type_reclamation }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @include('reclamations._dossier_fields')


                            <div class="mb-3">
                                <label class="form-label fw-semibold small">حالة الشكاية <span class="text-danger">*</span></label>
                                <select name="id_statut_reclamation" class="form-select @error('id_statut_reclamation') is-invalid @enderror" required>
                                    @foreach($statuts as $statut)
                                        <option value="{{ $statut->id }}" @selected(old('id_statut_reclamation', $reclamation->id_statut_reclamation) == $statut->id)>
                                            {{ $statut->statut_reclamation }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-0">
                                <label class="form-label fw-semibold small">تاريخ الاستلام <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="date" name="date_reception" class="form-control @error('date_reception') is-invalid @enderror" 
                                           value="{{ old('date_reception', $reclamation->date_reception?->format('Y-m-d')) }}" required>
                                </div>
                            </div>
                            
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-3">

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg ms-1"></i>
                            حفظ التعديلات
                        </button>

                        <a href="{{ route('reclamations.show', $reclamation) }}"
                        class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg ms-1"></i>
                            إلغاء
                        </a>

                    </div>                   
                </div>
            </div>
        </form>

        {{-- ═══ تعديل الإجراءات (hors du formulaire principal pour éviter les formulaires imbriqués) ═══ --}}
        <div class="card border-0 shadow-sm mt-4" id="section-actions">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-clock-history me-2 text-primary"></i>الإجراءات
                <span class="badge bg-primary ms-1">{{ $reclamation->actions->count() }}</span>
            </div>
            <div class="card-body p-0">
                @if($reclamation->actions->isEmpty())
                    <p class="text-muted small text-center my-4">لا توجد إجراءات مسجلة لهذه الشكاية.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>نوع الإجراء</th>
                                    <th>التاريخ</th>
                                    <th>الهيكل</th>
                                    <th>ملاحظات</th>
                                    <th style="width:90px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reclamation->actions as $action)
                                    <tr>
                                        <td>{{ $action->typeAction?->type_action ?? '—' }}</td>
                                        <td>{{ $action->date_action?->format('Y/m/d') ?? '—' }}</td>
                                        <td>{{ $action->structure?->nom ?? '—' }}</td>
                                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($action->commentaire, 80) ?: '—' }}</td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modal-action-{{ $action->id }}">
                                                <i class="bi bi-pencil"></i> تعديل
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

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
    </div>
</div>

@endsection

@push('styles')
<style>
    .form-control:focus, .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.1);
    }
    .input-group-text {
        border-right: 1px solid #dee2e6 !important;
        border-left: 0 !important;
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const m = document.querySelector('.modal[data-reopen="1"]');
        if (m && window.bootstrap) { new bootstrap.Modal(m).show(); }
    });
</script>
@endpush
