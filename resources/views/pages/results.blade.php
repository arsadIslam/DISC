@extends('layouts.app')

@section('title', 'Your results')

@section('content')
    <div class="site-container results-container" data-assessment-results>
        <header class="results-intro">
            <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span> Assessment complete · {{ $result['total_questions'] }} of {{ $result['total_questions'] }} answered</p>
            <h1>{{ $result['profile']['title'] }}</h1>
            <p class="flow-description">{{ $result['profile']['overview'] }}</p>
            <p class="assessment-limitation">PersonaLab is an informal DISC-inspired self-reflection exercise. Your results describe patterns in the answers you selected and are not a clinical diagnosis, scientifically validated personality measurement or professional evaluation.</p>
        </header>

        <form class="surface result-card results-overview" action="{{ route('assessment.results.pdf') }}"
            method="POST" data-report-download aria-label="Personality report download">
            @csrf
            <div class="flex flex-wrap items-end gap-4">
                <div class="w-full min-w-0 sm:flex-1">
                    <label class="block font-semibold" for="report-display-name">Display name <span class="font-normal">(optional)</span></label>
                    <input id="report-display-name" name="display_name" type="text" autocomplete="off"
                        class="mt-2 min-h-12 w-full rounded-lg border border-purple-200 px-3"
                        aria-describedby="report-name-hint">
                </div>
                <button class="button" type="submit">Download Personality Report <span aria-hidden="true">↓</span></button>
            </div>
            <p id="report-name-hint" class="results-caption">Up to 80 characters. Your name appears in the PDF.</p>
            <p class="results-caption" data-report-status role="status" hidden></p>
            <p class="question-error" data-report-error role="alert" @if (! $errors->pdf->any()) hidden @endif>{{ $errors->pdf->first() }}</p>
        </form>

        <div class="results-overview grid items-start gap-5 lg:grid-cols-[1.15fr_1fr]">
            <section class="surface result-card" aria-labelledby="map-heading">
                <h2 id="map-heading">Personality map</h2>
                <x-assessment.personality-map :scores="$result['scores']" :dimensions="$dimensions" />
            </section>

            <div class="grid gap-5">
                <section class="surface result-card" aria-labelledby="scores-title">
                    <h2 id="scores-title">Dimension scores and chart legend</h2>
                    <ul class="scores-list">
                        @foreach ($dimensions as $code => $dimension)
                            <x-assessment.score-bar :code="$code" :name="$dimension['name']" :score="$result['scores'][$code]" :total="$result['total_questions']" />
                        @endforeach
                    </ul>
                </section>

                <x-assessment.profile-summary :profile="$result['profile']" :dimensions="$dimensions" />
            </div>
        </div>

        @php($observations = collect($result['behavioral_observations'])->groupBy('category'))

        <div class="result-section grid items-start gap-5 md:grid-cols-[1fr_1.35fr]">
            <div class="grid gap-5">
                <section class="surface result-card" aria-labelledby="strengths-title">
                    <h2 id="strengths-title">Potential strengths</h2>
                    @if ($result['strengths'] !== [])
                        <ul class="behavioral-list">
                            @foreach ($result['strengths'] as $strength)
                                <x-assessment.behavioral-observation :observation="$strength" />
                            @endforeach
                        </ul>
                    @else
                        <p class="results-caption">A strength is highlighted here when it is supported by answers to multiple questions.</p>
                    @endif
                </section>
                @foreach (['communication' => 'Communication preferences', 'work' => 'Workplace preferences'] as $category => $title)
                    <section class="surface result-card" aria-labelledby="{{ $category }}-title">
                        <h2 id="{{ $category }}-title">{{ $title }}</h2>
                        <ul class="behavioral-list">
                            @foreach ($observations->get($category, []) as $observation)
                                <x-assessment.behavioral-observation :observation="$observation" />
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>

            <section class="surface result-card" aria-labelledby="situations-title">
                <h2 id="situations-title">Situational observations</h2>
                @foreach ($categories as $category => $label)
                    @continue(in_array($category, ['communication', 'work'], true) || ! $observations->has($category))
                    <div class="situation-group">
                        <h3>{{ $label }}</h3>
                        <ul class="behavioral-list">
                            @foreach ($observations->get($category) as $observation)
                                <x-assessment.behavioral-observation :observation="$observation" />
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </section>
        </div>

        <section class="result-section" aria-labelledby="advice-title">
            <h2 class="result-section-title" id="advice-title">Personalized recommendations</h2>
            @if ($result['recommendations'] !== [])
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach ($result['recommendations'] as $advice)
                        <x-assessment.advice-card :advice="$advice" :category="$categories[$advice['category']]" />
                    @endforeach
                </div>
            @else
                <div class="surface result-card">
                    <p class="results-caption">There is too little repeated evidence for a personalized recommendation.</p>
                    <h3 class="mt-3">General reflection</h3>
                    <p class="results-caption">Pick one answer that surprised you. Think of a recent situation where it fit and one where you chose a different approach.</p>
                </div>
            @endif
        </section>

        <x-assessment.growth-plan :exercises="$result['growth_plan']" />

        <div class="result-actions">
            <form method="POST" action="{{ route('assessment.review') }}">
                @csrf
                <button class="button button-secondary" type="submit">Review answers</button>
            </form>
            <form method="POST" action="{{ route('assessment.restart') }}">
                @csrf
                <button class="button" type="submit">Restart assessment <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </div>
@endsection
