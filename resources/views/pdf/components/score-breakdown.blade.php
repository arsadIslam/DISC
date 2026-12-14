<table class="scores" aria-label="Dimension score breakdown">
    <tbody>
        @foreach ($dimensions as $code => $dimension)
            @php($score = $result['scores'][$code])
            <tr>
                <td>
                    <strong class="tone-{{ strtolower($code) }}">{{ $code }} · {{ $dimension['name'] }}</strong>
                    <p class="dimension-description">{{ $dimension['description'] }}</p>
                    <div class="score-track">
                        @if ($score['raw'] > 0)
                            <div class="score-fill tone-{{ strtolower($code) }}" style="width: {{ $score['percentage'] }}%"></div>
                        @endif
                    </div>
                </td>
                <td class="score-value"><strong>{{ $score['percentage'] }}%</strong> · {{ $score['raw'] }} of {{ $result['total_questions'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
