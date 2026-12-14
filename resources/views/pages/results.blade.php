@extends('layouts.app')

@section('title', 'Demo results')

@section('content')
    <div class="site-container results-container">
        <header class="results-intro">
            <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span> Demo profile</p>
            <h1>{{ $profile['title'] }}</h1>
            <p class="flow-description">{{ $profile['description'] }}</p>
            <p class="demo-note">All scores and insights on this page are illustrative. Personalized scoring is in development.</p>
        </header>

        <div class="results-overview grid gap-5 lg:grid-cols-[1.45fr_1fr]">
            <section class="surface result-card" aria-labelledby="scores-title">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <h2 id="scores-title">Dimension scores</h2>
                    <p class="score-range">Illustrative scale, 0–100</p>
                </div>
                <ul class="scores-list">
                    @foreach ($dimensions as $code => $dimension)
                        <li class="score-row tone-{{ strtolower($code) }}">
                            <span class="dimension-letter" aria-hidden="true">{{ $code }}</span>
                            <div class="score-detail">
                                <div class="score-label">
                                    <span id="score-label-{{ $code }}">{{ $dimension['name'] }}</span>
                                    <span aria-hidden="true">{{ $profile['scores'][$code] }}</span>
                                </div>
                                <meter min="0" max="100" value="{{ $profile['scores'][$code] }}" aria-labelledby="score-label-{{ $code }}">
                                    {{ $profile['scores'][$code] }} of 100
                                </meter>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="surface result-card" aria-labelledby="dimensions-summary-title">
                <h2 id="dimensions-summary-title">Standout dimensions</h2>
                <dl class="standout-list">
                    @foreach (['dominant' => 'Dominant dimension', 'secondary' => 'Secondary dimension'] as $key => $label)
                        @php($code = $profile[$key])
                        <div class="standout tone-{{ strtolower($code) }}">
                            <span class="dimension-letter" aria-hidden="true">{{ $code }}</span>
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $dimensions[$code]['name'] }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($profile['insights'] as $heading => $points)
                <section class="surface result-card">
                    <h2>{{ $heading }}</h2>
                    <ul class="insight-list">
                        @foreach ($points as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <section class="surface result-card growth-card">
            <h2>Practical growth suggestions</h2>
            <ul class="insight-list">
                @foreach ($profile['suggestions'] as $suggestion)
                    <li>{{ $suggestion }}</li>
                @endforeach
            </ul>
        </section>

        <a class="button button-secondary" href="{{ route('assessment.instructions') }}">
            Take the Assessment <span aria-hidden="true">→</span>
        </a>
    </div>
@endsection
