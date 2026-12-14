<?php

namespace Tests\Feature;

use App\Services\Assessment\ResultBuilderService;
use Illuminate\Support\Facades\Blade;
use Tests\Fixtures\AssessmentResponses;
use Tests\TestCase;

class AssessmentDistributionAuditTest extends TestCase
{
    public function test_every_twenty_response_distribution_scores_classifies_and_plots_correctly(): void
    {
        $builder = app(ResultBuilderService::class);
        $dimensions = config('assessment.dimensions');
        $totals = array_fill_keys(['even', 'tied', 'mixed', 'leading'], 0);
        $distributions = [];

        for ($d = 0; $d <= 20; $d++) {
            for ($i = 0; $i <= 20 - $d; $i++) {
                for ($s = 0; $s <= 20 - $d - $i; $s++) {
                    $counts = ['D' => $d, 'I' => $i, 'S' => $s, 'C' => 20 - $d - $i - $s];
                    $description = json_encode($counts, JSON_THROW_ON_ERROR);
                    $responses = '';

                    foreach ($counts as $code => $count) {
                        $responses .= str_repeat($code, $count);
                    }

                    $result = $builder->build(AssessmentResponses::fromDimensions($responses));
                    $this->assertSame($counts, array_map(fn (array $score): int => $score['raw'], $result['scores']), $description);
                    $percentages = array_map(fn (array $score): int => $score['percentage'], $result['scores']);
                    $this->assertSame(array_map(fn (int $count): int => $count * 5, $counts), $percentages, $description);
                    $this->assertSame(20, $result['total_questions'], $description);
                    $this->assertSame(100, array_sum($percentages), $description);

                    [$classification, $leaders, $secondary] = $this->expectedProfile($counts);
                    $profile = $result['profile'];
                    $this->assertSame($classification, $profile['classification'], $description);
                    $this->assertSame($leaders, $profile['leading_dimensions'], $description);
                    $this->assertSame($secondary, $profile['secondary_dimension'], $description);
                    $totals[$classification]++;
                    $distributions[] = $description;

                    $chart = Blade::render('<x-assessment.personality-map :scores="$scores" :dimensions="$dimensions" />', [
                        'scores' => $result['scores'], 'dimensions' => $dimensions,
                    ]);
                    $this->assertSame(1, preg_match('/<polygon[^>]* points="([^"]+)"/', $chart, $polygon), $description);
                    $this->verifyVertices(explode(' ', $polygon[1]), $counts, $description);
                }
            }
        }

        $this->assertCount(1771, array_unique($distributions));
        $this->assertSame(['even' => 19, 'tied' => 112, 'mixed' => 204, 'leading' => 1436], $totals);
    }

    private function expectedProfile(array $counts): array
    {
        $buckets = [];

        foreach ($counts as $code => $count) {
            $buckets[$count][] = $code;
        }

        krsort($buckets, SORT_NUMERIC);
        $highest = array_key_first($buckets);
        $lowest = array_key_last($buckets);
        $leaders = $buckets[$highest];

        if ($highest - $lowest <= 2) {
            return ['even', [], null];
        }

        if (count($leaders) > 1) {
            return ['tied', $leaders, null];
        }

        $runnerUpCount = array_keys($buckets)[1];
        $runnersUp = $buckets[$runnerUpCount];

        return $highest === $runnerUpCount + 1
            ? ['mixed', [...$leaders, ...$runnersUp], null]
            : ['leading', $leaders, $runnerUpCount >= 4 && count($runnersUp) === 1 ? $runnersUp[0] : null];
    }

    private function verifyVertices(array $vertices, array $counts, string $description): void
    {
        $this->assertCount(4, $vertices, $description);
        $directions = [[-1, -1], [1, -1], [1, 1], [-1, 1]];

        foreach (array_values($counts) as $index => $count) {
            $coordinates = explode(',', $vertices[$index]);
            $this->assertCount(2, $coordinates, $description);

            foreach ($coordinates as $axis => $coordinate) {
                $this->assertIsNumeric($coordinate, $description);
                $coordinate = (float) $coordinate;
                $this->assertGreaterThanOrEqual(35, $coordinate, $description);
                $this->assertLessThanOrEqual(305, $coordinate, $description);
                $this->assertEqualsWithDelta(170 + 6.75 * $count * $directions[$index][$axis], $coordinate, 0.000001, $description);
            }
        }
    }
}
