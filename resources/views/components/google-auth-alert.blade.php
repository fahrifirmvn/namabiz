@props([
    'error' => null,
    'status' => null,
])

@if ($error)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-danger']) }} role="alert">
        <x-heroicon-o-exclamation-circle class="h-5 w-5 shrink-0 mt-0.5" aria-hidden="true" />
        <span>{{ $error }}</span>
    </div>
@endif

@if ($status)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800']) }} role="status">
        <x-heroicon-o-check-circle class="h-5 w-5 shrink-0 mt-0.5 text-brand-700" aria-hidden="true" />
        <span>{{ $status }}</span>
    </div>
@endif
