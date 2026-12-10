<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Services\ScanFilters;
use Illuminate\Http\Request;

class ScanHistoryController extends Controller
{
    public function index(Request $request, ScanFilters $filters)
    {
        $f = $filters->validate($request, ['per_page' => 'nullable|integer|min:5|max:100']);
        return response()->json(Scan::forUser($request->user())->filter($f)
            ->orderByDesc('scanned_at')->orderByDesc('id')
            ->paginate($f['per_page'] ?? 25)->withQueryString())
            ->header('Cache-Control', 'private, no-store');
    }
}
