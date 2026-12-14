<?php

namespace App\Services\Assessment;

class ProfileAnalysisService
{
    /**
     * @param  array<string, array{raw: int, percentage: int}>  $scores
     * @return array{classification: string, leading_dimensions: list<string>, secondary_dimension: ?string, title: string, overview: string}
     */
    public function analyze(array $scores, array $settings): array
    {
        $counts = array_map(fn (array $score): int => $score['raw'], $scores);
        $profile = [
            'classification' => 'even',
            'leading_dimensions' => [],
            'secondary_dimension' => null,
            'title' => 'An even response distribution',
            'overview' => 'You chose a similar number of answers across all four dimensions. The situations behind individual answers can offer more detail than the overall distribution.',
        ];

        if (max($counts) - min($counts) <= $settings['even_max_spread']) {
            return $profile;
        }

        $highest = max($counts);
        $leaders = array_keys($counts, $highest, strict: true);
        $dimensions = $settings['dimensions'];

        if (count($leaders) > 1) {
            return [
                ...$profile,
                'classification' => 'tied',
                'leading_dimensions' => $leaders,
                'title' => 'Shared leading tendencies',
                'overview' => 'Several dimensions share your highest answer count. Each leading tendency appears equally often in your selections.',
            ];
        }

        $leader = $leaders[0];
        unset($counts[$leader]);
        $secondHighest = max($counts);
        $runnersUp = array_keys($counts, $secondHighest, strict: true);

        if ($highest - $secondHighest <= $settings['mixed_max_gap']) {
            $prominent = [$leader, ...$runnersUp];
            $descriptors = array_map(fn (string $code): string => $dimensions[$code]['descriptor'], $prominent);
            $last = array_pop($descriptors);

            return [
                ...$profile,
                'classification' => 'mixed',
                'leading_dimensions' => $prominent,
                'title' => ucfirst(implode(', ', $descriptors).' and '.$last),
                'overview' => 'Your choices suggest a mix of prominent tendencies. The highest and next-highest answer counts are close, so both levels are shown together.',
            ];
        }

        return [
            'classification' => 'leading',
            'leading_dimensions' => [$leader],
            'secondary_dimension' => $secondHighest >= $settings['secondary_min_answers'] && count($runnersUp) === 1
                ? $runnersUp[0]
                : null,
            'title' => $dimensions[$leader]['title'],
            'overview' => 'Your selections most often fell into a dimension that groups choices about '.$dimensions[$leader]['summary'].'.',
        ];
    }
}
