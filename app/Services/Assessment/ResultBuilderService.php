<?php

namespace App\Services\Assessment;

class ResultBuilderService
{
    public function __construct(
        private ScoringService $scoring,
        private ProfileAnalysisService $profiles,
        private BehaviorAnalysisService $behavior,
        private AdviceEngineService $advice,
    ) {}

    /**
     * @param  list<array{question_id: int, option_id: string}>  $responses
     */
    public function build(array $responses): array
    {
        $questions = config('assessment.questions');
        $scoring = $this->scoring->score($responses, $questions);
        $profile = $this->profiles->analyze($scoring['scores'], config('assessment-profiles'));
        $behavior = $this->behavior->analyze($responses, $questions, config('assessment-behaviors'));
        $advice = $this->advice->select($behavior['signals'], config('assessment-advice'));

        return [
            'assessment_version' => config('assessment.assessment_version'),
            'scoring_version' => config('assessment.scoring_version'),
            ...$scoring,
            'profile' => $profile,
            'behavioral_observations' => $behavior['observations'],
            'strengths' => $behavior['strengths'],
            ...$advice,
        ];
    }
}
