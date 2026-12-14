@props(['scores', 'dimensions', 'id' => 'personality-map'])

<figure {{ $attributes->class(['personality-map']) }}>
    <x-assessment.personality-map-svg :scores="$scores" :dimensions="$dimensions" :id="$id" />
    <figcaption>Each marker shows a share of your selected answers. The grid marks 25%, 50%, 75% and 100% from the center.</figcaption>
</figure>
