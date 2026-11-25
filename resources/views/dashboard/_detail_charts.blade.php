{{--
    Graphes ajoutés au tableau de bord. Données : window.dashboardDetail (voir index.blade.php),
    dessinées par resources/js/dashboard.js à partir de data-detail / data-type.
    Types : line | bar | hbar | doughnut | grouped
--}}
@php
    $graphes = [
        ['key'=>'dossiers_degre',          'type'=>'doughnut', 'titre'=>'الدعاوى حسب درجة التقاضي',  'icone'=>'bi-layers',      'couleur'=>'#0369a1', 'col'=>'col-lg-4', 'h'=>240],
        ['key'=>'reclamations_reclamant',  'type'=>'doughnut', 'titre'=>'الشكايات حسب نوع المشتكي',  'icone'=>'bi-people',      'couleur'=>'#9d174d', 'col'=>'col-lg-4', 'h'=>240],
        ['key'=>'avertissements_mensuel',  'type'=>'line',     'titre'=>'الإنذارات شهرياً',           'icone'=>'bi-graph-up',    'couleur'=>'#c2410c', 'col'=>'col-lg-4', 'h'=>240],
        ['key'=>'affaire_comparaison',     'type'=>'grouped',  'titre'=>'الملفات والشكايات والإنذارات حسب نوعية الملف', 'icone'=>'bi-diagram-3', 'couleur'=>'#7e22ce', 'col'=>'col-12', 'h'=>300],
    ];
@endphp

<div class="row g-3 mb-4" style="direction: rtl;">
    @foreach($graphes as $g)
        <div class="{{ $g['col'] }}">
            <div class="card-modern h-100">
                <div class="card-modern-hd">
                    <div class="card-modern-title">
                        <div class="card-icon-sm ms-2" style="background:{{ $g['couleur'] }}1a;color:{{ $g['couleur'] }}"><i class="bi {{ $g['icone'] }}"></i></div>
                        {{ $g['titre'] }}
                    </div>
                </div>
                <div class="card-modern-body">
                    <div style="position:relative;height:{{ $g['h'] }}px">
                        <canvas data-detail="{{ $g['key'] }}" data-type="{{ $g['type'] }}" data-color="{{ $g['couleur'] }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
