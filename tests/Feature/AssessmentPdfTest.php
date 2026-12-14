<?php

namespace Tests\Feature;

use App\Services\Assessment\PdfReportService;
use App\Services\Assessment\ResultBuilderService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\Fixtures\AssessmentResponses;
use Tests\TestCase;

class AssessmentPdfTest extends TestCase
{
    private const CONTEXTUAL = 'DSDIIDISIDSCDDCIDDCS';

    private static ?string $swiftExtractor = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_completed_session_downloads_a_private_a4_attachment_from_the_dashboard(): void
    {
        $this->startCompleted(self::CONTEXTUAL);
        $this->get(route('results'))
            ->assertOk()
            ->assertSeeText('Download Personality Report')
            ->assertSee('action="'.route('assessment.results.pdf').'"', false)
            ->assertSee('name="_token"', false);

        $response = $this->post(route('assessment.results.pdf'), ['display_name' => '   ']);
        $pdf = $this->assertPdf($response);

        $this->assertSame(1, preg_match('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+595\.280*\s+841\.890*\s*\]~', $pdf), 'Expected an A4 portrait media box.');
        $this->assertStringNotContainsString('/JavaScript', $pdf);
        $this->assertStringNotContainsString('/OpenAction', $pdf);
    }

    public function test_the_report_contains_the_canonical_results_advice_and_evidence_in_order(): void
    {
        $this->startCompleted(self::CONTEXTUAL);
        $canonical = $this->get(route('results'))->viewData('result');
        $response = $this->post(route('assessment.results.pdf'), ['display_name' => 'Éléonore Živković · Ιωάννα']);
        $text = $this->pdfText($this->assertPdf($response));

        $this->assertStringContainsString('Prepared for Éléonore Živković · Ιωάννα', $text);
        $this->assertStringContainsString('Assessment completed 14 December 2026', $text);
        $this->assertStringContainsString($canonical['profile']['title'], $text);
        $this->assertStringContainsString($canonical['profile']['overview'], $text);
        $this->assertStringContainsString('Leading tendency · Dominance', $text);
        $this->assertStringContainsString('Secondary tendency · Influence', $text);
        $this->assertStringContainsString('8 of 20 answers', $text);
        $this->assertStringContainsString('40% · 8 of 20', $text);
        $this->assertStringContainsString('25% · 5 of 20', $text);
        $this->assertStringContainsString('20% · 4 of 20', $text);
        $this->assertStringContainsString('15% · 3 of 20', $text);
        $this->assertStringContainsString('You selected quick completion under a tight deadline and careful comparison for an important personal decision.', $text);

        $start = strpos($text, 'Personalized recommendations');
        $this->assertNotFalse($start);
        foreach ($canonical['recommendations'] as $recommendation) {
            $position = strpos($text, $recommendation['title'], $start);
            $this->assertNotFalse($position);
            $this->assertStringContainsString($recommendation['explanation'], $text);
            $this->assertStringContainsString($recommendation['action'], $text);
            $start = $position + strlen($recommendation['title']);
        }

        foreach ($canonical['growth_plan'] as $exercise) {
            $this->assertStringContainsString($exercise['practice'], $text);
            $this->assertStringContainsString($exercise['reflection'], $text);
        }

        $this->assertStringContainsString('Assessment version 1.0 · Interpretation version 1.0', $text);
        $this->assertStringContainsString('PersonaLab is an informal DISC-inspired self-reflection exercise. Your results describe patterns in the answers you selected and are not a clinical diagnosis, scientifically validated personality measurement or professional evaluation.', $text);
        $this->assertStringNotContainsString('The Thoughtful Collaborator', $text);
        $response->assertSessionMissing('display_name');
    }

    #[TestWith(['DDDDDIIIIISSSSSCCCCC', 'An even response distribution'])]
    #[TestWith(['DDDDDDDDDDIIIIIIIIII', 'Shared leading tendencies'])]
    public function test_unnamed_even_and_tied_reports_omit_a_secondary_tendency(string $choices, string $title): void
    {
        $this->startCompleted($choices);
        $response = $this->post(route('assessment.results.pdf'));
        $text = $this->pdfText($this->assertPdf($response));

        $this->assertStringContainsString('Personal Personality Report', $text);
        $this->assertStringContainsString($title, $text);
        $this->assertStringNotContainsString('Secondary tendency', $text);
    }

    public function test_an_eighty_character_unicode_name_wraps_without_losing_any_characters(): void
    {
        $this->startCompleted(str_repeat('C', 20));
        $name = str_repeat('É', 80);
        $pdf = $this->assertPdf($this->post(route('assessment.results.pdf'), ['display_name' => $name]));

        $this->assertStringContainsString($name, preg_replace('/\s+/u', '', $this->pdfText($pdf)));
    }

    public function test_script_like_and_path_like_names_remain_literal_and_stay_out_of_headers(): void
    {
        $this->startCompleted(str_repeat('D', 20));
        $name = '../<script>alert(1)</script> & "Report"';
        $response = $this->post(route('assessment.results.pdf'), ['display_name' => $name]);
        $text = $this->pdfText($this->assertPdf($response));

        $this->assertStringContainsString($name, $text);
        $this->assertStringNotContainsString('script', $response->headers->get('Content-Disposition'));
        $response->assertSessionMissing('display_name');
    }

    #[TestWith([['display_name' => ['name']], 'The display name field must be a string.'])]
    #[TestWith([['display_name' => 42], 'The display name field must be a string.'])]
    #[TestWith([['display_name' => "line\nbreak"], 'Enter the display name on one line.'])]
    #[TestWith([['scores' => ['D' => 100]], 'The download accepts only an optional display name.'])]
    #[TestWith([['assessment_id' => 'foreign'], 'The download accepts only an optional display name.'])]
    public function test_invalid_input_is_rejected_before_rendering(array $payload, string $message): void
    {
        $this->startCompleted(self::CONTEXTUAL);
        $this->mock(PdfReportService::class)->shouldNotReceive('generate');

        $this->postJson(route('assessment.results.pdf'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('message', $message);
    }

    public function test_an_oversized_name_is_rejected_and_the_native_form_can_retry(): void
    {
        $this->startCompleted(self::CONTEXTUAL);

        $this->post(route('assessment.results.pdf'), ['display_name' => str_repeat('É', 81)])
            ->assertRedirectToRoute('results')
            ->assertSessionHasErrorsIn('pdf', 'report')
            ->assertSessionMissing('_old_input');

        $this->get(route('results'))->assertSeeText('80 characters');
    }

    public function test_missing_in_progress_restarted_and_incompatible_attempts_cannot_export(): void
    {
        $this->mock(PdfReportService::class)->shouldNotReceive('generate');
        $this->post(route('assessment.results.pdf'))->assertRedirectToRoute('assessment.instructions');
        $this->postJson(route('assessment.results.pdf'))->assertConflict();

        $this->get(route('assessment.show'));
        $this->post(route('assessment.results.pdf'))->assertRedirectToRoute('assessment.show');

        $this->startCompleted(self::CONTEXTUAL);
        $this->post(route('assessment.restart'))->assertRedirectToRoute('assessment.show');
        $this->post(route('assessment.results.pdf'))->assertRedirectToRoute('assessment.instructions');

        $this->startCompleted(self::CONTEXTUAL);
        $this->withSession(['personalab.assessment.assessment_version' => 'previous'])
            ->post(route('assessment.results.pdf'))->assertRedirectToRoute('assessment.instructions')
            ->assertSessionMissing('personalab.assessment');
    }

    public function test_independent_cookie_jars_receive_only_their_own_pdf(): void
    {
        $firstCookie = $this->completedBrowser(str_repeat('D', 20));
        $secondCookie = $this->completedBrowser(str_repeat('I', 20));
        $this->assertNotSame($firstCookie, $secondCookie);

        $first = $this->browserRequest('POST', 'assessment.results.pdf', $firstCookie);
        $second = $this->browserRequest('POST', 'assessment.results.pdf', $secondCookie);
        $firstPdf = $this->pdfText($this->assertPdf($first));
        $secondPdf = $this->pdfText($this->assertPdf($second));

        $this->assertStringContainsString('The Driver', $firstPdf);
        $this->assertStringNotContainsString('The Connector', $firstPdf);
        $this->assertStringContainsString('The Connector', $secondPdf);
        $this->assertStringNotContainsString('The Driver', $secondPdf);

        $this->browserRequest('POST', 'assessment.results.pdf')->assertRedirectToRoute('assessment.instructions');
    }

    public function test_a_new_completion_records_its_date_and_review_requires_resubmission(): void
    {
        $time = CarbonImmutable::parse('2026-12-14T10:00:00Z');
        $this->travelTo($time);
        $this->get(route('assessment.show'));
        $answers = array_column(AssessmentResponses::fromDimensions(self::CONTEXTUAL), 'option_id', 'question_id');
        $this->withSession([
            'personalab.assessment.position' => 20,
            'personalab.assessment.answers' => array_slice($answers, 0, 19, preserve_keys: true),
        ]);

        $this->post(route('assessment.store'), [
            'attempt' => session('personalab.assessment.id'),
            'question' => 20,
            'intent' => 'finish',
            'answer' => $answers[20],
            'confirmed' => '1',
        ])->assertRedirectToRoute('assessment.completed')->assertSessionHas('personalab.assessment.completed_at', $time->timestamp);

        $download = $this->post(route('assessment.results.pdf'));
        $this->assertStringContainsString('Assessment completed 14 December 2026', $this->pdfText($this->assertPdf($download)));
        $this->post(route('assessment.review'))->assertSessionMissing('personalab.assessment.completed_at');
        $this->postJson(route('assessment.results.pdf'))->assertConflict();
    }

    public function test_a_pdf_failure_returns_a_friendly_error_without_logging_the_exception_message(): void
    {
        $this->startCompleted(self::CONTEXTUAL);
        Log::spy();
        $this->mock(PdfReportService::class)->shouldReceive('generate')->once()
            ->andThrow(new RuntimeException('sensitive rendering data'));

        $this->postJson(route('assessment.results.pdf'), ['display_name' => 'Private Name'])
            ->assertServiceUnavailable()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('message', 'We couldn’t generate the report. Please try again.')
            ->assertDontSee('sensitive rendering data');
        Log::shouldHaveReceived('warning')->with(
            'PersonaLab could not generate an assessment PDF.',
            ['exception_type' => RuntimeException::class],
        )->once();
    }

    public function test_downloads_are_throttled_per_session(): void
    {
        $cookie = $this->completedBrowser(self::CONTEXTUAL);
        $this->mock(PdfReportService::class)->shouldReceive('generate')->times(6)->andReturn('%PDF-example');

        for ($request = 0; $request < 6; $request++) {
            $this->browserRequest('POST', 'assessment.results.pdf', $cookie)->assertOk();
        }

        $this->browserRequest('POST', 'assessment.results.pdf', $cookie)->assertTooManyRequests();
    }

    public function test_the_download_requires_csrf_protection(): void
    {
        $this->startCompleted(self::CONTEXTUAL);
        $this->app->instance('env', 'local');
        $this->mock(PdfReportService::class)->shouldNotReceive('generate');

        $this->post(route('assessment.results.pdf'))->assertStatus(419);
    }

    public function test_older_completed_sessions_can_export_with_no_recorded_date(): void
    {
        $this->startCompleted(self::CONTEXTUAL);
        $this->travelTo(CarbonImmutable::parse('2026-12-14T10:00:00Z'));
        $this->app['session.store']->forget('personalab.assessment.completed_at');

        $pdf = $this->assertPdf($this->post(route('assessment.results.pdf')));

        $this->assertStringContainsString('Assessment completion date unavailable', $this->pdfText($pdf));
    }

    public function test_a_result_with_no_qualified_advice_explains_the_evidence_limit(): void
    {
        $result = app(ResultBuilderService::class)->build(AssessmentResponses::fromDimensions(self::CONTEXTUAL));
        $result['recommendations'] = [];
        $result['growth_plan'] = [];

        $pdf = app(PdfReportService::class)->generate($result, null, null);
        $text = $this->pdfText($pdf);

        $this->assertStringContainsString('Your current answers provide insufficient repeated evidence for specific recommendations.', $text);
        $this->assertStringNotContainsString('Seven-day growth plan', $text);
    }

    private function startCompleted(string $choices): void
    {
        $this->get(route('assessment.show'));
        $this->saveCompleted($choices);
    }

    private function saveCompleted(string $choices): void
    {
        $this->withSession([
            'personalab.assessment.answers' => array_column(AssessmentResponses::fromDimensions($choices), 'option_id', 'question_id'),
            'personalab.assessment.completed' => true,
            'personalab.assessment.completed_at' => CarbonImmutable::parse('2026-12-14T10:00:00Z')->timestamp,
        ]);
    }

    private function completedBrowser(string $choices): string
    {
        $response = $this->browserRequest('GET', 'assessment.show')->assertOk();
        $cookie = $response->getCookie(config('session.cookie'), decrypt: false)->getValue();
        $this->saveCompleted($choices);
        $this->app['session.store']->save();

        return $cookie;
    }

    private function browserRequest(string $method, string $route, ?string $cookie = null): TestResponse
    {
        $this->app['session.store']->flush();

        return $this->call($method, route($route), cookies: $cookie === null ? [] : [config('session.cookie') => $cookie]);
    }

    private function assertPdf(TestResponse $response): string
    {
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertDownload('PersonaLab-Personality-Report-2026-12-14.pdf');

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));

        return $pdf;
    }

    private function pdfText(string $pdf): string
    {
        $finder = new ExecutableFinder;

        if ($poppler = $finder->find('pdftotext')) {
            $command = [$poppler, '-enc', 'UTF-8', '-', '-'];
        } elseif (PHP_OS_FAMILY === 'Darwin' && ($compiler = $finder->find('swiftc'))) {
            $command = [$this->swiftExtractor($compiler)];
        } else {
            $this->markTestSkipped('PDF content extraction requires pdftotext or macOS Swift with PDFKit.');
        }

        $process = new Process($command, input: $pdf, timeout: 45);
        $process->mustRun();

        return trim(preg_replace('/\s+/u', ' ', $process->getOutput()));
    }

    private function swiftExtractor(string $compiler): string
    {
        if (self::$swiftExtractor === null) {
            $executable = tempnam(sys_get_temp_dir(), 'personalab-pdf-text-');

            (new Process([
                $compiler, '-module-cache-path', sys_get_temp_dir().'/personalab-swift-cache',
                base_path('tests/Fixtures/extract-pdf-text.swift'), '-o', $executable,
            ], timeout: 45))->mustRun();

            register_shutdown_function(static fn () => unlink($executable));
            self::$swiftExtractor = $executable;
        }

        return self::$swiftExtractor;
    }
}
