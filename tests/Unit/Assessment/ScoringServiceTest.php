<?php

namespace Tests\Unit\Assessment;

use App\Services\Assessment\ScoringService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class ScoringServiceTest extends TestCase
{
    public function test_the_active_bank_has_twenty_unique_questions_and_one_unique_option_per_dimension(): void
    {
        $questions = $this->questions();
        $allOptionIds = [];

        $this->assertCount(20, $questions);
        $this->assertSame(range(1, 20), array_keys($questions));

        foreach ($questions as $question) {
            $this->assertCount(4, $question['options']);
            $this->assertEqualsCanonicalizing(['D', 'I', 'S', 'C'], array_column($question['options'], 'dimension'));
            $allOptionIds = [...$allOptionIds, ...array_keys($question['options'])];
        }

        $this->assertCount(80, array_unique($allOptionIds));
    }

    #[TestWith([[20, 0, 0, 0], [100, 0, 0, 0]])]
    #[TestWith([[0, 20, 0, 0], [0, 100, 0, 0]])]
    #[TestWith([[0, 0, 20, 0], [0, 0, 100, 0]])]
    #[TestWith([[0, 0, 0, 20], [0, 0, 0, 100]])]
    #[TestWith([[5, 5, 5, 5], [25, 25, 25, 25]])]
    #[TestWith([[14, 1, 3, 2], [70, 5, 15, 10]])]
    public function test_each_answer_adds_one_to_its_dimension_and_percentages_total_one_hundred(array $counts, array $percentages): void
    {
        $questions = $this->questions();

        $result = (new ScoringService)->score($this->responses($questions, $counts), $questions);

        $this->assertSame(20, $result['total_questions']);
        $this->assertSame($counts, array_column($result['scores'], 'raw'));
        $this->assertSame($percentages, array_column($result['scores'], 'percentage'));
        $this->assertSame(100, array_sum(array_column($result['scores'], 'percentage')));
    }

    public function test_scoring_is_independent_of_question_response_and_option_order(): void
    {
        $questions = $this->questions();
        $responses = $this->responses($questions, [8, 3, 4, 5]);
        $service = new ScoringService;
        $reordered = array_map(function (array $question): array {
            $question['options'] = array_reverse($question['options'], preserve_keys: true);

            return $question;
        }, array_reverse($questions, preserve_keys: true));

        $this->assertSame($service->score($responses, $questions), $service->score(array_reverse($responses), $reordered));
    }

    #[TestWith(['missing'])]
    #[TestWith(['extra'])]
    #[TestWith(['duplicate'])]
    #[TestWith(['unknown_question'])]
    #[TestWith(['unknown_option'])]
    #[TestWith(['foreign_option'])]
    #[TestWith(['client_score'])]
    public function test_invalid_responses_are_rejected(string $defect): void
    {
        $questions = $this->questions();
        $responses = $this->responses($questions, [5, 5, 5, 5]);
        $invalid = match ($defect) {
            'missing' => array_slice($responses, 1),
            'extra' => [...$responses, ['question_id' => 21, 'option_id' => 'extra']],
            'duplicate' => array_replace($responses, [0 => $responses[1]]),
            'unknown_question' => array_replace($responses, [0 => [...$responses[0], 'question_id' => 99]]),
            'unknown_option' => array_replace($responses, [0 => [...$responses[0], 'option_id' => 'missing']]),
            'foreign_option' => array_replace($responses, [0 => [...$responses[0], 'option_id' => $responses[1]['option_id']]]),
            'client_score' => array_replace($responses, [0 => [...$responses[0], 'score' => 100]]),
        };

        $this->expectException(InvalidArgumentException::class);

        (new ScoringService)->score($invalid, $questions);
    }

    private function questions(): array
    {
        return (require dirname(__DIR__, 3).'/config/assessment.php')['questions'];
    }

    private function responses(array $questions, array $counts): array
    {
        $dimensions = [];

        foreach (array_combine(['D', 'I', 'S', 'C'], $counts) as $dimension => $count) {
            $dimensions = [...$dimensions, ...array_fill(0, $count, $dimension)];
        }

        $responses = [];

        foreach ($questions as $questionId => $question) {
            foreach ($question['options'] as $optionId => $option) {
                if ($option['dimension'] === $dimensions[$questionId - 1]) {
                    $responses[] = ['question_id' => $questionId, 'option_id' => $optionId];
                }
            }
        }

        return $responses;
    }
}
