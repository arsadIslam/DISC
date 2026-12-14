@extends('layouts.app')

@section('title', 'Assessment')

@section('content')
    <section class="site-container narrow-container flow-section" data-assessment aria-label="Personality assessment"
        data-completed-url="{{ route('assessment.completed') }}">
        <a class="back-link" href="{{ route('assessment.instructions') }}"><span aria-hidden="true">←</span> Instructions</a>

        <div data-assessment-panel>
            @if (session('assessment_notice'))
                <p class="assessment-notice mb-4" role="status">{{ session('assessment_notice') }}</p>
            @endif
            <x-assessment.progress-bar :position="$position" :total="$total" :answered="$answered" />

            <x-assessment.question-card
                :attempt-id="$attemptId"
                :question-id="$questionId"
                :position="$position"
                :total="$total"
                :prompt="$prompt"
                :options="$options"
                :selected-answer="$selectedAnswer"
            />
        </div>

        <p class="question-status" role="status" data-question-status></p>

        <dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-title" aria-describedby="confirm-description">
            <form method="dialog">
                <h2 id="confirm-title">Submit your assessment?</h2>
                <p id="confirm-description">You can go back to review your answers or submit them to finish the assessment.</p>
                <div class="dialog-actions">
                    <button class="button button-secondary" type="submit" value="cancel" autofocus>Keep reviewing</button>
                    <button class="button" type="submit" value="confirm">Submit answers</button>
                </div>
            </form>
        </dialog>
    </section>
@endsection
