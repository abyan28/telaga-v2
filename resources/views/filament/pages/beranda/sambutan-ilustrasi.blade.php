{{-- Ilustrasi sambutan buatan sendiri (SVG + CSS): langit, matahari atau bulan yang berpindah menurut waktu, awan, burung, bintang, dan siluet masjid di atas bukit. Warna mengikuti data-waktu pada kartu sambutan. --}}
<svg class="telaga-ilustrasi" viewBox="0 0 360 220" preserveAspectRatio="xMaxYMax slice" aria-hidden="true">
    {{-- Bintang (hanya malam) --}}
    <g class="ill-bintang">
        <circle cx="40" cy="30" r="1.6" />
        <circle cx="96" cy="60" r="1.2" />
        <circle cx="150" cy="22" r="1.8" />
        <circle cx="210" cy="78" r="1.3" />
        <circle cx="300" cy="28" r="1.7" />
        <circle cx="332" cy="82" r="1.2" />
        <circle cx="262" cy="96" r="1.4" />
        <circle cx="68" cy="102" r="1.3" />
    </g>

    {{-- Matahari dan bulan berpindah di busur langit --}}
    <g class="ill-benda">
        <g class="ill-matahari">
            <circle class="ill-cahaya" r="40" />
            <g class="ill-sinar">
                <path d="M0-34V-26M0 26V34M-34 0H-26M26 0H34M-24-24l5.6 5.6M18.4 18.4L24 24M-24 24l5.6-5.6M18.4-18.4L24-24" />
            </g>
            <circle r="19" />
        </g>
        <g class="ill-bulan">
            <circle class="ill-cahaya" r="38" />
            <path d="M8-20A22 22 0 1 0 8 20A17 17 0 1 1 8-20Z" />
        </g>
    </g>

    {{-- Awan melayang --}}
    <g class="ill-awan ill-awan-1">
        <ellipse cx="86" cy="72" rx="26" ry="9" />
        <ellipse cx="102" cy="66" rx="16" ry="10" />
        <ellipse cx="74" cy="67" rx="13" ry="8" />
    </g>
    <g class="ill-awan ill-awan-2">
        <ellipse cx="302" cy="70" rx="22" ry="8" />
        <ellipse cx="316" cy="65" rx="13" ry="9" />
        <ellipse cx="292" cy="66" rx="11" ry="7" />
    </g>
    <g class="ill-awan ill-awan-3">
        <ellipse cx="190" cy="104" rx="20" ry="7" />
        <ellipse cx="200" cy="99" rx="12" ry="8" />
    </g>

    {{-- Burung (pagi dan siang) --}}
    <g class="ill-burung">
        <path class="ill-sayap" d="M118 84q6-8 12 0q6-8 12 0" />
        <path class="ill-sayap ill-sayap-2" d="M146 100q5-7 10 0q5-7 10 0" />
    </g>

    {{-- Bukit belakang dan depan --}}
    <path class="ill-bukit-2" d="M0 170C50 140 100 150 150 164C200 178 250 150 300 148C330 147 350 156 360 162V220H0Z" />
    <path class="ill-bukit-1" d="M0 192C60 172 120 176 190 190C250 202 310 182 360 188V220H0Z" />

    {{-- Masjid di atas bukit --}}
    <g class="ill-masjid" transform="translate(262 130)">
        <rect x="0" y="40" width="58" height="22" />
        <path d="M6 40a23 23 0 0 1 46 0Z" />
        <rect x="27" y="8" width="4" height="9" />
        <path d="M29 0a4.6 4.6 0 1 0 2.4 8.6A3.6 3.6 0 1 1 29 0Z" />
        <rect x="-14" y="22" width="9" height="40" />
        <path d="M-14 22l4.5-10l4.5 10Z" />
        <rect x="63" y="22" width="9" height="40" />
        <path d="M63 22l4.5-10l4.5 10Z" />
        <rect class="ill-jendela" x="13" y="46" width="6" height="10" rx="3" />
        <rect class="ill-jendela" x="26" y="46" width="6" height="10" rx="3" />
        <rect class="ill-jendela" x="39" y="46" width="6" height="10" rx="3" />
    </g>
</svg>
