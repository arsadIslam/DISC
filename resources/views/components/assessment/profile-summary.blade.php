@props(['profile', 'dimensions'])

@if ($profile['leading_dimensions'] !== [])
    @php
        $label = match ($profile['classification']) {
            'mixed' => 'Prominent tendencies',
            'tied' => 'Tied leading tendencies',
            default => 'Leading tendency',
        };
    @endphp
    <section {{ $attributes->class(['surface', 'result-card']) }} aria-labelledby="tendencies-title">
        <h2 id="tendencies-title">{{ $label }}</h2>
        <ul class="standout-list">
            @foreach ($profile['leading_dimensions'] as $code)
                <li class="standout tone-{{ strtolower($code) }}">
                    <span class="dimension-letter" aria-hidden="true">{{ $code }}</span>
                    <span>{{ $dimensions[$code]['name'] }}</span>
                </li>
            @endforeach
            @if ($profile['secondary_dimension'])
                @php($code = $profile['secondary_dimension'])
                <li class="standout tone-{{ strtolower($code) }}">
                    <span class="dimension-letter" aria-hidden="true">{{ $code }}</span>
                    <div>
                        <p class="score-range">Secondary tendency</p>
                        <span>{{ $dimensions[$code]['name'] }}</span>
                    </div>
                </li>
            @endif
        </ul>
    </section>
@endif
