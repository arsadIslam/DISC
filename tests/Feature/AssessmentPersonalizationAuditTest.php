<?php

namespace Tests\Feature;

use App\Services\Assessment\AdviceEngineService;
use App\Services\Assessment\BehaviorAnalysisService;
use App\Services\Assessment\ResultBuilderService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Fixtures\AssessmentResponses;
use Tests\TestCase;

class AssessmentPersonalizationAuditTest extends TestCase
{
    #[DataProvider('evidenceSwaps')]
    public function test_swapping_two_answers_keeps_the_profile_and_changes_evidenced_advice(
        string $dimensions, int $first, int $second, string $targetRecommendation,
    ): void {
        $responses = AssessmentResponses::fromDimensions($dimensions);
        $changed = $this->swapAnswers($dimensions, $first, $second);
        $builder = app(ResultBuilderService::class);
        $original = $builder->build($responses);
        $comparison = $builder->build($changed);

        $this->assertSame($original['scores'], $comparison['scores']);
        $this->assertSame($original['profile'], $comparison['profile']);
        $this->assertNotSame($original['behavioral_observations'], $comparison['behavioral_observations']);
        $recommendations = array_column($original['recommendations'], null, 'id');
        $this->assertArrayHasKey($targetRecommendation, $recommendations);
        $this->assertContains($first, array_column($recommendations[$targetRecommendation]['evidence'], 'question_id'));
        $this->assertNotContains($targetRecommendation, array_column($comparison['recommendations'], 'id'));
        $this->assertEvidenceMatches($original, $responses);
        $this->assertEvidenceMatches($comparison, $changed);
    }

    public static function evidenceSwaps(): array
    {
        return [
            'fast decision' => ['SDCSCDCICCIDDIIISSDS', 2, 7, 'decision_assumption_check'],
            'deadline and stakes' => ['DSDIIDISIDSCDDCIDDCS', 19, 7, 'decision_deadline_and_stakes'],
            'collaborative decision' => ['DISCSIDIDCCDSCIIDSII', 2, 5, 'decision_get_input'],
            'considering impact' => ['CSSCCCCCDSCDIDIICDSD', 2, 9, 'decision_name_impact'],
            'initiative' => ['SDIIDCSSCCISSSCIDCCD', 17, 12, 'lead_clarify_owners'],
            'goal checkpoint' => ['SSSDIDDIDIDSDCDSICIC', 15, 5, 'lead_define_checkpoint'],
            'encouragement' => ['DIIISSSDDSSCCSDCIDDI', 17, 12, 'lead_name_each_contribution'],
            'direct feedback' => ['CSCICDISCISCIDSSSCCS', 14, 7, 'comm_point_and_request'],
            'expressive ideas' => ['DCCIIDDDIIICDICDIIID', 11, 12, 'comm_open_question'],
            'considerate feedback' => ['IIISCSSCICDCDSSSSCSI', 14, 8, 'comm_reflect_before_reply'],
            'factual disagreement' => ['ICICDCDDIISCCCIDDSDC', 6, 7, 'conflict_check_the_facts'],
            'dialogue in conflict' => ['ISCCIICSSSDCSSICDSDD', 6, 2, 'conflict_summarize_first'],
            'shared goal' => ['SCIDISDDISISDIIDSDSS', 6, 7, 'conflict_shared_goal'],
            'directness across situations' => ['SIICSDIDDISICSDISICS', 17, 7, 'conflict_combine_direct_and_listening'],
            'coordinating roles' => ['SCCSDSDDCDCISDSICSSS', 3, 7, 'team_confirm_roles'],
            'supporting teammates' => ['SIIISCISDISSDIIDDICD', 5, 7, 'team_name_your_need'],
            'testing an idea' => ['SDCCDSSDSIDDSISSSSSI', 8, 9, 'adapt_small_trial'],
            'asking about a setback' => ['SCDIIDIICSSCCCIDCIDI', 4, 19, 'adapt_check_new_constraints'],
            'tight-deadline accuracy' => ['DCDDDSIDICSDCSIISDDC', 10, 5, 'pressure_limit_the_checks'],
            'deadline encouragement' => ['ICCCDCSSSIICSIDIIDCS', 17, 12, 'pressure_ask_about_blockers'],
            'defining finished work' => ['SDDSSCDIIISCCCCDSDSD', 15, 7, 'work_define_done'],
            'quality checks' => ['SCCCDDDDCIDIDCSDISCC', 9, 5, 'work_quality_buffer'],
            'shared and individual work' => ['SSIDIDSSICDCCICSDDDI', 20, 8, 'work_use_collaboration_deliberately'],
        ];
    }

    #[TestWith(['SCSSDCSSISCDCIICISCS', 14, 7])]
    #[TestWith(['DDIICSSCSCIIDSCDCSDS', 14, 12])]
    public function test_equivalent_relevant_evidence_keeps_the_same_advice_and_growth_plan(string $dimensions, int $first, int $second): void
    {
        $responses = AssessmentResponses::fromDimensions($dimensions);
        $changed = $this->swapAnswers($dimensions, $first, $second);
        $builder = app(ResultBuilderService::class);
        $original = $builder->build($responses);
        $comparison = $builder->build($changed);

        $this->assertNotSame($responses, $changed);
        $this->assertSame($original['scores'], $comparison['scores']);
        $this->assertSame($original['profile'], $comparison['profile']);
        $this->assertSame($this->recommendationsWithSourceQuestions($original), $this->recommendationsWithSourceQuestions($comparison));
        $this->assertSame($original['growth_plan'], $comparison['growth_plan']);
        $this->assertEvidenceMatches($original, $responses);
        $this->assertEvidenceMatches($comparison, $changed);
    }

    #[TestWith([[2 => 'D', 19 => 'C'], 'decision_making', ['decision_deadline_and_stakes'], ['decision_assumption_check']])]
    #[TestWith([[3 => 'D', 17 => 'S', 20 => 'D', 19 => 'I'], 'teamwork', [], []])]
    #[TestWith([[6 => 'D', 17 => 'S', 13 => 'D', 19 => 'S'], 'conflict', ['conflict_combine_direct_and_listening'], ['conflict_name_request']])]
    #[TestWith([[4 => 'S', 8 => 'D', 11 => 'D'], 'adaptability', [], ['adapt_small_trial']])]
    #[TestWith([[2 => 'D', 10 => 'C'], 'pressure', ['pressure_check_one_detail'], ['pressure_choose_first_deliverable']])]
    public function test_different_situations_can_keep_both_responses_and_filter_overbroad_advice(
        array $choices, string $category, array $included, array $excluded,
    ): void {
        $dimensions = str_repeat('S', 20);
        foreach ($choices as $id => $dimension) {
            $dimensions[$id - 1] = $dimension;
        }
        $responses = array_values(array_filter(AssessmentResponses::fromDimensions($dimensions), fn (array $response): bool => isset($choices[$response['question_id']])));

        $analysis = app(BehaviorAnalysisService::class)->analyze($responses, config('assessment.questions'), config('assessment-behaviors'));
        $contrast = collect($analysis['observations'])->first(fn (array $observation): bool => $observation['category'] === $category && $observation['kind'] === 'contextual');

        $this->assertNotNull($contrast);
        $this->assertCount(2, array_unique(array_column($contrast['evidence'], 'question_id')));
        $advice = app(AdviceEngineService::class)->select($analysis['signals'], config('assessment-advice'));
        $ids = array_column($advice['recommendations'], 'id');

        foreach ($included as $id) {
            $this->assertContains($id, $ids);
        }

        foreach ($excluded as $id) {
            $this->assertNotContains($id, $ids);
        }

        $this->assertEvidenceMatches([
            'behavioral_observations' => $analysis['observations'],
            'strengths' => $analysis['strengths'],
            'recommendations' => $advice['recommendations'],
        ], $responses);
    }

    public function test_deliberate_inputs_reach_the_sparse_case_and_a_rule_missed_by_the_uniform_simulation(): void
    {
        $builder = app(ResultBuilderService::class);
        $limited = $builder->build(AssessmentResponses::fromDimensions('SISDDIISSSCCSDSSSSSD'));
        $rare = $builder->build(AssessmentResponses::fromDimensions('SDSDCIIDSSCCDISSSDDS'));

        $this->assertSame(['team_name_your_need'], array_column($limited['recommendations'], 'id'));
        $this->assertSame(['team_name_your_need'], array_column($limited['growth_plan'], 'recommendation_id'));
        $this->assertContains('decision_reversible_trial', array_column($rare['recommendations'], 'id'));
    }

    private function swapAnswers(string $dimensions, int $first, int $second): array
    {
        [$dimensions[$first - 1], $dimensions[$second - 1]] = [$dimensions[$second - 1], $dimensions[$first - 1]];

        return AssessmentResponses::fromDimensions($dimensions);
    }

    private function recommendationsWithSourceQuestions(array $result): array
    {
        return array_map(function (array $recommendation): array {
            $recommendation['evidence'] = array_column($recommendation['evidence'], 'question_id');

            return $recommendation;
        }, $result['recommendations']);
    }

    private function assertEvidenceMatches(array $result, array $responses): void
    {
        $selected = array_column($responses, 'option_id', 'question_id');

        foreach ([...$result['behavioral_observations'], ...$result['strengths'], ...$result['recommendations']] as $item) {
            $this->assertNotEmpty($item['evidence']);

            foreach ($item['evidence'] as $evidence) {
                $question = $evidence['question_id'];
                $this->assertSame($selected[$question], $evidence['option_id']);
                $this->assertSame(config("assessment.questions.$question.options.{$selected[$question]}.text"), $evidence['text']);
            }
        }
    }
}
