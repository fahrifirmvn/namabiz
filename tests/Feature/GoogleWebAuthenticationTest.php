<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GoogleWebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_ID = 'namabiz-web-test.apps.googleusercontent.com';

    private ?OpenSSLAsymmetricKey $googleSigningKey = null;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('namabiz.features.google_login', true);
        config()->set('services.google.web_client_id', self::CLIENT_ID);
        config()->set('services.google.client_ids', ['mobile-test.apps.googleusercontent.com']);
    }

    public function test_google_login_is_unavailable_without_a_web_client_id(): void
    {
        config()->set('services.google.web_client_id', '');

        $this->get(route('login'))->assertDontSee('Lanjut dengan Google');
        $this->get(route('register'))->assertDontSee('Daftar dengan Google');
        $this->get(route('auth.google'))->assertNotFound();
    }

    public function test_google_buttons_and_alerts_render_on_login_register_and_profile_when_enabled(): void
    {
        $this->withSession(['google_error' => 'Gagal verifikasi Google.'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Lanjut dengan Google')
            ->assertSee(route('auth.google'))
            ->assertSee('Gagal verifikasi Google.');

        $this->withSession(['google_error' => 'Gagal daftar Google.'])
            ->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar dengan Google')
            ->assertSee(route('auth.google'))
            ->assertSee('Gagal daftar Google.');

        $user = User::factory()->create(['has_password' => true, 'google_sub' => null]);
        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Tautkan akun Google')
            ->assertSee(route('auth.google.link'));
    }

    public function test_google_login_creates_only_a_web_session_and_reuses_a_linked_account(): void
    {
        $this->get(route('login'))->assertSee(route('auth.google'))->assertHeaderMissing('Cross-Origin-Opener-Policy');
        $this->withSession(['url.intended' => route('saved.index')]);

        $nonce = $this->startGoogle('login');
        $this->postGoogle('login', ['nonce' => $nonce])->assertRedirect(route('saved.index'));

        $user = User::where('google_sub', 'google-sub-test')->firstOrFail();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertFalse($user->has_password);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->post(route('logout'))->assertRedirect('/');
        $nonce = $this->startGoogle('login');
        $this->postGoogle('login', ['nonce' => $nonce])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseCount('users', 1);
    }

    #[TestWith(['aud', 'mobile-test.apps.googleusercontent.com'])]
    #[TestWith(['nonce', 'incorrect-nonce'])]
    public function test_google_login_rejects_a_wrong_audience_or_nonce(string $claim, string $value): void
    {
        $nonce = $this->startGoogle('login');

        $this->postGoogle('login', array_replace(['nonce' => $nonce], [$claim => $value]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('google_error')
            ->assertSessionMissing('auth.web_google.login');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_login_rejects_an_expired_challenge_without_verifying_the_token(): void
    {
        $this->freezeTime();
        $this->startGoogle('login');
        $this->travel(6)->minutes();
        Http::fake();
        Http::preventStrayRequests();

        $this->post(route('auth.google.login.complete'), ['credential' => str_repeat('a', 25)])
            ->assertRedirect(route('login'))
            ->assertSessionMissing('auth.web_google.login');

        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_google_login_does_not_automatically_link_an_existing_email(): void
    {
        $user = User::factory()->create(['email' => 'buyer@gmail.com']);
        $nonce = $this->startGoogle('login');

        $this->postGoogle('login', ['nonce' => $nonce])->assertRedirect(route('login'))
            ->assertSessionHas('google_error', 'Masuk dengan email dan kata sandi, lalu tautkan Google melalui Profil.');

        $this->assertGuest();
        $this->assertNull($user->fresh()->google_sub);
    }

    public function test_google_cannot_create_an_account_for_a_third_party_email_that_google_does_not_control(): void
    {
        $nonce = $this->startGoogle('login');

        $this->postGoogle('login', ['nonce' => $nonce, 'email' => 'buyer@example.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('google_error');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_linking_requires_password_confirmation_and_a_matching_email(): void
    {
        $user = User::factory()->create(['email' => 'buyer@gmail.com']);
        $this->actingAs($user)->get(route('auth.google.link'))->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => time()]);

        $nonce = $this->startGoogle('link');
        $this->postGoogle('link', ['nonce' => $nonce, 'email' => 'another@gmail.com'])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('google_error');
        $this->assertNull($user->fresh()->google_sub);

        $nonce = $this->startGoogle('link');
        $this->postGoogle('link', ['nonce' => $nonce])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('google_status');

        $this->assertSame('google-sub-test', $user->fresh()->google_sub);
        $this->assertTrue($user->fresh()->has_password);
    }

    public function test_a_linked_account_cannot_use_google_login_after_becoming_an_administrator(): void
    {
        User::factory()->create(['email' => 'buyer@gmail.com', 'google_sub' => 'google-sub-test', 'is_admin' => true]);
        $nonce = $this->startGoogle('login');

        $this->postGoogle('login', ['nonce' => $nonce])->assertRedirect(route('login'))
            ->assertSessionHas('google_error', 'Akun administrator harus masuk dengan email dan kata sandi.');

        $this->assertGuest();
    }

    public function test_a_google_only_account_can_be_deleted_only_with_a_fresh_matching_google_identity(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer@gmail.com',
            'google_sub' => 'google-sub-test',
            'has_password' => false,
        ]);
        $token = $user->createToken('Android');
        $this->actingAs($user)->get(route('profile'))->assertSee(route('auth.google.delete'));

        $nonce = $this->startGoogle('delete');
        $this->postGoogle('delete', ['nonce' => $nonce, 'sub' => 'other-account'])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('google_error');
        $this->assertModelExists($user);

        $this->postGoogle('delete', ['nonce' => $nonce])->assertRedirect(route('profile'));
        $this->assertModelExists($user);

        $nonce = $this->startGoogle('delete');
        $this->postGoogle('delete', ['nonce' => $nonce])->assertRedirect(route('home'));
        $this->assertModelMissing($user);
        $this->assertModelMissing($token->accessToken);
        $this->assertGuest();
    }

    private function startGoogle(string $purpose): string
    {
        $route = $purpose === 'login' ? 'auth.google' : 'auth.google.'.$purpose;

        $this->get(route($route))
            ->assertOk()
            ->assertSee('https://accounts.google.com/gsi/client', false)
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->assertSessionHas('auth.web_google.'.$purpose.'.nonce');

        return session('auth.web_google.'.$purpose.'.nonce');
    }

    /** @param array<string, mixed> $claims */
    private function postGoogle(string $purpose, array $claims): TestResponse
    {
        $keyId = 'google-web-test-key';
        if ($this->googleSigningKey === null) {
            $privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            $this->googleSigningKey = $privateKey;
            $certificate = openssl_csr_sign(openssl_csr_new(['commonName' => 'google-web-test'], $privateKey), null, $privateKey, 1);
            openssl_x509_export($certificate, $certificatePem);

            Http::preventStrayRequests()->fake([
                'https://www.googleapis.com/oauth2/v1/certs' => Http::response([$keyId => $certificatePem]),
            ]);
        }

        $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $header = $encode(json_encode(['alg' => 'RS256', 'kid' => $keyId], JSON_THROW_ON_ERROR));
        $payload = $encode(json_encode(array_replace([
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => 'google-sub-test',
            'email' => 'buyer@gmail.com',
            'email_verified' => true,
            'name' => 'Buyer',
            'exp' => time() + 3600,
        ], $claims), JSON_THROW_ON_ERROR));
        openssl_sign("{$header}.{$payload}", $signature, $this->googleSigningKey, OPENSSL_ALGO_SHA256);

        return $this->post(route('auth.google.'.$purpose.'.complete'), [
            'credential' => "{$header}.{$payload}.".$encode($signature),
        ]);
    }
}
