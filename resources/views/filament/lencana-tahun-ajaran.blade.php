@php
    use App\Filament\Resources\Kesiswaan\TahunAjaran\TahunAjaranResource;
    use App\Support\Kesiswaan\LencanaTahunAjaran;

    $lencana = LencanaTahunAjaran::untuk();
    $bolehBuka = TahunAjaranResource::canViewAny();
@endphp
{{-- Lencana tahun ajaran Aktif di bilah atas (Task 11.15). Hanya tampilan: tidak menyaring data. Layar sempit hanya menampilkan nama tahun. --}}
@if ($lencana['ada'])
    <span class="telaga-lencana-ta" title="Tahun ajaran yang sedang berjalan">
        <x-filament::icon icon="lucide-calendar-days" class="telaga-lencana-ta-ikon" />
        <span><span class="telaga-lencana-ta-awalan">TA </span>{{ $lencana['tahun'] }}@if ($lencana['semester'])<span class="telaga-lencana-ta-semester"> · {{ $lencana['semester'] }}</span>@endif</span>
    </span>
@else
    @if ($bolehBuka)
        <a href="{{ TahunAjaranResource::getUrl() }}" wire:navigate class="telaga-lencana-ta telaga-lencana-ta-peringatan" title="Buka halaman Tahun Ajaran">
            <x-filament::icon icon="lucide-triangle-alert" class="telaga-lencana-ta-ikon" />
            <span>Belum ada tahun aktif</span>
        </a>
    @else
        <span class="telaga-lencana-ta telaga-lencana-ta-peringatan">
            <x-filament::icon icon="lucide-triangle-alert" class="telaga-lencana-ta-ikon" />
            <span>Belum ada tahun aktif</span>
        </span>
    @endif
@endif
