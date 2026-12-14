@extends('layouts.app')

@section('title', 'Assessment complete')

@section('content')
    <section class="site-container narrow-container flow-section" aria-labelledby="completed-title">
        <div class="surface completion-card">
            <div class="completion-icon" aria-hidden="true"><span class="fact-symbol fact-check"></span></div>
            <h1 id="completed-title">Your assessment is complete!</h1>
            <p class="flow-description">Your responses are ready for analysis.</p>

            <a class="button" href="{{ route('results') }}">
                View My Personality Results <span aria-hidden="true">→</span>
            </a>
            <p class="completion-note">A demo profile is available while personalized scoring is in development.</p>
        </div>
    </section>
@endsection
