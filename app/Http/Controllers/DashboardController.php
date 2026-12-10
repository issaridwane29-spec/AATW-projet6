<?php
namespace App\Http\Controllers;

use App\Models\QrCode;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query=QrCode::where('id_user',$request->user()->id_user);
        $active=(clone $query)->where('statut','ACTIF')->where(fn($q)=>$q->whereNull('date_expiration')->orWhere('date_expiration','>',now()))->where(fn($q)=>$q->where('nb_scans_max',0)->orWhereColumn('nb_scans_actuel','<','nb_scans_max'))->count();
        return view('dashboard',['total'=>$query->count(),'active'=>$active,'qrs'=>$query->orderByDesc('id')->limit(5)->get(),'options'=>QrCode::query()->when(!$request->user()->isAdmin(), fn ($q) => $q->where('id_user', $request->user()->id_user))->orderBy('titre')->get(['id','titre'])]);
    }
}
