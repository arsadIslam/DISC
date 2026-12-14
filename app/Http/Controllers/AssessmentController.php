<?php

namespace App\Http\Controllers;

use App\Services\Assessment\AssessmentSession;
use App\Services\Assessment\ResultBuilderService;
use App\Services\Assessment\ScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function __construct(private AssessmentSession $attempts) {}

    public function instructions(Request $request): View
    {
        return view('pages.instructions', [
            'completed' => $this->attempts->current($request->session())['completed'] ?? false,
        ]);
    }

    public function show(Request $request): Response|RedirectResponse
    {
        $session = $request->session();
        $attempt = $this->attempts->current($session) ?? $this->attempts->start($session);

        if ($attempt['completed']) {
            return to_route('assessment.completed');
        }

        $questions = config('assessment.questions');
        $position = $attempt['position'];
        $questionId = array_keys($questions)[$position - 1];
        $question = $questions[$questionId];
        $selection = $session->get('assessment_selection');
        $selectedAnswer = $attempt['answers'][$questionId] ?? null;

        if (is_array($selection)
            && ($selection['attempt'] ?? null) === $attempt['id']
            && ($selection['question'] ?? null) === $questionId
            && is_string($selection['answer'] ?? null)
            && isset($question['options'][$selection['answer']])) {
            $selectedAnswer = $selection['answer'];
        }

        return response()->view('pages.assessment', [
            'attemptId' => $attempt['id'],
            'questionId' => $questionId,
            'position' => $position,
            'total' => count($questions),
            'answered' => count($attempt['answers']),
            'prompt' => $question['prompt'],
            'options' => array_map(fn (string $id): array => [
                'id' => $id,
                'text' => $question['options'][$id]['text'],
            ], $attempt['orders'][$questionId]),
            'selectedAnswer' => $selectedAnswer,
        ]);
    }

    public function store(Request $request, ScoringService $scoring): RedirectResponse
    {
        $session = $request->session();
        $attempt = $this->attempts->current($session);

        if ($attempt === null) {
            return to_route('assessment.show', status: 303)
                ->withErrors(['question' => 'Your previous assessment is unavailable. Start again with the first question.']);
        }

        if ($attempt['completed']) {
            return to_route('assessment.completed', status: 303);
        }

        $questions = config('assessment.questions');
        $questionIds = array_keys($questions);
        $position = $attempt['position'];
        $questionId = $questionIds[$position - 1];
        $allowedActions = [$position === count($questions) ? 'finish' : 'next'];

        if ($position > 1) {
            $allowedActions[] = 'previous';
        }

        $rules = [
            'attempt' => ['required', 'string', Rule::in([$attempt['id']])],
            'question' => ['required', 'integer', Rule::in([$questionId])],
            'intent' => ['required', 'string', Rule::in($allowedActions)],
            'answer' => ['required_unless:intent,previous', 'nullable', 'string', Rule::in(array_keys($questions[$questionId]['options']))],
            'confirmed' => ['exclude_unless:intent,finish', 'required', 'accepted'],
        ];

        if (array_diff(array_keys($request->all()), ['_token', ...array_keys($rules)]) !== []) {
            return to_route('assessment.show', status: 303)
                ->withErrors(['answer' => 'Submit only the answer shown for this question.']);
        }

        $validator = Validator::make($request->only(array_keys($rules)), $rules, [
            'attempt.*' => 'Your assessment changed. Review the current question before continuing.',
            'question.in' => 'Your progress changed. Review the current question before continuing.',
            'intent.in' => 'Review the current question before continuing.',
            'answer.required_unless' => 'Choose an answer before continuing.',
            'answer.*' => 'Choose one of the four answers shown.',
            'confirmed.*' => 'Confirm that you are ready to submit your answers.',
        ]);

        if ($validator->fails()) {
            $optionId = $request->input('answer');

            if (! $validator->errors()->hasAny(['attempt', 'question', 'answer']) && is_string($optionId)) {
                $session->flash('assessment_selection', [
                    'attempt' => $attempt['id'],
                    'question' => $questionId,
                    'answer' => $optionId,
                ]);
            }

            return to_route('assessment.show', status: 303)->withErrors($validator);
        }

        $input = $validator->validated();

        if (isset($input['answer'])) {
            $attempt['answers'][$questionId] = $input['answer'];
        }

        if ($input['intent'] === 'finish') {
            foreach ($questionIds as $index => $id) {
                if (! isset($attempt['answers'][$id])) {
                    $attempt['position'] = $index + 1;
                    $this->attempts->save($session, $attempt);

                    return to_route('assessment.show', status: 303)
                        ->withErrors(['answer' => 'Choose an answer for this question before submitting.']);
                }
            }

            $scoring->score($this->attempts->responses($attempt['answers']), $questions);
            $attempt['completed'] = true;
            $attempt['completed_at'] = now()->getTimestamp();
            $this->attempts->save($session, $attempt);

            return to_route('assessment.completed', status: 303);
        }

        $attempt['position'] += $input['intent'] === 'next' ? 1 : -1;
        $this->attempts->save($session, $attempt);

        return to_route('assessment.show', status: 303);
    }

    public function completed(Request $request): View|RedirectResponse
    {
        if (! ($this->attempts->current($request->session())['completed'] ?? false)) {
            return to_route('assessment.show');
        }

        return view('pages.completed');
    }

    public function results(Request $request, ResultBuilderService $results): Response|RedirectResponse
    {
        $attempt = $this->attempts->current($request->session());

        if ($attempt === null) {
            return to_route('assessment.instructions');
        }

        if (! $attempt['completed']) {
            return to_route('assessment.show');
        }

        return response()->view('pages.results', [
            'result' => $results->build($this->attempts->responses($attempt['answers'])),
            'dimensions' => config('assessment.dimensions'),
            'categories' => config('assessment-behaviors.categories'),
        ]);
    }

    public function review(Request $request): RedirectResponse
    {
        $session = $request->session();
        $attempt = $this->attempts->current($session);

        if ($attempt['completed'] ?? false) {
            $attempt['completed'] = false;
            unset($attempt['completed_at']);
            $attempt['position'] = count(config('assessment.questions'));
            $this->attempts->save($session, $attempt);
        }

        return to_route('assessment.show', status: 303);
    }

    public function restart(Request $request): RedirectResponse
    {
        $this->attempts->clear($request->session());

        return to_route('assessment.show', status: 303);
    }
}
