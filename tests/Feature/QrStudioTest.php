<?php
namespace Tests\Feature;

use App\Models\QrCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Run only against a separately migrated MySQL database ending in _test. */
class QrStudioTest extends TestCase
{
    private bool $started = false;
    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'mysql' || !str_ends_with((string)config('database.connections.mysql.database'),'_test')) {
            $this->markTestSkipped('Configure a dedicated, migrated MySQL database ending in _test.');
        }
        DB::beginTransaction(); $this->started=true;
        config(['qrstudio.ipinfo_token'=>null,'qrstudio.trust_cf_country'=>false]);
    }
    protected function tearDown(): void
    {
        if ($this->started) DB::rollBack();
        parent::tearDown();
    }
    private function member(): User
    {
        $u=new User();$u->nom='QR Test';$u->email=Str::uuid().'@example.test';$u->mot_de_passe='TestPass123!';$u->role='UTILISATEUR';$u->save();return $u;
    }
    private function payload(array $extra=[]): array
    { return array_replace(['titre'=>'Projet AATW','type'=>'URL','contenu'=>'https://example.com','nb_scans_max'=>2,'statut'=>'ACTIF','couleur_points'=>'#000000','couleur_fond'=>'#FFFFFF','forme'=>'carre','cadre'=>'standard'],$extra); }
    private function createQr(User $user,array $extra=[]): QrCode
    {
        $this->actingAs($user)->post(route('qr.store'),$this->payload($extra))->assertRedirect()->assertSessionHasNoErrors();
        return QrCode::where('id_user',$user->id_user)->latest('id')->firstOrFail();
    }
    public function test_registration_without_email_confirmation(): void
    {
        if (config('qrstudio.require_email_verification')) {
            $this->markTestSkipped('This scenario expects the default email verification policy.');
        }
        Notification::fake();
        $email = Str::uuid().'@example.test';
        $this->post(route('register'), [
            'nom'=>'Nouveau compte', 'email'=>$email,
            'password'=>'TestPass123!', 'password_confirmation'=>'TestPass123!',
        ])->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertDatabaseHas('utilisateur', ['email'=>$email, 'role'=>'UTILISATEUR', 'email_verified_at'=>null]);
        Notification::assertNothingSent();
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_admin_supervision_is_restricted_and_wifi_download_is_private(): void
    {
        $member = $this->member();
        $wifi = $this->createQr($member, ['type'=>'WIFI', 'contenu'=>'WIFI:T:WPA;S:Test;P:secret123;;']);
        $this->get(route('admin.home'))->assertForbidden();
        $admin = $this->member();
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
        $this->actingAs($admin)->get(route('admin.home'))->assertOk()->assertSee('Supervision de la plateforme')->assertDontSee('secret123');
        $this->get(route('qr.image', [$wifi->code_court,'svg']))->assertForbidden();
    }

    public function test_creation_editing_and_ownership(): void
    {
        $a=$this->member();$b=$this->member();$qr=$this->createQr($a);
        $this->actingAs($a)->get(route('qr.index'))->assertOk()->assertSee('Projet AATW');
        $this->put(route('qr.update',$qr),$this->payload(['contenu'=>'https://example.org','nb_scans_max'=>7]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('https://example.org',$qr->fresh()->contenu);
        $this->assertSame($qr->code_court,$qr->fresh()->code_court);
        $this->actingAs($b)->get(route('qr.edit',$qr))->assertForbidden();
        $this->put(route('qr.update',$qr),$this->payload())->assertForbidden();
        $this->get(route('qr.image',[$qr->code_court,'svg']))->assertForbidden();
        $this->getJson('/dashboard/stats/summary?qr_id='.$qr->id)->assertForbidden();
    }
    public function test_quota_boundary_and_increase(): void
    {
        $a=$this->member();$qr=$this->createQr($a);
        $url=route('qr.redirect',$qr->code_court);
        $this->get($url)->assertRedirect('https://example.com');
        $this->assertSame(1,$qr->fresh()->nb_scans_actuel);
        $this->assertSame('ACTIF',$qr->fresh()->statut);
        $this->get($url)->assertRedirect('https://example.com');
        $this->assertSame(2,$qr->fresh()->nb_scans_actuel);
        $this->assertSame('EXPIRE',$qr->fresh()->statut);
        $this->get($url)->assertStatus(410);
        $this->assertSame(2,$qr->fresh()->nb_scans_actuel);
        $this->put(route('qr.update',$qr),$this->payload(['nb_scans_max'=>3]))->assertRedirect()->assertSessionHasNoErrors();
        $this->get($url)->assertRedirect('https://example.com');
        $this->assertSame(3,$qr->fresh()->nb_scans_actuel);
        $this->getJson('/dashboard/stats/summary?qr_id='.$qr->id)->assertOk()->assertJson(['valides'=>3,'bloques'=>1]);
    }
    public function test_deactivation_and_expiry(): void
    {
        $a=$this->member();$qr=$this->createQr($a,['statut'=>'INACTIF']);$url=route('qr.redirect',$qr->code_court);
        $this->get($url)->assertStatus(410);
        $this->put(route('qr.update',$qr),$this->payload(['date_expiration'=>now()->subDay()->format('Y-m-d H:i:s')]))->assertRedirect();
        $this->get($url)->assertStatus(410);$this->assertSame(0,$qr->fresh()->nb_scans_actuel);
    }
    public function test_static_wifi_is_not_publicly_exposed_by_short_url(): void
    {
        $a=$this->member();$qr=$this->createQr($a,['type'=>'WIFI','contenu'=>'WIFI:T:WPA;S:Test;P:secret123;;']);
        $this->assertSame(0,$qr->nb_scans_max);$this->get(route('qr.redirect',$qr->code_court))->assertNotFound();
    }
    public function test_delete_requires_owner_and_confirmation(): void
    {
        $a = $this->member();
        $b = $this->member();
        $qr = $this->createQr($a);
        $this->get(route('qr.redirect', $qr->code_court))->assertRedirect();
        $this->actingAs($b)->delete(route('qr.destroy', $qr), ['confirm_delete' => 1])->assertForbidden();
        $this->actingAs($a)->delete(route('qr.destroy', $qr))->assertSessionHasErrors('confirm_delete');
        $this->delete(route('qr.destroy', $qr), ['confirm_delete' => 1])->assertRedirect(route('qr.index'));
        $this->assertDatabaseMissing('qr_codes', ['id' => $qr->id]);
        $this->assertDatabaseMissing('scans', ['qr_id' => $qr->id]);
        $this->assertDatabaseMissing('personnalisation', ['id_perso' => $qr->id_perso]);
        $this->get(route('qr.redirect', $qr->code_court))->assertNotFound();
    }

    public function test_validation_and_svg_shapes(): void
    {
        $a=$this->member();$this->actingAs($a)->post(route('qr.store'),$this->payload(['contenu'=>'javascript:alert(1)']))->assertSessionHasErrors('contenu');
        $this->post(route('qr.store'),$this->payload(['couleur_points'=>'#FFFFFF']))->assertSessionHasErrors('couleur_points');
        $qr=$this->createQr($a,['forme'=>'points']);$response=$this->get(route('qr.image',[$qr->code_court,'svg']));
        $response->assertOk()->assertHeader('Content-Type','image/svg+xml');$response->assertSee('<circle',false);
        if (extension_loaded('gd')) {
            $this->get(route('qr.image',[$qr->code_court,'png']))->assertOk()->assertHeader('Content-Type','image/png');
            $this->get(route('qr.image',[$qr->code_court,'pdf']))->assertOk()->assertHeader('Content-Type','application/pdf');
        }
    }
    public function test_geolocation_history_and_stats_use_same_filter(): void
    {
        $a=$this->member();$qr=$this->createQr($a);
        config(['qrstudio.ipinfo_token'=>'test-only']);Http::fake(['https://ipinfo.io/*'=>Http::response(['country'=>'BJ','city'=>'Cotonou'],200)]);Http::preventStrayRequests();
        $this->withServerVariables(['REMOTE_ADDR'=>'8.8.8.8'])->get(route('qr.redirect',$qr->code_court))->assertRedirect();
        $this->assertDatabaseHas('scans',['qr_id'=>$qr->id,'ip_address'=>'8.8.8.8','country'=>'BJ','city'=>'Cotonou']);
        $query='?qr_id='.$qr->id.'&country=BJ&city=Cotonou&ip=8.8.8.8';
        $this->getJson('/dashboard/scans'.$query)->assertOk()->assertJsonPath('total',1);
        $this->getJson('/dashboard/stats/summary'.$query)->assertOk()->assertJson(['valides'=>1,'bloques'=>0]);
        $this->getJson('/dashboard/stats/by-zone'.$query)->assertOk()->assertJsonFragment(['zone'=>'BJ']);
        $this->get('/dashboard/scans/export'.$query.'&format=csv')->assertOk();
    }
}
