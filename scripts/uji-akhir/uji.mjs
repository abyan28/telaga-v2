/**
 * Penjaga uji akhir (docs/prompt/uji-akhir.md). Menentukan pekerjaan berikutnya dan menolak selesai sebelum semuanya berbukti.
 *
 *   node scripts/uji-akhir/uji.mjs lanjut                  pekerjaan berikutnya
 *   node scripts/uji-akhir/uji.mjs catat hasil.json        mencatat hasil beserta buktinya (bentuknya dijelaskan oleh perintah lanjut)
 *   node scripts/uji-akhir/uji.mjs berkas <berkas> <kode>  mengubah PDF, Excel, atau Word menjadi lembar gambar untuk diperiksa
 *   node scripts/uji-akhir/uji.mjs status                  ringkasan kemajuan
 *   node scripts/uji-akhir/uji.mjs selesai                 pemeriksaan akhir
 */
import crypto from 'node:crypto';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { AKAR, JEJAK, KERJA } from './rekam.mjs';
import { buatLembar, tutupPembuat } from './sapu.mjs';

const BUKU = path.join(KERJA, 'buku.json');
const LAPORAN = path.join(AKAR, 'docs/prompt/laporan-uji-akhir.md');
const PAKET = {
    A: 'Akun, masuk, peran, dan log', B: 'Pengaturan dan situs sekolah', C: 'Kesiswaan', D: 'PPDB', E: 'Tagihan dan pembayaran', F: 'Kas, tabungan, tutup buku', G: 'Absensi murid dan pengumuman',
    H: 'Rapor', I: 'Pegawai dan absensi pegawai', J: 'Surat', K: 'Alur utuh lintas modul', L: 'Beranda, notifikasi, email', M: 'Hak akses dan keamanan', N: 'Unduhan dan cetakan', O: 'Kalimat dan istilah',
    S: 'Jadwal otomatis, log, rekonsiliasi', P: 'Tampilan semua halaman', Q: 'Aksesibilitas, papan ketik, kemudahan pakai', R: 'Akhir tahun',
};
const URUTAN = Object.keys(PAKET);
const MAKS_TERHALANG = 60;

const gagal = (pesan) => { console.error(`DITOLAK: ${pesan}`); process.exitCode = 1; throw new Error('henti'); };
const baca = (berkas, bawaan) => (fs.existsSync(berkas) ? JSON.parse(fs.readFileSync(berkas, 'utf8')) : bawaan);
const alat = (perintah) => JSON.parse(execFileSync('php', ['scripts/uji-akhir/alat.php', perintah], { cwd: AKAR, encoding: 'utf8', maxBuffer: 1 << 26 }));
const sidik = (teks) => crypto.createHash('sha256').update(`telaga:${String(teks).trim().toUpperCase()}`).digest('hex');

/** Semua keadaan uji saat ini. */
function muat() {
    const keadaan = baca(path.join(KERJA, 'keadaan.json'), {});
    if (keadaan.tahap === 'ditutup') gagal('Uji sudah ditutup. Tidak ada lagi yang perlu dikerjakan.');
    if (keadaan.tahap !== 'berjalan') gagal('Uji belum disiapkan. Jalankan: php scripts/uji-akhir/alat.php siapkan');
    const mulai = new Date(keadaan.mulai.replace(' ', 'T')).getTime();
    const jejak = (fs.existsSync(JEJAK) ? fs.readFileSync(JEJAK, 'utf8').trim().split('\n').filter(Boolean).map((b) => JSON.parse(b)) : []).filter((j) => Date.parse(j.waktu) >= mulai);
    const buku = baca(BUKU, { hasil: {}, pindah: {}, terakhir: 0 });
    const sapu = baca(path.join(KERJA, 'sapu.json'), { selesai: {}, lembar: {}, akses: {} });
    const daftar = baca(path.join(KERJA, 'daftar.json'), { butir: [], halaman: [] });
    const nyata = alat('bukti');

    const butir = daftar.butir.map((b) => ({ ...b }));
    for (const [kode, l] of Object.entries(sapu.lembar)) if (kode.startsWith('G:')) butir.push({ kode, paket: 'P', jenis: 'lembar', teks: `Lihat lembar ${l.berkas} (${l.judul})`, kecurigaan: l.kecurigaan });
    for (const peran of Object.keys(sapu.akses)) if (sapu.selesai[`akses:${peran}`]) butir.push({ kode: `X:${peran}`, paket: 'M', jenis: 'akses', teks: `Cocokkan setiap baris pengujian/uji-akhir/akses-${peran}.md dengan tabel izin di docs/alur-dan-aturan.md bagian 1.4 dan seterusnya` });
    for (const [kode, g] of Object.entries(kelompokGalat(jejak))) butir.push({ kode, paket: 'S', jenis: 'galat', teks: `Jelaskan galat yang muncul ${g.kali} kali di ${g.url}: ${g.pesan}` });

    // Paket dapat berpindah karena ditunda sampai datanya tersedia.
    for (const b of butir) b.paket = buku.pindah[b.kode]?.ke ?? b.paket;
    return { keadaan, mulai, jejak, buku, sapu, butir, nyata, tahap: tahapTombol(jejak) };
}

/** Galat 5xx, skrip, dan konsol, digabung menurut isinya. */
function kelompokGalat(jejak) {
    const hasil = {};
    for (const j of jejak.filter((x) => x.jenis === 'galat')) {
        const inti = j.pesan.replace(/[\w-]{12,}/g, '…').replace(/\d+/g, '#');
        const kode = `E:${crypto.createHash('md5').update(inti).digest('hex').slice(0, 6)}`;
        hasil[kode] ??= { pesan: j.pesan.slice(0, 200), url: j.url, kali: 0 };
        hasil[kode].kali++;
    }
    return hasil;
}

/** Tahap yang sudah terekam untuk setiap tombol. */
function tahapTombol(jejak) {
    const hasil = {};
    for (const j of jejak) {
        if (j.jenis === 'aksi') (hasil[j.kunci] ??= new Set()).add(j.tahap);
        if (j.jenis === 'klik' && j.kunci) ((hasil[`${j.kunci}|klik`] ??= new Set())).add(j.teks.toLowerCase());
    }
    return hasil;
}

/** Bukti yang masih kurang untuk satu butir. Kosong berarti beres. */
function kurang(b, k) {
    const catatan = k.buku.hasil[b.kode];
    if (catatan && ['gagal', 'terhalang'].includes(catatan.status)) return [];
    if (b.jenis === 'tombol') {
        const kunci = b.kode.slice(2);
        const ada = k.tahap[kunci] ?? new Set();
        const pengganti = kunci.endsWith('#create:kirim') ? [...(k.tahap[kunci.replace('create:kirim', 'create')] ?? []), ...(k.tahap[kunci.replace('create:kirim', 'save')] ?? [])] : [];
        const teks = [...(k.tahap[`${kunci.split('#')[0]}|klik`] ?? [])];
        const diklik = teks.some((t) => b.label && t.includes(b.label.toLowerCase())) || ada.size > 0;
        // Tombol tautan yang alamatnya dibentuk lain (nama tabel sebagai teks) boleh dibuktikan lewat catat.
        return b.perlu.filter((p) => !(ada.has(p) || (p === 'tolak' && catatan?.status === 'kode') || pengganti.includes(p) || (p === 'buka' && (ada.has('berhasil') || ada.has('tolak'))) || (p === 'klik' && (diklik || catatan?.status === 'lulus'))));
    }
    if (b.jenis === 'log') return k.nyata.log[b.kode.slice(2)] ? [] : ['kejadiannya belum pernah terjadi'];
    if (b.jenis === 'notifikasi') return k.nyata.notifikasi[b.kelas] || Object.keys(k.nyata.subjek).some((s) => b.subjek && s.includes(b.subjek)) || catatan?.status === 'lulus' ? [] : ['belum pernah terkirim'];
    return catatan ? [] : ['belum dicatat'];
}

const OTOMATIS = new Set(['tombol', 'log', 'notifikasi']);

/** Butir yang belum beres, dikelompokkan per paket sesuai urutan kerja. */
function sisa(k) {
    const hasil = Object.fromEntries(URUTAN.map((p) => [p, []]));
    for (const b of k.butir) { const apa = kurang(b, k); if (apa.length) hasil[b.paket].push({ ...b, apa }); }
    return hasil;
}

/** Sapuan yang wajib selesai untuk satu paket. */
function sapuanKurang(paket, k) {
    const jalankan = { M: ['akses'], P: ['tampilan', 'jendela', 'mesin'] }[paket] ?? [];
    return jalankan.filter((s) => !k.buku.sapuan?.[s]);
}

const PETUNJUK = `Cara mencatat: tulis pengujian/uji-akhir/hasil.json berisi paling banyak 12 butir, lalu jalankan "node scripts/uji-akhir/uji.mjs catat pengujian/uji-akhir/hasil.json".
[{"kode":"S:A1","status":"lulus","bukti":["J...","layar/nama.png"],"catatan":"apa yang dilakukan, data yang dipakai, dan apa yang terlihat (minimal 40 huruf)"},
 {"kode":"G:...","status":"lulus","sandi":"kode di pojok kanan atas gambar","catatan":"apa yang terlihat rapi dan penilaian untuk setiap kecurigaan"},
 {"kode":"...","status":"gagal","temuan":"T3","bukti":[...],"catatan":"..."},   temuan T3 harus sudah ditulis di docs/prompt/laporan-uji-akhir.md sebagai "### T3 ..."
 {"kode":"...","status":"terhalang","catatan":"alasan dan semua cara yang sudah dicoba, minimal 100 huruf"},
 {"kode":"T:...","status":"kode","bukti":["app/...php:baris"],"catatan":"..."},   hanya bila tombol itu memang tidak dapat ditolak karena tidak punya isian atau aturan
 {"kode":"...","status":"tunda","ke":"S","catatan":"data apa yang ditunggu"}]`;

/** Menampilkan paket yang sedang dikerjakan dan butir berikutnya. */
function lanjut(k) {
    const semua = sisa(k);
    const paket = URUTAN.find((p) => semua[p].length || sapuanKurang(p, k).length);
    if (!paket) { console.log('Semua butir sudah berbukti. Jalankan: node scripts/uji-akhir/uji.mjs selesai'); return; }

    const manual = semua[paket].filter((b) => !OTOMATIS.has(b.jenis));
    const otomatis = semua[paket].filter((b) => OTOMATIS.has(b.jenis));
    console.log(`PAKET ${paket}: ${PAKET[paket]} (sisa ${manual.length} butir yang dicatat, ${otomatis.length} butir yang terekam sendiri)`);
    console.log(`Sisa seluruh uji: ${URUTAN.map((p) => `${p} ${semua[p].length}`).join(', ')}\n`);

    for (const s of sapuanKurang(paket, k)) {
        console.log(`JALANKAN DULU dan ulangi sampai tertulis SELESAI: node scripts/uji-akhir/sapu.mjs ${s} --menit 9`);
        if (s !== 'akses') console.log('Agar cepat, jalankan tiga proses bersamaan dengan menambahkan --bagian 1/3, --bagian 2/3, dan --bagian 3/3. Ulangi sampai ketiganya SELESAI.');
        console.log(`Sesudah itu: node scripts/uji-akhir/uji.mjs sapuan ${s}\n`);
        return;
    }

    const jenisManual = manual.filter((b) => b.jenis === manual[0].jenis).slice(0, manual[0]?.jenis === 'lembar' ? 6 : 12);
    if (jenisManual.length) console.log('KERJAKAN DAN CATAT:');
    for (const b of jenisManual) {
        console.log(`\n[${b.kode}] ${b.teks}`);
        if (b.harapan) console.log(`   Harapan: ${b.harapan}`);
        if (b.jenis === 'aturan') console.log('   Buktikan di layar: satu percobaan yang sesuai aturan dan satu yang melanggar. Bila mustahil lewat layar, pakai status "kode" dengan bukti "app/...php:baris".');
        if (b.jenis === 'unduhan') console.log(`   Unduh lewat tombolnya, lalu: node scripts/uji-akhir/uji.mjs berkas <berkas> ${b.kode}`);
        if (b.kecurigaan?.length) console.log(`   Kecurigaan alat ukur, nilai satu per satu:\n     - ${b.kecurigaan.join('\n     - ')}`);
    }

    if (otomatis.length) {
        console.log(`\nYANG HARUS TEREKAM SENDIRI DI PAKET INI (${otomatis.length}, ditampilkan paling banyak 30). Jangan dicatat, tetapi jalankan sungguhan di layar:`);
        for (const b of otomatis.slice(0, 30)) console.log(`  ${b.kode}  ${b.label ?? b.teks}  kurang: ${b.apa.join(', ')}`);
        console.log('  Arti: "buka" jendelanya dibuka, "tolak" dikirim dengan isian salah atau melanggar aturan lalu ditolak, "berhasil" dikirim dengan isian benar lalu diterima, "klik" tautannya ditekan.');
    }
    console.log(`\n${PETUNJUK}`);
}

/** Memeriksa satu bukti: kode jejak, tangkapan layar, berkas unduhan, atau baris kode. Kembalikan alasan bila ditolak. */
function buktiSalah(bukti, k) {
    if (/^J/.test(bukti)) return k.jejak.some((j) => j.id === bukti) ? null : `${bukti} tidak ada di jejak uji ini`;
    if (/^(app|config|routes|database|resources)\//.test(bukti)) {
        const [berkas, baris] = bukti.split(':');
        const letak = path.join(AKAR, berkas);
        return fs.existsSync(letak) && Number(baris) > 0 && Number(baris) <= fs.readFileSync(letak, 'utf8').split('\n').length ? null : `${bukti} bukan baris kode yang ada`;
    }
    const letak = path.resolve(KERJA, bukti);
    if (!letak.startsWith(KERJA) || !fs.existsSync(letak)) return `${bukti} tidak ditemukan di pengujian/uji-akhir/`;
    return fs.statSync(letak).mtimeMs >= k.mulai ? null : `${bukti} dibuat sebelum uji ini dimulai`;
}

/** Mencatat hasil. Satu butir salah tidak menggagalkan butir lain. */
function catat(k, berkas) {
    const masuk = baca(path.resolve(berkas ?? ''), null);
    if (!Array.isArray(masuk)) gagal('Berkas hasil tidak ditemukan atau bukan daftar JSON.');
    if (masuk.length > 12) gagal('Paling banyak 12 butir sekali catat. Kerjakan dan catat bertahap.');
    if (Date.now() - k.buku.terakhir < 45_000) gagal('Terlalu cepat. Kerjakan butirnya satu per satu di layar, baru dicatat.');

    const laporan = fs.existsSync(LAPORAN) ? fs.readFileSync(LAPORAN, 'utf8') : '';
    const sama = (t) => t.toLowerCase().replace(/[^a-z]+/g, ' ').trim();
    const pernah = new Map(Object.entries(k.buku.hasil).map(([kode, h]) => [sama(h.catatan), kode]));
    const dipakai = {};
    for (const h of Object.values(k.buku.hasil)) for (const b of h.bukti ?? []) dipakai[b] = (dipakai[b] ?? 0) + 1;
    let diterima = 0;

    for (const satu of masuk) {
        const b = k.butir.find((x) => x.kode === satu.kode);
        const bukti = satu.bukti ?? [];
        const catatan = String(satu.catatan ?? '').trim();
        const tolak = (() => {
            if (!b) return 'kodenya tidak ada di daftar';
            if (!['lulus', 'gagal', 'terhalang', 'tunda', 'kode'].includes(satu.status)) return 'status harus lulus, gagal, terhalang, tunda, atau kode';
            if (catatan.length < 40) return 'catatan terlalu pendek. Tulis data yang dipakai dan apa yang terlihat';
            if (pernah.has(sama(catatan)) && pernah.get(sama(catatan)) !== b.kode) return `catatannya sama dengan ${pernah.get(sama(catatan))}. Tulis yang benar-benar terlihat pada butir ini`;
            if (satu.status === 'tunda') {
                if (!(URUTAN.indexOf(satu.ke) > URUTAN.indexOf(b.paket))) return 'hanya dapat ditunda ke paket yang lebih akhir';
                return (k.buku.pindah[b.kode]?.kali ?? 0) >= 2 ? 'sudah dua kali ditunda. Siapkan sendiri datanya lalu kerjakan' : null;
            }
            if (satu.status === 'terhalang') {
                if (catatan.length < 100) return 'alasan terhalang minimal 100 huruf, berisi semua cara yang sudah dicoba';
                return Object.values(k.buku.hasil).filter((h) => h.status === 'terhalang').length >= MAKS_TERHALANG ? `sudah ada ${MAKS_TERHALANG} butir terhalang. Cari cara mengerjakannya` : null;
            }
            if (satu.status === 'gagal' && !new RegExp(`^### ${satu.temuan}\\b`, 'm').test(laporan)) return `temuan ${satu.temuan ?? '(kosong)'} belum ditulis di docs/prompt/laporan-uji-akhir.md sebagai "### T<nomor> ..."`;
            if (satu.status === 'kode' && (!['aturan', 'tombol'].includes(b.jenis) || !bukti.some((x) => /^app\//.test(x)))) return 'status kode hanya untuk butir aturan (R) dan tombol (T), dengan bukti app/...php:baris';
            if (satu.status === 'kode' && b.jenis === 'tombol' && kurang(b, k).some((x) => x !== 'tolak')) return 'jalankan dulu tombolnya sampai berhasil. Status kode hanya menggantikan bukti "tolak"';
            if (['tombol', 'log'].includes(b.jenis) && satu.status === 'lulus' && !b.perlu?.includes('klik')) return 'butir ini terekam sendiri saat dijalankan di layar, tidak dapat dicatat lulus';

            const lembar = k.sapu.lembar[b.kode];
            if (['lembar', 'unduhan'].includes(b.jenis)) {
                if (!lembar) return `buat lembarnya dulu: node scripts/uji-akhir/uji.mjs berkas <berkas> ${b.kode}`;
                if (Date.parse(lembar.dibuat) < k.mulai || sidik(satu.sandi ?? '') !== lembar.sidik) return `sandi salah. Buka gambar pengujian/uji-akhir/${lembar.berkas} dan baca sandi di pojok kanan atasnya`;
                if (lembar.kecurigaan?.length && catatan.length < 80 + Math.min(lembar.kecurigaan.length, 6) * 20) return `lembar ini punya ${lembar.kecurigaan.length} kecurigaan alat ukur. Nilai satu per satu di catatan`;
                return null;
            }
            if (b.jenis === 'akses' || b.jenis === 'galat') return null;
            if (bukti.length === 0) return 'belum ada bukti (kode J..., layar/..., unduhan/..., atau lembar/...)';
            const salah = bukti.map((x) => buktiSalah(x, k)).find(Boolean);
            if (salah) return salah;
            const batas = { skenario: 3, aturan: 8, kalimat: 10 }[b.jenis] ?? 5;
            const basi = bukti.every((x) => (dipakai[x] ?? 0) >= batas);
            return basi ? `semua buktinya sudah dipakai ${batas} kali untuk butir lain. Ambil bukti khusus butir ini` : null;
        })();

        if (tolak) { console.log(`TIDAK DITERIMA ${satu.kode}: ${tolak}.`); process.exitCode = 1; continue; }
        if (satu.status === 'tunda') k.buku.pindah[b.kode] = { ke: satu.ke, kali: (k.buku.pindah[b.kode]?.kali ?? 0) + 1, catatan };
        else {
            k.buku.hasil[b.kode] = { status: satu.status, bukti, temuan: satu.temuan, catatan, waktu: new Date().toISOString() };
            pernah.set(sama(catatan), b.kode);
            for (const x of bukti) dipakai[x] = (dipakai[x] ?? 0) + 1;
        }
        diterima++;
    }

    if (diterima) k.buku.terakhir = Date.now();
    simpanBuku(k.buku);
    const n = Object.values(sisa(k)).flat().length;
    console.log(`${diterima} butir diterima. Sisa seluruh uji: ${n}. Lanjutkan: node scripts/uji-akhir/uji.mjs lanjut`);
}

const simpanBuku = (buku) => fs.writeFileSync(BUKU, JSON.stringify(buku, null, 1));

/** Menandai satu sapuan selesai setelah memeriksa tidak ada halaman yang tertinggal. */
function sapuan(k, nama) {
    const wajib = baca(path.join(KERJA, 'daftar.json')).halaman;
    const awalan = { tampilan: (u) => `G:${u === '/' ? 'landing' : u}`, jendela: (u) => `jendela:/${u}`, mesin: (u) => `mesin:${u === '/' ? '/' : `/${u}`}` }[nama];
    if (nama === 'akses') {
        const belum = ['tamu', 'admin', 'operator', 'kepala', 'bendahara', 'guru', 'guru2', 'gurub1', 'wali', 'calonwali5'].filter((p) => !k.sapu.selesai[`akses:${p}`]);
        if (belum.length) gagal(`Sapuan akses belum selesai untuk: ${belum.join(', ')}`);
    } else if (awalan) {
        const belum = wajib.filter((h) => !h.uri.includes('{') && (nama !== 'jendela' || h.uri.startsWith('staf')) && !k.sapu.selesai[awalan(h.uri)]).map((h) => h.uri);
        const kosong = Object.keys(k.sapu.belumAdaData ?? {});
        if (belum.length) gagal(`Sapuan ${nama} belum selesai untuk: ${belum.join(', ')}`);
        if (kosong.length) gagal(`Halaman ini belum punya data sehingga belum disapu: ${kosong.join(', ')}. Buat datanya di layar, lalu jalankan sapuan lagi.`);
    } else gagal('Nama sapuan: akses, tampilan, jendela, atau mesin.');
    k.buku.sapuan = { ...k.buku.sapuan, [nama]: new Date().toISOString() };
    simpanBuku(k.buku);
    console.log(`Sapuan ${nama} diterima. Lanjutkan: node scripts/uji-akhir/uji.mjs lanjut`);
}

/** Mengubah PDF, Excel, atau Word menjadi lembar gambar bersandi. */
async function berkas(k, letak, kode) {
    const asal = [letak, path.join(KERJA, letak ?? '')].find((x) => x && fs.existsSync(x));
    if (!asal) gagal('Berkasnya tidak ditemukan.');
    if (!k.butir.some((b) => b.kode === kode && b.jenis === 'unduhan')) gagal('Kodenya harus berawalan D: dan ada di daftar.');
    const nama = kode.slice(2);
    const tempat = path.join(KERJA, 'bahan', nama);
    fs.rmSync(tempat, { recursive: true, force: true });
    fs.mkdirSync(tempat, { recursive: true });
    const jenis = path.extname(asal).toLowerCase();

    if (['.jpg', '.jpeg', '.png', '.webp'].includes(jenis)) {
        await buatLembar(kode, path.basename(asal), [{ nama: path.basename(asal), berkas: path.resolve(asal), lebar: 900 }]);
    } else {
        let pdf = path.resolve(asal);
        if (jenis !== '.pdf') {
            execFileSync('C:/Program Files/LibreOffice/program/soffice.exe', ['--headless', '--convert-to', 'pdf', '--outdir', tempat, pdf], { stdio: 'ignore', timeout: 180_000 });
            pdf = path.join(tempat, `${path.basename(asal, path.extname(asal))}.pdf`);
        }
        const skrip = 'import sys, pymupdf\nd = pymupdf.open(sys.argv[1])\nn = len(d)\nfor i, h in enumerate(d):\n    if i < 11 or i == n - 1:\n        h.get_pixmap(dpi=110).save(f"{sys.argv[2]}/{i + 1:03d}.png")\nprint(n)';
        const jumlah = execFileSync('python', ['-c', skrip, pdf, tempat], { encoding: 'utf8' }).trim();
        const gambar = fs.readdirSync(tempat).filter((f) => f.endsWith('.png')).sort().map((f) => ({ nama: `Halaman ${Number(f.slice(0, 3))} dari ${jumlah}`, berkas: path.join(tempat, f), lebar: 900 }));
        await buatLembar(kode, `${path.basename(asal)}, ${jumlah} halaman`, gambar);
    }
    await tutupPembuat();

    if (jenis === '.xlsx') {
        const isi = 'import sys, openpyxl\nsys.stdout.reconfigure(encoding="utf-8")\nb = openpyxl.load_workbook(sys.argv[1])\nfor l in b:\n    print(f"Lembar {l.title}: {l.max_row} baris x {l.max_column} kolom, beku {l.freeze_panes}")\n    for r in l.iter_rows(max_row=6):\n        print("  " + " | ".join(f"{c.value!s:.30}[{type(c.value).__name__}]" for c in r if c.value is not None))';
        console.log(execFileSync('python', ['-c', isi, path.resolve(asal)], { encoding: 'utf8' }));
    }
    console.log(`Lembar siap: pengujian/uji-akhir/lembar/. Buka gambar ${path.join(KERJA, baca(path.join(KERJA, 'sapu.json')).lembar[kode].berkas)}, periksa semua halamannya, lalu catat ${kode} beserta sandinya.`);
}

/** Ringkasan kemajuan per paket. */
function status(k) {
    const semua = sisa(k);
    for (const p of URUTAN) { const total = k.butir.filter((b) => b.paket === p).length; console.log(`${p} ${PAKET[p].padEnd(45)} ${total - semua[p].length}/${total}`); }
    const hitung = Object.values(k.buku.hasil).reduce((h, x) => ({ ...h, [x.status]: (h[x.status] ?? 0) + 1 }), {});
    console.log('Dicatat:', JSON.stringify(hitung), 'Jejak layar:', k.jejak.length, 'Antrean gagal:', k.nyata.gagal_antre);
}

/** Pemeriksaan akhir. Bila lolos, menulis tabel cakupan ke laporan dan mengizinkan penutupan. */
function selesai(k) {
    const semua = sisa(k);
    const belum = Object.values(semua).flat();
    const sapuanBelum = URUTAN.flatMap((p) => sapuanKurang(p, k));
    if (belum.length || sapuanBelum.length) gagal(`Masih ada ${belum.length} butir dan ${sapuanBelum.length} sapuan tanpa bukti. Jalankan: node scripts/uji-akhir/uji.mjs lanjut`);

    const kotor = execFileSync('git', ['status', '--porcelain', '--', 'app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'tests', 'scripts', 'docs', 'public', 'composer.json', 'package.json'], { cwd: AKAR, encoding: 'utf8' }).split('\n').filter((b) => b && !/docs\/prompt\//.test(b));
    if (kotor.length) gagal(`Ada berkas projek yang berubah, padahal uji ini tidak boleh mengubah kode. Kembalikan yang Anda ubah:\n${kotor.join('\n')}`);

    const isi = fs.existsSync(LAPORAN) ? fs.readFileSync(LAPORAN, 'utf8') : '';
    for (const judul of ['## Ringkasan', '## Temuan', '## Penilaian tampilan dan kemudahan pakai', '## Kalimat yang perlu diperbaiki']) if (!isi.includes(judul)) gagal(`Laporan belum memuat bagian "${judul}".`);
    const temuan = [...isi.matchAll(/^### (T\d+)\b/gm)].map((m) => m[1]);
    const kembar = temuan.filter((t, i) => temuan.indexOf(t) !== i);
    if (kembar.length) gagal(`Nomor temuan kembar di laporan: ${kembar.join(', ')}`);

    const tabel = URUTAN.map((p) => {
        const daftar = k.butir.filter((b) => b.paket === p);
        const jumlah = (s) => daftar.filter((b) => k.buku.hasil[b.kode]?.status === s).length;
        return `| ${p}. ${PAKET[p]} | ${daftar.length} | ${daftar.length - jumlah('gagal') - jumlah('terhalang') - jumlah('kode')} | ${jumlah('gagal')} | ${jumlah('kode')} | ${jumlah('terhalang')} |`;
    }).join('\n');
    const terhalang = Object.entries(k.buku.hasil).filter(([, h]) => h.status === 'terhalang').map(([kode, h]) => `- ${kode}: ${h.catatan}`).join('\n') || 'Tidak ada.';
    const cakupan = `## Cakupan (ditulis otomatis oleh penjaga uji)\n\nMulai ${k.keadaan.mulai}, selesai ${new Date().toLocaleString('sv-SE')}. Jejak layar yang terekam: ${k.jejak.length}.\n\n| Paket | Butir | Lulus | Gagal | Dibuktikan dari kode | Terhalang |\n|---|---|---|---|---|---|\n${tabel}\n\nYang terhalang:\n\n${terhalang}\n`;
    fs.writeFileSync(LAPORAN, `${isi.split('## Cakupan (ditulis otomatis')[0].trimEnd()}\n\n${cakupan}`);
    const letak = path.join(KERJA, 'keadaan.json');
    fs.writeFileSync(letak, JSON.stringify({ ...k.keadaan, lolos: true }, null, 4));
    console.log('LOLOS. Hentikan pekerja antrean, lalu jalankan: php scripts/uji-akhir/alat.php tutup');
}

try {
    const [, , perintah = 'lanjut', satu, dua] = process.argv;
    const k = muat();
    if (perintah === 'lanjut') lanjut(k);
    else if (perintah === 'catat') catat(k, satu);
    else if (perintah === 'berkas') await berkas(k, satu, dua);
    else if (perintah === 'sapuan') sapuan(k, satu);
    else if (perintah === 'status') status(k);
    else if (perintah === 'selesai') selesai(k);
    else gagal('Perintah: lanjut, catat, berkas, sapuan, status, atau selesai.');
} catch (e) {
    if (e.message !== 'henti') throw e;
}
