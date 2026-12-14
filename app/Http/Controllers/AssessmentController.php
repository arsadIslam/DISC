<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    private const SESSION_KEY = 'personalab.assessment';

    public function instructions(Request $request): View
    {
        return view('pages.instructions', [
            'completed' => $this->progress($request)['completed'],
        ]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        $progress = $this->progress($request);

        if ($progress['completed']) {
            return to_route('assessment.completed');
        }

        $questions = config('assessment.questions');
        $position = $progress['position'];
        $question = $questions[$position];
        $selectedAnswer = $progress['answers'][$position] ?? null;

        if ((string) $request->old('question') === (string) $position) {
            $selectedAnswer = $request->old('answer', $selectedAnswer);
        }

        return view('pages.assessment', [
            'position' => $position,
            'total' => count($questions),
            'answered' => count($progress['answers']),
            'prompt' => $question['prompt'],
            'options' => array_map(fn (array $option): string => $option['text'], $question['options']),
            'selectedAnswer' => $selectedAnswer,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $progress = $this->progress($request);

        if ($progress['completed']) {
            return to_route('assessment.completed', status: 303);
        }

        $questions = config('assessment.questions');
        $position = $progress['position'];
        $lastQuestion = count($questions);
        $allowedActions = [$position === $lastQuestion ? 'finish' : 'next'];

        if ($position > 1) {
            $allowedActions[] = 'previous';
        }

        $validator = Validator::make($request->only('question', 'intent', 'answer', 'confirmed'), [
            'question' => ['required', 'integer', Rule::in([$position])],
            'intent' => ['required', 'string', Rule::in($allowedActions)],
            'answer' => ['required_unless:intent,previous', 'nullable', 'string', Rule::in(array_keys($questions[$position]['options']))],
            'confirmed' => ['exclude_unless:intent,finish', 'required', 'accepted'],
        ], [
            'question.in' => 'Your progress changed. Review the current question before continuing.',
            'intent.in' => 'Review the current question before continuing.',
            'answer.required_unless' => 'Choose an answer before continuing.',
            'answer.*' => 'Choose one of the four answers shown.',
            'confirmed.*' => 'Confirm that you are ready to submit your answers.',
        ]);

        if ($validator->fails()) {
            return to_route('assessment.show', status: 303)
                ->withErrors($validator)
                ->withInput($request->only('question', 'answer'));
        }

        $input = $validator->validated();

        if (isset($input['answer'])) {
            $progress['answers'][$position] = $input['answer'];
        }

        if ($input['intent'] === 'finish') {
            foreach (array_keys($questions) as $questionNumber) {
                if (! isset($progress['answers'][$questionNumber])) {
                    $progress['position'] = $questionNumber;
                    $request->session()->put(self::SESSION_KEY, $progress);

                    return to_route('assessment.show', status: 303)
                        ->withErrors(['answer' => 'Choose an answer for this question before submitting.']);
                }
            }

            $progress['completed'] = true;
            $request->session()->put(self::SESSION_KEY, $progress);

            return to_route('assessment.completed', status: 303);
        }

        $progress['position'] += $input['intent'] === 'next' ? 1 : -1;
        $request->session()->put(self::SESSION_KEY, $progress);

        return to_route('assessment.show', status: 303);
    }

    public function completed(Request $request): View|RedirectResponse
    {
        if (! $this->progress($request)['completed']) {
            return to_route('assessment.show');
        }

        return view('pages.completed');
    }

    public function restart(Request $request): RedirectResponse
    {
        if ($this->progress($request)['completed']) {
            $request->session()->forget(self::SESSION_KEY);
        }

        return to_route('assessment.show', status: 303);
    }

    /**
     * @return array{position: int, answers: array<int, string>, completed: bool}
     */
    private function progress(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'position' => 1,
            'answers' => [],
            'completed' => false,
        ]);
    }
}
