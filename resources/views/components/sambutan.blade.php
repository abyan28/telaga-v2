@props([
    'nama',              {{-- nama yang disapa, misalnya nama depan pegawai atau "Bu Rina" --}}
    'peran' => null,     {{-- teks "Masuk sebagai ..." di bawah jam; kosong berarti tidak tampil --}}
    'pesan' => true,     {{-- pesan pendamping yang berganti menurut waktu (panel staf) --}}
    'ringkas' => false,  {{-- versi pendek di bawah 1024 px: salam dan tanggal tanpa jam (portal wali) --}}
])
{{--
    Kartu sambutan beranda panel staf dan portal wali (Task 14.24): salam, ikon, dan warna berganti menurut jam (pagi,
    siang, sore, malam), lengkap dengan hari, tanggal, dan jam yang berdetak. CSS-nya di resources/css/telaga/sambutan.css.
--}}
@php
    use App\Support\Beranda\Sambutan;

    $saat = now();
    $kunciAwal = Sambutan::kunciUntuk($saat);
@endphp

<section
    @class(['telaga-sambutan', 'telaga-sambutan-ringkas' => $ringkas])
    data-waktu="{{ $kunciAwal }}"
    x-data="{
        waktu: @js($kunciAwal),
        daftar: @js(Sambutan::WAKTU),
        zona: @js(config('app.timezone')),
        hari: @js($saat->locale('id')->translatedFormat('l, j F Y')),
        jam: @js($saat->format('H:i:s')),
        timer: null,
        init() {
            this.tik()
            this.timer = setInterval(() => this.tik(), 1000)
        },
        destroy() {
            clearInterval(this.timer)
        },
        tik() {
            const sekarang = new Date()
            const format = (opsi) => new Intl.DateTimeFormat('id-ID', { timeZone: this.zona, ...opsi }).format(sekarang)

            this.hari = format({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
            this.jam = format({ hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }).replaceAll('.', ':')

            const jam = parseInt(format({ hour: 'numeric', hourCycle: 'h23' }), 10)
            let kunci = 'malam'
            for (const [nama, waktu] of Object.entries(this.daftar)) {
                if (jam >= waktu.mulai) kunci = nama
            }
            this.waktu = kunci
        },
    }"
    x-bind:data-waktu="waktu"
>
    <div class="telaga-sambutan-isi">
        <div class="telaga-sambutan-teks">
            <h2 class="telaga-sambutan-salam">
                <span><span x-text="daftar[waktu].salam">{{ Sambutan::WAKTU[$kunciAwal]['salam'] }}</span>, {{ $nama }}</span>
                <span class="telaga-sambutan-ikon-kecil" aria-hidden="true">
                    @foreach (Sambutan::WAKTU as $kunci => $waktu)
                        <span x-show="waktu === '{{ $kunci }}'" @if ($kunci !== $kunciAwal) style="display: none" @endif>
                            {{ svg($waktu['ikon']) }}
                        </span>
                    @endforeach
                </span>
            </h2>

            @if ($pesan)
                <p class="telaga-sambutan-pesan" x-text="daftar[waktu].pesan">{{ Sambutan::WAKTU[$kunciAwal]['pesan'] }}</p>
            @endif

            <div class="telaga-sambutan-waktu">
                <div class="telaga-sambutan-jam">
                    {{ svg('lucide-clock') }}
                    <span class="telaga-sambutan-angka" x-text="jam">{{ $saat->format('H:i:s') }}</span>
                    <span class="telaga-sambutan-zona">{{ $saat->format('T') }}</span>
                </div>
                <div class="telaga-sambutan-tanggal">
                    {{ svg('lucide-calendar-days') }}
                    <span x-text="hari">{{ $saat->locale('id')->translatedFormat('l, j F Y') }}</span>
                </div>
            </div>

            @if (filled($peran))
                <p class="telaga-sambutan-peran">Masuk sebagai {{ $peran }}</p>
            @endif
        </div>

        <div class="telaga-sambutan-adegan" aria-hidden="true">
            @include('components.sambutan-ilustrasi')
        </div>
    </div>
</section>
