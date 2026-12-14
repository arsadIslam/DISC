@extends('layouts.app')

@section('content')
    <section class="site-container hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span> DISC-inspired assessment</p>
            <h1 id="hero-title">Discover How You Think, Act and <span>Connect.</span></h1>
            <p class="hero-description">Explore your personality tendencies and discover how you approach decisions, relationships and everyday challenges.</p>

            <a class="button hero-cta" href="{{ route('assessment.instructions') }}">
                Start Assessment <span aria-hidden="true">→</span>
            </a>

            <ul class="hero-facts flex flex-wrap" aria-label="Assessment details">
                <li><span class="fact-symbol fact-list" aria-hidden="true"></span>20 questions</li>
                <li><span class="fact-symbol fact-clock" aria-hidden="true"></span>Approximately 5–7 minutes</li>
                <li><span class="fact-symbol fact-check" aria-hidden="true"></span>No right or wrong answers</li>
            </ul>
        </div>

        <div class="hero-art" aria-hidden="true">
            <div class="art-grid"></div>
            <div class="art-orbit art-orbit-outer"></div>
            <div class="art-orbit art-orbit-inner"></div>
            <div class="art-crosshair"></div>
            <div class="art-shapes">
                @foreach ($dimensions as $code => $dimension)
                    <div class="art-piece tone-{{ strtolower($code) }}">
                        <span class="art-letter">{{ $code }}</span>
                        <span class="art-motif"></span>
                    </div>
                @endforeach
            </div>
            <span class="art-spark art-spark-top">✦</span>
            <span class="art-spark art-spark-bottom">✧</span>
            <span class="art-dot art-dot-top"></span>
            <span class="art-dot art-dot-bottom"></span>
        </div>
    </section>

    <section id="dimensions" class="dimensions-section" aria-labelledby="dimensions-title">
        <div class="site-container">
            <div class="section-heading">
                <h2 id="dimensions-title">The four personality dimensions</h2>
                <p>Each describes a different way people tend to approach work and relationships.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($dimensions as $code => $dimension)
                    <article class="dimension-card tone-{{ strtolower($code) }}">
                        <span class="dimension-letter" aria-hidden="true">{{ $code }}</span>
                        <h3><span class="sr-only">{{ $code }} — </span>{{ $dimension['name'] }}</h3>
                        <p>{{ $dimension['description'] }}</p>
                    </article>
                @endforeach
            </div>

            <p class="disclaimer"><span class="info-icon" aria-hidden="true">i</span>This is an informal DISC-inspired self-reflection exercise. It is not a clinical or scientifically validated psychological assessment.</p>
        </div>
    </section>
@endsection
