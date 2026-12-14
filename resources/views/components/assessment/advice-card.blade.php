@props(['advice', 'category'])

<article id="advice-{{ $advice['id'] }}" {{ $attributes->class(['surface', 'result-card', 'advice-card']) }}>
    <p class="advice-category">{{ $category }}</p>
    <h3>{{ $advice['title'] }}</h3>
    <p>{{ $advice['action'] }}</p>
    <p class="advice-explanation">{{ $advice['explanation'] }}</p>
    <x-assessment.answer-evidence :evidence="$advice['evidence']" />
</article>
