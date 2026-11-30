@php
    $activeTab = request('tab');
    $activeTab = in_array($activeTab, ['kemampuan', 'sertifikasi', 'dokumen'], true) ? $activeTab : 'ringkasan';

    $seoDescription = \Illuminate\Support\Str::limit(
        trim(strip_tags((string) ($supplier->tagline ?: $supplier->description ?: $supplier->about ?: $supplier->name.' — '.\App\Support\SupplierFormat::category($supplier->industry_category)))),
        155
    );
    $seoOgImage = $supplier->logo && ! str_contains($supplier->logo, 'placeholder')
        ? (str_starts_with($supplier->logo, 'http') ? $supplier->logo : asset('storage/'.$supplier->logo))
        : null;
@endphp
<x-app-layout
    :title="$supplier->name"
    :description="$seoDescription"
    :canonical="route('suppliers.show', $supplier->slug)"
    :og-image="$seoOgImage"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{ activeTab: '{{ $activeTab }}' }">
        <!-- Breadcrumbs -->
        <nav class="text-xs text-gray-500 mb-6 flex items-center gap-2">
            <a href="{{ route('discover.index') }}" class="hover:text-gray-900">Jelajahi</a>
            <span>/</span>
            <a href="{{ route('discover.index', ['category' => $supplier->industry_category]) }}" class="hover:text-gray-900">{{ \App\Support\SupplierFormat::category($supplier->industry_category) }}</a>
            <span>/</span>
            <span class="font-semibold text-gray-900 truncate max-w-xs">{{ $supplier->name }}</span>
        </nav>

        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
                <x-heroicon-s-check-circle class="w-5 h-5 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Top Profile Header Card -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs mb-8">
            @if($supplier->cover_image)
                <div class="-mx-6 -mt-6 sm:-mx-8 sm:-mt-8 mb-6 h-40 sm:h-52 overflow-hidden rounded-t-2xl border-b border-gray-200 bg-slate-100">
                    <img src="{{ str_starts_with($supplier->cover_image, 'http') ? $supplier->cover_image : asset('storage/' . $supplier->cover_image) }}"
                         alt="Fasilitas {{ $supplier->name }}"
                         class="w-full h-full object-cover" />
                </div>
            @endif
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <!-- Left: Logo & Info -->
                <div class="flex items-start sm:items-center gap-4 sm:gap-5 min-w-0">
                    @php
                        $hasLogo = $supplier->logo && ! str_contains($supplier->logo, 'placeholder');
                    @endphp
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl flex items-center justify-center shrink-0 shadow-sm overflow-hidden {{ $hasLogo ? 'bg-white border border-gray-200 p-2' : 'bg-black text-white font-extrabold text-2xl' }}">
                        @if($hasLogo)
                            <img src="{{ str_starts_with($supplier->logo, 'http') ? $supplier->logo : asset('storage/' . $supplier->logo) }}"
                                 alt="{{ $supplier->name }}"
                                 class="w-full h-full object-contain" />
                        @else
                            {{ strtoupper(substr($supplier->name, 0, 2)) }}
                        @endif
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                                {{ $supplier->name }}
                            </h1>
                            @if($supplier->is_verified)
                                <x-ui.verified />
                            @endif
                        </div>

                        <p class="text-xs sm:text-sm text-gray-600 mt-1">
                            {{ \App\Support\SupplierFormat::category($supplier->industry_category) }} &bull; {{ $supplier->city ? $supplier->city . ', ' : '' }}{{ $supplier->country }}
                        </p>

                        <!-- Metadata Badges -->
                        <div class="flex flex-wrap items-center gap-3 sm:gap-4 mt-3 text-xs text-gray-500">
                            @if($supplier->founded_year)
                                <span class="inline-flex items-center gap-1.5">
                                    <x-heroicon-o-calendar class="w-4 h-4 text-gray-400" /> Berdiri {{ $supplier->founded_year }}
                                </span>
                            @endif
                            @if($supplier->company_size)
                                <span class="inline-flex items-center gap-1.5">
                                    <x-heroicon-o-user-group class="w-4 h-4 text-gray-400" /> {{ \App\Support\SupplierFormat::text($supplier->company_size) }}
                                </span>
                            @endif
                            @if($supplier->safe_website_url)
                                @php
                                    $websiteUrl = $supplier->safe_website_url;
                                @endphp
                                <a href="{{ $websiteUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-gray-700 hover:text-black underline underline-offset-2">
                                    <x-heroicon-o-globe-alt class="w-4 h-4 text-gray-400" /> {{ parse_url($websiteUrl, PHP_URL_HOST) ?? $supplier->website }}
                                </a>
                            @endif
                            @if($supplier->whatsapp)
                                <a href="{{ $supplier->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-emerald-700 hover:text-emerald-800 font-medium">
                                    <x-heroicon-o-chat-bubble-left-ellipsis class="w-4 h-4 text-emerald-600" /> {{ $supplier->whatsapp }}
                                </a>
                            @endif
                            @if($supplier->email)
                                <a href="mailto:{{ $supplier->email }}" class="inline-flex items-center gap-1 text-gray-700 hover:text-black">
                                    <x-heroicon-o-envelope class="w-4 h-4 text-gray-400" /> {{ $supplier->email }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Right Action Buttons -->
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 shrink-0">
                    @if($supplier->whatsapp_url)
                        <a href="{{ $supplier->whatsapp_url }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs rounded-xl shadow-xs transition inline-flex items-center gap-2">
                            <x-heroicon-o-chat-bubble-left-ellipsis class="w-4 h-4" />
                            <span>WhatsApp</span>
                        </a>
                    @endif

                    @if($supplier->email)
                    <a href="mailto:{{ $supplier->email }}"
                       class="px-4 py-2.5 bg-black hover:bg-gray-800 text-white font-medium text-xs rounded-xl shadow-xs transition inline-flex items-center gap-2">
                        <x-heroicon-o-envelope class="w-4 h-4" />
                        <span>Kirim Email</span>
                    </a>
                    @endif

                    @auth
                        <form method="POST" action="{{ route('suppliers.save', $supplier) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2.5 border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-medium text-xs rounded-xl transition inline-flex items-center gap-1.5">
                                <x-heroicon-o-bookmark class="w-4 h-4 {{ $isSaved ? 'text-black fill-black' : 'text-gray-500' }}" />
                                <span>{{ $isSaved ? 'Tersimpan' : 'Simpan' }}</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2.5 border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-medium text-xs rounded-xl transition inline-flex items-center gap-1.5">
                            <x-heroicon-o-bookmark class="w-4 h-4 text-gray-500" />
                            <span>Simpan</span>
                        </a>
                    @endauth

                    <a href="{{ route('compare.index', ['suppliers' => [$supplier->id]]) }}" class="px-4 py-2.5 border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-medium text-xs rounded-xl transition inline-flex items-center gap-1.5">
                        <x-heroicon-o-scale class="w-4 h-4 text-gray-500" />
                        <span>Tambah ke perbandingan</span>
                    </a>
                </div>
            </div>

            <!-- Tab Navigation Bar -->
            <div class="mt-8 border-t border-gray-100 flex items-center gap-6 sm:gap-8 text-sm font-medium overflow-x-auto">
                <button type="button" @click="activeTab = 'ringkasan'"
                        :class="activeTab === 'ringkasan' ? 'border-b-2 border-gray-900 font-bold text-gray-900' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-900'"
                        class="pt-4 pb-3 whitespace-nowrap transition-colors nb-focus-ring">
                    Ringkasan
                </button>
                <button type="button" @click="activeTab = 'kemampuan'"
                        :class="activeTab === 'kemampuan' ? 'border-b-2 border-gray-900 font-bold text-gray-900' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-900'"
                        class="pt-4 pb-3 whitespace-nowrap transition-colors nb-focus-ring">
                    Kemampuan
                </button>
                <button type="button" @click="activeTab = 'sertifikasi'"
                        :class="activeTab === 'sertifikasi' ? 'border-b-2 border-gray-900 font-bold text-gray-900' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-900'"
                        class="pt-4 pb-3 whitespace-nowrap transition-colors nb-focus-ring">
                    Sertifikasi
                </button>
                <button type="button" @click="activeTab = 'dokumen'"
                        :class="activeTab === 'dokumen' ? 'border-b-2 border-gray-900 font-bold text-gray-900' : 'border-b-2 border-transparent text-gray-500 hover:text-gray-900'"
                        class="pt-4 pb-3 whitespace-nowrap transition-colors nb-focus-ring">
                    Dokumen
                </button>
            </div>
        </div>

        <!-- 2 Column Layout (Content & Sidebar) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            <!-- Left Main Column (2 spans) -->
            <div class="lg:col-span-2 space-y-8">
                <!-- 1. Tentang (About) -->
                <div x-show="['ringkasan', 'kemampuan'].includes(activeTab)" class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Tentang</h2>
                    <div class="text-sm text-gray-700 leading-relaxed space-y-3">
                        <p>{{ $supplier->about ?: ($supplier->description ?: 'Pemasok terpercaya terdaftar di jaringan Namabiz dengan spesialisasi industri dan sertifikasi resmi.') }}</p>
                    </div>
                </div>

                <!-- 2. Kemampuan Inti -->
                <div x-show="['ringkasan', 'kemampuan'].includes(activeTab)" class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Kemampuan inti</h2>
                    <div class="flex flex-wrap gap-2">
                        @forelse($supplier->tags ?? [] as $tag)
                            <span class="px-3.5 py-1.5 rounded-lg bg-gray-100 text-xs font-medium text-gray-800">
                                {{ \App\Support\SupplierFormat::tag($tag) }}
                            </span>
                        @empty
                            <span class="text-xs text-gray-500">Belum ada tag spesialisasi khusus.</span>
                        @endforelse
                    </div>
                </div>

                <!-- 3. Kapabilitas Operasional (Paywalled for non-premium) -->
                <div x-show="['ringkasan', 'kemampuan'].includes(activeTab)" class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs relative">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-bold text-gray-900">Kapabilitas operasional</h2>
                        @unless(auth()->user()?->isPremium())
                            <span class="inline-flex items-center gap-1 text-2xs font-bold text-gray-700 bg-gray-100 px-2.5 py-1 rounded-full uppercase tracking-wider">
                                <x-heroicon-s-lock-closed class="w-3.5 h-3.5 text-gray-500" /> AKSES PREMIUM
                            </span>
                        @endunless
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 tabular-nums">
                        <!-- Kapasitas Produksi -->
                        <div class="rounded-xl p-4 border {{ auth()->user()?->isPremium() ? 'bg-surface border-gray-100' : 'bg-surface/90 border-gray-200/80 nb-striped-locked' }}">
                            <span class="text-2xs text-gray-400 font-semibold uppercase">Kapasitas produksi</span>
                            @if(auth()->user()?->isPremium())
                                <p class="text-xl font-extrabold text-gray-900 mt-1">{{ \App\Support\SupplierFormat::capacity($supplier->production_capacity) }}</p>
                            @else
                                <div class="mt-2 filter blur-xs select-none">
                                    <p class="text-xl font-bold text-gray-400">2,5 juta</p>
                                </div>
                                <span class="text-2xs text-amber-700 font-medium">Terkunci</span>
                            @endif
                        </div>

                        <!-- MOQ -->
                        <div class="rounded-xl p-4 border {{ auth()->user()?->isPremium() ? 'bg-surface border-gray-100' : 'bg-surface/90 border-gray-200/80 nb-striped-locked' }}">
                            <span class="text-2xs text-gray-400 font-semibold uppercase">MOQ (Pesanan Min)</span>
                            @if(auth()->user()?->isPremium())
                                <p class="text-xl font-extrabold text-gray-900 mt-1">{{ \App\Support\SupplierFormat::moq($supplier->moq) }}</p>
                            @else
                                <div class="mt-2 filter blur-xs select-none">
                                    <p class="text-xl font-bold text-gray-400">10.000</p>
                                </div>
                                <span class="text-2xs text-amber-700 font-medium">Terkunci</span>
                            @endif
                        </div>

                        <!-- Lead Time -->
                        <div class="rounded-xl p-4 border {{ auth()->user()?->isPremium() ? 'bg-surface border-gray-100' : 'bg-surface/90 border-gray-200/80 nb-striped-locked' }}">
                            <span class="text-2xs text-gray-400 font-semibold uppercase">Lead time standar</span>
                            @if(auth()->user()?->isPremium())
                                <p class="text-xl font-extrabold text-gray-900 mt-1">{{ \App\Support\SupplierFormat::leadTime($supplier->avg_lead_time) }}</p>
                            @else
                                <div class="mt-2 filter blur-xs select-none">
                                    <p class="text-xl font-bold text-gray-400">4-6</p>
                                </div>
                                <span class="text-2xs text-amber-700 font-medium">Terkunci</span>
                            @endif
                        </div>

                        <!-- Fasilitas / Jejak Karbon -->
                        <div class="rounded-xl p-4 border {{ auth()->user()?->isPremium() ? 'bg-surface border-gray-100' : 'bg-surface/90 border-gray-200/80 nb-striped-locked' }}">
                            <span class="text-2xs text-gray-400 font-semibold uppercase">Audit Jejak Karbon</span>
                            @if(auth()->user()?->isPremium())
                                <p class="text-sm font-bold text-gray-900 mt-1">{{ $supplier->carbon_footprint_report ?? 'Belum tersedia' }}</p>
                            @else
                                <div class="mt-2 filter blur-xs select-none">
                                    <p class="text-sm font-bold text-gray-400">Tersedia Audit</p>
                                </div>
                                <span class="text-2xs text-amber-700 font-medium">Terkunci</span>
                            @endif
                        </div>
                    </div>

                    @unless(auth()->user()?->isPremium())
                        <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-2.5 text-xs text-amber-900">
                                <x-heroicon-s-lock-open class="w-4 h-4 text-amber-700 shrink-0" />
                                <span>Buka data operasional penuh untuk verifikasi kapasitas fisik &amp; batas minimum order.</span>
                            </div>
                            <a href="{{ route('upgrade') }}" class="px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-black shrink-0 nb-focus-ring">
                                Upgrade
                            </a>
                        </div>
                    @endunless
                </div>

                <!-- 4. Sertifikasi Terakreditasi -->
                <div x-show="['ringkasan', 'sertifikasi'].includes(activeTab)" class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-bold text-gray-900">Sertifikasi</h2>
                        <span class="text-xs text-gray-500">{{ $supplier->certifications->count() }} terakreditasi</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @forelse($supplier->certifications as $cert)
                            <div class="p-4 rounded-xl bg-surface border border-gray-200">
                                <div class="flex items-center gap-2 mb-2 text-emerald-700">
                                    <x-heroicon-s-check-circle class="w-4 h-4" />
                                    <span class="text-xs font-bold uppercase">{{ $cert->status ?? 'Verified' }}</span>
                                </div>
                                <h4 class="font-bold text-sm text-gray-900">{{ $cert->certification?->name ?? 'ISO Certified' }}</h4>
                                <p class="text-2xs text-gray-500 mt-0.5">{{ $cert->certification?->category ?? 'Standar Mutu Internasional' }}</p>
                            </div>
                        @empty
                            <div class="col-span-full py-6 text-center text-xs text-gray-400 bg-surface rounded-xl border border-dashed border-gray-200">
                                Belum ada sertifikasi yang tercatat untuk pemasok ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- 5. Dokumen Tab Content -->
                <div x-show="activeTab === 'dokumen'" class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-xs">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Pustaka Dokumen & Brosur Teknis</h2>
                            <p class="text-xs text-gray-500 mt-1">Katalog produk, spesifikasi material, dan sertifikat tervalidasi pemasok.</p>
                        </div>
                        <span class="text-xs font-semibold bg-gray-100 text-gray-700 px-3 py-1 rounded-full">
                            {{ $supplier->documents->count() }} Dokumen
                        </span>
                    </div>

                    <div class="space-y-3">
                        @forelse($supplier->documents as $doc)
                            <div class="flex items-center justify-between p-4 rounded-xl bg-surface hover:bg-white border border-gray-200 hover:border-gray-300 hover:shadow-2xs transition-all">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-white border border-gray-200/80 flex items-center justify-center shrink-0">
                                        <x-heroicon-o-document-text class="w-5 h-5 text-gray-600" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-900 truncate">{{ $doc->title }}</p>
                                        <p class="text-2xs text-gray-500 uppercase mt-0.5">{{ $doc->type ?? 'PDF' }} &bull; Dokumen Resmi</p>
                                    </div>
                                </div>
                                <div class="shrink-0 ml-4">
                                    @if(!$doc->is_premium || auth()->user()?->isPremium())
                                        <a href="{{ route('documents.download', $doc) }}" class="px-4 py-2 bg-gray-900 hover:bg-black text-white rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 transition nb-focus-ring">
                                            <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                            <span>Unduh</span>
                                        </a>
                                    @else
                                        <a href="{{ route('upgrade') }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 transition nb-focus-ring">
                                            <x-heroicon-s-lock-closed class="w-4 h-4" />
                                            <span>Buka Akses</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8 text-gray-400 text-xs">
                                Belum ada dokumen publik yang diunggah oleh pemasok ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right Sidebar Column -->
            <aside class="space-y-6 lg:sticky lg:top-24">
                <!-- Status Paket Pengguna Widget -->
                <div class="nb-card p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl {{ auth()->user()?->isPremium() ? 'bg-amber-100 text-amber-900' : 'bg-surface-subtle text-gray-700 border border-gray-200/70' }} flex items-center justify-center shrink-0">
                                <x-heroicon-s-shield-check class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-sm text-gray-900 truncate">
                                    {{ auth()->user()?->isPremium() ? 'Akses Premium Aktif' : 'Paket Gratis' }}
                                </h3>
                                <p class="text-2xs text-gray-500 truncate">
                                    {{ auth()->user()?->isPremium() ? 'Visibilitas data tidak terbatas' : 'Metrik operasional terkunci' }}
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('upgrade') }}" class="text-xs font-semibold text-gray-900 hover:text-brand-700 hover:underline shrink-0 nb-focus-ring rounded">
                            {{ auth()->user()?->isPremium() ? 'Kelola' : 'Upgrade' }}
                        </a>
                    </div>
                </div>

                <!-- Pustaka Dokumen Widget -->
                <div class="nb-card p-6">
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
                        <h3 class="font-bold text-sm text-gray-900">Dokumen</h3>
                        <span class="text-2xs font-semibold bg-brand-50 border border-brand-200 text-brand-800 px-2.5 py-0.5 rounded-full">
                            Terverifikasi
                        </span>
                    </div>

                    <div class="space-y-3">
                        @forelse($supplier->documents as $doc)
                            <div class="flex items-center justify-between p-2.5 rounded-xl hover:bg-surface transition border border-gray-100">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-heroicon-o-document-text class="w-5 h-5 text-gray-400 shrink-0" />
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-gray-900 truncate">{{ $doc->title }}</p>
                                        <p class="text-2xs text-gray-400 uppercase">{{ $doc->type ?? 'PDF' }} &bull; Dokumen Resmi</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if(!$doc->is_premium || auth()->user()?->isPremium())
                                        <a href="{{ route('documents.download', $doc) }}" class="p-1.5 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-100 transition nb-focus-ring" title="Unduh berkas">
                                            <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                        </a>
                                    @else
                                        <button type="button" x-on:click="Livewire.dispatch('open-premium-modal', { documentTitle: @js($doc->title) })" class="p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition nb-focus-ring" title="Terkunci untuk akun Premium">
                                            <x-heroicon-s-lock-closed class="w-4 h-4" />
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400">Belum ada dokumen publik yang diunggah.</p>
                        @endforelse
                    </div>

                    <p class="text-2xs text-gray-400 mt-4 text-center tabular-nums">{{ $supplier->documents->count() }} dokumen tervalidasi tersedia</p>
                </div>

                <!-- Kantor Pusat / Map Widget -->
                <div class="nb-card p-6">
                    <h3 class="font-bold text-sm text-gray-900 mb-4">Kantor pusat &amp; pabrik</h3>
                    <div class="relative w-full h-36 bg-surface rounded-xl overflow-hidden border border-gray-200 nb-grid-bg flex items-center justify-center">
                        <div class="w-10 h-10 rounded-full bg-gray-900 text-white flex items-center justify-center shadow-card ring-4 ring-brand-500/20">
                            <x-heroicon-s-map-pin class="w-5 h-5 text-emerald-400" />
                        </div>
                    </div>
                    <p class="text-xs text-gray-600 mt-3 leading-relaxed">
                        {{ $supplier->city ? $supplier->city . ', ' : '' }}{{ $supplier->country }}
                    </p>
                    @php
                        $mapsQuery = urlencode($supplier->name . ' ' . $supplier->city . ' ' . $supplier->country);
                    @endphp
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $mapsQuery }}" target="_blank" rel="noopener noreferrer" class="mt-2 text-xs font-semibold text-gray-900 hover:text-brand-700 hover:underline inline-flex items-center gap-1 nb-focus-ring rounded">
                        Buka di peta <x-heroicon-m-arrow-top-right-on-square class="w-3.5 h-3.5" />
                    </a>
                </div>
            </aside>
        </div>

        <!-- Bottom: Pemasok Serupa -->
        @if(isset($similarSuppliers) && $similarSuppliers->isNotEmpty())
            <div class="mt-16 pt-12 border-t border-gray-200">
                <div class="flex items-center justify-between mb-8 gap-4">
                    <h2 class="text-xl font-bold text-gray-900">Pemasok serupa</h2>
                    <a href="{{ route('discover.index', ['category' => $supplier->industry_category]) }}" class="text-xs font-semibold text-gray-900 hover:text-brand-700 hover:underline shrink-0">
                        Lihat semua {{ strtolower($supplier->industry_category) }} &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($similarSuppliers as $sim)
                        <div class="nb-card-interactive p-5 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start gap-3">
                                    <x-ui.avatar size="sm" :name="$sim->name" :logo="$sim->logo" />
                                    <div class="min-w-0">
                                        <h3 class="font-bold text-sm text-gray-900 truncate">
                                            <a href="{{ route('suppliers.show', $sim->slug) }}" class="hover:underline nb-focus-ring rounded">{{ $sim->name }}</a>
                                        </h3>
                                        <p class="text-2xs text-gray-500 mt-0.5 truncate">{{ $sim->city ? $sim->city . ', ' : '' }}{{ $sim->country }}</p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-1.5 mt-3">
                                    @foreach(array_slice($sim->tags ?? [], 0, 2) as $tag)
                                        <x-ui.chip class="h-5 text-[11px]">{{ $tag }}</x-ui.chip>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs tabular-nums">
                                <span class="text-gray-500 text-2xs">MOQ: {{ \App\Support\SupplierFormat::moq($sim->moq) }}</span>
                                <a href="{{ route('suppliers.show', $sim->slug) }}" class="font-semibold text-gray-900 hover:text-brand-700 hover:underline text-2xs nb-focus-ring rounded">Lihat profil &rarr;</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
