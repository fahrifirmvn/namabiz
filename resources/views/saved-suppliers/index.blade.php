<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-extrabold text-xl text-gray-900 leading-tight">
                    {{ __('Pemasok Tersimpan') }}
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    Lihat kembali pemasok favorit Anda dan bandingkan kapabilitas mereka.
                </p>
            </div>
            <div class="flex items-center gap-3">
                @if(count($currentSupplierIds) > 0)
                    <a href="{{ route('compare.index', ['suppliers' => array_slice($currentSupplierIds, 0, 4)]) }}"
                       class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-800 font-semibold text-xs shadow-2xs transition inline-flex items-center gap-1.5">
                        <x-heroicon-o-scale class="w-4 h-4 text-gray-500" />
                        <span>Bandingkan Pemasok ({{ min(count($currentSupplierIds), 4) }})</span>
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        @if (session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl flex items-center justify-between text-sm shadow-xs">
                <div class="flex items-center gap-2.5">
                    <x-heroicon-s-check-circle class="w-5 h-5 text-emerald-600 shrink-0" />
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <!-- Search & Filter Bar -->
        <div class="nb-card p-4 flex flex-col sm:flex-row items-center justify-between gap-4">
            <form method="GET" action="{{ route('saved.index') }}" class="w-full sm:w-80 relative">
                <x-heroicon-o-magnifying-glass class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari pemasok tersimpan..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border-gray-200 bg-surface focus:bg-white focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20"
                />
            </form>

            <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                <span class="text-xs text-gray-500 tabular-nums">
                    Menampilkan <strong>{{ $savedSuppliers->total() }}</strong> rekanan
                </span>
            </div>
        </div>

        <!-- Grid Kartu Pemasok -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($savedSuppliers as $saved)
                @php
                    $s = $saved->supplier;
                @endphp
                <div class="nb-card-interactive p-5 flex flex-col justify-between space-y-4">
                    <!-- Card Header -->
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <x-ui.avatar size="sm" :name="$s->name" :logo="$s->logo" />
                                <div class="min-w-0">
                                    <h4 class="font-bold text-sm text-gray-900 truncate">
                                        <a href="{{ route('suppliers.show', $s->slug) }}" class="hover:underline nb-focus-ring rounded">{{ $s->name }}</a>
                                    </h4>
                                    <p class="text-2xs text-gray-500 mt-0.5 truncate">{{ $s->city ? $s->city . ', ' : '' }}{{ $s->country }} &bull; {{ $s->industry_category }}</p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('saved.destroy', $saved) }}" onsubmit="return confirm('Hapus pemasok ini dari arsip simpan?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded-lg transition nb-focus-ring" title="Hapus dari tersimpan">
                                    <x-heroicon-o-bookmark-slash class="w-4 h-4" />
                                </button>
                            </form>
                        </div>

                        <!-- Tags & Specs -->
                        <div class="flex flex-wrap gap-1.5 mt-3">
                            @foreach(array_slice($s->tags ?? [], 0, 3) as $tag)
                                <x-ui.chip class="h-5 text-[11px]">{{ $tag }}</x-ui.chip>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-gray-100 text-2xs text-gray-500 tabular-nums">
                            <div>
                                <span class="block text-gray-400 uppercase font-semibold">MOQ (Min. Order)</span>
                                <span class="font-bold text-gray-800">{{ \App\Support\SupplierFormat::moq($s->moq) }}</span>
                            </div>
                            <div>
                                <span class="block text-gray-400 uppercase font-semibold">Lead Time</span>
                                <span class="font-bold text-gray-800">{{ \App\Support\SupplierFormat::leadTime($s->avg_lead_time) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Kontak Pemasok -->
                    <div class="pt-3 border-t border-gray-100 space-y-3">
                        <!-- Action Buttons: Kontak Langsung -->
                        <div class="flex items-center gap-2">
                            @if($s->whatsapp_url)
                                <a href="{{ $s->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                                   class="flex-1 text-center py-2 px-3 bg-brand-600 hover:bg-brand-700 text-white font-semibold text-2xs rounded-xl transition inline-flex items-center justify-center gap-1.5 shadow-2xs nb-focus-ring">
                                    <x-heroicon-o-chat-bubble-left-ellipsis class="w-3.5 h-3.5" />
                                    <span>WhatsApp</span>
                                </a>
                            @endif

                            @if($s->email)
                            <a href="mailto:{{ $s->email }}"
                               class="flex-1 text-center py-2 px-3 bg-gray-900 hover:bg-black text-white font-semibold text-2xs rounded-xl transition inline-flex items-center justify-center gap-1.5 shadow-2xs nb-focus-ring">
                                <x-heroicon-o-envelope class="w-3.5 h-3.5" />
                                <span>Email</span>
                            </a>
                            @endif

                            <a href="{{ route('suppliers.show', $s->slug) }}"
                               class="p-2 border border-gray-200 bg-white hover:bg-surface-subtle text-gray-700 rounded-xl transition shadow-2xs nb-focus-ring" title="Lihat Profil Lengkap">
                                <x-heroicon-m-arrow-top-right-on-square class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-dashed border-gray-200 p-8 space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-surface border border-gray-200 text-gray-400 flex items-center justify-center mx-auto shadow-2xs">
                        <x-heroicon-o-bookmark class="w-6 h-6" />
                    </div>
                    <h4 class="font-bold text-gray-900 text-sm">Tidak ada pemasok yang ditemukan</h4>
                    <p class="text-xs text-gray-500 max-w-sm mx-auto">
                        {{ request()->filled('q') ? 'Coba kata kunci lain untuk mencari pemasok tersimpan.' : 'Buka direktori untuk menemukan dan menyimpan pemasok pilihan Anda.' }}
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('discover.index') }}" class="px-5 py-2.5 bg-gray-900 hover:bg-black text-white font-semibold text-xs rounded-xl shadow-xs transition inline-flex items-center gap-1.5 nb-focus-ring">
                            <x-heroicon-o-magnifying-glass class="w-4 h-4" />
                            <span>Jelajahi Direktori Pemasok</span>
                        </a>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $savedSuppliers->links() }}
        </div>
    </div>
</x-app-layout>
