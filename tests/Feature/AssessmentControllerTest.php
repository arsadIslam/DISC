<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AssessmentControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_questionnaire_renders_only_the_current_question_and_public_answer_text(): void
    {
        $response = $this->get(route('assessment.show'));

        $response->assertOk()
            ->assertSeeText('Question 1 of 20')
            ->assertSeeText('0 of 20 answered')
            ->assertSeeText('When working on a challenging task, I usually:')
            ->assertDontSeeText('When a decision needs to be made quickly, I tend to:')
            ->assertDontSee('data-dimension', escape: false)
            ->assertDontSee('"dimension"', escape: false);

        $options = $response->viewData('options');
        $this->assertEqualsCanonicalizing([
            'Take charge and start solving it immediately.',
            'Discuss ideas with others and build enthusiasm.',
            'Make sure everyone feels comfortable before proceeding.',
            'Examine the details before deciding what to do.',
        ], array_column($options, 'text'));

        foreach ($options as $option) {
            $this->assertSame(['id', 'text'], array_keys($option));
        }
    }

    #[TestWith([[], 'Choose an answer before continuing.'])]
    #[TestWith([['answer' => 'E'], 'Choose one of the four answers shown.'])]
    #[TestWith([['answer' => ['A', 'B']], 'Choose one of the four answers shown.'])]
    public function test_forward_navigation_requires_one_valid_answer(array $answer, string $message): void
    {
        $this->get(route('assessment.show'));

        $this->post(route('assessment.store'), $this->submission(1, 'next') + $answer)
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionHasErrors(['answer' => $message])
            ->assertSessionHas('personalab.assessment.answers', []);
    }

    public function test_an_option_from_another_question_and_extra_score_fields_are_rejected(): void
    {
        $this->get(route('assessment.show'));

        $this->post(route('assessment.store'), $this->submission(1, 'next') + ['answer' => $this->option(2, 'D')])
            ->assertSessionHasErrors(['answer' => 'Choose one of the four answers shown.']);

        $this->post(route('assessment.store'), $this->submission(1, 'next') + ['answer' => $this->option(1, 'D'), 'scores' => ['D' => 20]])
            ->assertSessionHasErrors(['answer' => 'Submit only the answer shown for this question.'])
            ->assertSessionHas('personalab.assessment.answers', []);
    }

    public function test_refresh_and_previous_navigation_restore_the_order_selection_and_answer_count(): void
    {
        $first = $this->get(route('assessment.show'))->viewData('options');
        $this->get(route('assessment.show'))->assertViewHas('options', $first);
        $answer = $first[1]['id'];

        $this->post(route('assessment.store'), $this->submission(1, 'next') + ['answer' => $answer])
            ->assertRedirectToRoute('assessment.show');

        $this->get(route('assessment.show'))
            ->assertSeeText('Question 2 of 20')
            ->assertSeeText('1 of 20 answered');

        $this->post(route('assessment.store'), $this->submission(2, 'previous'))
            ->assertRedirectToRoute('assessment.show');

        $this->get(route('assessment.show'))
            ->assertOk()
            ->assertSeeText('Question 1 of 20')
            ->assertSeeText('1 of 20 answered')
            ->assertViewHas('options', $first)
            ->assertSee('value="'.$answer.'" checked', escape: false);
    }

    public function test_a_stale_submission_keeps_the_current_question_and_saved_answer(): void
    {
        $this->get(route('assessment.show'));
        $answer = $this->option(1, 'S');
        $this->post(route('assessment.store'), $this->submission(1, 'next') + ['answer' => $answer]);

        $this->post(route('assessment.store'), $this->submission(1, 'next') + ['answer' => $this->option(1, 'D')])
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionHasErrors(['question' => 'Your progress changed. Review the current question before continuing.'])
            ->assertSessionHas('personalab.assessment.position', 2)
            ->assertSessionHas('personalab.assessment.answers', [1 => $answer]);
    }

    public function test_the_completion_page_requires_a_finished_assessment(): void
    {
        $this->get(route('assessment.completed'))->assertRedirectToRoute('assessment.show');
    }

    public function test_the_final_question_requires_confirmation_and_all_twenty_answers(): void
    {
        $this->get(route('assessment.show'));
        $this->withSession(['personalab.assessment.position' => 20]);
        $submission = $this->submission(20, 'finish') + ['answer' => $this->option(20, 'S')];

        $this->post(route('assessment.store'), $submission)
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionHasErrors(['confirmed' => 'Confirm that you are ready to submit your answers.']);

        $this->post(route('assessment.store'), $submission + ['confirmed' => '1'])
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionHas('personalab.assessment.position', 1)
            ->assertSessionHas('personalab.assessment.completed', false);
    }

    public function test_a_complete_assessment_can_be_submitted_and_restarted(): void
    {
        $this->get(route('assessment.show'));
        $originalAttempt = session('personalab.assessment.id');
        $answers = [];

        for ($question = 1; $question < 20; $question++) {
            $answers[$question] = $this->option($question, 'C');
            $this->post(route('assessment.store'), $this->submission($question, 'next') + ['answer' => $answers[$question]])
                ->assertRedirectToRoute('assessment.show');
        }

        $answers[20] = $this->option(20, 'I');
        $this->post(route('assessment.store'), $this->submission(20, 'finish') + ['answer' => $answers[20], 'confirmed' => '1'])
            ->assertRedirectToRoute('assessment.completed')
            ->assertSessionHas('personalab.assessment.answers', $answers)
            ->assertSessionHas('personalab.assessment.completed', true);

        $this->get(route('assessment.completed'))
            ->assertOk()
            ->assertSeeText('Your assessment is complete!');

        $this->withSession(['unrelated' => 'keep'])->post(route('assessment.restart'))
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionMissing('personalab.assessment')
            ->assertSessionHas('unrelated', 'keep');

        $this->get(route('assessment.show'))
            ->assertSeeText('Question 1 of 20')
            ->assertSeeText('0 of 20 answered');

        $this->assertNotSame($originalAttempt, session('personalab.assessment.id'));
    }

    public function test_older_assessment_sessions_start_fresh_with_an_explanation(): void
    {
        $this->withSession(['personalab.assessment' => [
            'position' => 2, 'answers' => [1 => 'B'], 'completed' => false,
        ]])->get(route('assessment.show'))
            ->assertOk()
            ->assertSeeText('Your saved assessment used an older or unavailable version.')
            ->assertSeeText('Question 1 of 20')
            ->assertSessionHas('personalab.assessment.assessment_version', '1.0')
            ->assertSessionHas('personalab.assessment.scoring_version', '1.0');
    }

    public function test_results_send_a_new_visitor_to_the_instructions(): void
    {
        $this->get(route('results'))
            ->assertRedirectToRoute('assessment.instructions');
    }

    private function submission(int $question, string $intent): array
    {
        return ['attempt' => session('personalab.assessment.id'), 'question' => $question, 'intent' => $intent];
    }

    private function option(int $question, string $dimension): string
    {
        return array_search($dimension, array_map(
            fn (array $option): string => $option['dimension'],
            config("assessment.questions.$question.options"),
        ), strict: true);
    }
}
