<?php

namespace App\Services\Assessment;

use InvalidArgumentException;
use LogicException;

class ScoringService
{
    private const QUESTION_COUNT = 20;

    /**
     * @param  list<array{question_id: int, option_id: string}>  $responses
     * @param  array<int, array{prompt: string, options: array<string, array{text: string, dimension: string}>}>  $questions
     * @return array{total_questions: int, scores: array<string, array{raw: int, percentage: int}>}
     */
    public function score(array $responses, array $questions): array
    {
        if (count($questions) !== self::QUESTION_COUNT) {
            throw new LogicException('The assessment requires exactly 20 configured questions.');
        }

        if (! array_is_list($responses) || count($responses) !== self::QUESTION_COUNT) {
            throw new InvalidArgumentException('Exactly 20 responses are required.');
        }

        $counts = array_fill_keys(['D', 'I', 'S', 'C'], 0);
        $answered = [];

        foreach ($responses as $response) {
            if (! is_array($response) || count($response) !== 2
                || ! is_int($response['question_id'] ?? null) || ! is_string($response['option_id'] ?? null)) {
                throw new InvalidArgumentException('A response must contain only a question ID and an option ID.');
            }

            $questionId = $response['question_id'];

            if (isset($answered[$questionId])) {
                throw new InvalidArgumentException('Each question may be answered only once.');
            }

            $option = $questions[$questionId]['options'][$response['option_id']] ?? null;

            if ($option === null) {
                throw new InvalidArgumentException('Every response must reference an option from its own question.');
            }

            if (! isset($counts[$option['dimension']])) {
                throw new LogicException('An assessment option has an invalid dimension mapping.');
            }

            $counts[$option['dimension']]++;
            $answered[$questionId] = true;
        }

        $scores = array_map(fn (int $count): array => [
            'raw' => $count,
            'percentage' => intdiv($count * 100, self::QUESTION_COUNT),
        ], $counts);

        return ['total_questions' => self::QUESTION_COUNT, 'scores' => $scores];
    }
}
