{{-- Lembar surat di panel Pratinjau: halaman tanpa skrip di dalam bingkai, diperkecil selebar panel. --}}
@if ($lembar !== null)
    <x-pratinjau :belum-disimpan="$lembar['belumDisimpan']">
        <div
            class="telaga-pratinjau-lembar"
            {{-- Ukurannya diatur skrip, jadi Livewire tidak boleh menimpanya; kunci berganti saat isi berubah. --}}
            wire:key="lembar-surat-{{ md5($lembar['html']) }}"
            wire:ignore
            x-data="{
                ukur() {
                    const bingkai = this.$refs.bingkai;
                    const badan = bingkai?.contentDocument?.body;
                    const lebar = this.$root.clientWidth;

                    if (! bingkai || ! badan || lebar === 0) {
                        return;
                    }

                    const skala = Math.min(1, lebar / bingkai.offsetWidth);
                    bingkai.style.height = badan.scrollHeight + 'px';
                    bingkai.style.transform = `scale(${skala})`;
                    this.$root.style.height = (badan.scrollHeight * skala) + 'px';
                },
            }"
            x-init="new ResizeObserver(() => ukur()).observe($el)"
        >
            <iframe
                x-ref="bingkai"
                x-on:load="ukur()"
                sandbox="allow-same-origin"
                title="Pratinjau surat"
                style="width: {{ $lembar['lebar'] }}mm; min-height: {{ $lembar['tinggi'] }}mm;"
                srcdoc="{{ $lembar['html'] }}"
            ></iframe>
        </div>

        <p class="telaga-pratinjau-catatan">Batas halaman dapat sedikit berbeda dari PDF.</p>
    </x-pratinjau>
@endif
