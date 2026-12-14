<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>PersonaLab Personality Report</title>
    @include('pdf.components.styles')
</head>
<body>
    <header class="report-header">
        <span class="brand">PersonaLab</span>
        <span class="running-label">Personality assessment report</span>
    </header>
    <footer class="report-footer">PersonaLab · DISC-inspired self-reflection</footer>

    @php
        $profile = $result['profile'];
        $leadingNames = array_map(fn (string $code): string => $dimensions[$code]['name'], $profile['leading_dimensions']);
        $sourceQuestions = fn (array $item): string => implode(', ', array_map(fn (array $answer): string => 'Q'.$answer['question_id'], $item['evidence']));
    @endphp

    <section class="cover">
        <p class="section-label">Personality overview</p>
        <h1>{{ $participantName === null ? 'Personal Personality Report' : 'Personality Report' }}</h1>
        @if ($participantName !== null)
            <p class="report-name">Prepared for <strong>{{ $participantName }}</strong></p>
        @endif
        <p class="completion-date muted">{{ $completionDate ? 'Assessment completed '.$completionDate : 'Assessment completion date unavailable' }}</p>

        <div class="cover-profile">
            <h2 class="profile-title">{{ $profile['title'] }}</h2>
            <p>{{ $profile['overview'] }}</p>
            @if ($leadingNames !== [])
                <div class="cover-tendencies">
                    <p><span class="short-label">{{ match ($profile['classification']) {
                        'tied' => 'Tied leading tendencies',
                        'mixed' => 'Prominent tendencies',
                        default => 'Leading tendency',
                    } }}</span> · {{ implode(', ', $leadingNames) }}</p>
                    @if ($profile['secondary_dimension'] !== null)
                        <p><span class="short-label">Secondary tendency</span> · {{ $dimensions[$profile['secondary_dimension']]['name'] }}</p>
                    @endif
                </div>
            @endif
        </div>

        <table class="score-summary" aria-label="Four-dimension score summary">
            <tbody>
                <tr>
                    @foreach ($dimensions as $code => $dimension)
                        <td>
                            <strong class="tone-{{ strtolower($code) }}">{{ $code }}</strong>
                            <span class="dimension-name">{{ $dimension['name'] }}</span>
                            <span class="percent">{{ $result['scores'][$code]['percentage'] }}%</span>
                            <span class="count">{{ $result['scores'][$code]['raw'] }} of {{ $result['total_questions'] }} answers</span>
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </section>

    <section class="section-start">
        <h2>Personality breakdown</h2>
        <p>These scores describe how your {{ $result['total_questions'] }} answers were distributed across the four dimensions. The percentages are shares of selected answers, rather than independently measured trait intensities.</p>
        <figure class="chart keep-together">
            <img src="{{ $chartUri }}" alt="Four-quadrant chart of the selected answer proportions">
            <p class="caption">The grid marks 25%, 50%, 75% and 100% from the center. Any dimension with zero selections sits at the center.</p>
        </figure>
        @include('pdf.components.score-breakdown')
    </section>

    <section class="section-start">
        <h2>Behavioral analysis</h2>
        <p class="caption">Source labels refer to the questions that support each observation.</p>
        @foreach ($categories as $key => $label)
            @if ($observations->has($key))
                <div class="evidence-group">
                    <h3>{{ $label }}</h3>
                    @foreach ($observations->get($key) as $observation)
                        <div class="observation keep-together">
                            <p>{{ $observation['text'] }} <span class="source">({{ $sourceQuestions($observation) }})</span></p>
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach

        <h2 class="strengths-title">Potential strengths</h2>
        @forelse ($result['strengths'] as $strength)
            <article class="strength keep-together">
                <h3>{{ $categories[$strength['category']] }}</h3>
                <p>{{ $strength['text'] }}</p>
                <p class="source">Contexts include {{ implode(' and ', array_unique(array_column(array_slice($strength['evidence'], 0, 2), 'context'))) }}. ({{ $sourceQuestions($strength) }})</p>
            </article>
        @empty
            <p>Potential strengths appear when choices across multiple questions support them.</p>
        @endforelse
    </section>

    <section class="recommendations">
        <h2>Personalized recommendations</h2>
        @forelse ($result['recommendations'] as $advice)
            <article class="advice-card keep-together">
                <h3>{{ $advice['title'] }}</h3>
                <p><strong>Why it appears</strong> · {{ $advice['explanation'] }} <span class="source">({{ $sourceQuestions($advice) }})</span></p>
                <p><strong>Action</strong> · {{ $advice['action'] }}</p>
                <p><strong>Optional exercise</strong> · {{ $advice['exercise'] }}</p>
            </article>
        @empty
            <p>Your current answers provide insufficient repeated evidence for specific recommendations.</p>
        @endforelse
    </section>

    @if ($result['growth_plan'] !== [])
        <section class="section-start">
            <h2>Seven-day growth plan</h2>
            @foreach ($result['growth_plan'] as $exercise)
                <article class="exercise-card keep-together">
                    <h3>{{ $exercise['title'] }}</h3>
                    <p><strong>What to do</strong> · {{ $exercise['what'] }}</p>
                    <p><strong>Why try it</strong> · {{ $exercise['why'] }}</p>
                    <p><strong>How to practice</strong> · {{ $exercise['practice'] }}</p>
                    <p><strong>Reflect</strong> · {{ $exercise['reflection'] }}</p>
                    <div class="reflection-line" aria-hidden="true"></div>
                </article>
            @endforeach
        </section>
    @endif

    <section class="keep-together">
        <h2 class="methodology-title">Methodology and limitations</h2>
        <p>The assessment contains {{ $result['total_questions'] }} questions. Each selected answer adds one point to one dimension. A dimension’s percentage is its share of all selected answers. Profile classification follows configurable, product-defined rules.</p>
        <p>Behavioral observations depend on the answers selected. Recommendations come from a predefined knowledge base and appear when the supporting selections meet its eligibility rules.</p>
        <p class="caption">Assessment version {{ $result['assessment_version'] }} · Interpretation version {{ $result['scoring_version'] }}</p>
        <div class="methodology-note">
            <p>PersonaLab is an informal DISC-inspired self-reflection exercise. Your results describe patterns in the answers you selected and are not a clinical diagnosis, scientifically validated personality measurement or professional evaluation.</p>
        </div>
    </section>
</body>
</html>
