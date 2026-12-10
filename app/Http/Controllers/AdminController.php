<?php

namespace App\Http\Controllers;

use App\Models\QrCode;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $f = $request->validate(['search' => 'nullable|string|max:150']);
        $term = $f['search'] ?? null;

        $users = User::query()->select('id_user', 'nom', 'email', 'role', 'email_verified_at')
            ->when($term, fn ($q, $v) => $q->where(fn ($q) => $q->where('nom', 'like', '%'.$v.'%')->orWhere('email', 'like', '%'.$v.'%')))
            ->orderByDesc('id_user')->paginate(15, ['*'], 'users_page')->withQueryString();

        $qrs = QrCode::query()->join('utilisateur', 'qr_codes.id_user', '=', 'utilisateur.id_user')
            ->select('qr_codes.id', 'qr_codes.titre', 'qr_codes.type', 'qr_codes.statut',
                'qr_codes.nb_scans_actuel', 'qr_codes.nb_scans_max', 'qr_codes.date_expiration',
                'utilisateur.nom as owner_name')
            ->when($term, fn ($q, $v) => $q->where(fn ($q) => $q->where('qr_codes.titre', 'like', '%'.$v.'%')->orWhere('utilisateur.nom', 'like', '%'.$v.'%')))
            ->orderByDesc('qr_codes.id')->paginate(15, ['*'], 'qrs_page')->withQueryString();

        return response()->view('admin.index', [
            'users' => $users,
            'qrs' => $qrs,
            'userTotal' => User::count(),
            'qrTotal' => QrCode::count(),
            'validTotal' => Scan::valid()->count(),
            'blockedTotal' => Scan::where('bloque', true)->count(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
