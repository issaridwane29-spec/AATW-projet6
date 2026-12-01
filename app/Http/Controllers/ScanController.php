<?php

namespace App\Http\Controllers;

use App\Models\QrCode;
use App\Models\Scan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\RedirectResponse;

class ScanController extends Controller
{
    public function redirect(Request $request, string $code_court): RedirectResponse|Response
    {
        $result = DB::transaction(function () use ($request, $code_court) {
            /** @var QrCode $qr */
            $qr = QrCode::where('code_court', $code_court)
                ->lockForUpdate()
                ->firstOrFail();

            if ($qr->isExpiredByDate() && $qr->statut === 'ACTIF') {
                $qr->update(['statut' => 'EXPIRE']);
                $qr->refresh();
            }

            if (! $qr->canBeScanned()) {
                $this->recordScan($request, $qr, true);

                $reason = match (true) {
                    $qr->hasReachedQuota() || $qr->statut === 'EXPIRE' => 'quota_or_expired',
                    $qr->statut === 'INACTIF' => 'inactive',
                    default => 'unavailable',
                };

                return ['allowed' => false, 'qr' => $qr, 'reason' => $reason];
            }

            // Déclenche le trigger MySQL trg_scan_apres_insert qui incrémente nb_scans_actuel
            // et passe statut à 'EXPIRE' si nb_scans_max > 0 est atteint.
            $this->recordScan($request, $qr, false);

            return ['allowed' => true, 'qr' => $qr->fresh()];
        });

        if (! $result['allowed']) {
            return response()->view('qr.blocked', [
                'qr' => $result['qr'],
                'reason' => $result['reason'],
            ], 410);
        }

        /** @var QrCode $qr */
        $qr = $result['qr'];

        if ($qr->type === 'URL' && filter_var($qr->contenu, FILTER_VALIDATE_URL)) {
            return redirect()->away($qr->contenu);
        }

        return response()->view('qr.content', ['qr' => $qr]);
    }

    private function recordScan(Request $request, QrCode $qr, bool $blocked): Scan
    {
        return Scan::create([
            'qr_id' => $qr->id,
            'ip_address' => $request->ip() ?? '0.0.0.0',
            'country' => $request->header('CF-IPCountry'),
            'city' => null,
            'bloque' => $blocked,
        ]);
    }
}