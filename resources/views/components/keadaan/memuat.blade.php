@props(['baris' => 3])
{{-- Tampilan saat memuat: kerangka baris yang berdenyut. Berhenti berdenyut jika "kurangi gerakan" aktif. --}}
<div role="status" aria-live="polite" {{ $attributes->class('space-y-3') }}>
    <span class="sr-only">Memuat...</span>
    @for ($i = 0; $i < $baris; $i++)
        <div class="flex min-h-14 animate-pulse items-center gap-3 rounded-kartu border border-garis bg-permukaan px-4 py-3 motion-reduce:animate-none" aria-hidden="true">
            <div class="size-10 shrink-0 rounded-kontrol bg-permukaan-2"></div>
            <div class="flex-1 space-y-2">
                <div class="h-3 w-2/3 rounded-label bg-permukaan-2"></div>
                <div class="h-3 w-1/3 rounded-label bg-permukaan-2"></div>
            </div>
        </div>
    @endfor
</div>
