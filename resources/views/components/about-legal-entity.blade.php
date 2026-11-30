@php
    $entity = (array) config('namabiz.legal_entity', []);
    $docPath = $entity['document_path'] ?? null;
    $hasDocument = is_string($docPath) && $docPath !== '' && is_file(public_path($docPath));
    $docUrl = $hasDocument ? asset($docPath) : null;
@endphp

@if(!empty($entity['name']))
    <section {{ $attributes->merge(['class' => 'nb-card overflow-hidden']) }} x-data="{ preview: false }" aria-labelledby="legal-entity-heading" data-reveal>
        <div class="border-b border-border bg-surface/60 px-5 py-5 sm:px-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <span class="nb-verified">
                        <x-heroicon-s-shield-check class="h-3.5 w-3.5 shrink-0" />
                        Terdaftar OSS · BSrE-BSSN
                    </span>
                    <h3 id="legal-entity-heading" class="mt-3 text-lg font-bold tracking-tight text-slate-900">
                        {{ $entity['name'] }}
                    </h3>
                    <p class="mt-1 text-sm text-text-muted">
                        Perizinan Berusaha Berbasis Risiko · NIB
                        <span class="font-mono font-semibold text-slate-900 tabular-nums">{{ $entity['nib'] }}</span>
                    </p>
                </div>

                @if($docUrl)
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="nb-secondary !min-h-[40px] !px-3.5 !text-xs">
                            <x-heroicon-o-document-text class="h-4 w-4 shrink-0 text-text-secondary" />
                            <span>Buka PDF</span>
                            <x-heroicon-o-arrow-up-right class="h-3.5 w-3.5 shrink-0 text-text-muted" />
                        </a>
                        <a href="{{ $docUrl }}" download="{{ $entity['document_download_name'] ?? 'NIB.pdf' }}" class="nb-accent !min-h-[40px] !px-3.5 !text-xs">
                            <x-heroicon-o-arrow-down-tray class="h-4 w-4 shrink-0" />
                            <span>Unduh PDF</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="p-5 sm:p-6 space-y-6">
            <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Nomor Induk Berusaha (NIB)</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold text-slate-900 tabular-nums">{{ $entity['nib'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Status &amp; Skala Usaha</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $entity['investment_status'] }} · {{ $entity['business_scale'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Tanggal Terbit OSS</dt>
                    <dd class="mt-1 text-sm text-text-secondary">{{ $entity['issued_at'] }} ({{ $entity['updated_at'] }})</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Kontak Terdaftar</dt>
                    <dd class="mt-1 text-sm text-text-secondary break-all">{{ $entity['phone'] }} · {{ $entity['email'] }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wider text-text-muted">Alamat Kantor</dt>
                    <dd class="mt-1 text-sm leading-relaxed text-text-secondary">{{ $entity['office_address'] }}</dd>
                </div>
            </dl>

            @if(!empty($entity['kbli']))
                <div class="border-t border-border pt-5">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                        <h4 class="text-sm font-semibold text-slate-900">Bidang Usaha Terdaftar (KBLI)</h4>
                        <span class="text-xs text-text-muted">{{ count($entity['kbli']) }} kegiatan · Risiko Rendah</span>
                    </div>

                    <div class="mt-3 overflow-x-auto rounded-xl border border-border">
                        <table class="min-w-full divide-y divide-border text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wider text-text-muted">
                                <tr>
                                    <th scope="col" class="px-4 py-3 whitespace-nowrap">Kode KBLI</th>
                                    <th scope="col" class="px-4 py-3">Judul KBLI</th>
                                    <th scope="col" class="px-4 py-3 whitespace-nowrap">Legalitas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border bg-white">
                                @foreach($entity['kbli'] as $row)
                                    <tr>
                                        <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900 whitespace-nowrap tabular-nums">{{ $row['code'] }}</td>
                                        <td class="px-4 py-3 text-text-secondary">{{ $row['title'] }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">
                                                {{ $row['license'] }} · Risiko {{ $row['risk'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="mt-3 text-xs leading-relaxed text-text-muted">
                        Lokasi usaha lampiran: {{ $entity['business_location'] }}. Ditandatangani secara elektronik oleh {{ $entity['signer'] }}.
                    </p>
                </div>
            @endif

            @if($docUrl)
                <div class="border-t border-border pt-5">
                    <button type="button" @click="preview = !preview" :aria-expanded="preview" class="nb-secondary !min-h-[42px] !px-4 !text-xs w-full sm:w-auto">
                        <x-heroicon-o-eye class="h-4 w-4 shrink-0 text-text-secondary" />
                        <span x-text="preview ? 'Tutup pratinjau dokumen NIB' : 'Tampilkan pratinjau dokumen NIB'">Tampilkan pratinjau dokumen NIB</span>
                    </button>

                    <div x-show="preview" x-collapse x-cloak class="mt-4 overflow-hidden rounded-xl border border-border bg-surface">
                        <iframe src="{{ $docUrl }}#view=FitH" title="Dokumen NIB {{ $entity['name'] }}" class="h-[520px] w-full border-0"></iframe>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endif
