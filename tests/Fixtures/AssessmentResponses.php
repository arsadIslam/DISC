<?php

namespace Tests\Fixtures;

use InvalidArgumentException;

class AssessmentResponses
{
    /**
     * @return list<array{question_id: int, option_id: string}>
     */
    public static function fromDimensions(string $dimensions): array
    {
        $questions = config('assessment.questions');

        if (strlen($dimensions) !== count($questions)) {
            throw new InvalidArgumentException('Provide one dimension per question.');
        }

        $responses = [];

        foreach (array_keys($questions) as $index => $questionId) {
            $options = array_column($questions[$questionId]['options'], 'dimension');
            $optionIndex = array_search($dimensions[$index], $options, strict: true);

            if ($optionIndex === false) {
                throw new InvalidArgumentException('Unknown dimension for question '.$questionId.'.');
            }

            $responses[] = [
                'question_id' => $questionId,
                'option_id' => array_keys($questions[$questionId]['options'])[$optionIndex],
            ];
        }

        return $responses;
    }
}
