@props(['attemptId', 'questionId', 'position', 'total', 'prompt', 'options', 'selectedAnswer' => null])

<form {{ $attributes->class(['surface', 'question-card']) }} method="POST" action="{{ route('assessment.store') }}" data-question-form>
    @csrf
    <input type="hidden" name="attempt" value="{{ $attemptId }}">
    <input type="hidden" name="question" value="{{ $questionId }}">

    <h1 id="question-title" tabindex="-1">{{ $prompt }}</h1>
    <p id="question-hint" class="question-hint">Choose the option that best describes you.</p>

    <fieldset class="answer-group" aria-labelledby="question-title" aria-describedby="question-hint question-error">
        @foreach ($options as $option)
            <x-assessment.answer-option
                :letter="'ABCD'[$loop->index]"
                :option-id="$option['id']"
                :text="$option['text']"
                :selected="$selectedAnswer === $option['id']"
            />
        @endforeach
    </fieldset>
    <p class="question-error" id="question-error" role="alert">{{ $errors->first() }}</p>

    @if ($position === $total)
        <noscript>
            <label class="confirm-fallback">
                <input type="checkbox" name="confirmed" value="1">
                I’m ready to submit my answers.
            </label>
        </noscript>
    @endif

    <div class="question-actions">
        <button class="button button-secondary" type="submit" name="intent" value="previous" @disabled($position === 1)>
            <span aria-hidden="true">←</span> Previous
        </button>
        <button class="button" type="submit" name="intent" value="{{ $position === $total ? 'finish' : 'next' }}">
            {{ $position === $total ? 'Review & Submit' : 'Next' }} <span aria-hidden="true">→</span>
        </button>
    </div>
</form>
