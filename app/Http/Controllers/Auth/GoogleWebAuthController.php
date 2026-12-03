<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Livewire\Actions\DeleteAccount;
use App\Models\User;
use App\Support\GoogleIdTokenVerifier;
use App\Support\PortalContent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleWebAuthController extends Controller
{
    public function show(Request $request, string $purpose): Response
    {
        $this->authorizePurpose($request->user(), $purpose);

        $nonce = Str::random(48);
        $request->session()->put('auth.web_google.'.$purpose, [
            'nonce' => $nonce,
            'user_id' => $request->user()?->id,
            'expires_at' => now()->addMinutes(5)->getTimestamp(),
        ]);

        return response()->view('auth.google', [
            'purpose' => $purpose,
            'nonce' => $nonce,
            'clientId' => config('services.google.web_client_id'),
        ])->header('Cache-Control', 'no-store');
    }

    public function complete(Request $request, string $purpose, GoogleIdTokenVerifier $verifier, DeleteAccount $deleteAccount): RedirectResponse
    {
        $user = $request->user();
        $this->authorizePurpose($user, $purpose);

        $challenge = $request->session()->pull('auth.web_google.'.$purpose);
        $credential = $request->input('credential');

        if (! is_array($challenge) || $challenge['user_id'] !== $user?->id
            || $challenge['expires_at'] <= now()->getTimestamp() || ! is_string($credential)
            || strlen($credential) < 20 || strlen($credential) > 8192) {
            return $this->failed($purpose, 'Permintaan Google tidak valid atau sudah kedaluwarsa. Silakan coba lagi.');
        }

        try {
            $identity = $verifier->verify($credential, [(string) config('services.google.web_client_id')], $challenge['nonce']);
        } catch (RuntimeException|ConnectionException) {
            return $this->failed($purpose, 'Identitas Google tidak dapat diverifikasi. Silakan coba lagi.');
        }

        if ($purpose === 'login') {
            return $this->login($request, $identity);
        }

        if ($purpose === 'link') {
            return $this->link($user, $identity);
        }

        if (! hash_equals((string) $user->google_sub, $identity['sub'])) {
            return $this->failed('delete', 'Pilih akun Google yang tertaut dengan akun Namabiz ini.');
        }

        $deleteAccount($user);

        return redirect()->route('home');
    }

    /**
     * @param  array{sub: string, email: string, name: ?string, avatar: ?string, email_authoritative: bool}  $identity
     */
    private function login(Request $request, array $identity): RedirectResponse
    {
        $user = User::where('google_sub', $identity['sub'])->first();

        if ($user?->isAdmin()) {
            return $this->failed('login', 'Akun administrator harus masuk dengan email dan kata sandi.');
        }

        if ($user === null) {
            $localUser = User::where('email', $identity['email'])->first();
            if ($localUser?->isAdmin()) {
                return $this->failed('login', 'Akun administrator harus masuk dengan email dan kata sandi.');
            }

            if ($localUser !== null) {
                return $this->failed('login', 'Masuk dengan email dan kata sandi, lalu tautkan Google melalui Profil.');
            }

            if (! $identity['email_authoritative']) {
                return $this->failed('login', 'Daftar dan verifikasi email terlebih dahulu, lalu tautkan akun Google melalui Profil.');
            }

            try {
                $user = new User([
                    'name' => Str::limit($identity['name'] ?? Str::before($identity['email'], '@'), 255, ''),
                    'email' => $identity['email'],
                    'password' => Str::random(48),
                ]);
                $user->forceFill([
                    'google_sub' => $identity['sub'],
                    'has_password' => false,
                    'email_verified_at' => now(),
                ])->save();
            } catch (UniqueConstraintViolationException) {
                return $this->failed('login', 'Akun sudah terdaftar. Silakan coba masuk kembali.');
            }
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * @param  array{sub: string, email: string, name: ?string, avatar: ?string, email_authoritative: bool}  $identity
     */
    private function link(User $user, array $identity): RedirectResponse
    {
        if ($user->email !== $identity['email']) {
            return $this->failed('link', 'Alamat email Google harus sama dengan alamat email akun Namabiz Anda.');
        }

        if (! $identity['email_authoritative'] && ! $user->hasVerifiedEmail()) {
            return $this->failed('link', 'Verifikasi alamat email Namabiz Anda terlebih dahulu.');
        }

        try {
            $updated = User::whereKey($user->id)
                ->where('is_admin', false)
                ->whereNull('google_sub')
                ->where('email', $identity['email'])
                ->update(['google_sub' => $identity['sub']]);
        } catch (UniqueConstraintViolationException) {
            return $this->failed('link', 'Akun Google ini sudah tertaut.');
        }

        if ($updated !== 1) {
            return $this->failed('link', 'Akun Google tidak dapat ditautkan. Buka kembali Profil untuk memeriksa statusnya.');
        }

        return redirect()->route('profile')->with('google_status', 'Akun Google berhasil ditautkan.');
    }

    private function authorizePurpose(?User $user, string $purpose): void
    {
        if ($purpose === 'delete') {
            abort_unless(filled(config('services.google.web_client_id')), 404);
            abort_unless($user !== null && ! $user->has_password && filled($user->google_sub), 403);

            return;
        }

        abort_unless(PortalContent::googleWebLoginAvailable(), 404);

        if ($purpose === 'link') {
            abort_unless($user !== null && ! $user->isAdmin() && $user->has_password && $user->google_sub === null, 403);
        }
    }

    private function failed(string $purpose, string $message): RedirectResponse
    {
        return redirect()->route($purpose === 'login' ? 'login' : 'profile')->with('google_error', $message);
    }
}
