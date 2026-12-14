@props(['observation'])

<li {{ $attributes->class(['behavioral-observation']) }}>
    <p>{{ $observation['text'] }}</p>
    <x-assessment.answer-evidence :evidence="$observation['evidence']" />
</li>
