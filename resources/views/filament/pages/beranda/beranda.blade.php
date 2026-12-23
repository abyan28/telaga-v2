<x-filament-panels::page>
    @if ($akun instanceof \App\Models\Sistem\Akun)
        <x-sambutan :nama="\Illuminate\Support\Str::of($akun->nama)->before(' ')->toString()" :peran="$akun->peran->pluck('nama')->join(' · ')" />
    @endif

    @forelse ($bagianBeranda as $bagian)
        <x-filament::section :heading="$bagian->judul" icon="lucide-layout-grid">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($bagian->butir as $butir)
                    @if ($butir->url)
                        <a href="{{ $butir->url }}" @class(['block rounded-xl border p-4 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600', 'border-gray-200 hover:border-primary-500 dark:border-white/10 dark:hover:border-primary-400' => ! $butir->peringatan, 'border-amber-300 bg-amber-50 hover:border-amber-500 dark:border-amber-500/40 dark:bg-amber-500/10' => $butir->peringatan])>
                    @else
                        <div @class(['rounded-xl border p-4', 'border-gray-200 dark:border-white/10' => ! $butir->peringatan, 'border-amber-300 bg-amber-50 dark:border-amber-500/40 dark:bg-amber-500/10' => $butir->peringatan])>
                    @endif
                        <p class="flex items-center gap-1.5 text-sm font-medium text-gray-950 dark:text-white">
                            @if ($butir->peringatan)
                                <x-filament::icon icon="lucide-triangle-alert" class="size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            @endif
                            {{ $butir->label }}
                        </p>
                        @if ($butir->jumlah !== null || $butir->nilai !== null)
                            <p @class(['mt-1 break-words text-3xl font-semibold', 'text-primary-600 dark:text-primary-400' => ! $butir->peringatan, 'text-amber-700 dark:text-amber-400' => $butir->peringatan])>{{ $butir->nilai ?? number_format($butir->jumlah, 0, ',', '.') }}</p>
                        @endif
                        @if ($butir->keterangan)
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $butir->keterangan }}</p>
                        @endif
                    @if ($butir->url)
                        </a>
                    @else
                        </div>
                    @endif
                @endforeach
            </div>
        </x-filament::section>
    @empty
        <x-filament::section icon="lucide-sparkles">
            <x-slot name="heading">Selamat datang di {{ $pengaturan->namaAplikasi() }}</x-slot>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Buka halaman yang Anda perlukan dari menu di samping.
            </p>
        </x-filament::section>
    @endforelse

    @if ($grafikBeranda !== [])
        <div class="grid items-start gap-4 xl:grid-cols-2" data-grafik-beranda>
            @foreach ($grafikBeranda as $grafik)
                <div @class(['min-w-0', 'xl:col-span-2' => $grafik->lebarPenuh()])>
                    <livewire:beranda.grafik-beranda :jenis="$grafik->value" :key="'grafik-'.$grafik->value" lazy />
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
