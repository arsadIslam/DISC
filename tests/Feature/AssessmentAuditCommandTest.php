<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AssessmentAuditCommandTest extends TestCase
{
    public function test_the_seeded_audit_reproduces_statistics_and_output_fingerprint(): void
    {
        $options = ['--samples' => 24, '--seed' => 42, '--json' => true];

        $this->assertSame(0, Artisan::call('assessment:audit', $options));
        $first = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(0, Artisan::call('assessment:audit', $options));
        $second = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(24, $first['valid_results']);
        $this->assertSame(24, array_sum($first['recommendation_histogram']));
        $this->assertSame(24, array_sum($first['growth_histogram']));
        $this->assertSame([], $first['invalid_results']);
        $this->assertSame([], $first['exceptions']);
        $this->assertSame([], $first['advice_with_no_eligible_responses']);
        $this->assertGreaterThan(0, $first['peak_memory_bytes']);
        $timingKeys = array_flip(['result_engine_ms', 'elapsed_ms', 'peak_memory_bytes']);
        $first = array_diff_key($first, $timingKeys);
        $second = array_diff_key($second, $timingKeys);
        $this->assertSame($first, $second);

        $this->assertSame(0, Artisan::call('assessment:audit', array_replace($options, ['--seed' => 43])));
        $different = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertNotSame($first['result_sha256'], $different['result_sha256']);
    }

    public function test_invalid_arguments_and_a_production_run_are_rejected(): void
    {
        $this->artisan('assessment:audit', ['--samples' => 0])->assertExitCode(2);
        $this->artisan('assessment:audit', ['--samples' => 1, '--seed' => -1])->assertExitCode(2);

        $this->app->instance('env', 'production');

        $this->artisan('assessment:audit', ['--samples' => 1])->assertExitCode(1);
    }
}
