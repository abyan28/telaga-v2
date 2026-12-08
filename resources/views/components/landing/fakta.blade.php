@props([
    'fakta' => [],   {{-- tiap item: nilai (angka atau teks) dan keterangan. Paling banyak 3. --}}
])
{{-- Fakta sekolah. Angka naik dari nol satu kali saat terlihat. Tidak tampil jika kosong. --}}
@php
    $fakta = collect($fakta)->filter(fn ($f) => filled($f['nilai'] ?? null))->take(3)->values();
@endphp
@if ($fakta->isNotEmpty())
    <dl {{ $attributes->class('fakta') }}>
        @foreach ($fakta as $f)
            @php($angka = ctype_digit((string) $f['nilai']))
            <div
                @if ($angka)
                    x-data="{
                        sasaran: {{ (int) $f['nilai'] }},
                        sekarang: {{ (int) $f['nilai'] }},
                        mulai() {
                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                            const awal = performance.now();
                            this.sekarang = 0;
                            const langkah = (waktu) => {
                                const k = Math.min((waktu - awal) / 1200, 1);
                                this.sekarang = Math.round(this.sasaran * (1 - Math.pow(1 - k, 3)));
                                if (k < 1) requestAnimationFrame(langkah);
                            };
                            requestAnimationFrame(langkah);
                        },
                    }"
                    x-intersect.once="mulai()"
                @endif
            >
                <dt>{{ $f['keterangan'] ?? '' }}</dt>
                <dd class="angka" @if ($angka) x-text="sekarang" @endif>{{ $f['nilai'] }}</dd>
            </div>
        @endforeach
    </dl>
@endif
