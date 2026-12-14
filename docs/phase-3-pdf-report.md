# PersonaLab Phase 3 PDF reports

## Running locally

Install the locked PHP dependencies with `composer install`, build the frontend with `npm ci` and `npm run build`, then start Laravel with `php artisan serve` using the existing application environment. Complete all 20 questions and open the results dashboard. Enter an optional display name and select **Download Personality Report**. Leaving the field blank produces a report titled **Personal Personality Report**.

The dashboard shows a loading state, disables the download button while a request is active, and displays an inline message if the request fails. The form can also submit a normal browser download when the JavaScript handler is unavailable.

## Technology and report content

Phase 3 uses `barryvdh/laravel-dompdf` 3.1.2 on Laravel 13.46.0 and PHP 8.3.37. The Composer lockfile includes Dompdf 3.1.6, `dompdf/php-font-lib` 1.0.2, `dompdf/php-svg-lib` 1.0.2, `masterminds/html5` 2.13.0 and `sabberworm/php-css-parser` 9.5.0. The interrupted implementation had already installed these packages. Composer platform requirements passed. [Laravel Dompdf package](https://packagist.org/packages/barryvdh/laravel-dompdf)

The download controller calls the same `ResultBuilderService` as the results dashboard. `PdfReportService` takes the result and renders a dedicated A4 portrait Blade view. The report presents the profile and scores, a personality breakdown, supported behavioral observations, potential strengths, personalized recommendations, the seven-day growth plan where supported, and methodology with the assessment and interpretation versions. Evidence labels identify the supporting question numbers. Recommendation order and exercise content come directly from the existing engine. Balanced and tied reports use the engine's profile labels and show a secondary tendency only when the result includes one.

The web page and PDF share a single Blade SVG with the same score coordinates, polygon, point markers, labels and colored quadrants. The PDF embeds that SVG as a base64 data URI, which Dompdf renders as vector artwork. The score bars show each answer count and percentage as text next to the chart, so the breakdown is readable in grayscale. Right-aligned SVG labels use text without surrounding indentation to avoid a spacing issue in the PDF renderer. The report uses Dompdf's bundled DejaVu Sans fonts and print-compatible layouts with repeating headers, footers and page numbers. Short evidence and advice blocks stay together, and sections can flow onto additional pages. [Dompdf rendering support](https://github.com/dompdf/dompdf)

## Route and privacy

`POST /results/pdf` is named `assessment.results.pdf`. It runs through Laravel's web CSRF middleware and locks the current session during generation. The route accepts only the CSRF token and an optional UTF-8 `display_name` of up to 80 characters. Control characters and line separators are rejected, and Blade escapes the display name. The session supplies the completed, compatible attempt and all scores. Client-supplied overrides are rejected. The throttle allows six requests per minute per session and 30 per minute per IP address.

The route returns an `application/pdf` attachment with `Cache-Control: private, no-store` and `X-Content-Type-Options: nosniff`. The filename is `PersonaLab-Personality-Report-YYYY-MM-DD.pdf` and uses the recorded completion date. Earlier completed sessions can still export. When their completion timestamp is absent, the report shows the date as unavailable and the filename uses the generation date. Reviewing an attempt clears its completion timestamp until the assessment is submitted again.

The application generates the PDF in memory on demand. The participant name lives only in the current request. The renderer accepts embedded data URLs, limits local reads to the bundled font directory, and disables remote asset loading, PHP execution and JavaScript. Each render uses a private temporary directory for scratch data and cleans it up in `finally`. The application provides no public report URL, and the only persistent copy from a normal download is the user's file. If rendering fails, the server logs a generic message and the exception class. Assessment responses and the participant name stay out of that log entry.

## Files

Created for Phase 3, including files recovered from the interrupted implementation:

| Path | Purpose |
| --- | --- |
| `app/Http/Controllers/AssessmentPdfController.php` | Session and input checks, canonical report generation and attachment response |
| `app/Services/Assessment/PdfReportService.php` | PDF rendering, local assets, temporary directory and footer pagination |
| `resources/views/components/assessment/personality-map-svg.blade.php` | Shared chart geometry and artwork |
| `resources/views/pdf/personality-report.blade.php` | Dedicated print report |
| `resources/views/pdf/components/styles.blade.php` | Print typography, layout and pagination |
| `resources/views/pdf/components/score-breakdown.blade.php` | Dimension descriptions, score bars and counts |
| `tests/Feature/AssessmentPdfTest.php` | Download, content, session and security coverage |
| `tests/Fixtures/extract-pdf-text.swift` | macOS PDFKit fallback for extracting text in tests |
| `docs/phase-3-pdf-report.md` | Implementation and verification record |

Existing files modified for Phase 3:

| Path | Change |
| --- | --- |
| `composer.json`, `composer.lock` | Dompdf dependencies |
| `routes/web.php`, `app/Providers/AppServiceProvider.php` | Download route and rate limits |
| `app/Http/Controllers/AssessmentController.php`, `app/Services/Assessment/AssessmentSession.php` | Completion date lifecycle |
| `resources/views/pages/results.blade.php`, `resources/js/app.js` | Download form, loading, repeat-submit protection and error feedback |
| `resources/views/components/assessment/personality-map.blade.php`, `resources/css/app.css` | Reuse of the shared SVG and responsive chart sizing |

## Verification

| Check | Result |
| --- | --- |
| Recovered suite before resuming | 107 tests and 114,567 assertions passed. This included the Phase 2.1 suite and one placeholder PDF test. |
| `php artisan test --compact --filter=AssessmentPdfTest` | 20 tests and 228 assertions passed, including extracted PDF text through PDFKit. |
| `php artisan test --compact` | 126 tests and 114,794 assertions passed. |
| `npm run build` and `php artisan view:cache` | Both passed. |
| `vendor/bin/pint --dirty --format agent` | Passed. Pint also passed on the controller, service, session, provider, routes and feature test from the interrupted work. |
| `php artisan assessment:audit --samples=10000 --seed=42 --json --no-interaction` | 10,000 valid results, zero invalid results and the same canonical checksum as Phase 2.1. |
| Local headless Chrome | Completed the assessment and downloaded PDFs through the JavaScript handler and native form. Confirmed loading, one request for two immediate submissions, recovery after an invalid name, and square chart sizing with no page overflow at 320, 390, 768 and 1440 px. |

The feature tests check A4 page size, download headers, complete and incompatible attempt states, isolated browser sessions, CSRF, throttling, safe filenames, validation, renderer failures, and extracted report text. The content checks cover profile titles, score proportions and counts, recommendation order, names, the disclaimer, version IDs, and appropriate secondary tendencies. The randomized engine audit reproduced SHA-256 `0daa45f79236fe37049fa9351944ee4d83d0479b4fb2f2b184e773a89f32d925`.

## Visual review and local performance

Ten reports generated from the [Phase 2.1 synthetic result fixtures](phase-2-1-synthetic-results.md) are saved under `storage/app/private/pdf-report-fixtures/`. This is an ignored development directory outside the web root. The application route does not write to it. The table links open the local synthetic PDFs.

All 68 pages were rasterized using macOS PDFKit and inspected as images. The review covered the four single-dimension 100% extremes and their zero-score markers, equal and tied profiles, limited evidence, long content, text wrapping, and accented Latin and Greek names. A second pass checked the charts in grayscale, with their dimension labels and numeric breakdowns. The reports have usable margins, legible headings, and accurate page numbers. Each page contains report content. The sparse fixture runs to five pages, and the other fixtures run to seven.

The timings below are a local CLI measurement of one build and render per fixture after Laravel bootstrap. They include canonical result generation and PDF serialization. Peak PHP memory includes the running process and was reset before each fixture. File size describes the finished PDF. The measurements cover sequential local generation.

| Synthetic report | Pages | Time (ms) | Peak PHP memory (MiB) | PDF size (KiB) |
| --- | ---: | ---: | ---: | ---: |
| [Strong D](../storage/app/private/pdf-report-fixtures/strong-d.pdf) | 7 | 186.44 | 43.5 | 37.6 |
| [Strong I](../storage/app/private/pdf-report-fixtures/strong-i.pdf) | 7 | 129.78 | 44.8 | 38.9 |
| [Strong S](../storage/app/private/pdf-report-fixtures/strong-s.pdf) | 7 | 133.48 | 45.7 | 38.0 |
| [Strong C](../storage/app/private/pdf-report-fixtures/strong-c.pdf) | 7 | 129.15 | 39.9 | 37.9 |
| [Balanced](../storage/app/private/pdf-report-fixtures/balanced.pdf) | 7 | 132.49 | 43.9 | 38.1 |
| [Two-way tie](../storage/app/private/pdf-report-fixtures/two-way-tie.pdf) | 7 | 132.25 | 45.9 | 37.5 |
| [Three-way tie](../storage/app/private/pdf-report-fixtures/three-way-tie.pdf) | 7 | 141.44 | 45.9 | 38.6 |
| [Mixed profile](../storage/app/private/pdf-report-fixtures/mixed-profile.pdf) | 7 | 133.48 | 45.9 | 39.0 |
| [Context-dependent decisions](../storage/app/private/pdf-report-fixtures/context-dependent-decisions.pdf) | 7 | 133.32 | 46.0 | 38.9 |
| [Limited recommendation evidence](../storage/app/private/pdf-report-fixtures/limited-recommendation-evidence.pdf) | 5 | 145.22 | 48.0 | 34.3 |

## Limitations and implementation decisions

- The bundled DejaVu Sans font renders accented Latin and Greek names in the test and visual fixtures. CJK and emoji coverage is limited, and Dompdf has limited shaping for complex scripts. [Dompdf rendering support](https://github.com/dompdf/dompdf)
- The report uses the shared vector SVG with a numeric score breakdown for print. Raw counts and percentages remain visible when several markers share the center or the score polygon collapses to a line.
- The filename and completion date use the session timestamp, with the generation date used only for the filename of legacy attempts. The participant name is excluded from HTTP headers.
- Content tests use Poppler's `pdftotext` when available, or Swift with PDFKit on macOS. On a host with neither tool, PHPUnit skips the text extraction cases. The complete verification here ran those cases.
- The in-app browser execution tool was unavailable. Local headless Chrome completed the browser verification. No implementation blockers remain.
