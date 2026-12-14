<?php

namespace App\Services\Assessment;

use LogicException;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Throwable;

class AssessmentAuditService
{
    public function __construct(private ResultBuilderService $builder, private BehaviorAnalysisService $behavior) {}

    public function simulate(int $samples, int $seed): array
    {
        $questions = config('assessment.questions');
        $library = config('assessment-advice');
        $rules = array_merge(...array_values($library['categories']));
        $behaviorSettings = config('assessment-behaviors');
        $signalCounts = array_fill_keys(array_keys($behaviorSettings['signals']), 0);
        $optionIds = array_map(fn (array $question): array => array_keys($question['options']), $questions);
        $randomizer = new Randomizer(new Mt19937($seed));
        $digest = hash_init('sha256');
        $classifications = array_fill_keys(['even', 'tied', 'mixed', 'leading'], 0);
        $adviceCounts = array_fill_keys(array_keys($rules), 0);
        $eligibilityCounts = $growthCounts = $adviceCounts;
        $recommendationCounts = array_fill(0, $library['recommendation_limit'] + 1, 0);
        $growthSizes = array_fill(0, $library['growth_limit'] + 1, 0);
        $exceptions = [];
        $invalid = [];
        $engineTime = 0;
        $started = hrtime(true);

        for ($sample = 1; $sample <= $samples; $sample++) {
            $responses = [];
            $answers = $support = [];
            $counts = array_fill_keys(['D', 'I', 'S', 'C'], 0);

            foreach ($optionIds as $questionId => $ids) {
                $optionId = $ids[$randomizer->getInt(0, count($ids) - 1)];
                $question = $questions[$questionId];
                $option = $question['options'][$optionId];
                $response = ['question_id' => $questionId, 'option_id' => $optionId];
                $responses[] = $response;
                $answers[$questionId] = [...$response, 'context' => $question['context'], 'text' => $option['text']];
                $counts[$option['dimension']]++;

                foreach ($option['signals'] as $signal) {
                    $support[$signal][$questionId] = $answers[$questionId];
                }
            }

            try {
                $engineStarted = hrtime(true);
                try {
                    $result = $this->builder->build($responses);
                } finally {
                    $engineTime += hrtime(true) - $engineStarted;
                }
            } catch (Throwable $exception) {
                $key = $exception::class.': '.$exception->getMessage();
                $exceptions[$key] = ($exceptions[$key] ?? 0) + 1;

                continue;
            }

            $eligible = [];

            foreach ($rules as $id => $rule) {
                $evidence = $this->eligibleEvidence($rule, $support);

                if ($evidence !== null) {
                    $eligible[$id] = $evidence;
                }
            }

            try {
                $actualSignals = $this->behavior->analyze($responses, $questions, $behaviorSettings)['signals'];
                ksort($support);

                if (array_map(fn (array $signal): array => $signal['support'], $actualSignals) !== $support) {
                    throw new LogicException('Behavioral signal evidence differs from the selected option mappings.');
                }

                $this->verify($result, $counts, $answers, $rules, $eligible, $library);
                hash_update($digest, json_encode([$responses, $result], JSON_THROW_ON_ERROR)."\n");
            } catch (Throwable $exception) {
                $key = $exception::class.': '.$exception->getMessage();
                $invalid[$key] = ($invalid[$key] ?? 0) + 1;

                continue;
            }

            $classifications[$result['profile']['classification']]++;
            $recommendationCounts[count($result['recommendations'])]++;
            $growthSizes[count($result['growth_plan'])]++;

            foreach (array_keys($support) as $signal) {
                $signalCounts[$signal]++;
            }

            foreach (array_keys($eligible) as $id) {
                $eligibilityCounts[$id]++;
            }

            foreach ($result['recommendations'] as $recommendation) {
                $adviceCounts[$recommendation['id']]++;
            }

            foreach ($result['growth_plan'] as $exercise) {
                $growthCounts[$exercise['recommendation_id']]++;
            }
        }

        $valid = array_sum($classifications);
        $sizes = array_keys(array_filter($recommendationCounts));

        return [
            'samples' => $samples,
            'seed' => $seed,
            'valid_results' => $valid,
            'classification_counts' => $classifications,
            'recommendation_histogram' => $recommendationCounts,
            'recommendations_average' => $valid ? round(array_sum($adviceCounts) / $valid, 4) : null,
            'recommendations_min' => $sizes === [] ? null : min($sizes),
            'recommendations_max' => $sizes === [] ? null : max($sizes),
            'zero_recommendations' => $recommendationCounts[0],
            'advice_eligible_counts' => $eligibilityCounts,
            'advice_selected_counts' => $adviceCounts,
            'advice_never_selected' => array_keys($adviceCounts, 0, strict: true),
            'advice_with_no_eligible_responses' => array_keys(array_filter(
                $rules, fn (array $rule): bool => ! $this->canQualify($rule, $questions),
            )),
            'behavior_signal_counts' => $signalCounts,
            'growth_histogram' => $growthSizes,
            'growth_rule_counts' => $growthCounts,
            'exceptions' => $exceptions,
            'invalid_results' => $invalid,
            'result_sha256' => hash_final($digest),
            'result_engine_ms' => round($engineTime / 1e6, 2),
            'elapsed_ms' => round((hrtime(true) - $started) / 1e6, 2),
            'peak_memory_bytes' => memory_get_peak_usage(true),
        ];
    }

    private function eligibleEvidence(array $rule, array $support): ?array
    {
        $evidence = [];

        foreach ($rule['required_signals'] as $signal) {
            if (! isset($support[$signal])) {
                return null;
            }

            $evidence += $support[$signal];
        }

        foreach ($rule['required_context'] ?? [] as $question => $signal) {
            if (! isset($support[$signal][$question])) {
                return null;
            }
        }

        if (count($evidence) < $rule['minimum_supporting_questions']
            || array_intersect($rule['conflicting_signals'] ?? [], array_keys($support)) !== []) {
            return null;
        }

        ksort($evidence);

        return array_values($evidence);
    }

    /**
     * Keep only distinct combinations of covered required signals and qualifying-question count.
     * Each transition uses one allowed option from the next question.
     */
    private function canQualify(array $rule, array $questions): bool
    {
        $required = $rule['required_signals'];
        $minimum = $rule['minimum_supporting_questions'];
        $allSignals = (1 << count($required)) - 1;
        $states = [[0, 0]];

        if (array_diff_key($rule['required_context'] ?? [], $questions) !== []) {
            return false;
        }

        foreach ($questions as $questionId => $question) {
            $next = [];

            foreach ($question['options'] as $option) {
                $signals = $option['signals'];
                $context = $rule['required_context'][$questionId] ?? null;

                if (($context !== null && ! in_array($context, $signals, true))
                    || array_intersect($rule['conflicting_signals'] ?? [], $signals) !== []) {
                    continue;
                }

                $mask = 0;

                foreach ($required as $index => $signal) {
                    if (in_array($signal, $signals, true)) {
                        $mask |= 1 << $index;
                    }
                }

                foreach ($states as [$covered, $count]) {
                    $combined = $covered | $mask;
                    $qualifying = min($minimum, $count + (int) ($mask !== 0));
                    $next["$combined:$qualifying"] = [$combined, $qualifying];
                }
            }

            $states = $next;
        }

        return isset($states["$allSignals:$minimum"]);
    }

    private function verify(array $result, array $counts, array $answers, array $rules, array $eligible, array $library): void
    {
        if ($result['total_questions'] !== count($answers)
            || array_map(fn (array $score): int => $score['raw'], $result['scores']) !== $counts
            || array_map(fn (array $score): int => $score['percentage'], $result['scores'])
                !== array_map(fn (int $count): int => intdiv(100 * $count, count($answers)), $counts)
            || ! in_array($result['profile']['classification'], ['even', 'mixed', 'tied', 'leading'], true)) {
            throw new LogicException('Invalid scores or classification.');
        }

        foreach ([...$result['behavioral_observations'], ...$result['strengths']] as $item) {
            if ($item['evidence'] === []) {
                throw new LogicException('A behavioral statement is missing evidence.');
            }

            foreach ($item['evidence'] as $response) {
                if (($answers[$response['question_id']] ?? null) !== $response) {
                    throw new LogicException('A behavioral statement cites a response outside the sample.');
                }
            }
        }

        $selected = [];
        $practices = [];

        foreach ($result['recommendations'] as $recommendation) {
            $id = $recommendation['id'];

            if (! isset($eligible[$id]) || $eligible[$id] !== $recommendation['evidence']) {
                throw new LogicException('Ineligible or incorrectly sourced recommendation: '.$id);
            }

            $practice = $rules[$id]['practice'];

            if (isset($practices[$practice])) {
                throw new LogicException('Overlapping recommendation practice: '.$practice);
            }

            $practices[$practice] = true;
            $selected[] = $id;
        }

        if (count($selected) > $library['recommendation_limit']
            || array_column($result['growth_plan'], 'recommendation_id') !== array_slice($selected, 0, $library['growth_limit'])) {
            throw new LogicException('Invalid recommendation count or growth exercise selection.');
        }

        foreach ($result['growth_plan'] as $index => $exercise) {
            $recommendation = $result['recommendations'][$index];

            if ($exercise['title'] !== $recommendation['title'] || $exercise['what'] !== $recommendation['action']
                || $exercise['why'] !== $recommendation['explanation'] || $exercise['practice'] !== $recommendation['exercise']
                || $exercise['reflection'] !== $recommendation['reflection']) {
                throw new LogicException('A growth exercise differs from its sourced recommendation.');
            }
        }
    }
}
