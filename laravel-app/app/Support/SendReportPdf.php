<?php

namespace App\Support;

use App\Services\BeyondWasenderService;

class SendReportPdf
{
    public function send($view, array $data, $phone, $fileName, $paper = 'a4')
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return 'Enter the WhatsApp number that should receive the PDF.';
        }
        $render = $data;
        $render['sending'] = true;
        $render['sendStatus'] = null;
        $pdf = \PDF::loadView($view, $render);
        if ($paper === 'thermal') {
            $pdf->setPaper(array(0, 0, 204.09, 1400), 'portrait');
        } else {
            $pdf->setPaper('a4', 'portrait');
        }
        $dir = storage_path('app/report-pdfs');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $fileName);
        if ($safe === '' || $safe === null) {
            $safe = 'report.pdf';
        }
        $path = $dir.'/'.date('YmdHis').'-'.$safe;
        $pdf->save($path);
        $caption = 'Report';
        if (! empty($data['heading'])) {
            $caption = $data['heading'];
        } elseif (! empty($data['sheet']['title'])) {
            $caption = $data['sheet']['title'];
        }
        $result = app(BeyondWasenderService::class)->sendDocument($phone, $path, $safe, $caption);
        if (is_file($path)) {
            unlink($path);
        }
        if (! empty($result['success'])) {
            return 'sent';
        }

        return ! empty($result['error']) ? $result['error'] : 'The PDF could not be sent.';
    }
}
