@props(['evidence'])

<details {{ $attributes->class(['answer-evidence']) }}>
    <summary>Supporting answers</summary>
    <ul>
        @foreach ($evidence as $answer)
            <li><strong>Question {{ $answer['question_id'] }}</strong> <span>{{ $answer['text'] }}</span></li>
        @endforeach
    </ul>
</details>
