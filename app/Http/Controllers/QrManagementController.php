<?php
namespace App\Http\Controllers;

use App\Models\Personnalisation;
use App\Models\QrCode;
use App\Services\GenerateurQr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QrManagementController extends Controller
{
    private const TYPES = ['URL', 'TEXTE', 'VCARD', 'WIFI', 'EMAIL'];

    private function owned(Request $request)
    {
        return QrCode::query()->where('id_user', $request->user()->id_user);
    }

    private function authorizeQr(Request $request, QrCode $qr): void
    {
        abort_unless((int) $qr->id_user === (int) $request->user()->id_user, 403);
    }

    public function index(Request $request)
    {
        $filters = $request->validate(['search'=>'nullable|string|max:150', 'type'=>['nullable', Rule::in(self::TYPES)], 'statut'=>'nullable|in:ACTIF,INACTIF,EXPIRE']);
        $now = now();
        $query = $this->owned($request)
            ->when($filters['search'] ?? null, fn($q,$v)=>$q->where('titre','like','%'.$v.'%'))
            ->when($filters['type'] ?? null, fn($q,$v)=>$q->where('type',$v));
        if (($filters['statut'] ?? '') === 'EXPIRE') {
            $query->where(fn($q)=>$q->where('statut','EXPIRE')->orWhere(fn($q)=>$q->where('statut','ACTIF')->where(fn($q)=>$q->where('date_expiration','<=',$now)->orWhere(fn($q)=>$q->where('nb_scans_max','>',0)->whereColumn('nb_scans_actuel','>=','nb_scans_max')))));
        } elseif (($filters['statut'] ?? '') === 'ACTIF') {
            $query->where('statut','ACTIF')->where(fn($q)=>$q->whereNull('date_expiration')->orWhere('date_expiration','>',$now))->where(fn($q)=>$q->where('nb_scans_max',0)->orWhereColumn('nb_scans_actuel','<','nb_scans_max'));
        } elseif (($filters['statut'] ?? '') === 'INACTIF') {
            $query->where('statut','INACTIF');
        }
        return view('qr.index',['qrs'=>$query->orderByDesc('id')->paginate(12)->withQueryString()]);
    }

    public function create() { return view('qr.form',['qr'=>null,'perso'=>null]); }

    public function edit(Request $request, QrCode $qr)
    {
        $this->authorizeQr($request,$qr);
        return view('qr.form',['qr'=>$qr,'perso'=>Personnalisation::find($qr->id_perso)]);
    }

    private function designRules(): array
    {
        return ['couleur_points'=>['required','regex:/^#[0-9a-fA-F]{6}$/'], 'couleur_fond'=>['required','regex:/^#[0-9a-fA-F]{6}$/'], 'cadre'=>'required|in:standard,large', 'forme'=>'nullable|in:carre,arrondi,points'];
    }

    private function validateContrast(array $data): void
    {
        $luma = static function(string $hex): float {
            $rgb = array_map(fn($v)=>hexdec($v)/255,str_split(substr($hex,1),2));
            $rgb = array_map(fn($v)=>$v<=0.04045?$v/12.92:(($v+0.055)/1.055)**2.4,$rgb);
            return 0.2126*$rgb[0]+0.7152*$rgb[1]+0.0722*$rgb[2];
        };
        $fg=$luma($data['couleur_points']); $bg=$luma($data['couleur_fond']);
        if (($bg+0.05)/($fg+0.05)<4.5) throw ValidationException::withMessages(['couleur_points'=>'Choisissez des points foncés et un fond clair suffisamment contrastés.']);
    }

    private function validated(Request $request, ?QrCode $qr = null): array
    {
        $d = $request->validate(array_merge($this->designRules(),[
            'titre'=>'required|string|max:150', 'type'=>['required', Rule::in($qr ? [$qr->type] : self::TYPES)],
            'contenu'=>'required|string|max:10000', 'nb_scans_max'=>'required|integer|min:0|max:2147483647',
            'date_expiration'=>'nullable|date', 'statut'=>'nullable|in:ACTIF,INACTIF',
            'logo'=>'nullable|image|mimes:png,jpg,jpeg|max:1024|dimensions:max_width=1000,max_height=1000',
            'remove_logo'=>'nullable|boolean',
        ]));
        $this->validateContrast($d);
        $content = trim($d['contenu']);
        if ($d['type']==='URL' && (!filter_var($content,FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($content,PHP_URL_SCHEME)),['http','https'],true))) {
            throw ValidationException::withMessages(['contenu'=>'Saisissez une URL HTTP ou HTTPS valide.']);
        }
        if ($d['type']==='WIFI' && (!str_starts_with($content,'WIFI:') || !str_ends_with($content,';;') || strlen($content)>800)) {
            throw ValidationException::withMessages(['contenu'=>'Utilisez le format Wi-Fi proposé (800 octets maximum).']);
        }
        if ($d['type']==='EMAIL' && (!str_starts_with(strtolower($content),'mailto:') || !filter_var(substr(explode('?',$content,2)[0],7),FILTER_VALIDATE_EMAIL))) {
            throw ValidationException::withMessages(['contenu'=>'Utilisez une adresse e-mail valide au format mailto:nom@exemple.fr.']);
        }
        if ($d['type']==='VCARD' && (!str_starts_with($content,'BEGIN:VCARD') || !str_ends_with($content,'END:VCARD'))) {
            throw ValidationException::withMessages(['contenu'=>'Utilisez le format vCard proposé.']);
        }
        $d['contenu']=$content;
        if ($d['type']==='WIFI') { $d['nb_scans_max']=0; $d['date_expiration']=null; $d['statut']='ACTIF'; }
        return $d;
    }

    private function status(array $d, int $count): string
    {
        if (($d['statut'] ?? 'ACTIF')==='INACTIF') return 'INACTIF';
        if (($d['nb_scans_max']>0 && $count >= $d['nb_scans_max']) || (!empty($d['date_expiration']) && \Illuminate\Support\Carbon::parse($d['date_expiration'])->isPast())) return 'EXPIRE';
        return 'ACTIF';
    }

    private function design(array $d, ?string $logo): array
    {
        return ['forme'=>$d['forme']??'carre','couleur_points'=>$d['couleur_points'],'couleur_fond'=>$d['couleur_fond'],'cadre'=>$d['cadre'],'logo'=>$logo];
    }

    public function store(Request $request)
    {
        $d=$this->validated($request); $logo=$request->file('logo')?->store('qr-logos','local');
        try {
            $qr=DB::transaction(function() use($request,$d,$logo) {
                $p=Personnalisation::create($this->design($d,$logo));
                do { $code=Str::random(20); } while(QrCode::where('code_court',$code)->exists());
                return QrCode::create(['titre'=>$d['titre'],'type'=>$d['type'],'contenu'=>$d['contenu'],'code_court'=>$code,'nb_scans_max'=>$d['nb_scans_max'],'nb_scans_actuel'=>0,'statut'=>$this->status($d,0),'date_creation'=>now(),'date_expiration'=>$d['date_expiration']??null,'id_user'=>$request->user()->id_user,'id_perso'=>$p->id_perso]);
            });
        } catch(\Throwable $e) { if($logo) Storage::disk('local')->delete($logo); throw $e; }
        return redirect()->route('qr.edit',$qr)->with('status','QR code créé. Vous pouvez le télécharger.');
    }

    public function update(Request $request, QrCode $qr)
    {
        $this->authorizeQr($request,$qr); $d=$this->validated($request,$qr); $newLogo=$request->file('logo')?->store('qr-logos','local'); $oldLogo=null;
        try {
            DB::transaction(function() use($request,$qr,$d,$newLogo,&$oldLogo) {
                $locked=QrCode::whereKey($qr->id)->lockForUpdate()->firstOrFail(); $this->authorizeQr($request,$locked);
                $p=Personnalisation::findOrFail($locked->id_perso); $oldLogo=$p->logo;
                $logo=$newLogo ?: ($request->boolean('remove_logo') ? null : $oldLogo);
                $p->update($this->design($d,$logo));
                $locked->update(['titre'=>$d['titre'],'contenu'=>$d['contenu'],'nb_scans_max'=>$d['nb_scans_max'],'statut'=>$this->status($d,$locked->nb_scans_actuel),'date_expiration'=>$d['date_expiration']??null]);
            });
        } catch(\Throwable $e) { if($newLogo) Storage::disk('local')->delete($newLogo); throw $e; }
        if (($newLogo || $request->boolean('remove_logo')) && $oldLogo && str_starts_with($oldLogo,'qr-logos/')) Storage::disk('local')->delete($oldLogo);
        return redirect()->route('qr.edit',$qr)->with('status','Modifications enregistrées.');
    }

    public function destroy(Request $request, QrCode $qr)
    {
        $this->authorizeQr($request, $qr);
        $request->validate(['confirm_delete' => 'accepted']);

        $logo = DB::transaction(function () use ($request, $qr) {
            $locked = QrCode::whereKey($qr->id)->lockForUpdate()->firstOrFail();
            $this->authorizeQr($request, $locked);
            $perso = Personnalisation::find($locked->id_perso);
            $logo = $perso?->logo;
            // La clé étrangère supprime les scans associés au QR.
            $locked->delete();
            $perso?->delete();
            return $logo;
        });

        if ($logo && preg_match('~^qr-logos/[A-Za-z0-9]+\.(png|jpg|jpeg)$~D', $logo)) {
            try {
                Storage::disk('local')->delete($logo);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('qr.index')->with('status', 'QR code et historique supprimés.');
    }

    public function preview(Request $request, GenerateurQr $generator)
    {
        $d=$request->validate(array_merge($this->designRules(),['logo'=>'nullable|image|mimes:png,jpg,jpeg|max:1024|dimensions:max_width=1000,max_height=1000'])); $this->validateContrast($d);
        $qr=new QrCode(['type'=>'URL','code_court'=>'EXEMPLE-NON-ACTIF']);
        $result=$generator->generer($qr,'svg',new Personnalisation($this->design($d,null)),$request->file('logo')?->getRealPath());
        return response($result->getString(),200,['Content-Type'=>$result->getMimeType(),'Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
