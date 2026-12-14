@props(['code', 'name', 'score', 'total'])

<li {{ $attributes->class(['score-row', 'tone-'.strtolower($code)]) }}>
    <span class="dimension-letter" aria-hidden="true">{{ $code }}</span>
    <div class="score-detail">
        <div class="score-label">
            <span id="score-label-{{ $code }}">{{ $name }}</span>
            <span>{{ $score['percentage'] }}%</span>
        </div>
        <meter min="0" max="100" value="{{ $score['percentage'] }}" aria-labelledby="score-label-{{ $code }}"
            aria-valuetext="{{ $score['percentage'] }} percent, {{ $score['raw'] }} of {{ $total }} answers">
            {{ $score['percentage'] }}%
        </meter>
        <p class="score-range mt-1">{{ $score['raw'] }} of {{ $total }} answers</p>
    </div>
</li>
