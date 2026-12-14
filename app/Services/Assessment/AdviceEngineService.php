<?php

namespace App\Services\Assessment;

class AdviceEngineService
{
    /**
     * @param  array<string, array{support: array<int, array>}>  $signals
     * @return array{recommendations: list<array>, growth_plan: list<array>}
     */
    public function select(array $signals, array $knowledgeBase): array
    {
        $eligible = [];

        foreach ($knowledgeBase['categories'] as $category => $candidates) {
            foreach ($candidates as $id => $candidate) {
                $evidence = $this->supportingEvidence($candidate, $signals);

                if ($evidence === null) {
                    continue;
                }

                $eligible[] = [
                    'id' => $id,
                    'category' => $category,
                    'title' => $candidate['title'],
                    'explanation' => $candidate['explanation'],
                    'action' => $candidate['action'],
                    'exercise' => $candidate['exercise'],
                    'reflection' => $candidate['reflection'],
                    'priority' => $candidate['priority'],
                    'practice' => $candidate['practice'],
                    'evidence' => $evidence,
                ];
            }
        }

        usort($eligible, fn (array $left, array $right): int => ($right['priority'] <=> $left['priority'])
            ?: (count($right['evidence']) <=> count($left['evidence']))
            ?: ($left['id'] <=> $right['id']));

        $recommendations = [];
        $practices = [];

        foreach ($eligible as $candidate) {
            $practice = $candidate['practice'];

            if (isset($practices[$practice])) {
                continue;
            }

            $practices[$practice] = true;
            unset($candidate['practice']);
            $recommendations[] = $candidate;

            if (count($recommendations) >= $knowledgeBase['recommendation_limit']) {
                break;
            }
        }

        $growthPlan = array_map(fn (array $candidate): array => [
            'recommendation_id' => $candidate['id'],
            'title' => $candidate['title'],
            'what' => $candidate['action'],
            'why' => $candidate['explanation'],
            'practice' => $candidate['exercise'],
            'reflection' => $candidate['reflection'],
        ], array_slice($recommendations, 0, $knowledgeBase['growth_limit']));

        return ['recommendations' => $recommendations, 'growth_plan' => $growthPlan];
    }

    private function supportingEvidence(array $candidate, array $signals): ?array
    {
        $evidence = [];

        foreach ($candidate['required_signals'] as $signalId) {
            if (empty($signals[$signalId]['support'])) {
                return null;
            }

            $evidence += $signals[$signalId]['support'];
        }

        foreach ($candidate['required_context'] ?? [] as $questionId => $signalId) {
            if (! isset($signals[$signalId]['support'][$questionId])) {
                return null;
            }
        }

        if (count($evidence) < $candidate['minimum_supporting_questions']
            || array_intersect($candidate['conflicting_signals'] ?? [], array_keys($signals)) !== []) {
            return null;
        }

        ksort($evidence);

        return array_values($evidence);
    }
}
