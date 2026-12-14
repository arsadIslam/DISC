@props(['letter', 'optionId', 'text', 'selected' => false])

<label {{ $attributes->class(['answer-option']) }}>
    <input class="sr-only" type="radio" name="answer" value="{{ $optionId }}" @checked($selected)>
    <span class="answer-letter" aria-hidden="true">{{ $letter }}</span>
    <span class="answer-text">{{ $text }}</span>
    <span class="answer-indicator" aria-hidden="true"></span>
</label>
