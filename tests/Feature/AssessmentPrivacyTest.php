<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Fixtures\AssessmentResponses;
use Tests\TestCase;

class AssessmentPrivacyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_independent_cookie_jars_only_access_their_own_results_and_restart(): void
    {
        $driver = $this->completedBrowser('D');
        $this->browser('GET', 'results')->assertRedirectToRoute('assessment.instructions');

        $connector = $this->completedBrowser('I');
        $this->assertNotSame($driver, $connector);
        $this->browser('GET', 'results', $driver)->assertOk()->assertSeeText('The Driver')->assertDontSeeText('The Connector');
        $this->browser('GET', 'results', $connector)->assertOk()->assertSeeText('The Connector')->assertDontSeeText('The Driver');

        $this->browser('POST', 'assessment.restart', $connector)->assertRedirectToRoute('assessment.show');

        $this->browser('GET', 'results', $connector)->assertRedirectToRoute('assessment.instructions');
        $this->browser('GET', 'results', $driver)->assertOk()->assertSeeText('The Driver');
    }

    public function test_an_expired_cookie_cannot_restore_a_completed_result(): void
    {
        $cookie = $this->completedBrowser('C');
        $this->browser('GET', 'results', $cookie)->assertSeeText('The Analyst');

        $this->travel(config('session.lifetime') + 1)->minutes();

        $this->browser('GET', 'results', $cookie)->assertRedirectToRoute('assessment.instructions');
        $this->browser('GET', 'assessment.show', $cookie)->assertOk()->assertSeeText('0 of 20 answered');
    }

    #[TestWith(['assessment_version', '0.9'])]
    #[TestWith(['orders', ['malformed']])]
    #[TestWith(['answers', [1 => 'not-an-option']])]
    #[TestWith(['completed', 'true'])]
    public function test_incompatible_session_values_clear_the_attempt_safely(string $field, mixed $value): void
    {
        $this->get(route('assessment.show'));

        $this->withSession(['personalab.assessment.'.$field => $value, 'unrelated' => 'keep'])
            ->get(route('results'))
            ->assertRedirectToRoute('assessment.instructions')
            ->assertSessionMissing('personalab.assessment')
            ->assertSessionHas('unrelated', 'keep');
    }

    public function test_an_incomplete_saved_selection_does_not_break_or_change_the_current_question(): void
    {
        $question = $this->get(route('assessment.show'));
        $selected = $question->viewData('options')[0]['id'];

        $this->withSession([
            'personalab.assessment.answers' => [1 => $selected],
            'assessment_selection' => ['attempt' => $question->viewData('attemptId')],
        ])->get(route('assessment.show'))
            ->assertOk()
            ->assertViewHas('selectedAnswer', $selected);
    }

    public function test_a_saved_selection_with_a_foreign_option_uses_the_valid_answer(): void
    {
        $question = $this->get(route('assessment.show'));
        [$selected, $foreign] = array_column(array_slice(AssessmentResponses::fromDimensions(str_repeat('D', 20)), 0, 2), 'option_id');

        $this->withSession([
            'personalab.assessment.answers' => [1 => $selected],
            'assessment_selection' => ['attempt' => $question->viewData('attemptId'), 'question' => 1, 'answer' => $foreign],
        ])->get(route('assessment.show'))
            ->assertOk()
            ->assertViewHas('selectedAnswer', $selected);
    }

    public function test_session_dependent_pages_disallow_private_and_shared_cache_storage(): void
    {
        foreach (['assessment.instructions', 'assessment.show'] as $route) {
            $this->get(route($route))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        }

        $cookie = $this->completedBrowser('S');

        foreach (['assessment.instructions', 'assessment.completed', 'results'] as $route) {
            $this->browser('GET', $route, $cookie)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        }
    }

    private function completedBrowser(string $dimension): string
    {
        $response = $this->browser('GET', 'assessment.show')->assertOk();
        $cookie = $response->getCookie(config('session.cookie'), decrypt: false)->getValue();
        $answers = AssessmentResponses::fromDimensions(str_repeat($dimension, 20));
        $store = $this->app['session.store'];
        $store->put('personalab.assessment.answers', array_column($answers, 'option_id', 'question_id'));
        $store->put('personalab.assessment.completed', true);
        $store->save();

        return $cookie;
    }

    private function browser(string $method, string $route, ?string $cookie = null): TestResponse
    {
        // A fresh HTTP request loads only its own session while the array handler retains stored sessions.
        $this->app['session.store']->flush();

        return $this->call($method, route($route), cookies: $cookie === null ? [] : [config('session.cookie') => $cookie]);
    }
}
