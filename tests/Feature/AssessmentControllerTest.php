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
            ->assertViewHas('options', [
                'A' => 'Take charge and start solving it immediately.',
                'B' => 'Discuss ideas with others and build enthusiasm.',
                'C' => 'Make sure everyone feels comfortable before proceeding.',
                'D' => 'Examine the details before deciding what to do.',
            ]);
    }

    #[TestWith([[], 'Choose an answer before continuing.'])]
    #[TestWith([['answer' => 'E'], 'Choose one of the four answers shown.'])]
    #[TestWith([['answer' => ['A', 'B']], 'Choose one of the four answers shown.'])]
    public function test_forward_navigation_requires_one_valid_answer(array $answer, string $message): void
    {
        $response = $this->post(route('assessment.store'), [
            'question' => 1,
            'intent' => 'next',
            ...$answer,
        ]);

        $response->assertRedirectToRoute('assessment.show')
            ->assertSessionHasErrors(['answer' => $message])
            ->assertSessionMissing('personalab.assessment');
    }

    public function test_previous_navigation_restores_answers_and_keeps_the_answer_count(): void
    {
        $this->post(route('assessment.store'), [
            'question' => 1,
            'intent' => 'next',
            'answer' => 'B',
        ])->assertRedirectToRoute('assessment.show');

        $this->get(route('assessment.show'))
            ->assertSeeText('Question 2 of 20')
            ->assertSeeText('1 of 20 answered');

        $this->post(route('assessment.store'), [
            'question' => 2,
            'intent' => 'previous',
        ])->assertRedirectToRoute('assessment.show');

        $this->get(route('assessment.show'))
            ->assertOk()
            ->assertSeeText('Question 1 of 20')
            ->assertSeeText('1 of 20 answered')
            ->assertSee('value="B" checked', escape: false);
    }

    public function test_a_stale_submission_keeps_the_current_question_and_saved_answer(): void
    {
        $progress = ['position' => 2, 'answers' => [1 => 'C'], 'completed' => false];

        $response = $this->withSession(['personalab.assessment' => $progress])
            ->post(route('assessment.store'), [
                'question' => 1,
                'intent' => 'next',
                'answer' => 'A',
            ]);

        $response->assertRedirectToRoute('assessment.show')
            ->assertSessionHasErrors(['question' => 'Your progress changed. Review the current question before continuing.'])
            ->assertSessionHas('personalab.assessment', $progress);
    }

    public function test_the_completion_page_requires_a_finished_assessment(): void
    {
        $this->get(route('assessment.completed'))->assertRedirectToRoute('assessment.show');
    }

    public function test_the_final_question_requires_confirmation_and_all_twenty_answers(): void
    {
        $this->withSession(['personalab.assessment' => [
            'position' => 20,
            'answers' => [],
            'completed' => false,
        ]]);

        $this->post(route('assessment.store'), ['question' => 20, 'intent' => 'finish', 'answer' => 'C'])
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionHasErrors(['confirmed' => 'Confirm that you are ready to submit your answers.']);

        $this->post(route('assessment.store'), ['question' => 20, 'intent' => 'finish', 'answer' => 'C', 'confirmed' => '1'])
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionHas('personalab.assessment.position', 1)
            ->assertSessionHas('personalab.assessment.completed', false);
    }

    public function test_a_complete_assessment_can_be_submitted_and_restarted(): void
    {
        for ($question = 1; $question < 20; $question++) {
            $this->post(route('assessment.store'), [
                'question' => $question,
                'intent' => 'next',
                'answer' => 'D',
            ])->assertRedirectToRoute('assessment.show');
        }

        $this->post(route('assessment.store'), [
            'question' => 20,
            'intent' => 'finish',
            'answer' => 'B',
            'confirmed' => '1',
        ])->assertRedirectToRoute('assessment.completed')
            ->assertSessionHas('personalab.assessment.answers', array_fill(1, 19, 'D') + [20 => 'B'])
            ->assertSessionHas('personalab.assessment.completed', true);

        $this->get(route('assessment.completed'))
            ->assertOk()
            ->assertSeeText('Your assessment is complete!');

        $this->post(route('assessment.restart'))
            ->assertRedirectToRoute('assessment.show')
            ->assertSessionMissing('personalab.assessment');

        $this->get(route('assessment.show'))->assertSeeText('Question 1 of 20');
    }

    public function test_demo_results_are_available_before_starting_an_assessment(): void
    {
        $this->get(route('results'))
            ->assertOk()
            ->assertSeeText('Demo profile')
            ->assertSeeText('All scores and insights on this page are illustrative.')
            ->assertSeeText('The Thoughtful Collaborator')
            ->assertSeeText('Practical growth suggestions');
    }
}
