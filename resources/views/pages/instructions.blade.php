@extends('layouts.app')

@section('title', 'Assessment instructions')

@section('content')
    <section class="site-container narrow-container flow-section" aria-labelledby="instructions-title">
        <a class="back-link" href="{{ route('home') }}"><span aria-hidden="true">←</span> Back to home</a>

        <div class="surface instructions-card">
            <div class="page-icon" aria-hidden="true"><span class="fact-symbol fact-list"></span></div>
            <h1 id="instructions-title">Before you begin</h1>
            <p class="flow-description">Give yourself about 5–7 minutes to reflect on what comes naturally to you.</p>

            @if (session('assessment_notice'))
                <p class="assessment-notice" role="status">{{ session('assessment_notice') }}</p>
            @endif

            <ul class="instruction-list">
                <li>Answer honestly.</li>
                <li>Choose the option that best describes your usual behaviour.</li>
                <li>There are no right or wrong answers.</li>
                <li>Do not spend too much time on individual questions.</li>
                <li>Complete all 20 questions.</li>
            </ul>

            @if ($completed)
                <form method="POST" action="{{ route('assessment.restart') }}">
                    @csrf
                    <button class="button" type="submit">Begin Assessment <span aria-hidden="true">→</span></button>
                </form>
            @else
                <a class="button" href="{{ route('assessment.show') }}">
                    Begin Assessment <span aria-hidden="true">→</span>
                </a>
            @endif
        </div>
    </section>
@endsection
