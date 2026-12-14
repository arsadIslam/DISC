<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AssessmentResultsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_submitting_twenty_answers_renders_a_private_personalized_dashboard(): void
    {
        $this->get(route('assessment.show'));
        $attemptId = session('personalab.assessment.id');
        $counts = array_fill(1, 14, 'D') + [15 => 'I', 16 => 'S', 17 => 'S', 18 => 'S', 19 => 'C', 20 => 'C'];

        foreach ($this->answers($counts) as $question => $answer) {
            $this->post(route('assessment.store'), [
                'attempt' => $attemptId,
                'question' => $question,
                'answer' => $answer,
                'intent' => $question === 20 ? 'finish' : 'next',
                ...($question === 20 ? ['confirmed' => '1'] : []),
            ])->assertRedirectToRoute($question === 20 ? 'assessment.completed' : 'assessment.show');
        }

        $response = $this->get(route('results'));

        $response->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeText('The Driver')
            ->assertSeeText('20 of 20 answered')
            ->assertSeeText('70%')
            ->assertSeeText('14 of 20 answers')
            ->assertSeeText('Potential strengths')
            ->assertSeeText('Situational observations')
            ->assertSeeText('Communication preferences')
            ->assertSeeText('Workplace preferences')
            ->assertSeeText('Personalized recommendations')
            ->assertSeeText('Seven-day growth exercises')
            ->assertSeeText('PersonaLab is an informal DISC-inspired self-reflection exercise. Your results describe patterns in the answers you selected and are not a clinical diagnosis, scientifically validated personality measurement or professional evaluation.')
            ->assertDontSeeText('The Thoughtful Collaborator')
            ->assertDontSeeText('Demo profile')
            ->assertDontSee('opt_', escape: false);

        $result = $response->viewData('result');
        $this->assertSame('1.0', $result['assessment_version']);
        $this->assertSame('1.0', $result['scoring_version']);
        $this->assertSame([
            'D' => ['raw' => 14, 'percentage' => 70],
            'I' => ['raw' => 1, 'percentage' => 5],
            'S' => ['raw' => 3, 'percentage' => 15],
            'C' => ['raw' => 2, 'percentage' => 10],
        ], $result['scores']);
        $this->assertNotEmpty($result['recommendations']);
        $this->assertLessThanOrEqual(6, count($result['recommendations']));
        $this->assertLessThanOrEqual(3, count($result['growth_plan']));
        $this->get(route('results'))->assertViewHas('result', $result);
    }

    public function test_in_progress_results_redirect_to_the_saved_question(): void
    {
        $this->get(route('assessment.show'));
        $this->post(route('assessment.store'), [
            'attempt' => session('personalab.assessment.id'),
            'question' => 1,
            'intent' => 'next',
            'answer' => $this->answers([1 => 'D'])[1],
        ]);

        $this->get(route('results'))->assertRedirectToRoute('assessment.show');

        $this->get(route('assessment.show'))->assertSeeText('Question 2 of 20');
    }

    public function test_the_result_is_independent_of_the_order_in_which_answers_were_recorded(): void
    {
        $this->complete(array_replace(array_fill(1, 20, 'D'), [6 => 'S', 14 => 'I', 19 => 'C']));
        $expected = $this->get(route('results'))->viewData('result');
        $answers = array_reverse(session('personalab.assessment.answers'), preserve_keys: true);

        $this->withSession(['personalab.assessment.answers' => $answers])
            ->get(route('results'))
            ->assertViewHas('result', $expected);
    }

    public function test_reviewing_and_updating_an_answer_requires_resubmission_and_recalculates_the_result(): void
    {
        $this->complete(array_fill(1, 20, 'D'));
        $originalOrder = session('personalab.assessment.orders');
        $this->get(route('results'))->assertSeeText('100%');

        $this->post(route('assessment.review'))
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionHas('personalab.assessment.orders', $originalOrder);
        $this->get(route('results'))->assertRedirectToRoute('assessment.show');

        $this->post(route('assessment.store'), [
            'attempt' => session('personalab.assessment.id'),
            'question' => 20,
            'intent' => 'finish',
            'answer' => $this->answers([20 => 'C'])[20],
            'confirmed' => '1',
        ])->assertRedirectToRoute('assessment.completed');

        $response = $this->get(route('results'));
        $response->assertOk()->assertSeeText('95%');
        $this->assertSame(['raw' => 1, 'percentage' => 5], $response->viewData('result')['scores']['C']);
    }

    public function test_restart_discards_the_previous_attempt_and_ignores_a_stale_form(): void
    {
        try {
            mt_srand(177);
            $this->complete(array_fill(1, 20, 'I'));
            $oldId = session('personalab.assessment.id');
            $oldOrder = session('personalab.assessment.orders');

            $this->post(route('assessment.restart'))->assertSessionMissing('personalab.assessment');
            $this->get(route('results'))->assertRedirectToRoute('assessment.instructions');

            mt_srand(398);
            $this->get(route('assessment.show'))->assertSeeText('0 of 20 answered');

            $this->assertNotSame($oldOrder, session('personalab.assessment.orders'));
            $this->post(route('assessment.store'), [
                'attempt' => $oldId, 'question' => 1, 'intent' => 'next', 'answer' => $this->answers([1 => 'D'])[1],
            ])->assertSessionHasErrors(['attempt' => 'Your assessment changed. Review the current question before continuing.'])
                ->assertSessionHas('personalab.assessment.answers', []);
        } finally {
            mt_srand();
        }
    }

    public function test_an_incompatible_scoring_version_clears_only_the_assessment(): void
    {
        $this->complete(array_fill(1, 20, 'D'));
        $this->withSession(['personalab.assessment.scoring_version' => '0.9', 'unrelated' => 'keep']);

        $this->get(route('results'))
            ->assertRedirectToRoute('assessment.instructions')
            ->assertSessionMissing('personalab.assessment')
            ->assertSessionHas('unrelated', 'keep');

        $this->get(route('assessment.instructions'))->assertSeeText('Your saved assessment used an older or unavailable version.');
    }

    #[TestWith([[20, 0, 0, 0], 'The Driver', '35,35 170,170 170,170 170,170'])]
    #[TestWith([[5, 5, 5, 5], 'An even response distribution', '136.25,136.25 203.75,136.25 203.75,203.75 136.25,203.75'])]
    #[TestWith([[10, 10, 0, 0], 'Shared leading tendencies', '102.5,102.5 237.5,102.5 170,170 170,170'])]
    public function test_chart_renders_unaltered_coordinates_and_describes_the_scores(array $counts, string $title, string $vertices): void
    {
        $selected = [];

        foreach (array_combine(['D', 'I', 'S', 'C'], $counts) as $code => $count) {
            $selected = [...$selected, ...array_fill(0, $count, $code)];
        }

        $this->complete(array_combine(range(1, 20), $selected));

        $this->get(route('results'))
            ->assertOk()
            ->assertSeeText($title)
            ->assertSee('viewBox="0 0 340 340"', escape: false)
            ->assertSee('aria-describedby="personality-map-description"', escape: false)
            ->assertSee('points="'.$vertices.'"', escape: false)
            ->assertSeeText('Dominance '.($counts[0] * 5).' percent.');
    }

    private function complete(array $selected): void
    {
        $this->get(route('assessment.show'));

        $this->withSession([
            'personalab.assessment.position' => 20,
            'personalab.assessment.answers' => $this->answers($selected),
            'personalab.assessment.completed' => true,
        ]);
    }

    private function answers(array $selected): array
    {
        $answers = [];

        foreach ($selected as $question => $dimension) {
            $answers[$question] = array_search($dimension, array_map(
                fn (array $option): string => $option['dimension'],
                config("assessment.questions.$question.options"),
            ), strict: true);
        }

        return $answers;
    }
}
