@props(['exercises'])

@if ($exercises !== [])
    <section {{ $attributes->class(['surface', 'result-card', 'growth-card']) }} aria-labelledby="growth-title">
        <h2 id="growth-title">Seven-day growth exercises</h2>
        <ol class="growth-plan">
            @foreach ($exercises as $exercise)
                <li>
                    <h3>{{ $exercise['title'] }}</h3>
                    <dl>
                        <div><dt>What to do</dt><dd>{{ $exercise['what'] }}</dd></div>
                        <div><dt>Why try it</dt><dd>{{ $exercise['why'] }}</dd></div>
                        <div><dt>How to practise</dt><dd>{{ $exercise['practice'] }}</dd></div>
                        <div><dt>Reflect</dt><dd>{{ $exercise['reflection'] }}</dd></div>
                    </dl>
                    <a class="evidence-link" href="#advice-{{ $exercise['recommendation_id'] }}">See the related recommendation</a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
