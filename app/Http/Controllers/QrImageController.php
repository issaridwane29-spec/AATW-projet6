<?php

namespace App\Http\Controllers;

use App\Models\QrCode;
use App\Services\GenerateurQr;

class QrImageController extends Controller
{
    public function telecharger(GenerateurQr $generateur, string $code_court, string $format)
    {
        $qr = QrCode::where('code_court', $code_court)->firstOrFail();
        $image = $generateur->generer($qr, $format);

        return response($image->getString(), 200, [
            'Content-Type' => $image->getMimeType(),
            'Content-Disposition' => "inline; filename=\"qr-{$code_court}.{$format}\"",
        ]);
    }
}