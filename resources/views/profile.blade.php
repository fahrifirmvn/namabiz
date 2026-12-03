<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-extrabold text-xl text-text-primary leading-tight tracking-tight">
                Profil &amp; Keamanan Akun
            </h2>
            <p class="text-xs text-text-secondary mt-1">
                Kelola informasi profil, alamat email kerja, serta kata sandi akun Anda.
            </p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-google-auth-alert :error="session('google_error')" :status="session('google_status')" />

            <div class="nb-card p-6 sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            <div class="nb-card p-6 sm:p-8">
                <div class="max-w-xl">
                    @if (auth()->user()->has_password)
                        <livewire:profile.update-password-form />
                    @else
                        <h2 class="text-lg font-medium">Kata sandi</h2>
                        <p class="text-sm text-text-muted">Akun ini menggunakan Google. Untuk membuat kata sandi, keluar lalu pilih <strong>Lupa kata sandi</strong> pada halaman masuk.</p>
                    @endif
                </div>
            </div>

            @if (! auth()->user()->isAdmin() && (\App\Support\PortalContent::googleWebLoginAvailable() || auth()->user()->google_sub))
                <div class="nb-card p-6 sm:p-8 space-y-3">
                    <h2 class="text-lg font-medium">Akun Google</h2>
                    @if (auth()->user()->google_sub)
                        <p class="text-sm text-text-muted">Akun Google sudah tertaut.</p>
                    @else
                        <p class="text-sm text-text-muted">Tautkan akun Google dengan alamat email yang sama agar Anda bisa masuk lebih cepat.</p>
                        <x-google-auth-button :href="route('auth.google.link')" label="Tautkan akun Google" class="sm:w-auto" />
                    @endif
                </div>
            @endif

            <div class="nb-card p-6 sm:p-8">
                <div class="max-w-xl">
                    @if (auth()->user()->has_password)
                        <livewire:profile.delete-user-form />
                    @else
                        <section class="space-y-3">
                            <h2 class="text-lg font-medium">Hapus Akun</h2>
                            @if (filled(config('services.google.web_client_id')) && auth()->user()->google_sub)
                                <p class="text-sm text-text-muted">Konfirmasi dengan akun Google yang tertaut sebelum menghapus akun.</p>
                                <a href="{{ route('auth.google.delete') }}" class="nb-secondary">Lanjutkan ke konfirmasi penghapusan</a>
                            @else
                                <p class="text-sm text-text-muted">Konfirmasi Google tidak tersedia. Buat kata sandi melalui pemulihan akun untuk melanjutkan penghapusan.</p>
                            @endif
                        </section>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
