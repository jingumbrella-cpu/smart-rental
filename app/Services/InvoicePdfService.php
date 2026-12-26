<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoicePdfService
{
    /**
     * Render invoice PDF bytes using mPDF (best for Khmer OpenType shaping)
     * when available, falling back cleanly to DomPDF.
     */
    public function render(Invoice $invoice): string
    {
        $invoice->loadMissing(['room.building', 'tenant', 'contract', 'meterReading']);
        $html = view('invoices.pdf', ['invoice' => $invoice])->render();

        if (class_exists(\Mpdf\Mpdf::class) && extension_loaded('gd')) {
            $fontDir = storage_path('fonts');
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];

            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 14,
                'margin_right' => 14,
                'margin_top' => 14,
                'margin_bottom' => 14,
                'tempDir' => storage_path('app/mpdf-temp'),
                'fontDir' => array_merge($fontDirs, [$fontDir]),
                'fontdata' => $fontData + [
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

            $mpdf->SetTitle("Invoice {$invoice->invoice_no}");
            $mpdf->WriteHTML($html);

            return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
        }

        return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output();
    }

    public function generateAndStore(Invoice $invoice): string
    {
        $relativePath = "invoices/{$invoice->invoice_no}.pdf";
        Storage::disk('public')->put($relativePath, $this->render($invoice));

        return $relativePath;
    }
}
