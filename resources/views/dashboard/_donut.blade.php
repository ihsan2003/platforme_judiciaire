{{--
    Carte « anneau » commune à tous les graphes en anneau du tableau de bord (même structure, mêmes
    dimensions, même légende). Dessinée par resources/js/dashboard.js (canvas[data-donut]).
    Variables : $titre, $icone, $couleur, $labels, $values, $colors, $centreVal, $centreLab
    Facultatives : $col, $centreColor, $note
--}}
<div class="{{ $col ?? 'col-md-6 col-lg-3' }}">
    <div class="card-modern h-100">
        <div class="card-modern-hd">
            <div class="card-modern-title">
                <div class="card-icon-sm ms-2" style="background:{{ $couleur }}1a;color:{{ $couleur }}"><i class="bi {{ $icone }}"></i></div>
                {{ $titre }}
            </div>
        </div>
        <div class="card-modern-body">
            <div class="donut-wrap" style="height:170px">
                <canvas data-donut
                        data-labels="{{ json_encode($labels, JSON_UNESCAPED_UNICODE) }}"
                        data-values="{{ json_encode($values) }}"
                        data-colors="{{ json_encode($colors) }}"></canvas>
                <div class="donut-center">
                    <div class="dc-val" @if(!empty($centreColor)) style="color:{{ $centreColor }}" @endif>{{ $centreVal }}</div>
                    <div class="dc-lab">{{ $centreLab }}</div>
                </div>
            </div>
            <div class="d-flex flex-column gap-2 mt-3">
                @foreach($labels as $i => $lab)
                    <div class="d-flex align-items-center gap-2" style="font-size:.78rem">
                        <div class="legend-dot-sm" style="background:{{ $colors[$i] }}"></div>
                        <span class="text-muted" style="flex:1; text-align: right;">{{ $lab }}</span>
                        <span class="fw-bold">{{ $values[$i] }}</span>
                    </div>
                @endforeach
            </div>
            @if(!empty($note))
                <div class="text-muted mt-2" style="font-size:.68rem">{{ $note }}</div>
            @endif
        </div>
    </div>
</div>
