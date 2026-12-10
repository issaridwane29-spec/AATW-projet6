<?php
namespace App\Http\Controllers;

use App\Models\QrCode;
use App\Services\GenerateurQr;
use Illuminate\Http\Request;

class QrImageController extends Controller
{
    public function telecharger(Request $request, GenerateurQr $generateur, string $code_court, string $format)
    {
        $qr=QrCode::where('code_court',$code_court)->firstOrFail();
        abort_unless((int)$qr->id_user === (int)$request->user()->id_user || ($qr->type !== 'WIFI' && $request->user()->isAdmin()),403);
        $image=$generateur->generer($qr,$format);
        $mode=$request->boolean('download')?'attachment':'inline';
        return response($image->getString(),200,['Content-Type'=>$image->getMimeType(),'Content-Disposition'=>"{$mode}; filename=\"qr-{$code_court}.{$format}\"",'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
