<?php

namespace App\Services;

use App\Models\Scan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Shared date window and ownership validation for scan statistics, history and exports. */
class ScanFilters
{
    public function validate(Request $request, array $extra = []): array
    {
        $f = $request->validate(array_merge([
            'qr_id' => 'nullable|integer|min:1',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'country' => 'nullable|string|max:80',
            'city' => 'nullable|string|max:80',
            'ip' => ['nullable', 'string', 'max:45', 'regex:/^[0-9a-fA-F:.]+$/D'],
        ], $extra));

        if (!empty($f['qr_id']) && !Scan::ownsQr($request->user(), $f['qr_id'])) {
            abort(403);
        }

        $f['to'] = $f['to'] ?? now()->toDateString();
        $f['from'] = $f['from'] ?? Carbon::parse($f['to'])->subDays(29)->toDateString();
        $days = Carbon::parse($f['from'])->diffInDays(Carbon::parse($f['to']), false);
        if ($days < 0 || $days > 3660) {
            throw ValidationException::withMessages(['from' => 'Choisissez une période valide de dix ans maximum.']);
        }

        return $f;
    }
}
