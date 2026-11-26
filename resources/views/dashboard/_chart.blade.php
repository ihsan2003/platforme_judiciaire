{{--
    Carte « courbe / barres » commune (même en-tête, même hauteur, mêmes axes).
    Dessinée par resources/js/dashboard.js (canvas[data-chart]).
    Variables : $titre, $icone, $couleur, $type (line | bar | grouped), $col
      - line / bar : $labels, $values
      - grouped    : $labels, $series = [['name'=>..., 'values'=>[...]], ...], $couleurs (une par série)
    Facultatives : $parAnnee (tableau année => valeurs : filtre « الكل » + années), $evolution ('dossiers' | 'avertissements' | 'finances' : ajoute les filtres année / mois), $h (hauteur px, 260 par défaut), $format ('money' pour des montants en درهم)
--}}
<div class="{{ $col ?? 'col-12' }}">
    <div class="card-modern h-100">
        <div class="card-modern-hd">
            <div class="card-modern-title">
                <div class="card-icon-sm ms-2" style="background:{{ $couleur }}1a;color:{{ $couleur }}"><i class="bi {{ $icone }}"></i></div>
                {{ $titre }}
            </div>
            @isset($parAnnee)
                <div class="d-flex gap-1 ms-auto">
                    <select class="form-select form-select-sm an-year" aria-label="السنة" style="width:auto;font-size:.75rem"></select>
                </div>
            @endisset
            @isset($evolution)
                <div class="d-flex gap-1 ms-auto evo-filters" data-evo-for="{{ $evolution }}">
                    <select class="form-select form-select-sm evo-year" aria-label="السنة" style="width:auto;font-size:.75rem"></select>
                </div>
            @endisset
        </div>
        <div class="card-modern-body">
            <div style="position:relative;height:{{ $h ?? 260 }}px">
                <canvas data-chart="{{ $type }}"
                        data-color="{{ $couleur }}"
                        data-format="{{ $format ?? '' }}"
                        @isset($parAnnee) data-par-annee="{{ json_encode($parAnnee, JSON_UNESCAPED_UNICODE) }}" @endisset
                        @isset($evolution) data-evolution="{{ $evolution }}" @endisset
                        data-labels="{{ json_encode($labels, JSON_UNESCAPED_UNICODE) }}"
                        @isset($series)
                            data-series="{{ json_encode($series, JSON_UNESCAPED_UNICODE) }}"
                            data-colors="{{ json_encode($couleurs ?? []) }}"
                        @else
                            data-values="{{ json_encode($values) }}"
                        @endisset></canvas>
            </div>
        </div>
    </div>
</div>
