@props(['position', 'total', 'answered'])

<div {{ $attributes->class(['assessment-progress']) }}>
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
        <p class="progress-question">Question {{ $position }} of {{ $total }}</p>
        <p class="progress-count" id="answer-progress-label">{{ $answered }} of {{ $total }} answered</p>
    </div>
    <progress max="{{ $total }}" value="{{ $answered }}" aria-labelledby="answer-progress-label"></progress>
</div>
