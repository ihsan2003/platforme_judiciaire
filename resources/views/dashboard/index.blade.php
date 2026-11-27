{{-- resources/views/dashboard/index.blade.php --}}
@extends('layouts.app')

@section('title', 'لوحة التحكم')


@push('styles')
    @vite('resources/css/dashboard.css')
@endpush

@section('content')

{{-- ══ HERO BANNER ══ --}}
<div class="hero-banner mb-4" style="direction: rtl; background-image: url('{{ asset('images/dashboard-bg.jpg') }}');">
    <div style="position:relative;z-index:1; text-align: right;">
        <h2 class="fw-bold mb-1 text-white" style="font-size:1.25rem">
            مرحباً، {{ auth()->user()->name }} 👋
        </h2>
        <p class="mb-3" style="color:rgba(255,255,255,.55);font-size:.82rem">
            {{ now()->translatedFormat('l d F Y') }}
        </p>
        <div class="d-flex flex-wrap gap-2">
            @if($alertes['audiences_proches'] > 0)
            <span style="background:rgba(200,168,75,.15);color:var(--accent);border:1px solid rgba(200,168,75,.25);padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:600">
                <i class="bi bi-calendar-check me-1"></i>{{ $alertes['audiences_proches'] }} جلسة (جلسات) خلال 7 أيام
            </span>
            @endif
            @if($alertes['reclamations_en_cours'] > 0)
            <span style="background:rgba(239,68,68,.12);color:#fca5a5;border:1px solid rgba(239,68,68,.2);padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:600">
                <i class="bi bi-exclamation-triangle me-1"></i>{{ $alertes['reclamations_en_cours'] }} شكاية قيد المعالجة
            </span>
            @endif
            @if($alertes['jugements_non_definitifs'] > 0)
            <span style="background:rgba(255,255,255,.12);color:#e5e7eb;border:1px solid rgba(255,255,255,.2);padding:4px 12px;border-radius:20px;font-size:.72rem;font-weight:600">
                <i class="bi bi-clock me-1"></i>{{ $alertes['jugements_non_definitifs'] }} أحكام غير نهائية
            </span>
            @endif
        </div>
    </div>
</div>

{{-- ══ STAT CARDS : ملفات / شكايات / إنذارات (un seul bloc) ══ --}}
@php
    $signe = fn ($pct) => $pct >= 0 ? '+' : '-';
    $pctDe = fn ($v, $t) => $t > 0 ? round($v / $t * 100) : 0;
    $upDossiers = $dossiers['croissance_pct'] > 0 ? true : ($dossiers['croissance_pct'] < 0 ? false : null);

    $cartes = [
        ['label'=>'إجمالي الملفات', 'value'=>$dossiers['total'], 'icon'=>'bi-folder2-open', 'bg'=>'#e0f2fe','ic'=>'#0369a1',
            'trend_sign'=>$signe($dossiers['croissance_pct']), 'trend_num'=>abs($dossiers['croissance_pct']), 'trend_suffix'=>'% هذا الشهر', 'up'=>$upDossiers, 'arrow'=>$upDossiers],
        ['label'=>'الملفات النشطة', 'value'=>$dossiers['actifs'], 'icon'=>'bi-activity', 'bg'=>'#dcfce7','ic'=>'#15803d',
            'trend_sign'=>null, 'trend_num'=>$dossiers['actifs_ce_mois'], 'trend_suffix'=>' هذا الشهر', 'up'=>$dossiers['up_actifs'], 'arrow'=>$dossiers['up_actifs']],

        ['label'=>'إجمالي الشكايات', 'value'=>$reclamations['total'], 'icon'=>'bi-chat-left-text', 'bg'=>'#fce7f3','ic'=>'#9d174d',
            'trend_sign'=>$signe($reclamations['croissance_pct']), 'trend_num'=>abs($reclamations['croissance_pct']), 'trend_suffix'=>'% هذا الشهر', 'up'=>$reclamations['up_pct'], 'arrow'=>$reclamations['arrow_pct']],
        ['label'=>'شكايات قيد المعالجة', 'value'=>$reclamations['en_cours'], 'icon'=>'bi-hourglass-split', 'bg'=>'#fef3c7','ic'=>'#b45309',
            'trend_sign'=>null, 'trend_num'=>$pctDe($reclamations['en_cours'], $reclamations['total']), 'trend_suffix'=>'% من الشكايات', 'up'=>null, 'arrow'=>null],

        ['label'=>'إجمالي الإنذارات', 'value'=>$avertissements['total'], 'icon'=>'bi-exclamation-octagon', 'bg'=>'#ffedd5','ic'=>'#c2410c',
            'trend_sign'=>$signe($avertissements['croissance_pct']), 'trend_num'=>abs($avertissements['croissance_pct']), 'trend_suffix'=>'% هذا الشهر', 'up'=>$avertissements['up_pct'], 'arrow'=>$avertissements['arrow_pct']],
        ['label'=>'إنذارات في طور الإجراء', 'value'=>$avertissements['en_cours'], 'icon'=>'bi-hourglass-split', 'bg'=>'#fef3c7','ic'=>'#b45309',
            'trend_sign'=>null, 'trend_num'=>$pctDe($avertissements['en_cours'], $avertissements['total']), 'trend_suffix'=>'% من الإنذارات', 'up'=>null, 'arrow'=>null],
    ];
@endphp

@include('dashboard._stat_cards', ['cards' => $cartes, 'colClass' => 'col-6 col-md-4 col-xl-2'])

@php
    $C_DOSS = '#0369a1'; $C_REC = '#9d174d'; $C_AVE = '#c2410c'; $C_FIN = '#15803d';
    $BLUE = '#378ADD'; $GREEN = '#639922'; $AMBER = '#BA7517'; $GRAY = '#888780'; $RED = '#E24B4A';
    $palette = [$BLUE, $GREEN, $AMBER, $RED, '#7e22ce', '#0e9aa7', '#c2410c', $GRAY, '#d946ef', '#0891b2'];

    $dossHifd  = max(0, $dossiers['total'] - $dossiers['actifs'] - $dossiers['juges']);
    $pctPour   = $resultatsJugements['total'] > 0 ? round($resultatsJugements['pour'] / $resultatsJugements['total'] * 100) : 0;
    $degre     = $detail['dossiers_degre'];
    $reclamant = $detail['reclamations_reclamant'];
   @endphp


<div class="row g-3 mb-4" style="direction: rtl;">
    @include('dashboard._chart', [
        'titre' => ' توزيع الملفات ,الشكايات والإنذارات حسب نوعية الملف', 'icone' => 'bi-diagram-3', 'couleur' => '#7e22ce',
        'type' => 'grouped', 'col' => 'col-12', 'h' => 300,
        'labels' => $detail['affaire_comparaison']['labels'], 'series' => $detail['affaire_comparaison']['series'],
        'couleurs' => [$C_DOSS, $C_REC, $C_AVE], 'parAnnee' => $detail['affaire_comparaison']['par_annee'],
    ])
</div>

{{-- ══ الملفات القضائية ══ --}}

<div class="row g-3 mb-4" style="direction: rtl;">
    @include('dashboard._donut', [
        'titre' => 'التوزيع حسب الحالة', 'icone' => 'bi-pie-chart', 'couleur' => $C_DOSS,
        'labels' => ['نشطة', 'محكومة', 'محفوظة'], 'values' => [$dossiers['actifs'], $dossiers['juges'], $dossHifd],
        'colors' => [$BLUE, $GREEN, $GRAY], 'centreVal' => $dossiers['total'], 'centreLab' => 'الإجمالي',
    ])
    @include('dashboard._donut', [
        'titre' => 'الملفات حسب درجة التقاضي', 'icone' => 'bi-layers', 'couleur' => $C_DOSS,
        'labels' => $degre['labels'], 'values' => $degre['values'],
        'colors' => array_slice($palette, 0, max(1, count($degre['labels']))),
        'centreVal' => array_sum($degre['values']), 'centreLab' => 'ملف',
    ])
    @include('dashboard._donut', [
        'titre' => 'نتائج الأحكام', 'icone' => 'bi-feather', 'couleur' => $C_DOSS,
        'labels' => ['لصالح المؤسسة (مع)', 'ضد المؤسسة'], 'values' => [$resultatsJugements['pour'], $resultatsJugements['contre']],
        'colors' => [$GREEN, $RED], 'centreVal' => $pctPour . '%', 'centreLab' => 'لصالح المؤسسة',
    ])
    @include('dashboard._donut', [
        'titre' => 'حضور محامي المؤسسة في الجلسات', 'icone' => 'bi-person-check', 'couleur' => $C_DOSS,
        'labels' => ['حاضر', 'غائب'], 'values' => [$statsPresenceAvocat['present'], $statsPresenceAvocat['absent']],
        'colors' => [$GREEN, $RED], 'centreVal' => $statsPresenceAvocat['pct_present'] . '%', 'centreLab' => 'نسبة الحضور',
        'note' => '(الجلسات المنعقدة فقط — ' . $statsPresenceAvocat['total'] . ' جلسة)',
    ])
</div>

<div class="row g-3 mb-3" style="direction: rtl;">
    @include('dashboard._chart', [
        'titre' => 'عدد الملفات المفتوحة شهرياً', 'icone' => 'bi-graph-up', 'couleur' => $C_DOSS,
        'type' => 'line', 'col' => 'col-12', 'evolution' => 'dossiers',
        'labels' => $evolutionMois['labels'], 'values' => $evolutionMois['values'],
    ])
</div>

{{-- ══ الشكايات ══ --}}
<div class="row g-3 mb-4" style="direction: rtl;">
    @include('dashboard._donut', [
        'titre' => 'الشكايات حسب الحالة', 'icone' => 'bi-chat-left-text', 'couleur' => $C_REC,
        'labels' => ['قيد المعالجة', 'تمت المعالجة', 'مغلقة'],
        'values' => [$reclamations['en_cours'], $reclamations['traitees'], $reclamations['cloturees']],
        'colors' => [$AMBER, $GREEN, $GRAY], 'centreVal' => $reclamations['total'], 'centreLab' => 'الإجمالي',
    ])
    @include('dashboard._donut', [
        'titre' => 'الشكايات حسب نوع المشتكي', 'icone' => 'bi-people', 'couleur' => $C_REC,
        'labels' => $reclamant['labels'], 'values' => $reclamant['values'],
        'colors' => array_slice($palette, 0, max(1, count($reclamant['labels']))),
        'centreVal' => array_sum($reclamant['values']), 'centreLab' => 'شكاية',
    ])
    @include('dashboard._chart', [
        'titre' => 'الشكايات حسب النوع', 'icone' => 'bi-tags', 'couleur' => $C_REC,
        'type' => 'bar', 'col' => 'col-lg-6', 'h' => 300,
        'labels' => $reclamationsParType['labels'], 'values' => $reclamationsParType['values'], 'parAnnee' => $reclamationsParType['par_annee'],
    ])
</div>

<div class="row g-3 mb-4" style="direction: rtl;">
    @include('dashboard._chart', [
        'titre' => 'عدد الشكايات المتوصل بها شهرياً', 'icone' => 'bi-graph-up', 'couleur' => $C_REC,
        'type' => 'line', 'col' => 'col-12', 'evolution' => 'reclamations',
        'labels' => [], 'values' => [],
    ])
</div>

{{-- ══ الإنذارات ══ --}}

@php
    $aveStatut = $detail['avertissements_statut'];
    $aveType   = $detail['avertissements_type'];
@endphp
<div class="row g-3 mb-4" style="direction: rtl;">
    @include('dashboard._donut', [
        'titre' => 'توزيع الإنذارات حسب حالتها', 'icone' => 'bi-exclamation-octagon', 'couleur' => $C_AVE,
        'col' => 'col-md-6 col-lg-4',
        'labels' => $aveStatut['labels'], 'values' => $aveStatut['values'],
        'colors' => array_slice($palette, 0, max(1, count($aveStatut['labels']))),
        'centreVal' => array_sum($aveStatut['values']), 'centreLab' => 'إنذار',
    ])
    @include('dashboard._chart', [
        'titre' => 'توزيع الإنذارات حسب النوع', 'icone' => 'bi-tags', 'couleur' => $C_AVE,
        'type' => 'bar', 'col' => 'col-md-6 col-lg-8', 'h' => 300,
        'labels' => $aveType['labels'], 'values' => $aveType['values'], 'parAnnee' => $aveType['par_annee'],
    ])
</div>

<div class="row g-3 mb-4" style="direction: rtl;">
    @include('dashboard._chart', [
        'titre' => 'عدد الإنذارات شهرياً', 'icone' => 'bi-graph-up', 'couleur' => $C_AVE,
        'type' => 'line', 'col' => 'col-12', 'evolution' => 'avertissements',
        'labels' => $detail['avertissements_mensuel']['labels'], 'values' => $detail['avertissements_mensuel']['values'],
    ])
</div>

{{-- ══ المالية ══ --}}
<div class="row g-3 mb-4" style="direction: rtl;">
    @include('dashboard._chart', [
        'titre' => 'المبالغ المحكوم بها شهرياً (بالدرهم)', 'icone' => 'bi-graph-up-arrow', 'couleur' => $C_FIN,
        'type' => 'line', 'col' => 'col-lg-8', 'format' => 'money', 'evolution' => 'finances',
        'labels' => $statsFinancesGraphe['mensuel_labels'], 'values' => $statsFinancesGraphe['mensuel_values'],
    ])
    {{-- الخلاصة المالية --}}
    <div class="col-lg-4">
        <div class="card-modern h-100">
            <div class="card-modern-hd">
                <div class="card-modern-title">
                    <div class="card-icon-sm ms-2" style="background:#fef3c7;color:#b45309"><i class="bi bi-cash-stack"></i></div>
                    الخلاصة المالية
                </div>
            </div>
            <div class="card-modern-body">
                @php
                    $mTotal   = $statsFinancesGraphe['montant_total'];
                    $mPaye    = $statsFinancesGraphe['montant_paye'];
                    $mRestant = $statsFinancesGraphe['montant_restant'];
                    $mPour    = $statsFinancesGraphe['montant_pour'];
                    $mContre  = $statsFinancesGraphe['montant_contre'];
                    $pctPaye  = $mTotal > 0 ? min(100, round($mPaye/$mTotal*100)) : 0;
                    $fmt = fn($v) => $v >= 1000000
                        ? number_format($v/1000000,2,',',' ').' م.د'
                        : number_format($v,0,',',' ').' درهم';
                @endphp

                <div class="fin-row"><span class="fin-label-sm"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#1a3a5c;margin-left:4px"></span>إجمالي المحكوم به</span><span class="fin-val-sm">{{ $fmt($mTotal) }}</span></div>
                <div class="fin-bar"><div class="fin-bar-inner" style="width:100%;background:#1a3a5c"></div></div>

                <div class="fin-row"><span class="fin-label-sm"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#639922;margin-left:4px"></span>المؤدى</span><span class="fin-val-sm" style="color:#15803d">{{ $fmt($mPaye) }}</span></div>
                <div class="fin-bar"><div class="fin-bar-inner" style="width:{{ $pctPaye }}%;background:#639922"></div></div>
                <div class="mb-2 text-muted" style="font-size:.68rem; text-align: left;">تم تحصيل {{ $pctPaye }}%</div>

                <div class="fin-row"><span class="fin-label-sm"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#ef4444;margin-left:4px"></span>المتبقي</span><span class="fin-val-sm" style="color:#dc2626">{{ $fmt($mRestant) }}</span></div>
                <div class="fin-bar"><div class="fin-bar-inner" style="width:{{ 100-$pctPaye }}%;background:#ef4444"></div></div>

                <div class="mt-3 pt-3" style="border-top:1px solid var(--border)">
                    <div class="fin-row mb-1"><span class="fin-label-sm"><i class="bi bi-arrow-up-circle text-success me-1"></i>لصالح المؤسسة</span><span class="fin-val-sm" style="color:#15803d">{{ $fmt($mPour) }}</span></div>
                    <div class="fin-row"><span class="fin-label-sm"><i class="bi bi-arrow-down-circle text-danger me-1"></i>ضد المؤسسة</span><span class="fin-val-sm" style="color:#dc2626">{{ $fmt($mContre) }}</span></div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- ══ BOTTOM ROW : AGENDA + ALERTES + DOSSIERS ══ --}}
<div class="row g-3 mb-4" style="direction: rtl;">

    {{-- التنبيهات --}}
    <div class="col-lg-3">
        <div class="card-modern h-100">
            <div class="card-modern-hd">
                <div class="card-modern-title">
                    <div class="card-icon-sm ms-2" style="background:#fef3c7;color:#b45309"><i class="bi bi-exclamation-triangle"></i></div>
                    التنبيهات
                </div>
            </div>
            <div class="card-modern-body">
                <div class="alert-row-item">
                    <div class="alert-dot-sm" style="background:#3b82f6"></div>
                    <div style="flex:1;font-size:.82rem; text-align: right;"><i class="bi bi-calendar-event text-primary me-1"></i>جلسات (7 أيام)</div>
                    <span class="badge rounded-pill" style="background:#e0f2fe;color:#0369a1;font-size:.7rem">{{ $alertes['audiences_proches'] }}</span>
                </div>
                <div class="alert-row-item">
                    <div class="alert-dot-sm" style="background:#f59e0b"></div>
                    <div style="flex:1;font-size:.82rem; text-align: right;"><i class="bi bi-clock text-warning me-1"></i>أحكام غير نهائية</div>
                    <span class="badge rounded-pill" style="background:#fef3c7;color:#92400e;font-size:.7rem">{{ $alertes['jugements_non_definitifs'] }}</span>
                </div>
                <div class="alert-row-item" style="border:none">
                    <div class="alert-dot-sm" style="background:#ef4444"></div>
                    <div style="flex:1;font-size:.82rem; text-align: right;"><i class="bi bi-chat-dots text-danger me-1"></i>شكايات قيد المعالجة</div>
                    <span class="badge rounded-pill" style="background:#fce7f3;color:#9d174d;font-size:.7rem">{{ $alertes['reclamations_en_cours'] }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- جدول الجلسات --}}
    <div class="col-lg-5">
        <div class="card-modern h-100">
            <div class="card-modern-hd">
                <div class="card-modern-title">
                    <div class="card-icon-sm ms-2" style="background:#e0f2fe;color:#0369a1"><i class="bi bi-calendar-week"></i></div>
                    الجلسات القادمة — خلال 7 أيام
                </div>
                <a href="{{ route('audiences.index') }}?periode=semaine" style="font-size:.75rem;color:var(--accent);text-decoration:none;font-weight:600">عرض الكل ←</a>
            </div>
            <div class="card-modern-body" style="padding:0">
                @forelse($audiencesAVenir as $aud)
                <div class="agenda-item" style="padding-left:18px;padding-right:18px">
                    <div class="agenda-date">
                        <div class="agenda-day">{{ $aud->date_audience->format('d') }}</div>
                        <div class="agenda-mon">{{ $aud->date_audience->translatedFormat('M') }}</div>
                    </div>
                    <div class="agenda-body">
                        <div class="agenda-title">
                            @if($aud->dossierTribunal?->dossier)
                                <a href="{{ route('dossiers.show', $aud->dossierTribunal->dossier) }}" style="color:#1a3a5c;text-decoration:none">
                                    {{ $aud->dossierTribunal->numero_dossier_tribunal }}
                                </a>
                            @else <span class="text-muted">—</span> @endif
                        </div>
                        <div class="agenda-sub">
                            <i class="bi bi-bank me-1"></i>{{ $aud->dossierTribunal?->tribunal?->nom_tribunal ?? '?' }}
                            @if($aud->juge) · <i class="bi bi-person me-1"></i>{{ $aud->juge->nom_complet }}@endif
                        </div>
                    </div>
                    @if($aud->est_today)
                        <span class="badge rounded-pill" style="background:#fef3c7;color:#92400e;font-size:.64rem;white-space:nowrap">اليوم</span>
                    @else
                        <span class="badge rounded-pill" style="background:#dcfce7;color:#166534;font-size:.64rem;white-space:nowrap">
                            متبقي {{ now()->startOfDay()->diffInDays($aud->date_audience->startOfDay()) }} يوم
                        </span>
                    @endif
                </div>
                @empty
                <div class="text-center py-4 text-muted" style="font-size:.82rem">
                    <i class="bi bi-calendar-check d-block mb-1" style="font-size:1.8rem;opacity:.3"></i>
                    لا توجد أي جلسة خلال السبعة أيام القادمة
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- آخر الملفات --}}
    <div class="col-lg-4">
        <div class="card-modern h-100">
            <div class="card-modern-hd">
                <div class="card-modern-title">
                    <div class="card-icon-sm ms-2" style="background:#f1f5f9;color:#475569"><i class="bi bi-clock-history"></i></div>
                    آخر الملفات المنشأة
                </div>
                <a href="{{ route('dossiers.index') }}" style="font-size:.75rem;color:var(--accent);text-decoration:none;font-weight:600">عرض الكل ←</a>
            </div>
            <div style="overflow:hidden">
                <table class="table table-hover mb-0 mini-tbl">
                    <thead>
                        <tr>
                            <th>الرقم الداخلي</th>
                            <th>النوع</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($derniersDossiers as $d)
                        <tr>
                            <td>
                                <a href="{{ route('dossiers.show', $d) }}" class="fw-semibold text-decoration-none" style="color:#1a3a5c;font-size:.8rem">
                                    {{ $d->numero_dossier_tribunal }}
                                </a>
                            </td>
                            <td class="text-muted" style="font-size:.75rem">{{ Str::limit($d->typeAffaire?->affaire ?? '—', 12) }}</td>
                            <td>
                                @php
                                    $s = $d->statut?->statut_dossier ?? '—';
                                    
                                    // Adaptations des labels arabes selon le contenu attendu
                                    $s_ar = match(true) {
                                        str_contains($s,'cours')   => 'قيد النظر',
                                        str_contains($s,'Clôturé') => 'مغلق',
                                        str_contains($s,'Jugé')    => 'محكوم',
                                        str_contains($s,'xécut')   => 'منفذ',
                                        default                    => $s,
                                    };

                                    [$bg,$col] = match(true) {
                                        str_contains($s,'cours')   => ['#fef3c7','#92400e'],
                                        str_contains($s,'Clôturé') => ['#f1f5f9','#64748b'],
                                        str_contains($s,'Jugé')    => ['#e0f2fe','#075985'],
                                        str_contains($s,'xécut')   => ['#dcfce7','#166534'],
                                        default                    => ['#ede9fe','#6b21a8'],
                                    };
                                @endphp
                                <span style="background:{{ $bg }};color:{{ $col }};padding:3px 8px;border-radius:20px;font-size:.64rem;font-weight:700;white-space:nowrap">{{ $s_ar }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>


<div class="card-modern mb-4">
    <div class="card-modern-hd">
        <div class="card-modern-title">
            <div class="card-icon-sm ms-2" style="background:rgba(200,168,75,.15);color:var(--accent)"><i class="bi bi-map"></i></div>
            التوزيع الجغرافي حسب الجهة
        </div>
        {{-- Légende --}}
        <div id="map-legend" class="d-flex align-items-center gap-2" style="font-size:.72rem;color:#64748b"></div>
    </div>

    <div style="padding:0">
        <div id="morocco-map-wrapper" dir="ltr"
             style="position:relative; width:100%; height:460px; background:#f8fafd; overflow:hidden;">

            {{-- Choix de l'indicateur affiché sur la carte (couleurs du sidebar) --}}
            <div id="map-metric" role="group" dir="rtl"
                 style="position:absolute; top:12px; left:12px; z-index:15; display:flex; align-items:center; gap:2px; padding:3px;
                        background:var(--primary); border-radius:10px; box-shadow:0 2px 10px rgba(26,58,92,.3);">
                <select id="map-year" aria-label="السنة"
                        style="border:0; border-radius:8px; background:rgba(255,255,255,.12); color:#fff; font-size:.78rem; font-weight:600; padding:5px 8px; margin-inline-end:4px; cursor:pointer;">
                </select>
                <button type="button" class="map-metric-btn active" data-metric="total_dossiers">الملفات</button>
                <button type="button" class="map-metric-btn" data-metric="total_reclamations">الشكايات</button>
                <button type="button" class="map-metric-btn" data-metric="total_avertissements">الإنذارات</button>
            </div>
            <style>
                .map-metric-btn { border:0; background:transparent; color:rgba(255,255,255,.75); font-size:.78rem; font-weight:600;
                                  padding:5px 14px; border-radius:8px; cursor:pointer; transition:background .15s,color .15s; }
                .map-metric-btn:hover { color:#fff; background:rgba(255,255,255,.1); }
                .map-metric-btn.active { background:var(--accent); color:var(--primary); }
                #map-year option { color:#1e293b; }
            </style>

            {{-- Tooltip --}}
            <div id="map-tooltip"
                 style="
                    position:absolute; pointer-events:none; z-index:20;
                    background:rgba(15,23,42,.92); color:#fff;
                    padding:10px 14px; border-radius:8px;
                    font-size:13px; min-width:190px;
                    box-shadow:0 4px 16px rgba(0,0,0,.25);
                    display:none;
                 ">
            </div>

            {{-- Spinner pendant le chargement --}}
            <div id="map-loader"
                 class="d-flex align-items-center justify-content-center h-100 w-100 position-absolute top-0 start-0"
                 style="z-index:10; background:#f8fafd;">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">تحميل...</span>
                </div>
            </div>

            <svg id="morocco-map" width="100%" height="100%"></svg>
        </div>

        {{-- Tableau récapitulatif --}}
        <div class="px-3 py-3" style="border-top:1px solid var(--border)">
            <div class="table-responsive">
                <table class="table table-hover align-middle mini-tbl mb-0">
                    <thead>
                        <tr>
                            <th>الجهة</th>
                            <th class="text-center">الملفات</th>
                            <th class="text-center">الشكايات</th>
                            <th class="text-center">الإنذارات</th>
                            <th class="text-center">المحاكم</th>
                            <th style="min-width:120px" id="map-pct-head">النسبة</th>
                        </tr>
                    </thead>
                    <tbody id="map-table-body">
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">
                                <span class="spinner-border spinner-border-sm me-1"></span>
                                جاري التحميل...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.dashboardEvolution = {!! json_encode($evolutions, JSON_UNESCAPED_UNICODE) !!};
</script>
@vite('resources/js/dashboard.js')

@endpush

@once
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/d3/7.8.5/d3.min.js"></script>
<script>
    window.dashboardMapData = {
        apiUrl: "{{ route('dashboard.map.data') }}",
    };
</script>
@vite('resources/js/dashboard-map.js')
@endpush
@endonce