<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ScanLocation
{
    public function locate(Request $request): array
    {
        $ip = $request->ip();
        $ip = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
        $country = null;
        if (config('qrstudio.trust_cf_country')) {
            $cf = strtoupper((string) $request->header('CF-IPCountry'));
            if (preg_match('/^[A-Z]{2}$/D', $cf) && !in_array($cf, ['XX', 'T1'], true)) $country = $cf;
        }
        $fallback = ['country' => $country, 'city' => null];
        $token = config('qrstudio.ipinfo_token');
        if (!$token || !$ip || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $fallback;
        try {
            $geo = Cache::remember('qr-geo:'.hash('sha256', $ip), now()->addHours(12), function () use ($ip, $token) {
                $r = Http::acceptJson()->withToken($token)->connectTimeout(1)->timeout(2)->withoutRedirecting()->get('https://ipinfo.io/'.rawurlencode($ip).'/json');
                if (!$r->successful()) return ['country'=>null,'city'=>null];
                $c = strtoupper((string) $r->json('country'));
                $city = $r->json('city');
                return ['country'=>preg_match('/^[A-Z]{2}$/D',$c)?$c:null, 'city'=>is_string($city)?mb_substr(trim($city),0,80):null];
            });
            return ['country'=>$geo['country']??$country, 'city'=>$geo['city']??null];
        } catch (\Throwable) { return $fallback; }
    }
}
