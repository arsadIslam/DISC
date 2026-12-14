<?php

namespace Tests\Unit\Assessment;

use App\Services\Assessment\BehaviorAnalysisService;
use PHPUnit\Framework\TestCase;

class BehaviorAnalysisServiceTest extends TestCase
{
    public function test_every_option_maps_to_known_signals_across_all_eight_categories(): void
    {
        $questions = (require dirname(__DIR__, 3).'/config/assessment.php')['questions'];
        $settings = require dirname(__DIR__, 3).'/config/assessment-behaviors.php';
        $categories = [];

        foreach ($questions as $question) {
            foreach ($question['options'] as $option) {
                $this->assertNotEmpty($option['signals']);

                foreach ($option['signals'] as $signal) {
                    $this->assertArrayHasKey($signal, $settings['signals']);
                    $categories[$settings['signals'][$signal]['category']] = true;
                }
            }
        }

        $this->assertEqualsCanonicalizing(array_keys($settings['categories']), array_keys($categories));
    }

    public function test_a_single_selection_has_traceable_evidence_but_does_not_establish_a_recurring_pattern(): void
    {
        $analysis = $this->analyze([2 => 'D']);
        $signal = $analysis['signals']['quick_decision_preference'];

        $this->assertSame(1, $signal['support_count']);
        $this->assertSame(2, $signal['support'][2]['question_id']);
        $this->assertSame('Make a decision and move forward.', $signal['support'][2]['text']);
        $this->assertStringStartsWith('opt_', $signal['support'][2]['option_id']);
        $this->assertSame(['single_response'], array_values(array_unique(array_column($analysis['observations'], 'kind'))));
        $this->assertSame([], $analysis['strengths']);
        $this->assertArrayNotHasKey('careful_evaluation', $analysis['signals']);
    }

    public function test_distinct_selected_questions_support_a_recurring_signal_and_a_possible_strength(): void
    {
        $analysis = $this->analyze([19 => 'C', 2 => 'C']);

        $this->assertSame(2, $analysis['signals']['careful_evaluation']['support_count']);
        $this->assertSame([2, 19], array_keys($analysis['signals']['careful_evaluation']['support']));
        $this->assertContains('recurring', array_column($analysis['observations'], 'kind'));
        $this->assertSame([2, 19], array_column($analysis['strengths'][0]['evidence'], 'question_id'));
        $this->assertStringContainsString('can surface trade-offs', $analysis['strengths'][0]['text']);
    }

    public function test_fast_and_considered_choices_are_reported_with_their_distinct_contexts(): void
    {
        $analysis = $this->analyze([19 => 'C', 2 => 'D']);
        $observation = $analysis['observations'][0];

        $this->assertSame('contextual', $observation['kind']);
        $this->assertStringContainsString('compare alternatives for an important personal decision', $observation['text']);
        $this->assertSame([2, 19], array_column($observation['evidence'], 'question_id'));
        $this->assertSame([19], array_keys($analysis['signals']['quick_decision_preference']['contextual_responses']['careful_evaluation']));
        $this->assertSame([2], array_keys($analysis['signals']['careful_evaluation']['contextual_responses']['quick_decision_preference']));
    }

    public function test_general_contrasts_retain_actual_answer_evidence_instead_of_assigning_a_defect(): void
    {
        $analysis = $this->analyze([6 => 'D', 17 => 'S']);
        $conflict = array_values(array_filter($analysis['observations'], fn (array $observation): bool => $observation['category'] === 'conflict'));

        $this->assertSame('contextual', $conflict[0]['kind']);
        $this->assertSame([6, 17], array_column($conflict[0]['evidence'], 'question_id'));
        $this->assertStringContainsString('Defend my position directly', $conflict[0]['text']);
        $this->assertStringContainsString('restore cooperation', $conflict[0]['text']);
        $this->assertStringNotContainsString('aggressive', $conflict[0]['text']);
        $this->assertStringNotContainsString('poor listener', $conflict[0]['text']);
    }

    public function test_general_motivation_answers_do_not_imply_a_workplace_setting_or_ownership(): void
    {
        $social = $this->analyze([7 => 'I', 12 => 'I']);
        $challenge = $this->analyze([5 => 'D', 7 => 'D']);

        $this->assertSame('Across 2 questions, you selected answers involving valuing interaction and shared energy.', $social['observations'][0]['text']);
        $work = array_values(array_filter($challenge['observations'], fn (array $observation): bool => $observation['category'] === 'work'));
        $this->assertSame('Across 2 questions, you selected answers involving valuing challenging goals.', $work[0]['text']);
    }

    private function analyze(array $selected): array
    {
        $questions = (require dirname(__DIR__, 3).'/config/assessment.php')['questions'];
        $settings = require dirname(__DIR__, 3).'/config/assessment-behaviors.php';
        $responses = [];

        foreach ($selected as $questionId => $dimension) {
            $optionId = array_search($dimension, array_map(fn (array $option): string => $option['dimension'], $questions[$questionId]['options']), strict: true);
            $responses[] = ['question_id' => $questionId, 'option_id' => $optionId];
        }

        return (new BehaviorAnalysisService)->analyze($responses, $questions, $settings);
    }
}
