<?php

namespace Tests\Unit\Assessment;

use App\Services\Assessment\AdviceEngineService;
use App\Services\Assessment\BehaviorAnalysisService;
use App\Services\Assessment\ScoringService;
use PHPUnit\Framework\TestCase;

class AdviceEngineServiceTest extends TestCase
{
    public function test_the_knowledge_base_covers_all_categories_and_uses_defined_signals_and_contexts(): void
    {
        $base = $this->knowledgeBase();
        $behavior = require dirname(__DIR__, 3).'/config/assessment-behaviors.php';
        $questions = $this->questions();
        $ids = [];

        $this->assertSame(array_keys($behavior['categories']), array_keys($base['categories']));
        $this->assertSame(48, array_sum(array_map('count', $base['categories'])));

        foreach ($base['categories'] as $candidates) {
            foreach ($candidates as $id => $candidate) {
                $this->assertArrayNotHasKey($id, $ids);
                $ids[$id] = true;

                foreach ([...$candidate['required_signals'], ...($candidate['conflicting_signals'] ?? [])] as $signal) {
                    $this->assertArrayHasKey($signal, $behavior['signals']);
                }

                foreach ($candidate['required_context'] ?? [] as $questionId => $signal) {
                    $this->assertContains($signal, $candidate['required_signals']);
                    $this->assertContains($signal, array_merge(...array_column($questions[$questionId]['options'], 'signals')));
                }
            }
        }
    }

    public function test_a_qualifying_pattern_produces_traceable_advice_and_an_actionable_exercise(): void
    {
        $plan = $this->select($this->responses([2 => 'D', 19 => 'D']));
        $advice = $plan['recommendations'][0];
        $exercise = $plan['growth_plan'][0];

        $this->assertSame('decision_assumption_check', $advice['id']);
        $this->assertSame([2, 19], array_column($advice['evidence'], 'question_id'));
        $this->assertSame($advice['id'], $exercise['recommendation_id']);
        $this->assertSame($advice['action'], $exercise['what']);
        $this->assertSame($advice['explanation'], $exercise['why']);
        $this->assertNotEmpty($exercise['practice']);
        $this->assertStringEndsWith('?', $exercise['reflection']);
    }

    public function test_two_signals_on_one_answer_do_not_count_as_two_supporting_questions(): void
    {
        $plan = $this->select($this->responses([6 => 'D']));

        $this->assertSame([], $plan['recommendations']);
        $this->assertSame([], $plan['growth_plan']);
    }

    public function test_conflicting_evidence_excludes_broad_advice_and_exact_context_controls_a_situational_suggestion(): void
    {
        $mixed = $this->select($this->responses([2 => 'D', 10 => 'D', 19 => 'C']));
        $mixedIds = array_column($mixed['recommendations'], 'id');
        $otherContext = $this->select($this->responses([2 => 'D', 8 => 'C', 10 => 'D']));

        $this->assertContains('decision_deadline_and_stakes', $mixedIds);
        $this->assertNotContains('decision_assumption_check', $mixedIds);
        $this->assertNotContains('decision_deadline_and_stakes', array_column($otherContext['recommendations'], 'id'));

        $conflicting = $this->select($this->responses([2 => 'D', 8 => 'C', 19 => 'D']));
        $this->assertNotContains('decision_assumption_check', array_column($conflicting['recommendations'], 'id'));
    }

    public function test_sorting_prefers_priority_then_distinct_evidence_then_identifier_and_removes_overlaps(): void
    {
        $base = [
            'title' => 'Try an exercise',
            'required_signals' => ['two'],
            'minimum_supporting_questions' => 2,
            'practice' => 'shared_practice',
            'explanation' => 'You selected this approach.',
            'action' => 'Try it once.',
            'exercise' => 'Choose a routine task.',
            'reflection' => 'What happened?',
            'priority' => 50,
        ];
        $library = [
            'recommendation_limit' => 6,
            'growth_limit' => 3,
            'categories' => ['decision_making' => [
                'overlapping' => [...$base, 'priority' => 45],
                'second_tie' => [...$base, 'practice' => 'second'],
                'more_support' => [...$base, 'practice' => 'different', 'required_signals' => ['three']],
                'first_tie' => [...$base, 'practice' => 'first'],
                'first_priority' => [...$base, 'priority' => 60],
            ]],
        ];
        $evidence = array_combine([1, 2, 3], array_map(fn (int $id): array => ['question_id' => $id], [1, 2, 3]));
        $signals = [
            'two' => ['support' => array_slice($evidence, 0, 2, preserve_keys: true)],
            'three' => ['support' => $evidence],
        ];
        $engine = new AdviceEngineService;

        $plan = $engine->select($signals, $library);

        $this->assertSame(['first_priority', 'more_support', 'first_tie', 'second_tie'], array_column($plan['recommendations'], 'id'));
        $this->assertCount(3, $plan['growth_plan']);
        $this->assertSame($plan, $engine->select(array_reverse($signals, preserve_keys: true), $library));
    }

    public function test_identical_dimension_scores_can_support_different_advice(): void
    {
        $first = $this->responses(array_replace(array_fill(1, 20, 'S'), array_fill_keys([1, 2, 3, 10, 19], 'D')));
        $second = $this->responses(array_replace(array_fill(1, 20, 'S'), array_fill_keys([1, 3, 10, 15, 20], 'D')));
        $scoring = new ScoringService;

        $this->assertSame($scoring->score($first, $this->questions()), $scoring->score($second, $this->questions()));

        $firstAdvice = array_column($this->select($first)['recommendations'], 'id');
        $secondAdvice = array_column($this->select($second)['recommendations'], 'id');

        $this->assertContains('decision_assumption_check', $firstAdvice);
        $this->assertNotContains('decision_assumption_check', $secondAdvice);
        $this->assertNotSame($firstAdvice, $secondAdvice);
    }

    public function test_overlapping_support_boundary_advice_is_only_shown_once(): void
    {
        $plan = $this->select($this->responses([5 => 'S', 13 => 'S']));
        $ids = array_column($plan['recommendations'], 'id');

        $this->assertContains('team_name_your_need', $ids);
        $this->assertNotContains('team_timebox_support', $ids);
    }

    public function test_duplicate_first_step_advice_yields_to_the_stronger_match(): void
    {
        $both = $this->select($this->responses([4 => 'S', 5 => 'S', 8 => 'S']));
        $one = $this->select($this->responses([4 => 'S', 5 => 'S']));

        $this->assertContains('adapt_split_the_change', array_column($both['recommendations'], 'id'));
        $this->assertNotContains('adapt_keep_one_anchor', array_column($both['recommendations'], 'id'));
        $this->assertContains('adapt_keep_one_anchor', array_column($one['recommendations'], 'id'));
    }

    private function select(array $responses): array
    {
        $behavior = require dirname(__DIR__, 3).'/config/assessment-behaviors.php';
        $analysis = (new BehaviorAnalysisService)->analyze($responses, $this->questions(), $behavior);

        return (new AdviceEngineService)->select($analysis['signals'], $this->knowledgeBase());
    }

    private function questions(): array
    {
        return (require dirname(__DIR__, 3).'/config/assessment.php')['questions'];
    }

    private function knowledgeBase(): array
    {
        return require dirname(__DIR__, 3).'/config/assessment-advice.php';
    }

    private function responses(array $selections): array
    {
        $questions = $this->questions();
        $responses = [];

        foreach ($selections as $questionId => $dimension) {
            $optionId = array_search($dimension, array_map(fn (array $option): string => $option['dimension'], $questions[$questionId]['options']), strict: true);
            $responses[] = ['question_id' => $questionId, 'option_id' => $optionId];
        }

        return $responses;
    }
}
