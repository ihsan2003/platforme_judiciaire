{{--
    Bloc de cartes statistiques.
    Variables : $titre, $icone, $couleur, $cards (liste), $colClass
    Chaque carte : label, value, icon, bg, ic, trend_sign, trend_num, trend_suffix, up, arrow
--}}
<div class="d-flex align-items-center gap-2 mb-2" style="direction: rtl;">
    <span class="card-icon-sm" style="background:{{ $couleur }}1a;color:{{ $couleur }}"><i class="bi {{ $icone }}"></i></span>
    <h6 class="fw-bold mb-0">{{ $titre }}</h6>
    <div class="flex-grow-1 border-top ms-2" style="opacity:.15"></div>
</div>
<div class="row g-3 mb-4" style="direction: rtl;">
    @foreach($cards as $s)
    <div class="{{ $colClass }}">
        <div class="stat-card-new text-start">
            <div class="d-flex justify-content-between align-items-start">
                <div class="stat-icon-box" style="background:{{ $s['bg'] }};color:{{ $s['ic'] }}">
                    <i class="bi {{ $s['icon'] }}"></i>
                </div>
            </div>
            <div class="stat-val-big js-counter mt-2" style="text-align: right;" data-count-to="{{ $s['value'] }}">
                <span class="counter-num fade-val">0</span>
                <span class="flip-num" style="display:none"></span>
            </div>
            <div class="stat-lbl" style="text-align: right;">{{ $s['label'] }}</div>
            <div class="stat-trend justify-content-end {{ $s['up'] === true ? 'trend-up' : ($s['up'] === false ? 'trend-dn' : 'trend-n') }}">
                @if(!is_null($s['trend_sign']))<span class="trend-sign">{{ $s['trend_sign'] }}</span>@endif
                <span class="js-counter trend-counter" data-count-to="{{ $s['trend_num'] }}">
                    <span class="counter-num fade-val">0</span>
                    <span class="flip-num" style="display:none"></span>
                </span>{{ $s['trend_suffix'] }}
                @if($s['arrow'] === true)<i class="bi bi-arrow-up-short" style="font-size:14px"></i>
                @elseif($s['arrow'] === false)<i class="bi bi-arrow-down-short" style="font-size:14px"></i>
                @else<i class="bi bi-dash" style="font-size:14px"></i>@endif
            </div>
        </div>
    </div>
    @endforeach
</div>
