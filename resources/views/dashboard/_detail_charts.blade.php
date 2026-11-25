{{--
    Graphes détaillés par thème. Les données viennent de window.dashboardDetail (voir index.blade.php)
    et sont dessinées par resources/js/dashboard.js à partir des attributs data-detail / data-type.
    Types : line | bar | hbar | doughnut
--}}
@php
    $sections = [
        [
            'titre' => 'تحليل مفصل — الملفات القضائية', 'icone' => 'bi-folder2-open', 'couleur' => '#0369a1',
            'graphes' => [
                ['key'=>'dossiers_statut',    'type'=>'hbar',     'titre'=>'الملفات حسب الحالة',            'icone'=>'bi-bar-chart-steps', 'col'=>'col-lg-6'],
                ['key'=>'dossiers_degre',     'type'=>'doughnut', 'titre'=>'الدعاوى حسب درجة التقاضي',      'icone'=>'bi-layers',          'col'=>'col-lg-6'],
                ['key'=>'dossiers_tribunal',  'type'=>'hbar',     'titre'=>'أكثر المحاكم عدداً للدعاوى',    'icone'=>'bi-bank',            'col'=>'col-lg-6'],
                ['key'=>'jugements_mensuel',  'type'=>'bar',      'titre'=>'الأحكام الصادرة شهرياً',        'icone'=>'bi-journal-text',    'col'=>'col-lg-6'],
                ['key'=>'jugements_type',     'type'=>'doughnut', 'titre'=>'الأحكام حسب النوع',            'icone'=>'bi-pie-chart',       'col'=>'col-lg-6'],
            ],
        ],
        [
            'titre' => 'تحليل مفصل — الشكايات', 'icone' => 'bi-chat-left-text', 'couleur' => '#9d174d',
            'graphes' => [
                ['key'=>'reclamations_mensuel',   'type'=>'line',     'titre'=>'الشكايات الواردة شهرياً',      'icone'=>'bi-graph-up',   'col'=>'col-lg-6'],
                ['key'=>'reclamations_reclamant', 'type'=>'doughnut', 'titre'=>'الشكايات حسب نوع المشتكي',     'icone'=>'bi-people',     'col'=>'col-lg-6'],
                ['key'=>'reclamations_region',    'type'=>'hbar',     'titre'=>'الشكايات حسب الجهة',           'icone'=>'bi-geo-alt',    'col'=>'col-lg-6'],
                ['key'=>'reclamations_action',    'type'=>'doughnut', 'titre'=>'الإجراءات المتخذة في الشكايات','icone'=>'bi-signpost-split','col'=>'col-lg-6'],
            ],
        ],
        [
            'titre' => 'تحليل مفصل — الإنذارات', 'icone' => 'bi-exclamation-octagon', 'couleur' => '#c2410c',
            'graphes' => [
                ['key'=>'avertissements_mensuel',  'type'=>'line',     'titre'=>'الإنذارات شهرياً',              'icone'=>'bi-graph-up',   'col'=>'col-lg-6'],
                ['key'=>'avertissements_statut',   'type'=>'doughnut', 'titre'=>'الإنذارات حسب الحالة',         'icone'=>'bi-pie-chart',  'col'=>'col-lg-6'],
                ['key'=>'avertissements_affaire',  'type'=>'hbar',     'titre'=>'الإنذارات حسب نوعية الملف',    'icone'=>'bi-diagram-3',  'col'=>'col-lg-6'],
                ['key'=>'avertissements_region',   'type'=>'hbar',     'titre'=>'الإنذارات حسب الجهة',          'icone'=>'bi-geo-alt',    'col'=>'col-lg-6'],
                ['key'=>'avertissements_tribunal', 'type'=>'hbar',     'titre'=>'أكثر المحاكم عدداً للإنذارات', 'icone'=>'bi-bank',       'col'=>'col-lg-6'],
            ],
        ],
    ];
@endphp

@foreach($sections as $section)
    <div class="d-flex align-items-center gap-2 mb-2 mt-2" style="direction: rtl;">
        <span class="card-icon-sm" style="background:{{ $section['couleur'] }}1a;color:{{ $section['couleur'] }}"><i class="bi {{ $section['icone'] }}"></i></span>
        <h6 class="fw-bold mb-0">{{ $section['titre'] }}</h6>
        <div class="flex-grow-1 border-top ms-2" style="opacity:.15"></div>
    </div>
    <div class="row g-3 mb-4" style="direction: rtl;">
        @foreach($section['graphes'] as $g)
            <div class="{{ $g['col'] }}">
                <div class="card-modern h-100">
                    <div class="card-modern-hd">
                        <div class="card-modern-title">
                            <div class="card-icon-sm ms-2" style="background:{{ $section['couleur'] }}1a;color:{{ $section['couleur'] }}"><i class="bi {{ $g['icone'] }}"></i></div>
                            {{ $g['titre'] }}
                        </div>
                    </div>
                    <div class="card-modern-body">
                        <div class="detail-chart" style="position:relative;height:{{ $g['type'] === 'doughnut' ? 240 : 260 }}px">
                            <canvas data-detail="{{ $g['key'] }}" data-type="{{ $g['type'] }}" data-color="{{ $section['couleur'] }}"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endforeach
