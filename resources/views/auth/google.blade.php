@php
    $pageTitle = match ($purpose) {
        'link' => 'Tautkan Akun Google',
        'delete' => 'Konfirmasi Hapus Akun',
        default => 'Masuk dengan Google',
    };
@endphp

<x-guest-layout :title="$pageTitle">
    <div class="space-y-6">
        <div>
            <h1 class="text-[26px] leading-8 font-bold text-text-primary tracking-tight">{{ $pageTitle }}</h1>
            <p class="text-sm text-text-muted mt-3">
                @if ($purpose === 'delete')
                    Pilih akun Google yang tertaut. Setelah identitas Anda dikonfirmasi, akun dan simpanan akan dihapus permanen.
                @elseif ($purpose === 'link')
                    Pilih akun Google dengan alamat email yang sama dengan akun Namabiz Anda.
                @else
                    Pilih akun Google untuk masuk atau membuat akun Namabiz.
                @endif
            </p>
        </div>

        <form id="google-auth-form" method="POST" action="{{ route('auth.google.'.$purpose.'.complete') }}">
            @csrf
            <input type="hidden" name="credential">
        </form>

        <div class="nb-card bg-surface p-5 space-y-3">
            <div id="google-auth-button" class="flex justify-center min-h-[44px]"></div>

            <div id="google-auth-loading" class="hidden items-center justify-center gap-2.5 py-2 text-sm font-medium text-text-secondary" role="status" aria-live="polite">
                <svg class="animate-spin h-4 w-4 text-brand-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span>Memverifikasi akun Google...</span>
            </div>

            <p id="google-auth-unavailable" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
                Layanan Google tidak dapat dimuat. Pastikan koneksi stabil atau nonaktifkan pemblokir skrip, lalu muat ulang halaman.
            </p>
            <noscript>
                <p class="text-sm text-text-muted">Aktifkan JavaScript untuk melanjutkan dengan Google.</p>
            </noscript>
        </div>

        <a href="{{ route($purpose === 'login' ? 'login' : 'profile') }}" class="nb-ghost w-full">Kembali</a>
    </div>

    <script>
        (() => {
            const form = document.getElementById('google-auth-form');
            const button = document.getElementById('google-auth-button');
            const loading = document.getElementById('google-auth-loading');
            const unavailable = document.getElementById('google-auth-unavailable');
            const showUnavailable = () => unavailable.classList.remove('hidden');
            const renderButton = () => {
                if (!form.isConnected) {
                    return;
                }
                if (!window.google?.accounts?.id) {
                    showUnavailable();
                    return;
                }

                google.accounts.id.initialize({
                    client_id: @js($clientId),
                    nonce: @js($nonce),
                    auto_select: false,
                    callback: ({ credential }) => {
                        if (form.isConnected && credential && !form.elements.credential.value) {
                            button.classList.remove('flex');
                            button.classList.add('hidden');
                            loading.classList.remove('hidden');
                            loading.classList.add('flex');
                            form.elements.credential.value = credential;
                            form.requestSubmit();
                        }
                    }
                });
                const buttonWidth = Math.min(360, Math.max(240, Math.floor(button.clientWidth || 320)));
                google.accounts.id.renderButton(button, {
                    theme: 'outline',
                    size: 'large',
                    shape: 'rectangular',
                    logo_alignment: 'left',
                    width: buttonWidth,
                    locale: 'id',
                });
            };

            if (window.google?.accounts?.id) {
                renderButton();
            } else {
                const sdk = document.createElement('script');
                sdk.src = 'https://accounts.google.com/gsi/client';
                sdk.addEventListener('load', renderButton, { once: true });
                sdk.addEventListener('error', showUnavailable, { once: true });
                document.head.append(sdk);
            }
        })();
    </script>
</x-guest-layout>
