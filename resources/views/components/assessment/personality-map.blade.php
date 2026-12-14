@props(['scores', 'dimensions', 'id' => 'personality-map'])

@php
    $quadrants = [
        'D' => ['x' => 0, 'y' => 0, 'dx' => -1, 'dy' => -1],
        'I' => ['x' => 170, 'y' => 0, 'dx' => 1, 'dy' => -1],
        'S' => ['x' => 170, 'y' => 170, 'dx' => 1, 'dy' => 1],
        'C' => ['x' => 0, 'y' => 170, 'dx' => -1, 'dy' => 1],
    ];
    $vertices = [];
    $markers = [];

    foreach ($quadrants as $code => $quadrant) {
        $offset = 135 * $scores[$code]['percentage'] / 100;
        $x = 170 + $quadrant['dx'] * $offset;
        $y = 170 + $quadrant['dy'] * $offset;
        $coordinate = "$x,$y";
        $vertices[] = $coordinate;
        $markers[$coordinate] ??= ['x' => $x, 'y' => $y, 'labels' => [], 'code' => $code];
        $markers[$coordinate]['labels'][] = $dimensions[$code]['name'].' '.$scores[$code]['percentage'].'%';
    }
@endphp

<figure {{ $attributes->class(['personality-map']) }}>
    <svg class="map-svg" viewBox="0 0 340 340" xmlns="http://www.w3.org/2000/svg" role="img"
        aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-description">
        <title id="{{ $id }}-title">Personality map of selected answers</title>
        <desc id="{{ $id }}-description">
            A polygon connects the selected-answer proportions across the four dimensions.
            @foreach ($quadrants as $code => $quadrant)
                {{ $dimensions[$code]['name'] }} {{ $scores[$code]['percentage'] }} percent.
            @endforeach
            @if (count($markers) < 4)
                The zero scores share a marker at the center.
            @endif
        </desc>

        @foreach ($quadrants as $code => $quadrant)
            <rect class="map-quadrant tone-{{ strtolower($code) }}" x="{{ $quadrant['x'] }}" y="{{ $quadrant['y'] }}" width="170" height="170" />
        @endforeach

        @foreach ([33.75, 67.5, 101.25, 135] as $offset)
            <rect class="map-gridline" x="{{ 170 - $offset }}" y="{{ 170 - $offset }}" width="{{ 2 * $offset }}" height="{{ 2 * $offset }}" />
        @endforeach
        <path class="map-axis" d="M 170 0 V 340 M 0 170 H 340" />

        <polygon class="map-polygon" points="{{ implode(' ', $vertices) }}" />
        @foreach ($markers as $marker)
            <circle class="map-marker {{ count($marker['labels']) > 1 ? 'map-marker-shared' : 'tone-'.strtolower($marker['code']) }}"
                cx="{{ $marker['x'] }}" cy="{{ $marker['y'] }}" r="{{ count($marker['labels']) > 1 ? 6 : 5 }}">
                <title>{{ implode(', ', $marker['labels']) }}</title>
            </circle>
        @endforeach

        @foreach ($quadrants as $code => $quadrant)
            <text class="map-label tone-{{ strtolower($code) }}" x="{{ $quadrant['dx'] < 0 ? 12 : 328 }}"
                y="{{ $quadrant['dy'] < 0 ? 20 : 327 }}" text-anchor="{{ $quadrant['dx'] < 0 ? 'start' : 'end' }}">
                {{ $code }} · {{ $dimensions[$code]['name'] }}
            </text>
        @endforeach
    </svg>
    <figcaption>Each marker shows a share of your selected answers. The grid marks 25%, 50%, 75% and 100% from the center.</figcaption>
</figure>
