<?php

namespace App\Services\Assessment;

class BehaviorAnalysisService
{
    /**
     * @param  list<array{question_id: int, option_id: string}>  $responses  Validated answers
     * @return array{signals: array, observations: list<array>, strengths: list<array>}
     */
    public function analyze(array $responses, array $questions, array $settings): array
    {
        $signals = [];

        foreach ($responses as ['question_id' => $questionId, 'option_id' => $optionId]) {
            $question = $questions[$questionId];
            $option = $question['options'][$optionId];
            $evidence = [
                'question_id' => $questionId,
                'option_id' => $optionId,
                'context' => $question['context'],
                'text' => $option['text'],
            ];
            foreach ($option['signals'] as $signalId) {
                $signals[$signalId][$questionId] = $evidence;
            }
        }

        ksort($signals);

        foreach ($signals as $signalId => $support) {
            ksort($support);
            $signals[$signalId] = [
                'id' => $signalId,
                'support_count' => count($support),
                'support' => $support,
                'contextual_responses' => [],
            ];
        }

        $contexts = $this->contextObservations($settings, $signals);
        $observations = [];
        $strengths = [];

        foreach (array_keys($settings['categories']) as $category) {
            $contextual = $contexts[$category] ?? [];
            $observations = [...$observations, ...$contextual];
            $inCategory = array_filter($signals, fn (array $signal): bool => $settings['signals'][$signal['id']]['category'] === $category);
            uasort($inCategory, fn (array $left, array $right): int => $right['support_count'] <=> $left['support_count']);
            $recurring = array_filter($inCategory, fn (array $signal): bool => $signal['support_count'] >= $settings['minimum_pattern_questions']);

            foreach (array_slice($recurring, 0, 2) as $signal) {
                $definition = $settings['signals'][$signal['id']];
                $evidence = array_values($signal['support']);
                $observations[] = [
                    'category' => $category,
                    'kind' => 'recurring',
                    'text' => 'Across '.$signal['support_count'].' questions, you selected answers involving '.$definition['pattern'].'.',
                    'evidence' => $evidence,
                ];

                if (isset($definition['strength']) && ! isset($strengths[$category])) {
                    $strengths[$category] = ['category' => $category, 'text' => $definition['strength'], 'evidence' => $evidence];
                }
            }

            if ($contextual === [] && $recurring === [] && $inCategory !== []) {
                $signal = reset($inCategory);
                $answer = reset($signal['support']);
                $observations[] = [
                    'category' => $category,
                    'kind' => 'single_response',
                    'text' => 'For '.$answer['context'].', you chose “'.rtrim($answer['text'], '.').'”.',
                    'evidence' => [$answer],
                ];
            }
        }

        uasort($strengths, fn (array $left, array $right): int => count($right['evidence']) <=> count($left['evidence']));

        return [
            'signals' => $signals,
            'observations' => $observations,
            'strengths' => array_slice(array_values($strengths), 0, 4),
        ];
    }

    private function contextObservations(array $settings, array &$signals): array
    {
        $observations = [];

        foreach ($settings['contexts'] as $context) {
            if (isset($observations[$context['category']])) {
                continue;
            }

            $evidence = [];

            foreach ($context['supports'] as $questionId => $signalId) {
                if (isset($signals[$signalId]['support'][$questionId])) {
                    $evidence[] = $signals[$signalId]['support'][$questionId];
                }
            }

            if (count($evidence) === count($context['supports'])) {
                $observations[$context['category']][] = [
                    'category' => $context['category'], 'kind' => 'contextual', 'text' => $context['text'], 'evidence' => $evidence,
                ];
            }
        }

        foreach ($settings['contrasts'] as [$first, $second]) {
            if (! isset($signals[$first], $signals[$second])) {
                continue;
            }

            $signals[$first]['contextual_responses'][$second] = $signals[$second]['support'];
            $signals[$second]['contextual_responses'][$first] = $signals[$first]['support'];
            $category = $settings['signals'][$first]['category'];

            if (isset($observations[$category])) {
                continue;
            }

            $firstAnswer = reset($signals[$first]['support']);
            $secondAnswer = reset($signals[$second]['support']);
            $observations[$category][] = [
                'category' => $category,
                'kind' => 'contextual',
                'text' => 'You chose “'.rtrim($firstAnswer['text'], '.').'” for '.$firstAnswer['context'].', and “'
                    .rtrim($secondAnswer['text'], '.').'” for '.$secondAnswer['context'].'.',
                'evidence' => [$firstAnswer, $secondAnswer],
            ];
        }

        return $observations;
    }
}
