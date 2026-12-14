<?php

namespace Tests\Unit\Assessment;

use App\Services\Assessment\ProfileAnalysisService;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class ProfileAnalysisServiceTest extends TestCase
{
    #[TestWith([[10, 5, 3, 2], 'leading', ['D'], 'I', 'The Driver'])]
    #[TestWith([[8, 7, 2, 3], 'mixed', ['D', 'I'], null, 'Action-oriented and expressive'])]
    #[TestWith([[7, 6, 6, 1], 'mixed', ['D', 'I', 'S'], null, 'Action-oriented, expressive and supportive'])]
    #[TestWith([[5, 5, 5, 5], 'even', [], null, 'An even response distribution'])]
    #[TestWith([[6, 6, 4, 4], 'even', [], null, 'An even response distribution'])]
    #[TestWith([[7, 7, 4, 2], 'tied', ['D', 'I'], null, 'Shared leading tendencies'])]
    #[TestWith([[6, 6, 6, 2], 'tied', ['D', 'I', 'S'], null, 'Shared leading tendencies'])]
    #[TestWith([[12, 3, 3, 2], 'leading', ['D'], null, 'The Driver'])]
    #[TestWith([[11, 3, 2, 4], 'leading', ['D'], 'C', 'The Driver'])]
    #[TestWith([[10, 4, 4, 2], 'leading', ['D'], null, 'The Driver'])]
    #[TestWith([[10, 10, 0, 0], 'tied', ['D', 'I'], null, 'Shared leading tendencies'])]
    public function test_profile_rules_are_applied_in_order_and_preserve_ties(
        array $counts, string $classification, array $leaders, ?string $secondary, string $title,
    ): void {
        $scores = array_map(fn (int $count): array => [
            'raw' => $count,
            'percentage' => $count * 5,
        ], array_combine(['D', 'I', 'S', 'C'], $counts));
        $settings = require dirname(__DIR__, 3).'/config/assessment-profiles.php';

        $profile = (new ProfileAnalysisService)->analyze($scores, $settings);

        $this->assertSame($classification, $profile['classification']);
        $this->assertSame($leaders, $profile['leading_dimensions']);
        $this->assertSame($secondary, $profile['secondary_dimension']);
        $this->assertSame($title, $profile['title']);
    }
}
