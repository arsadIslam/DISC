<?php

namespace App\Services\Assessment;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

class AssessmentSession
{
    private const KEY = 'personalab.assessment';

    public function current(Session $session): ?array
    {
        $attempt = $session->get(self::KEY);

        if ($attempt === null) {
            return null;
        }

        if (! $this->isCompatible($attempt, config('assessment.questions'))) {
            $this->clear($session);
            $session->flash('assessment_notice', 'Your saved assessment used an older or unavailable version. Start a new assessment below.');

            return null;
        }

        return $attempt;
    }

    public function start(Session $session): array
    {
        $attempt = [
            'assessment_version' => config('assessment.assessment_version'),
            'scoring_version' => config('assessment.scoring_version'),
            'id' => Str::random(32),
            'position' => 1,
            'orders' => array_map(function (array $question): array {
                $optionIds = array_keys($question['options']);
                shuffle($optionIds);

                return $optionIds;
            }, config('assessment.questions')),
            'answers' => [],
            'completed' => false,
        ];

        $this->save($session, $attempt);

        return $attempt;
    }

    public function save(Session $session, array $attempt): void
    {
        $session->put(self::KEY, $attempt);
    }

    public function clear(Session $session): void
    {
        $session->forget([self::KEY, 'assessment_selection', 'assessment_notice']);
    }

    public function completionDate(array $attempt): ?CarbonImmutable
    {
        $timestamp = $attempt['completed_at'] ?? null;

        return is_int($timestamp) ? CarbonImmutable::createFromTimestamp($timestamp, config('app.timezone')) : null;
    }

    /**
     * @param  array<int, string>  $answers
     * @return list<array{question_id: int, option_id: string}>
     */
    public function responses(array $answers): array
    {
        $responses = [];

        foreach ($answers as $questionId => $optionId) {
            $responses[] = ['question_id' => $questionId, 'option_id' => $optionId];
        }

        return $responses;
    }

    private function isCompatible(mixed $attempt, array $questions): bool
    {
        if (! is_array($attempt)
            || ($attempt['assessment_version'] ?? null) !== config('assessment.assessment_version')
            || ($attempt['scoring_version'] ?? null) !== config('assessment.scoring_version')
            || ! is_string($attempt['id'] ?? null)
            || ! is_int($attempt['position'] ?? null)
            || $attempt['position'] < 1 || $attempt['position'] > count($questions)
            || ! is_bool($attempt['completed'] ?? null)
            || ! is_array($attempt['orders'] ?? null) || count($attempt['orders']) !== count($questions)
            || ! is_array($attempt['answers'] ?? null)) {
            return false;
        }

        foreach ($questions as $questionId => $question) {
            $order = $attempt['orders'][$questionId] ?? null;

            if (! is_array($order) || ! array_is_list($order)
                || count($order) !== count($question['options'])
                || array_filter($order, 'is_string') !== $order
                || array_diff(array_keys($question['options']), $order) !== []) {
                return false;
            }
        }

        foreach ($attempt['answers'] as $questionId => $optionId) {
            if (! is_string($optionId) || ! isset($questions[$questionId]['options'][$optionId])) {
                return false;
            }
        }

        return ! $attempt['completed'] || count($attempt['answers']) === count($questions);
    }
}
