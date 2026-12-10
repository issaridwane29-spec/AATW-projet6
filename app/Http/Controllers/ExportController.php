<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Services\ScanFilters;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function export(Request $request, ScanFilters $filters)
    {
        $f = $filters->validate($request, ['format' => 'required|in:csv,pdf']);
        $name = 'scans_' . now()->format('Y-m-d_His');

        return $f['format'] === 'csv'
            ? $this->csv($f, $name, $request->user())
            : $this->pdf($f, $name, $request->user());
    }

    private function csvCell(?string $value): string
    {
        $value ??= '';
        // Neutraliser les formules interprétées par les tableurs, y compris après des espaces.
        return preg_match('/^[\s\x00-\x1f]*[=+\-@]|^[\t\r\n]/u', $value) ? "'".$value : $value;
    }

    private function csv(array $f, string $name, $user)
    {
        return response()->streamDownload(function () use ($f, $user) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'QR', 'IP', 'Pays', 'Ville', 'Statut'], ';', '"', '');

            foreach (Scan::forUser($user)->filter($f)->orderByDesc('scanned_at')->orderByDesc('id')->cursor() as $s) {
                fputcsv($out, [
                    $s->scanned_at->format('d/m/Y H:i'),
                    $s->qr_id,
                    $this->csvCell($s->ip_address),
                    $this->csvCell($s->country),
                    $this->csvCell($s->city),
                    $s->bloque ? 'Bloqué' : 'Valide',
                ], ';', '"', '');
            }
            fclose($out);
        }, "$name.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function pdf(array $f, string $name, $user)
    {
        $query = Scan::forUser($user)->filter($f);
        $total = (clone $query)->count();
        $scans = $query->orderByDesc('scanned_at')->orderByDesc('id')->limit(2000)->get();

        return Pdf::loadView('exports.scans-pdf', [
            'scans' => $scans,
            'total' => $total,
            'filters' => $f,
            'date' => now(),
        ])->setPaper('a4')->download("$name.pdf")->header('Cache-Control', 'private, no-store');
    }
}
