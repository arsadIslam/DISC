<?php

namespace App\Services\Assessment;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\File;
use RuntimeException;

class PdfReportService
{
    public function generate(array $result, ?string $participantName, ?CarbonImmutable $completedAt): string
    {
        $dimensions = config('assessment.dimensions');
        $categories = config('assessment-behaviors.categories');
        $chart = view('components.assessment.personality-map-svg', [
            'scores' => $result['scores'],
            'dimensions' => $dimensions,
        ])->render();

        $tempDirectory = sys_get_temp_dir().'/personalab-pdf-'.bin2hex(random_bytes(16));
        File::makeDirectory($tempDirectory, 0700);

        try {
            $fontDirectory = InstalledVersions::getInstallPath('dompdf/dompdf').'/lib/fonts';
            $pdf = Pdf::setOptions([
                'chroot' => [$fontDirectory],
                'allowedProtocols' => ['data://'],
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
                'isFontSubsettingEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'fontDir' => $fontDirectory,
                'fontCache' => $tempDirectory,
                'tempDir' => $tempDirectory,
            ])->setPaper('a4', 'portrait')->loadView('pdf.personality-report', [
                'result' => $result,
                'dimensions' => $dimensions,
                'categories' => $categories,
                'observations' => collect($result['behavioral_observations'])->groupBy('category'),
                'chartUri' => 'data:image/svg+xml;base64,'.base64_encode($chart),
                'participantName' => $participantName,
                'completionDate' => $completedAt?->format('j F Y'),
            ]);

            $pdf->render();
            $dompdf = $pdf->getDomPDF();
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
            $canvas->page_text($canvas->get_width() - 109, $canvas->get_height() - 33, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 8, [0.33, 0.34, 0.39]);

            $bytes = $pdf->output();

            if (! str_starts_with($bytes, '%PDF-')) {
                throw new RuntimeException('The report renderer returned invalid PDF content.');
            }

            return $bytes;
        } finally {
            File::deleteDirectory($tempDirectory);
        }
    }
}
