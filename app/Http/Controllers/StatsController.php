<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Services\ScanFilters;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function __construct(private ScanFilters $filters) {}

    private function filters(Request $request): array
    {
        return $this->filters->validate($request, [
            'granularity' => 'nullable|in:day,week,month',
            'level' => 'nullable|in:country,city',
        ]);
    }

    private function base(Request $request, array $f)
    {
        return Scan::forUser($request->user())->filter($f);
    }

    public function byPeriod(Request $request)
    {
        $f = $this->filters($request);
        $g = $f['granularity'] ?? 'day';
        $format = match ($g) {
            'month' => '%Y-%m',
            'week' => '%x-S%v',
            default => '%Y-%m-%d',
        };
        $rows = $this->base($request, $f)->valid()
            ->selectRaw("DATE_FORMAT(scanned_at, '$format') as period, COUNT(*) as total")
            ->groupBy('period')->orderBy('period')->get()->pluck('total', 'period');

        if ($g === 'day') {
            $data = collect(CarbonPeriod::create($f['from'], $f['to']))->map(fn ($d) => [
                'period' => $d->format('Y-m-d'),
                'total' => (int) ($rows[$d->format('Y-m-d')] ?? 0),
            ])->values();
        } else {
            $data = $rows->map(fn ($t, $p) => ['period' => $p, 'total' => (int) $t])->values();
        }
        return response()->json($data);
    }

    public function byZone(Request $request)
    {
        $f = $this->filters($request);
        $col = ($f['level'] ?? 'country') === 'city' ? 'city' : 'country';

        return response()->json($this->base($request, $f)->valid()
            ->selectRaw("COALESCE($col, 'Inconnu') as zone, COUNT(*) as total")
            ->groupBy('zone')->orderByDesc('total')->limit(10)->get());
    }

    public function summary(Request $request)
    {
        $f = $this->filters($request);
        return response()->json([
            'valides' => $this->base($request, $f)->where('bloque', false)->count(),
            'bloques' => $this->base($request, $f)->where('bloque', true)->count(),
        ]);
    }
}
