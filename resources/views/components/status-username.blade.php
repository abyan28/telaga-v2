@props(['status' => '', 'awal' => null])
{{--
    Hasil pengecekan username langsung di bawah isian (alur 3). Memakai ikon dan tulisan,
    tidak hanya warna. aria-live="polite" agar pembaca layar mengumumkan perubahannya.
    $status: salah satu nilai UsernameAkun, atau 'kosong' (isian dikosongkan di halaman aktivasi).
--}}
@php
    $baik = in_array($status, [\App\Actions\Sistem\UsernameAkun::TERSEDIA, \App\Actions\Sistem\UsernameAkun::MILIK_SENDIRI, 'kosong'], true);
    $pesan = $status === 'kosong'
        ? 'Dikosongkan: username '.$awal.' dipakai.'
        : \App\Actions\Sistem\UsernameAkun::pesan($status);
@endphp
<div aria-live="polite" {{ $attributes->class('min-h-5') }}>
    @if ($status !== '')
        <p @class(['flex items-start gap-1.5 text-sm', 'text-sukses-teks' => $baik, 'text-bahaya' => ! $baik])>
            @if ($baik)
                <x-heroicon-m-check-circle class="mt-0.5 size-4 shrink-0" />
            @else
                <x-heroicon-m-x-circle class="mt-0.5 size-4 shrink-0" />
            @endif
            <span>{{ $pesan }}</span>
        </p>
    @endif
</div>
