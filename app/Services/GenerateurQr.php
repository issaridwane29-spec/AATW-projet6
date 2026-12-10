<?php
namespace App\Services;

use App\Models\Personnalisation;
use App\Models\QrCode;
use Endroid\QrCode\Bacon\MatrixFactory;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode as EncoderInput;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Illuminate\Support\Facades\Storage;

class GenerateurQr
{
    private function color(?string $hex, string $fallback): string
    { return preg_match('/^#[0-9a-fA-F]{6}$/D',$hex??'') ? $hex : $fallback; }

    private function rgb(string $hex): array { return array_map('hexdec',str_split(substr($hex,1),2)); }

    // Keep the three finder patterns, separators, timing and format information square.
    private function moduleShape(string $shape,int $r,int $c,int $n): string
    {
        if (($r<9&&$c<9)||($r<9&&$c>=$n-9)||($r>=$n-9&&$c<9)||$r===6||$c===6) return 'carre';
        return $shape;
    }

    public function generer(QrCode $qr, string $format='png', ?Personnalisation $perso=null, ?string $previewLogo=null): ResultInterface
    {
        $perso ??= $qr->id_perso ? Personnalisation::find($qr->id_perso) : null;
        $data=$qr->type==='WIFI'?$qr->contenu:rtrim(config('app.url'),'/').'/q/'.$qr->code_court;
        $matrix=(new MatrixFactory())->create(new EncoderInput(data:$data,errorCorrectionLevel:ErrorCorrectionLevel::High));
        $n=$matrix->getBlockCount(); $scale=max(8,(int)ceil(400/$n)); $quiet=$perso?->cadre==='large'?7:4;
        $margin=$quiet*$scale; $size=($n+2*$quiet)*$scale;
        $fg=$this->color($perso?->couleur_points,'#000000'); $bg=$this->color($perso?->couleur_fond,'#FFFFFF');
        $shape=in_array($perso?->forme,['carre','arrondi','points'],true)?$perso->forme:'carre';
        $path=$previewLogo;
        if (!$path && $perso?->logo && preg_match('~^qr-logos/[A-Za-z0-9]+\.(png|jpg|jpeg)$~D',$perso->logo) && Storage::disk('local')->exists($perso->logo)) $path=Storage::disk('local')->path($perso->logo);
        $logo=null; $lw=0; $lh=0; $lx=0; $ly=0;
        if ($path) {
            $raw=file_get_contents($path); $src=$raw!==false?@imagecreatefromstring($raw):false;
            if (!$src) throw new \RuntimeException('Logo illisible.');
            $bound=(int)floor($n*$scale*.13); $ratio=min($bound/imagesx($src),$bound/imagesy($src));
            $lw=max(1,(int)floor(imagesx($src)*$ratio)); $lh=max(1,(int)floor(imagesy($src)*$ratio));
            $lx=intdiv($size-$lw,2);$ly=intdiv($size-$lh,2);
            $logo=imagecreatetruecolor($lw,$lh);imagefill($logo,0,0,imagecolorallocate($logo,...$this->rgb($bg)));imagecopyresampled($logo,$src,0,0,0,0,$lw,$lh,imagesx($src),imagesy($src));imagedestroy($src);
        }
        if ($format==='svg') {
            $svg="<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"$size\" height=\"$size\" viewBox=\"0 0 $size $size\"><rect width=\"$size\" height=\"$size\" fill=\"$bg\"/><g fill=\"$fg\">";
            for($r=0;$r<$n;$r++) for($c=0;$c<$n;$c++) if($matrix->getBlockValue($r,$c)===1) {
                $x=$margin+$c*$scale;$y=$margin+$r*$scale;$s=$this->moduleShape($shape,$r,$c,$n);
                if($s==='points') {$cx=$x+$scale/2;$cy=$y+$scale/2;$rad=$scale*.49;$svg.="<circle cx=\"$cx\" cy=\"$cy\" r=\"$rad\"/>";}
                else {$rad=$s==='arrondi'?$scale*.19:0;$svg.="<rect x=\"$x\" y=\"$y\" width=\"$scale\" height=\"$scale\" rx=\"$rad\"/>";}
            }
            $svg.='</g>';
            if($logo){ob_start();imagepng($logo);$b64=base64_encode((string)ob_get_clean());imagedestroy($logo);$svg.="<image x=\"$lx\" y=\"$ly\" width=\"$lw\" height=\"$lh\" href=\"data:image/png;base64,$b64\"/>";}
            return new RenderedQr($matrix,$svg.'</svg>','image/svg+xml');
        }
        $im=imagecreatetruecolor($size,$size);$f=imagecolorallocate($im,...$this->rgb($fg));$b=imagecolorallocate($im,...$this->rgb($bg));imagefill($im,0,0,$b);
        for($r=0;$r<$n;$r++) for($c=0;$c<$n;$c++) if($matrix->getBlockValue($r,$c)===1){
            $x=$margin+$c*$scale;$y=$margin+$r*$scale;$s=$this->moduleShape($shape,$r,$c,$n);
            if($s==='points'){imagefilledellipse($im,$x+intdiv($scale,2),$y+intdiv($scale,2),$scale-1,$scale-1,$f);}
            elseif($s==='arrondi'){$d=max(2,(int)round($scale*.19));imagefilledrectangle($im,$x+$d,$y,$x+$scale-1-$d,$y+$scale-1,$f);imagefilledrectangle($im,$x,$y+$d,$x+$scale-1,$y+$scale-1-$d,$f);foreach([[$x+$d,$y+$d],[$x+$scale-1-$d,$y+$d],[$x+$d,$y+$scale-1-$d],[$x+$scale-1-$d,$y+$scale-1-$d]] as [$cx,$cy])imagefilledellipse($im,$cx,$cy,2*$d,2*$d,$f);}
            else imagefilledrectangle($im,$x,$y,$x+$scale-1,$y+$scale-1,$f);
        }
        if($logo){imagecopy($im,$logo,$lx,$ly,0,0,$lw,$lh);imagedestroy($logo);}
        ob_start();imagepng($im);$png=(string)ob_get_clean();imagedestroy($im);
        if($format==='png')return new RenderedQr($matrix,$png,'image/png');
        if($format!=='pdf')throw new \InvalidArgumentException('Format inconnu.');
        $tmp=tempnam(sys_get_temp_dir(),'qr-');if($tmp===false)throw new \RuntimeException('Fichier temporaire indisponible.');
        try{file_put_contents($tmp,$png);$pdf=new \FPDF('P','mm',[100,100]);$pdf->AddPage();$pdf->Image($tmp,0,0,100,100,'PNG');return new RenderedQr($matrix,$pdf->Output('S'),'application/pdf');}finally{@unlink($tmp);}
    }
}
