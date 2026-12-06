{{--
    add/update by tanmay das 25-09-26: semicircle credit score gauge (Poor -> Excellent bands + needle), inline SVG.

    Expects:
      $score      the score, or null when not provided
      $max        the maximum the score is out of
      $bindInput  (optional) id of a number input; the needle and labels follow it live (tenant step 4)
      $size       (optional) 'lg' for the large variant (tenant step 4); default is the compact profile-tab size
--}}
@php
    $bindInput = $bindInput ?? null;
    $size      = $size ?? null; // add/update by tanmay das 26-09-26
    $scale     = \App\Models\TenantProfile::creditScoreBands((int) $max);
    $cx = 100; $cy = 105; $r = 80;

    // Each band gets an equal fifth of the arc (like a printed credit gauge); the needle is placed proportionally
    // inside its band. Must match gaugeFraction() in the script below.
    $count    = count($scale['bands']);
    $fraction = function ($value) use ($scale, $count) {
        if ($value <= $scale['min']) return 0.0;
        if ($value >= $scale['max']) return 1.0;
        foreach ($scale['bands'] as $i => $band) {
            if ($value <= $band['to']) {
                $width = max(1, $band['to'] + 1 - $band['from']);
                return ($i + ($value - $band['from']) / $width) / $count;
            }
        }
        return 1.0;
    };
    $point = function (float $f) use ($cx, $cy, $r) {
        $theta = M_PI * (1 - $f);
        return [round($cx + $r * cos($theta), 2), round($cy - $r * sin($theta), 2)];
    };

    $arcs = [];
    foreach ($scale['bands'] as $i => $band) {
        [$x1, $y1] = $point($i / $count);
        [$x2, $y2] = $point(($i + 1) / $count);
        $arcs[] = ['d' => "M {$x1} {$y1} A {$r} {$r} 0 0 1 {$x2} {$y2}", 'color' => $band['color']];
    }

    // add/update by tanmay das 26-09-26: thin white separators between the bands, drawn across the
    // 22px stroke (radius r-11 .. r+11) so each band reads as its own segment
    $separators = [];
    for ($i = 1; $i < $count; $i++) {
        $theta = M_PI * (1 - $i / $count);
        $separators[] = [
            round($cx + ($r - 12) * cos($theta), 2), round($cy - ($r - 12) * sin($theta), 2),
            round($cx + ($r + 12) * cos($theta), 2), round($cy - ($r + 12) * sin($theta), 2),
        ];
    }

    $current = null;
    if ($score !== null) {
        foreach ($scale['bands'] as $band) {
            if ($score >= $band['from']) $current = $band;
        }
        $current = $current ?? $scale['bands'][0];
    }
    $needleDeg = $score !== null ? round(-90 + 180 * $fraction($score), 2) : -90;
    $aria = $score !== null
        ? "Credit score {$score} out of {$scale['max']}, {$current['label']}"
        : 'Credit score not provided';
@endphp

<div class="cs-gauge text-center {{ $size === 'lg' ? 'cs-gauge--lg' : '' }}" data-scale='@json($scale)' @if($bindInput) data-bind-input="{{ $bindInput }}" @endif>
    <svg viewBox="0 0 200 118" class="cs-gauge-svg" role="img" aria-label="{{ $aria }}">
        @foreach($arcs as $arc)
            <path d="{{ $arc['d'] }}" fill="none" stroke="{{ $arc['color'] }}" stroke-width="22"/>
        @endforeach
        @foreach($separators as [$sx1, $sy1, $sx2, $sy2])
            <line x1="{{ $sx1 }}" y1="{{ $sy1 }}" x2="{{ $sx2 }}" y2="{{ $sy2 }}" stroke="#fff" stroke-width="2"/>
        @endforeach
        <text x="1" y="117" font-size="9" font-weight="700" fill="#b03a37" text-anchor="start">POOR</text>
        <text x="199" y="117" font-size="9" font-weight="700" fill="#1f7a45" text-anchor="end">EXCELLENT</text>
        <g class="cs-gauge-needle" transform="rotate({{ $needleDeg }} {{ $cx }} {{ $cy }})" @if($score === null) style="opacity:0" @endif>
            <polygon points="{{ $cx - 4 }},{{ $cy }} {{ $cx }},{{ $cy - 70 }} {{ $cx + 4 }},{{ $cy }}" fill="#1f2937"/>
        </g>
        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="8" fill="#1f2937"/>
        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3" fill="#fff"/>
    </svg>
    <div class="cs-gauge-value">
        <strong class="cs-gauge-score">{{ $score ?? '—' }}</strong>
        <span class="text-muted">/ {{ $scale['max'] }}</span>
    </div>
    <div class="cs-gauge-band" @if($current) style="--band: {{ $current['color'] }}" @endif>
        @if($current)
            {{ $current['label'] }} · {{ $current['from'] }}–{{ $current['to'] }}
        @else
            <span class="text-muted">Not provided</span>
        @endif
    </div>
</div>

@once
    @push('styles')
    <style>
        .cs-gauge { max-width: 240px; margin: 0 auto; }
        .cs-gauge-svg { width: 100%; height: auto; display: block; }
        .cs-gauge-needle { transition: opacity .2s; }
        .cs-gauge-value { font-size: 1.1rem; margin-top: .15rem; }
        .cs-gauge-score { font-size: 1.6rem; color: #1f2937; }
        .cs-gauge-band { display: inline-flex; align-items: center; margin-top: .2rem; padding: .1rem .65rem; border-radius: 999px;
                         font-size: .85rem; font-weight: 600; color: #1f2937; background: #f1f3f5; }
        .cs-gauge-band::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; margin-right: .4rem;
                                 background: var(--band, #ced4da); }
        /* add/update by tanmay das 26-09-26: large variant (tenant step 4) -- fills its column up to 440px */
        .cs-gauge--lg { width: 100%; max-width: 440px; }
        .cs-gauge--lg .cs-gauge-value { font-size: 1.4rem; margin-top: .35rem; }
        .cs-gauge--lg .cs-gauge-score { font-size: 2.75rem; line-height: 1.1; }
        .cs-gauge--lg .cs-gauge-band { font-size: 1rem; padding: .3rem 1rem; margin-top: .4rem; }
        .cs-gauge--lg .cs-gauge-band::before { width: .75rem; height: .75rem; }
        @media (prefers-reduced-motion: reduce) { .cs-gauge-needle { transition: none; } }
    </style>
    @endpush
    @push('scripts')
    <script>
    // Tenant step 4: move the needle as the score is typed.
    // Same mapping as $fraction in the partial: equal-width bands, proportional inside each.
    function gaugeFraction(scale, value) {
        if (value <= scale.min) return 0;
        if (value >= scale.max) return 1;
        var n = scale.bands.length;
        for (var i = 0; i < n; i++) {
            var b = scale.bands[i];
            if (value <= b.to) return (i + (value - b.from) / Math.max(1, b.to + 1 - b.from)) / n;
        }
        return 1;
    }
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.cs-gauge[data-bind-input]').forEach(function (gauge) {
            var input = document.getElementById(gauge.dataset.bindInput);
            if (!input) return;
            var scale = JSON.parse(gauge.dataset.scale);
            var needle = gauge.querySelector('.cs-gauge-needle');
            var scoreEl = gauge.querySelector('.cs-gauge-score');
            var bandEl = gauge.querySelector('.cs-gauge-band');
            var svg = gauge.querySelector('svg');

            function update() {
                var raw = input.value.trim();
                var score = raw === '' ? NaN : Number(raw);
                if (!Number.isInteger(score) || score < 0 || score > scale.max) {
                    needle.style.opacity = 0;
                    scoreEl.textContent = '—';
                    bandEl.style.removeProperty('--band');
                    bandEl.innerHTML = '<span class="text-muted">' + (raw === '' ? 'Not provided' : 'Enter 0 to ' + scale.max) + '</span>';
                    svg.setAttribute('aria-label', 'Credit score not provided');
                    return;
                }
                var f = gaugeFraction(scale, score);
                var band = scale.bands[0];
                scale.bands.forEach(function (b) { if (score >= b.from) band = b; });
                needle.style.opacity = 1;
                needle.setAttribute('transform', 'rotate(' + (-90 + 180 * f) + ' 100 105)');
                scoreEl.textContent = score;
                bandEl.style.setProperty('--band', band.color);
                bandEl.textContent = band.label + ' · ' + band.from + '–' + band.to;
                svg.setAttribute('aria-label', 'Credit score ' + score + ' out of ' + scale.max + ', ' + band.label);
            }
            input.addEventListener('input', update);
            update();
        });
    });
    </script>
    @endpush
@endonce
