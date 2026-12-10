<?php

namespace App\Http\Controllers;

use App\Models\QrCode;
use App\Models\Scan;
use App\Services\ScanLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\RedirectResponse;

class ScanController extends Controller
{
    public function redirect(Request $request, string $code_court, ScanLocation $location): RedirectResponse|Response
    {
        // Les QR Wi-Fi sont statiques : leur mot de passe ne doit pas être exposé ici.
        $candidate = QrCode::where('code_court', $code_court)->firstOrFail();
        abort_if($candidate->type === 'WIFI', 404);

        // Comme dans le contrôleur de develop : géolocaliser avant de verrouiller la ligne.
        // ScanLocation utilise un fournisseur HTTPS explicitement activé par configuration.
        $geo = $location->locate($request);

        $result = DB::transaction(function () use ($request, $code_court, $geo) {
            $qr = QrCode::where('code_court', $code_court)->lockForUpdate()->firstOrFail();
            abort_if($qr->type === 'WIFI', 404);

            if ($qr->isExpiredByDate() && $qr->statut === 'ACTIF') {
                $qr->update(['statut' => 'EXPIRE']);
                $qr->refresh();
            }

            if (! $qr->canBeScanned()) {
                $this->recordScan($request, $qr, true, $geo);
                $reason = match (true) {
                    $qr->hasReachedQuota() || $qr->statut === 'EXPIRE' => 'quota_or_expired',
                    $qr->statut === 'INACTIF' => 'inactive',
                    default => 'unavailable',
                };
                return ['allowed' => false, 'qr' => $qr, 'reason' => $reason];
            }

            // Le trigger MySQL reste seul responsable du compteur de scans.
            $this->recordScan($request, $qr, false, $geo);
            return ['allowed' => true, 'qr' => $qr->fresh()];
        });

        $headers = ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'];
        if (! $result['allowed']) {
            return response()->view('qr.blocked', ['qr' => $result['qr'], 'reason' => $result['reason']], 410, $headers);
        }
        $qr = $result['qr'];
        if ($qr->type === 'URL' && filter_var($qr->contenu, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($qr->contenu, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return redirect()->away($qr->contenu, 302, $headers);
        }
        return response()->view('qr.content', ['qr' => $qr], 200, $headers);
    }

    /** @param array{country: ?string, city: ?string} $geo */
    private function recordScan(Request $request, QrCode $qr, bool $blocked, array $geo): Scan
    {
        return Scan::create([
            'qr_id' => $qr->id,
            'ip_address' => $request->ip() ?? '0.0.0.0',
            'country' => $geo['country'],
            'city' => $geo['city'],
            'bloque' => $blocked,
        ]);
    }
}
