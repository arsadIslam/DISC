<?php

namespace App\Http\Controllers;

use App\Services\Assessment\AssessmentSession;
use App\Services\Assessment\PdfReportService;
use App\Services\Assessment\ResultBuilderService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AssessmentPdfController extends Controller
{
    public function __invoke(
        Request $request,
        AssessmentSession $attempts,
        ResultBuilderService $results,
        PdfReportService $reports,
    ): Response {
        $attempt = $attempts->current($request->session());

        if (! ($attempt['completed'] ?? false)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Complete your assessment before downloading a report.'], 409, ['Cache-Control' => 'private, no-store'])
                : to_route($attempt === null ? 'assessment.instructions' : 'assessment.show', status: 303);
        }

        $validator = Validator::make($request->only('display_name'), [
            'display_name' => ['bail', 'nullable', 'string', 'encoding:UTF-8', 'max:80', 'not_regex:/[\p{Cc}\p{Zl}\p{Zp}]/u'],
        ], [
            'display_name.not_regex' => 'Enter the display name on one line.',
        ]);

        if (array_diff(array_keys($request->all()), ['_token', 'display_name']) !== []) {
            $validator->errors()->add('display_name', 'The download accepts only an optional display name.');

            return $this->error($request, $validator->errors()->first(), 422);
        }

        if ($validator->fails()) {
            return $this->error($request, $validator->errors()->first(), 422);
        }

        $completedAt = $attempts->completionDate($attempt);
        $name = $validator->validated()['display_name'] ?? null;

        try {
            $result = $results->build($attempts->responses($attempt['answers']));
            $bytes = $reports->generate($result, $name, $completedAt);
        } catch (Throwable $exception) {
            Log::warning('PersonaLab could not generate an assessment PDF.', ['exception_type' => $exception::class]);

            return $this->error($request, 'We couldn’t generate the report. Please try again.', 503);
        }

        $filename = 'PersonaLab-Personality-Report-'.($completedAt ?? CarbonImmutable::now())->format('Y-m-d').'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function error(Request $request, string $message, int $status): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status, ['Cache-Control' => 'private, no-store']);
        }

        return to_route('results', status: 303)->withErrors(['report' => $message], 'pdf');
    }
}
