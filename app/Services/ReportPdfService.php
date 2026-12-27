<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class ReportPdfService
{
    /**
     * Render a professional bilingual Khmer/English report PDF using mPDF
     * (dejavusans + notosanskhmer backupSubsFont for razor-sharp Khmer + Latin/digits).
     *
     * @param  array<string, mixed>  $data
     */
    public function render(string $view, array $data, string $title): string
    {
        $html = view($view, $data)->render();

        if (class_exists(Mpdf::class) && extension_loaded('gd')) {
            $fontDir = storage_path('fonts');
            $defaultConfig = (new ConfigVariables())->getDefaults();
            $defaultFontConfig = (new FontVariables())->getDefaults();

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 13,
                'margin_right' => 13,
                'margin_top' => 16,
                'margin_bottom' => 18,
                'margin_header' => 6,
                'margin_footer' => 6,
                'tempDir' => storage_path('app/mpdf-temp'),
                'fontDir' => array_merge($defaultConfig['fontDir'], [$fontDir]),
                'fontdata' => $defaultFontConfig['fontdata'] + [
                    'notosanskhmer' => [
                        'R' => 'NotoSansKhmer-Regular.ttf',
                        'B' => 'NotoSansKhmer-Bold.ttf',
                        'useOTL' => 0xFF,
                        'useKashida' => 75,
                    ],
                ],
                'default_font' => 'dejavusans',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'useSubstitutions' => true,
            ]);
            $mpdf->backupSubsFont = ['notosanskhmer', 'dejavusans'];

            $mpdf->SetTitle($title);
            $mpdf->SetHTMLHeader('<div style="font-size:8pt; color:#64748b; border-bottom:0.5pt solid #cbd5e1; padding-bottom:2pt; text-align:right;">' . e(config('rental.company.name')) . ' — Official Report</div>');
            $mpdf->SetHTMLFooter('<div style="font-size:8pt; color:#64748b; border-top:0.5pt solid #cbd5e1; padding-top:3pt;"><table width="100%"><tr><td>Generated: ' . now()->format('d M Y H:i') . '</td><td style="text-align:right;">ទំព័រ {PAGENO} / {nbpg}</td></tr></table></div>');
            $mpdf->WriteHTML($html);

            return $mpdf->Output('', Destination::STRING_RETURN);
        }

        return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output();
    }
}
