<?php

namespace App\Services;

use App\Models\QrCode;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PdfWriter;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\SvgWriter;

class GenerateurQr
{
    public function generer(QrCode $qr, string $format = 'png'): ResultInterface
    {
        $writer = match ($format) {
            'png' => new PngWriter(),
            'svg' => new SvgWriter(),
            'pdf' => new PdfWriter(),
        };

        // Wi-Fi : contenu direct. Autres types : lien court, pour compter les scans.
        $donnees = $qr->type === 'WIFI'
            ? $qr->contenu
            : rtrim(config('app.url'), '/').'/q/'.$qr->code_court;

        return (new Builder(
            writer: $writer,
            data: $donnees,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 400,
            margin: 20,
        ))->build();
    }
}