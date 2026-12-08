@props(['tombol' => []])
{{-- Tombol media sosial bulat (ui 9): WhatsApp, Instagram, Facebook, YouTube. Yang alamatnya kosong sudah dibuang IsiSitus::medsos(). --}}
@if ($tombol)
    <div {{ $attributes->class('medsos') }}>
        @foreach ($tombol as $satu)
            <a class="{{ $satu['jenis'] }}" href="{{ $satu['url'] }}" target="_blank" rel="noopener" aria-label="{{ $satu['nama'] }} {{ $pengaturan->namaSekolah() ?: 'sekolah' }}">
                @switch($satu['jenis'])
                    @case('whatsapp')
                        {{-- Lucide tidak punya logo WhatsApp, jadi gelembung pesan bergagang telepon digambar sendiri. --}}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1.2-1.3-1.9-1-.9.8a4 4 0 0 1-2.4-2.4l.8-.9-1-1.9z" fill="currentColor" stroke-width="1"/></svg>
                        @break
                    @case('instagram')
                        <x-lucide-instagram aria-hidden="true" />
                        @break
                    @case('facebook')
                        <x-lucide-facebook aria-hidden="true" />
                        @break
                    @default
                        <x-lucide-youtube aria-hidden="true" />
                @endswitch
            </a>
        @endforeach
    </div>
@endif
