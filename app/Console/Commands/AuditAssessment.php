<?php

namespace App\Console\Commands;

use App\Services\Assessment\AssessmentAuditService;
use Illuminate\Console\Command;

class AuditAssessment extends Command
{
    protected $signature = 'assessment:audit
        {--samples=10000 : Number of synthetic assessments}
        {--seed=42 : Seed for the reproducible random generator}
        {--json : Emit statistics as JSON}';

    protected $description = 'Audit the result engine with synthetic assessments in a development environment';

    public function handle(AssessmentAuditService $audit): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('This assessment audit runs in local and testing environments.');

            return self::FAILURE;
        }

        $samples = filter_var($this->option('samples'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $seed = filter_var($this->option('seed'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);

        if ($samples === false || $seed === false) {
            $this->error('Supply a positive integer sample count and a seed from 0 to 4294967295.');

            return self::INVALID;
        }

        $report = $audit->simulate($samples, $seed);

        if ($this->option('json')) {
            $this->output->writeln(json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        } else {
            $this->displayReport($report);
        }

        return $report['valid_results'] === $samples ? self::SUCCESS : self::FAILURE;
    }

    private function displayReport(array $report): void
    {
        foreach ($report as $name => $value) {
            if (! is_array($value)) {
                $this->line($name.' = '.($value ?? 'n/a'));
            }
        }

        $rows = [];

        foreach ($report['advice_selected_counts'] as $id => $count) {
            $rows[] = [$id, $report['advice_eligible_counts'][$id], $count, $report['growth_rule_counts'][$id]];
        }

        $this->table(['Advice rule', 'Eligible', 'Shown', 'Growth'], $rows);
        $this->table(['Behavior signal', 'Assessments'], array_map(
            fn (string $id, int $count): array => [$id, $count],
            array_keys($report['behavior_signal_counts']),
            $report['behavior_signal_counts'],
        ));

        foreach ([
            'classification_counts',
            'recommendation_histogram',
            'growth_histogram',
            'advice_never_selected',
            'advice_with_no_eligible_responses',
            'exceptions',
            'invalid_results',
        ] as $name) {
            $this->line($name.' = '.json_encode($report[$name], JSON_THROW_ON_ERROR));
        }
    }
}
