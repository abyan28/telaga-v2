{{--
    Daftar baris dalam satu kartu. Isi diberikan sebagai <x-daftar-baris.item> atau <li> biasa.
    Contoh: <x-daftar-baris><x-daftar-baris.item judul="SPP Januari" keterangan="Jatuh tempo 10 Jan">Rp 150.000</x-daftar-baris.item></x-daftar-baris>
--}}
<ul {{ $attributes->class('divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan') }}>
    {{ $slot }}
</ul>
