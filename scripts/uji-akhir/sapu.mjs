/**
 * Penyapu tampilan dan hak akses uji akhir (docs/prompt/uji-akhir.md).
 *
 *   node scripts/uji-akhir/sapu.mjs tampilan   setiap halaman dan tab: 8 lebar, terang dan gelap, digulir, menu tabel terbuka
 *   node scripts/uji-akhir/sapu.mjs jendela    setiap jendela isian dan konfirmasi, di PC dan ponsel
 *   node scripts/uji-akhir/sapu.mjs mesin      Firefox, WebKit, Edge, zoom 200%, ponsel diputar
 *   node scripts/uji-akhir/sapu.mjs akses      setiap alamat x setiap peran, beserta tombol yang tampil
 *
 * Tambahkan --menit 9 agar berhenti sendiri dan dapat dilanjutkan dengan perintah yang sama. Yang sudah disapu dilewati.
 * Tambahkan --hanya /staf/murid untuk menyapu satu alamat saja.
 * Tambahkan --bagian 1/3, 2/3, dan 3/3 untuk menjalankan tiga proses bersamaan (tampilan, jendela, mesin).
 * Hasilnya lembar gambar di pengujian/uji-akhir/lembar/ yang wajib dilihat satu per satu.
 */
import crypto from 'node:crypto';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import { AKAR, ALAMAT, KERJA, aturMode, buka, kunciKomponen, masuk, paket } from './rekam.mjs';

const BERKAS = path.join(KERJA, 'sapu.json');
const hasil = fs.existsSync(BERKAS) ? JSON.parse(fs.readFileSync(BERKAS, 'utf8')) : { selesai: {}, lembar: {}, akses: {} };
/** Menyimpan hasil tanpa menimpa catatan proses sapu lain yang berjalan bersamaan. */
function simpan() {
    const letak = fs.existsSync(BERKAS) ? JSON.parse(fs.readFileSync(BERKAS, 'utf8')) : {};
    const gabungan = { ...letak, belumAdaData: hasil.belumAdaData ?? letak.belumAdaData };
    for (const bagian of ['selesai', 'lembar', 'akses']) gabungan[bagian] = { ...letak[bagian], ...hasil[bagian] };
    fs.writeFileSync(`${BERKAS}.${process.pid}`, JSON.stringify(gabungan, null, 1));
    fs.renameSync(`${BERKAS}.${process.pid}`, BERKAS);
}
const sidik = (teks) => crypto.createHash('sha256').update(`telaga:${teks.toUpperCase()}`).digest('hex');
const rapi = (teks) => teks.replace(/[{}]/g, '').replace(/[^\w-]+/g, '-').replace(/^-|-$/g, '') || 'depan';

const menit = Number(process.argv[process.argv.indexOf('--menit') + 1]) || 9999;
const habis = Date.now() + menit * 60_000;
const masihSempat = () => Date.now() < habis;
const hanya = process.argv.includes('--hanya') ? process.argv[process.argv.indexOf('--hanya') + 1] : null;

/* ---------- Lembar gambar ---------- */

let pembuat = null;

/** Menggabungkan kejanggalan yang sama di beberapa lebar menjadi satu baris. */
function gabung(catatan) {
    const kelompok = new Map();
    for (const c of catatan) {
        const [, lebar, isi] = /^(\d+px(?:, [^:]{1,40})?): (.*)$/s.exec(c) ?? [null, '', c];
        const kunci = isi.replace(/#key-bindings-\d+/g, '').replace(/\(?\d+px\)?|\d+x\d+/g, '…');
        const satu = kelompok.get(kunci) ?? { isi, lebar: new Set() };
        if (lebar) satu.lebar.add(lebar);
        kelompok.set(kunci, satu);
    }
    return [...kelompok.values()].map((k) => (k.lebar.size ? `${[...k.lebar].join('; ')}: ` : '') + k.isi);
}

/** Menyusun beberapa tangkapan layar menjadi satu lembar bersandi. Sandinya hanya tertulis di gambar. */
export async function buatLembar(kode, judul, gambar, catatan = [], lebarLembar = 1900) {
    const { chromium } = paket('playwright');
    pembuat ??= await chromium.launch();
    const sandi = Array.from({ length: 4 }, () => 'ACDEFHJKLMNPRTUVWXY3479'[crypto.randomInt(23)]).join('');
    const halaman = path.join(KERJA, 'lembar', `${rapi(kode)}.html`);
    const isi = gambar.map((g) => `<figure style="width:${g.lebar}px"><figcaption>${g.nama}</figcaption><img src="${pathToFileURL(g.berkas)}"></figure>`).join('');
    fs.writeFileSync(halaman, `<meta charset="utf-8"><style>body{margin:0;padding:12px;background:#777;font:600 18px system-ui;width:${lebarLembar}px}header{display:flex;justify-content:space-between;background:#fff;padding:8px 14px}main{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;align-items:flex-start}figure{margin:0;background:#fff;padding:4px}figcaption{padding:4px}img{width:100%;display:block;border:1px solid #000}b{background:#fd0;padding:2px 12px;letter-spacing:3px}</style><header><span>${kode} · ${judul}</span><span>Sandi lembar <b>${sandi}</b></span></header><main>${isi}</main>`);
    const page = await pembuat.newPage({ viewport: { width: lebarLembar + 24, height: 900 } });
    await page.goto(pathToFileURL(halaman).href, { waitUntil: 'load' });
    const berkas = `lembar/${rapi(kode)}.png`;
    await page.screenshot({ path: path.join(KERJA, berkas), fullPage: true });
    await page.close();
    fs.unlinkSync(halaman);
    hasil.lembar[kode] = { judul, berkas, sidik: sidik(sandi), dibuat: new Date().toISOString(), gambar: gambar.map((g) => path.relative(KERJA, g.berkas).replaceAll('\\', '/')), kecurigaan: gabung(catatan).slice(0, 30) };
    simpan();
    return hasil.lembar[kode];
}

/** Menutup peramban pembuat lembar. */
export async function tutupPembuat() {
    await pembuat?.close();
    pembuat = null;
}

/* ---------- Pengukuran otomatis ---------- */

/** Mencari kejanggalan tata letak di halaman yang sedang tampil. Dijalankan di dalam peramban. */
function ukur() {
    const temuan = [];
    const lebar = innerWidth;
    const tampak = (el) => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && Number(s.opacity) > 0.05 && el.checkVisibility?.({ checkOpacity: true }) !== false; };
    const sebut = (el) => `${el.tagName.toLowerCase()}${el.id ? `#${el.id.slice(0, 30)}` : ''}${typeof el.className === 'string' && el.className ? `.${el.className.trim().split(/\s+/).slice(0, 2).join('.')}` : ''} "${(el.getAttribute('aria-label') || el.innerText || '').replace(/\s+/g, ' ').trim().slice(0, 40)}"`;
    const bergulir = (el) => { for (let a = el.parentElement; a && a !== document.body; a = a.parentElement) if (/(auto|scroll|hidden|clip)/.test(getComputedStyle(a).overflowX)) return true; return false; };
    const semua = [...document.querySelectorAll('body *')].filter(tampak);

    const lebih = document.documentElement.scrollWidth - lebar;
    if (lebih > 1) temuan.push(`halaman bergeser ke samping ${lebih}px, misalnya ${semua.filter((el) => el.getBoundingClientRect().right > lebar + 1 && !bergulir(el)).slice(-2).map(sebut).join('; ')}`);

    const menempel = (el) => { for (let a = el; a; a = a.parentElement) if (/fixed|sticky/.test(getComputedStyle(a).position)) return true; return false; };
    const sentuh = new Map();
    const lapisan = (el) => el.closest('.fi-dropdown-panel, .fi-modal, [role=dialog], [role=listbox], [popover]');
    const tombol = semua.filter((el) => el.matches('button, a[href], [role=button], input:not([type=hidden]), select, textarea'));
    for (const el of tombol) {
        const r = el.getBoundingClientRect();
        const ikon = el.matches('button, a') && !el.innerText.trim() ? [...el.querySelectorAll('svg, img')].find(tampak) : null;
        if (ikon && !el.querySelector('img') && r.width > r.height * 1.8 && r.width > 50) temuan.push(`tombol ikon melebar ${Math.round(r.width)}x${Math.round(r.height)}: ${sebut(el)}`);
        if (ikon) { const i = ikon.getBoundingClientRect(); const geser = Math.abs((i.left + i.right - r.left - r.right) / 2); if (geser > 4 && r.width < 80) temuan.push(`ikon tidak di tengah tombol (${Math.round(geser)}px): ${sebut(el)}`); }
        if (lebar < 640 && el.matches('button:not(.fi-ta-header-cell-sort-btn), [role=button], select') && (r.height < 30 || r.width < 28)) sentuh.set(el.className, `area sentuh kecil ${Math.round(r.width)}x${Math.round(r.height)}: ${sebut(el)}`);
    }

    temuan.push(...sentuh.values());

    const dalamLayar = tombol.filter((el) => { const r = el.getBoundingClientRect(); return r.bottom > 0 && r.top < innerHeight; }).slice(0, 120);
    for (const [i, a] of dalamLayar.entries()) for (const b of dalamLayar.slice(i + 1)) {
        if (a.contains(b) || b.contains(a) || lapisan(a) !== lapisan(b)) continue;
        const [x, y] = [a.getBoundingClientRect(), b.getBoundingClientRect()];
        const [tx, ty] = [Math.min(x.right, y.right) - Math.max(x.left, y.left), Math.min(x.bottom, y.bottom) - Math.max(x.top, y.top)];
        const [cx, cy] = [(Math.max(x.left, y.left) + Math.min(x.right, y.right)) / 2, (Math.max(x.top, y.top) + Math.min(x.bottom, y.bottom)) / 2];
        const atas = document.elementFromPoint(cx, cy);
        if (tx > 6 && ty > 6 && atas && (a.contains(atas) || b.contains(atas)) && !menempel(a) && !menempel(b) && !a.matches('.fi-select-input-value-remove-btn') && !b.matches('.fi-select-input-value-remove-btn') && !a.closest('.fi-topbar, header, nav') && !b.closest('.fi-topbar, header, nav')) temuan.push(`bertumpuk: ${sebut(a)} dengan ${sebut(b)}`);
    }

    for (const el of semua) {
        const teks = [...el.childNodes].filter((n) => n.nodeType === 3).map((n) => n.textContent).join('').trim();
        if (!teks) continue;
        const s = getComputedStyle(el);
        if (el.scrollWidth > el.clientWidth + 2 && el.clientWidth > 0 && /hidden|clip/.test(s.overflowX) && s.textOverflow !== 'ellipsis' && !el.closest('.sr-only, .fi-sr-only, .fi-skip-link')) temuan.push(`teks terpotong: ${sebut(el)}`);
        if (el.scrollWidth > el.clientWidth + 2 && s.textOverflow === 'ellipsis' && el.closest('button, [role=tab], .fi-dropdown-list-item, th, .fi-btn')) temuan.push(`tulisan tombol atau menu terpotong titik-titik: ${sebut(el)}`);
        if (/\b(undefined|null|NaN|\[object)\b|\{\{|\}\}/.test(teks)) temuan.push(`teks janggal: "${teks.slice(0, 60)}"`);
        if (/\b(Save|Cancel|Delete|Create|Search|Loading|Showing|results|Select an|Upload|Submit|Close|Next|Previous|No records|Sign in|Login|Logout|Dashboard)\b/.test(teks) && !el.closest('code, pre, .fi-ta-record, tbody')) temuan.push(`mungkin bahasa Inggris: "${teks.slice(0, 60)}"`);
        if (/\b\d{4}-\d{2}-\d{2}\b/.test(teks)) temuan.push(`tanggal bukan dd/mm/yyyy: "${teks.slice(0, 60)}"`);
    }

    for (const g of document.images) if (tampak(g) && g.complete && g.naturalWidth === 0) temuan.push(`gambar rusak: ${g.getAttribute('src')?.slice(0, 80)}`);
    return [...new Set(temuan)].slice(0, 15);
}

/** Jarak footer ke tepi bawah atau bilah menempel, saat halaman digulir sampai habis. Dijalankan di dalam peramban. */
function ukurBawah() {
    const footer = [...document.querySelectorAll('footer, .fi-footer')].filter((f) => f.getBoundingClientRect().height > 0).at(-1);
    if (!footer) return [];
    const bilah = [...document.querySelectorAll('body *')].filter((el) => { const s = getComputedStyle(el); const r = el.getBoundingClientRect(); return s.position === 'fixed' && s.visibility !== 'hidden' && r.height > 30 && r.height < 200 && r.width > innerWidth * 0.8 && Math.abs(r.bottom - innerHeight) < 3; });
    const batas = Math.min(innerHeight, ...bilah.map((b) => b.getBoundingClientRect().top));
    const jarak = Math.round(batas - footer.getBoundingClientRect().bottom);
    if (jarak > 24) return [`ruang kosong ${jarak}px di bawah footer`];
    return jarak < -3 ? [`footer tertutup bilah bawah ${-jarak}px`] : [];
}

const LEBAR = [[1920, 1080], [1536, 864], [1366, 768], [1024, 768], [768, 1024], [390, 844], [360, 800], [320, 640]];

/** Menunggu halaman tenang: jaringan, Livewire, huruf, dan animasi masuk. */
async function tenang(page, jeda = 900) {
    await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {});
    await page.waitForTimeout(jeda);
}

/** Tangkapan layar mentah untuk lembar. */
async function potret(page, kode, nama, lebar) {
    const berkas = path.join(KERJA, 'layar', `sapu-${rapi(kode)}-${rapi(nama)}.png`);
    await page.screenshot({ path: berkas });
    return { nama, berkas, lebar };
}

const gulir = (page, letak) => page.evaluate((l) => { window.scrollTo({ top: l === 'bawah' ? document.documentElement.scrollHeight : l, behavior: 'instant' }); }, letak);

/* ---------- Daftar halaman ---------- */

/** Alamat nyata setiap halaman, dengan id contoh dari database. */
function daftarAlamat() {
    const daftar = JSON.parse(fs.readFileSync(path.join(KERJA, 'daftar.json'), 'utf8'));
    const contoh = JSON.parse(execFileSync('php', ['scripts/uji-akhir/alat.php', 'contoh'], { cwd: AKAR, encoding: 'utf8' }));
    const halaman = [];
    for (const h of daftar.halaman) {
        if (!h.uri.includes('{')) { halaman.push({ ...h, url: `/${h.uri}`.replace('//', '/') }); continue; }
        const ids = (contoh[h.uri] ?? []).filter((id) => id !== null && id !== 0);
        if (h.uri.includes('{token}')) { halaman.push({ ...h, url: `/${h.uri.replace('{token}', 'tautan-salah')}` }); continue; }
        if (ids.length === 0) { hasil.belumAdaData ??= {}; hasil.belumAdaData[h.uri] = 'Belum ada data contoh. Buat datanya lewat uji fungsi, lalu jalankan sapu lagi.'; continue; }
        delete hasil.belumAdaData?.[h.uri];
        for (const id of ids) halaman.push({ ...h, url: `/${h.uri.replace(/\{\w+\}/, id)}` });
    }
    halaman.push({ uri: 'halaman-tidak-ada', akun: null, url: '/halaman-tidak-ada' }, { uri: 'staf/halaman-tidak-ada', akun: 'admin', url: '/staf/halaman-tidak-ada' }, { uri: 'staf/pengaturan (ditolak)', akun: 'guru', url: '/staf/pengaturan' });
    // --bagian 2/3 membagi halaman ke beberapa proses yang berjalan bersamaan.
    const [ke, dari] = (process.argv.includes('--bagian') ? process.argv[process.argv.indexOf('--bagian') + 1] : '1/1').split('/').map(Number);
    if (dari > 1) return { halaman: halaman.filter((_, i) => i % dari === ke - 1), butir: daftar.butir };
    return { halaman: hanya ? halaman.filter((h) => h.url === hanya) : halaman, butir: daftar.butir };
}

/** Peramban per akun dan mesin, dipakai ulang agar tidak masuk berkali-kali. */
function kolamSesi() {
    const sesi = new Map();
    return {
        async ambil(akun, mesin = 'chromium') {
            const kunci = `${akun}|${mesin}`;
            if (!sesi.has(kunci)) {
                const satu = await buka({ mesin, rekam: false });
                satu.page.on('pageerror', (e) => satu.galat.push(`galat skrip: ${e.message.slice(0, 120)}`));
                satu.page.on('response', (r) => { if (r.status() >= 400 && r.url().startsWith(ALAMAT)) satu.galat.push(`respons ${r.status()}: ${r.url().replace(ALAMAT, '').slice(0, 100)}`); });
                satu.galat = [];
                if (akun && !(await masuk(satu.page, akun)) && !(await masuk(satu.page, akun))) {
                    await satu.peramban.close();
                    throw new Error(`Tidak dapat masuk sebagai ${akun}. Jika kata sandinya sudah diganti saat uji, tulis di pengujian/uji-akhir/akun.json lalu ulangi.`);
                }
                sesi.set(kunci, satu);
            }
            const satu = sesi.get(kunci);
            satu.galat = [];
            return satu;
        },
        async tutup() { for (const s of sesi.values()) await s.peramban.close(); },
    };
}

/** Menekan tab ke-n dari satu deret tab yang tampak dan mengembalikan namanya. */
const tabTampak = (page, pilih) => page.locator(pilih).filter({ visible: true });
const TAB_ISI = '.fi-sc-tabs [role=tab], .fi-tabs [role=tab]:not(a)';
const TAB_SARING = '.telaga-dt-pil > [role=tab]';

/* ---------- Perintah ---------- */

/** Menyapu satu keadaan halaman: ukur di semua lebar tanpa muat ulang, lalu potret dan susun lembarnya. */
async function sapuKeadaan(sesi, kode, judul) {
    const { page, galat } = sesi;
    const curiga = [];

    for (const [w, t] of LEBAR) {
        await page.setViewportSize({ width: w, height: t });
        await page.waitForTimeout(350);
        await gulir(page, 0);
        curiga.push(...(await page.evaluate(ukur)).map((s) => `${w}px: ${s}`));
        await gulir(page, 'bawah');
        await page.waitForTimeout(150);
        curiga.push(...(await page.evaluate(ukurBawah)).map((s) => `${w}px: ${s}`));
    }

    const gambar = [];
    const tata = async (nama, w, t, mode, letak, lebarGambar) => {
        await page.setViewportSize({ width: w, height: t });
        await aturMode(page, mode);
        await gulir(page, letak);
        await page.waitForTimeout(450);
        gambar.push(await potret(page, kode, nama, lebarGambar));
    };
    await tata('PC 1366 terang, atas', 1366, 768, 'light', 0, 930);
    await tata('PC 1366 terang, paling bawah', 1366, 768, 'light', 'bawah', 930);
    await tata('PC 1366 gelap', 1366, 768, 'dark', 0, 930);
    await tata('Tablet 768 terang', 768, 1024, 'light', 0, 440);
    await tata('Ponsel 360 terang, atas', 360, 800, 'light', 0, 330);
    await tata('Ponsel 360 terang, paling bawah', 360, 800, 'light', 'bawah', 330);
    await tata('Ponsel 360 gelap', 360, 800, 'dark', 0, 330);
    await aturMode(page, 'light');

    const { AxeBuilder } = paket('@axe-core/playwright');
    for (const [mode, w] of [['light', 1366], ['dark', 1366], ['light', 390]]) {
        await aturMode(page, mode);
        await page.setViewportSize({ width: w, height: 800 });
        await page.waitForTimeout(300);
        const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze().catch(() => ({ violations: [] }));
        curiga.push(...axe.violations.map((v) => `axe ${mode} ${w}px ${v.id} (${v.impact}, ${v.nodes.length} unsur), misalnya ${String(v.nodes[0].target).slice(0, 90)}`));
    }
    await aturMode(page, 'light');
    await buatLembar(kode, judul, gambar, [...galat.splice(0), ...curiga]);

    // Halaman panjang dipotret layar demi layar, karena bagian tengahnya tidak terlihat di lembar pertama.
    const panjang = [];
    for (const [nama, w, t, g] of [['PC', 1366, 768, 620], ['Ponsel', 360, 800, 262]]) {
        await page.setViewportSize({ width: w, height: t });
        await page.waitForTimeout(300);
        const tinggi = await page.evaluate(() => document.documentElement.scrollHeight);
        if (tinggi <= t * 2.1) continue;
        const layar = Math.min(Math.ceil(tinggi / (t - 120)) - 1, nama === 'PC' ? 12 : 21);
        for (let i = 1; i <= layar; i++) { await gulir(page, i * (t - 120)); await page.waitForTimeout(350); panjang.push(await potret(page, kode, `${nama} layar ${i + 1}`, g)); }
    }
    if (panjang.length) await buatLembar(`${kode}~gulir`, `${judul}, digulir layar demi layar`, panjang);
}

/** Kotak cari, filter, atur kolom, unduh, dan menu baris dibuka satu per satu di PC dan ponsel. */
async function sapuMenu(sesi, kode, judul) {
    const { page } = sesi;
    const gambar = [];
    const curiga = [];
    const pemicu = [
        ['cari', '.fi-ta-search-field'], ['filter', '.fi-ta-filters-trigger-action-ctn button, button[aria-label^="Filter"]'], ['kolom', 'button[aria-label="Pilih kolom"], button[aria-label="Atur Kolom"]'],
        ['unduh', 'button[aria-label="Unduh Data"]'], ['menu bilah', 'button[aria-label="Aksi lain"]'], ['tab lain', '.telaga-dt-lainnya-pemicu'], ['menu baris', 'tbody .fi-dropdown-trigger button'],
    ];
    for (const [w, t, g] of [[1366, 768, 620], [360, 800, 262]]) {
        for (const [nama, pilih] of pemicu) {
            await page.setViewportSize({ width: w, height: t });
            await page.reload({ waitUntil: 'load' });
            await tenang(page, 700);
            const tombol = page.locator(pilih).filter({ visible: true }).first();
            if (!(await tombol.count())) continue;
            // Hanya pembuka menu atau kotak cari. Tombol yang langsung mengunduh tidak ditekan di sini.
            if (nama === 'unduh' && !(await tombol.evaluate((el) => Boolean(el.closest('.fi-dropdown-trigger, [x-ref=trigger]') ?? el.getAttribute('aria-haspopup'))))) continue;
            await tombol.click({ timeout: 5000 }).catch((e) => curiga.push(`${w}px: tombol ${nama} tidak dapat ditekan (${e.message.split('\n')[0].slice(0, 80)})`));
            await page.waitForTimeout(600);
            if (nama === 'cari') await page.locator('.fi-ta-search-field input').first().fill('contoh');
            await page.waitForTimeout(nama === 'cari' ? 1300 : 200);
            curiga.push(...(await page.evaluate(ukur)).map((s) => `${w}px, ${nama} terbuka: ${s}`));
            gambar.push(await potret(page, `${kode}~menu`, `${w}px ${nama}`, g));
        }
    }
    if (gambar.length) await buatLembar(`${kode}~menu`, `${judul}, menu dan kotak cari terbuka`, gambar, curiga);
}

/** Membandingkan letak unsur setelah pindah lewat menu (tanpa muat ulang) dengan setelah dimuat ulang. */
async function bandingkanNavigasi(page, url) {
    const letak = () => page.evaluate(() => [...document.querySelectorAll('main h1, main section, main table, .fi-ta-header-toolbar, .fi-ta-header-toolbar button, footer, .fi-footer, main form')].filter((el) => el.getBoundingClientRect().width > 0).slice(0, 40).map((el) => { const r = el.getBoundingClientRect(); return [el.tagName + (el.getAttribute('aria-label') ?? ''), Math.round(r.left), Math.round(r.top + scrollY), Math.round(r.width), Math.round(r.height)]; }));
    const curiga = [];
    for (const [w, t] of [[1366, 768], [360, 800]]) {
        await page.setViewportSize({ width: w, height: t });
        await page.goto(`${ALAMAT}/staf/profil`, { waitUntil: 'load' });
        await tenang(page, 500);
        if (!(await page.evaluate((u) => (window.Livewire?.navigate ? (window.Livewire.navigate(u), true) : false), url))) return [];
        await page.waitForURL(`**${url}*`, { timeout: 15000 }).catch(() => {});
        await tenang(page, 1500);
        const lewatMenu = await letak();
        await page.reload({ waitUntil: 'load' });
        await tenang(page, 1500);
        const muatUlang = await letak();
        if (lewatMenu.length !== muatUlang.length) curiga.push(`${w}px: jumlah unsur berbeda setelah pindah lewat menu (${lewatMenu.length}) dan setelah muat ulang (${muatUlang.length})`);
        else { const beda = muatUlang.findIndex((u, i) => u.slice(1).some((n, j) => Math.abs(n - lewatMenu[i][j + 1]) > 4)); if (beda >= 0) curiga.push(`${w}px: letak berbeda setelah pindah lewat menu: ${lewatMenu[beda].join(' ')} dibanding ${muatUlang[beda].join(' ')}`); }
    }
    return curiga;
}

/** Setiap halaman dan setiap tabnya. */
async function tampilan() {
    const { halaman } = daftarAlamat();
    const halamanLain = new Set(JSON.parse(fs.readFileSync(path.join(KERJA, 'daftar.json'), 'utf8')).halaman.map((h) => `/${h.uri}`));
    const kolam = kolamSesi();
    let sisa = 0;
    for (const h of halaman) {
        const kode = `G:${h.url === '/' ? 'landing' : h.url.slice(1)}`.replace(' ', '');
        if (hasil.selesai[kode]) continue;
        if (!masihSempat()) { sisa++; continue; }
        try {
            const sesi = await kolam.ambil(h.akun);
            const { page } = sesi;
            await page.setViewportSize({ width: 1366, height: 768 });
            await page.goto(ALAMAT + h.url, { waitUntil: 'load' });
            await tenang(page);
            // Alamat induk (misalnya /staf/kas) hanya mengalihkan ke halaman lain yang punya lembarnya sendiri.
            const tiba = new URL(page.url()).pathname;
            if (tiba !== h.url && halamanLain.has(tiba)) { hasil.selesai[kode] = `dialihkan ke ${tiba}`; hasil.selesai[`mesin:${h.url}`] = true; simpan(); continue; }
            const judul = `${h.url} sebagai ${h.akun ?? 'tamu'}`;
            const tabIsi = await tabTampak(page, TAB_ISI).allInnerTexts();
            const tabSaring = await tabTampak(page, TAB_SARING).count();

            if (tabIsi.length > 1) {
                for (let i = 0; i < tabIsi.length; i++) {
                    const nama = tabIsi[i].replace(/\s+/g, ' ').trim() || `tab ${i + 1}`;
                    if (hasil.lembar[`${kode}#${i + 1}`]) continue;
                    await page.setViewportSize({ width: 1366, height: 768 });
                    await page.goto(ALAMAT + h.url, { waitUntil: 'load' });
                    await tenang(page, 600);
                    await tabTampak(page, TAB_ISI).nth(i).click();
                    await tenang(page, 700);
                    await sapuKeadaan(sesi, `${kode}#${i + 1}`, `${judul}, tab ${nama}`);
                }
            } else {
                await sapuKeadaan(sesi, kode, judul);
            }

            if (tabSaring > 1) {
                const gambar = [];
                const curiga = [];
                for (const [w, t, g] of [[1920, 1080, 620], [360, 800, 262]]) {
                    await page.setViewportSize({ width: w, height: t });
                    await page.goto(ALAMAT + h.url, { waitUntil: 'load' });
                    await tenang(page, 700);
                    const kunci = await page.locator(TAB_SARING).evaluateAll((daftar) => daftar.map((d) => [d.dataset.kunci, d.innerText.replace(/\s+/g, ' ').trim()]));
                    for (const [k, nama] of kunci) {
                        await page.locator(`${TAB_SARING}[data-kunci="${k}"]`).evaluate((el) => el.click());
                        await tenang(page, 900);
                        curiga.push(...(await page.evaluate(ukur)).map((s) => `${w}px, tab ${nama}: ${s}`));
                        gambar.push(await potret(page, `${kode}~tab`, `${w}px tab ${nama || k}`, g));
                    }
                }
                await buatLembar(`${kode}~tab`, `${judul}, setiap tab saringan`, gambar, curiga);
            }

            if (await page.locator('.fi-ta').count()) await sapuMenu(sesi, kode, judul);

            if (h.url.startsWith('/staf') && tabIsi.length <= 1 && !h.uri.includes('tidak-ada') && !h.uri.includes('ditolak')) {
                const beda = await bandingkanNavigasi(page, h.url);
                if (beda.length && hasil.lembar[kode]) hasil.lembar[kode].kecurigaan.unshift(...beda);
            }
            hasil.selesai[kode] = true;
            simpan();
            console.log('tampilan', kode);
        } catch (e) {
            sisa++;
            console.log('GAGAL', kode, e.message.split('\n')[0]);
            if (/Tidak dapat masuk/.test(e.message)) break;
        }
    }
    await kolam.tutup();
    return sisa;
}

/** Setiap jendela yang dibuka tombol, di PC dan ponsel. Isinya tidak dikirim. */
async function jendela() {
    const { halaman, butir } = daftarAlamat();
    const sifat = Object.fromEntries(butir.filter((b) => b.jenis === 'tombol').map((b) => [b.kode.slice(2), b.sifat]));
    const kolam = kolamSesi();
    let sisa = 0;
    for (const h of halaman.filter((x) => x.url.startsWith('/staf') && !/tidak-ada|ditolak/.test(x.uri))) {
        const akunUji = h.akun === 'admin' && /keringanan|persetujuan/.test(h.url) ? 'kepala' : h.akun;
        const kodeHalaman = `jendela:${h.url}`;
        if (hasil.selesai[kodeHalaman]) continue;
        if (!masihSempat()) { sisa++; continue; }
        try {
            const sesi = await kolam.ambil(akunUji);
            const { page } = sesi;
            const muat = async (w, t) => { await page.setViewportSize({ width: w, height: t }); await page.goto(ALAMAT + h.url, { waitUntil: 'load' }); await tenang(page, 600); };
            await muat(1366, 768);
            const tombol = await page.evaluate(() => {
                const nama = (el) => { for (let a = el.closest('[wire\\:snapshot]'); a; a = a.parentElement?.closest('[wire\\:snapshot]')) { try { return JSON.parse(a.getAttribute('wire:snapshot')).memo.name; } catch { /* lanjut */ } } };
                const ada = {};
                for (const el of document.querySelectorAll('[wire\\:click*="mountAction("]')) { const aksi = /mountAction\('(\w+)'/.exec(el.getAttribute('wire:click'))?.[1]; if (aksi) ada[`${nama(el)}|${aksi}`] ??= true; }
                return Object.keys(ada);
            });
            let gambar = [];
            let curiga = [];
            const nama = [];
            for (const satu of tombol) {
                const [komponen, aksi] = satu.split('|');
                const kunci = `${kunciKomponen(komponen)}#${aksi}`;
                // Aksi tanpa jendela akan langsung berjalan bila ditekan, jadi hanya yang pasti berjendela yang dibuka.
                if (!['isian', 'konfirmasi', 'lihat'].includes(sifat[kunci]) || hasil.selesai[`jendela:${kunci}`]) continue;
                for (const [w, t, g] of [[1366, 768, 930], [360, 800, 360]]) {
                    await muat(w, t);
                    const el = page.locator(`[wire\\:click*="mountAction('${aksi}'"]`).first();
                    if (!(await el.count())) continue;
                    await el.evaluate((x) => x.click());
                    const terbuka = await page.locator('.fi-modal-window').filter({ visible: true }).last().waitFor({ timeout: 8000 }).then(() => true, () => false);
                    if (!terbuka) { curiga.push(`${w}px: jendela ${kunci} tidak terbuka`); continue; }
                    await page.waitForTimeout(900);
                    curiga.push(...(await page.evaluate(ukur)).map((s) => `${w}px, ${aksi}: ${s}`));
                    const kirim = page.locator('.fi-modal-window button[type=submit]').filter({ visible: true }).last();
                    gambar.push(await potret(page, `J-${kunci}`, `${w}px ${aksi}`, g));
                    if (await kirim.count()) {
                        await kirim.scrollIntoViewIfNeeded().catch(() => {});
                        await page.waitForTimeout(250);
                        const kotak = await kirim.boundingBox();
                        if (kotak && (kotak.y + kotak.height > t || kotak.x + kotak.width > w)) curiga.push(`${w}px, ${aksi}: tombol kirim di luar layar`);
                        if (w === 360) gambar.push(await potret(page, `J-${kunci}`, `${w}px ${aksi} bagian bawah`, g));
                    }
                }
                hasil.selesai[`jendela:${kunci}`] = true;
                nama.push(aksi);
                if (gambar.length >= 6) { await buatLembar(`G:jendela-${rapi(h.url)}-${nama.join('-')}`, `Jendela ${nama.join(', ')} di ${h.url}`, gambar, curiga); gambar = []; curiga = []; nama.length = 0; }
            }
            if (gambar.length) await buatLembar(`G:jendela-${rapi(h.url)}-${nama.join('-')}`, `Jendela ${nama.join(', ')} di ${h.url}`, gambar, curiga);
            hasil.selesai[kodeHalaman] = true;
            simpan();
            console.log(kodeHalaman);
        } catch (e) {
            sisa++;
            console.log('GAGAL', kodeHalaman, e.message.split('\n')[0]);
            if (/Tidak dapat masuk/.test(e.message)) break;
        }
    }
    await kolam.tutup();
    return sisa;
}

/** Peramban selain Chrome, zoom 200%, ponsel diputar, dan kurangi gerakan. Dua halaman per lembar. */
async function mesin() {
    const { halaman } = daftarAlamat();
    const kolam = kolamSesi();
    const antre = halaman.filter((h) => !hasil.selesai[`mesin:${h.url}`]);
    let sisa = 0;
    for (let i = 0; i < antre.length; i += 2) {
        const pasangan = antre.slice(i, i + 2);
        if (!masihSempat()) { sisa += pasangan.length; continue; }
        const gambar = [];
        const curiga = [];
        try {
            for (const h of pasangan) {
                for (const [nama, peramban, w, t, g] of [['Firefox PC', 'firefox', 1366, 768, 460], ['WebKit PC', 'webkit', 1366, 768, 460], ['Edge PC', 'msedge', 1366, 768, 460], ['Firefox ponsel', 'firefox', 390, 844, 210], ['WebKit ponsel', 'webkit', 390, 844, 210], ['Zoom 200%', 'chromium', 683, 384, 460], ['Ponsel diputar', 'chromium', 844, 390, 460]]) {
                    const sesi = await kolam.ambil(h.akun, peramban);
                    await sesi.page.setViewportSize({ width: w, height: t });
                    await sesi.page.goto(ALAMAT + h.url, { waitUntil: 'load' });
                    await tenang(sesi.page, 700);
                    const status = /tidak-ada|ditolak|token/.test(h.uri) ? [] : sesi.galat.splice(0);
                    curiga.push(...[...status, ...(await sesi.page.evaluate(ukur).catch(() => []))].map((s) => `${h.url} ${nama}: ${s}`));
                    gambar.push(await potret(sesi.page, `M-${h.url}`, `${h.url} ${nama}`, g));
                }
                const gerak = (await kolam.ambil(h.akun)).page;
                await gerak.emulateMedia({ reducedMotion: 'reduce' });
                await gerak.reload({ waitUntil: 'load' });
                await gerak.waitForTimeout(150);
                const bergerak = await gerak.evaluate(() => document.getAnimations().filter((a) => a.playState === 'running' && Number(a.effect?.getTiming().duration) > 50).length).catch(() => 0);
                if (bergerak) curiga.push(`${h.url}: ${bergerak} animasi tetap berjalan saat perangkat meminta kurangi gerakan`);
                await gerak.emulateMedia({ reducedMotion: 'no-preference' });
            }
            await buatLembar(`G:mesin-${pasangan.map((h) => rapi(h.url)).join('+')}`, `Peramban lain, zoom, dan diputar: ${pasangan.map((h) => h.url).join(' dan ')}`, gambar, curiga);
            for (const h of pasangan) hasil.selesai[`mesin:${h.url}`] = true;
            simpan();
            console.log('mesin', pasangan.map((h) => h.url).join(' '));
        } catch (e) {
            sisa += pasangan.length;
            console.log('GAGAL mesin', pasangan[0].url, e.message.split('\n')[0]);
            if (/Tidak dapat masuk/.test(e.message)) break;
        }
    }
    await kolam.tutup();
    return sisa;
}

/** Setiap alamat dibuka oleh setiap peran, lalu tombol yang tersembunyi dicoba dibuka langsung ke server. */
async function akses() {
    const { halaman, butir } = daftarAlamat();
    const tombol = butir.filter((b) => b.jenis === 'tombol' && ['isian', 'konfirmasi', 'lihat'].includes(b.sifat)).map((b) => b.kode.slice(2));
    const unduhan = JSON.parse(execFileSync('php', ['scripts/uji-akhir/alat.php', 'contoh'], { cwd: AKAR, encoding: 'utf8' })).unduhan;
    const alamat = [...new Set([...halaman.filter((h) => !/tidak-ada|ditolak|token/.test(h.uri)).map((h) => h.url), ...unduhan])];
    let sisa = 0;
    for (const akun of [null, 'admin', 'operator', 'kepala', 'bendahara', 'guru', 'guru2', 'gurub1', 'wali', 'calonwali5']) {
        const nama = akun ?? 'tamu';
        if (hasil.selesai[`akses:${nama}`]) continue;
        if (!masihSempat()) { sisa++; continue; }
        const { page, peramban } = await buka({ rekam: false });
        try {
            if (akun && !(await masuk(page, akun))) throw new Error(`Tidak dapat masuk sebagai ${akun}. Tulis kata sandi barunya di pengujian/uji-akhir/akun.json.`);
            const isi = hasil.akses[nama] ?? {};
            for (const url of alamat) {
                if (isi[url]) continue;
                if (!masihSempat()) break;
                const jawab = await page.request.get(ALAMAT + url, { maxRedirects: 0 }).catch(() => null);
                const satu = { status: jawab?.status() ?? 0, ke: jawab?.headers().location?.replace(ALAMAT, '') };
                if (satu.status === 200 && url.startsWith('/staf')) {
                    await page.goto(ALAMAT + url, { waitUntil: 'load' });
                    await tenang(page, 400);
                    const lihat = await page.evaluate(() => {
                        const akar = [...document.querySelectorAll('[wire\\:snapshot]')].map((el) => { try { return { id: el.getAttribute('wire:id'), nama: JSON.parse(el.getAttribute('wire:snapshot')).memo.name }; } catch { return null; } }).filter((x) => /^App\\Filament/.test(x?.nama ?? ''));
                        const aksi = [...document.querySelectorAll('[wire\\:click*="mountAction("]')].map((el) => [/mountAction\('(\w+)'/.exec(el.getAttribute('wire:click'))?.[1], /recordKey\\u0022:\\u0022([^\\]+)/.exec(el.getAttribute('wire:click'))?.[1]]);
                        const baris = document.querySelector('.fi-ta-record-checkbox')?.value;
                        return { akar, aksi: [...new Set(aksi.map((a) => a[0]).filter(Boolean))], baris: aksi.find((a) => a[1])?.[1] ?? baris ?? null };
                    });
                    satu.tombol = lihat.aksi;
                    satu.tembus = [];
                    for (const k of lihat.akar) {
                        for (const t of tombol.filter((x) => x.startsWith(`${kunciKomponen(k.nama)}#`)).map((x) => x.split('#')[1]).filter((x) => !lihat.aksi.includes(x))) {
                            // Membuka jendela saja, tidak pernah mengirimnya. Bila terbuka, server tidak memeriksa izin atau keadaannya.
                            const terbuka = await page.evaluate(async ([id, aksi, baris]) => {
                                const w = window.Livewire?.find(id);
                                if (!w) return false;
                                let ada = false;
                                for (const konteks of baris ? [{}, { table: true, recordKey: baris }] : [{}]) {
                                    try { await w.call('mountAction', aksi, {}, konteks); } catch { continue; }
                                    if ((w.get('mountedActions') ?? []).length) { ada = true; await w.call('unmountAction').catch(() => {}); }
                                }
                                return ada;
                            }, [k.id, t, lihat.baris]).catch(() => false);
                            if (terbuka) satu.tembus.push(t);
                        }
                    }
                    if (!satu.tembus.length) delete satu.tembus;
                }
                isi[url] = satu;
                hasil.akses[nama] = isi;
            }
            const belum = alamat.filter((u) => !isi[u]).length;
            if (belum) sisa += belum;
            else {
                hasil.selesai[`akses:${nama}`] = true;
                fs.writeFileSync(path.join(KERJA, `akses-${nama}.md`), `# Akses ${nama}\n\n| Alamat | Status | Tombol yang tampil | Tersembunyi tetapi jendelanya dapat dibuka |\n|---|---|---|---|\n${alamat.map((u) => `| ${u} | ${isi[u].status}${isi[u].ke ? ` ke ${isi[u].ke}` : ''} | ${(isi[u].tombol ?? []).join(', ')} | ${(isi[u].tembus ?? []).join(', ')} |`).join('\n')}\n`);
            }
            simpan();
            console.log('akses', nama, belum ? `sisa ${belum}` : 'selesai');
        } catch (e) {
            sisa++;
            simpan();
            console.log('GAGAL akses', nama, e.message.split('\n')[0]);
        }
        await peramban.close();
    }
    return sisa;
}

if (process.argv[1] && path.resolve(process.argv[1]) === path.resolve(import.meta.filename)) {
    const perintah = { tampilan, jendela, mesin, akses }[process.argv[2]];
    if (!perintah) { console.error('Perintah: tampilan | jendela | mesin | akses  [--menit 9]'); process.exit(1); }
    const sisa = await perintah();
    await tutupPembuat();
    simpan();
    console.log(sisa ? `BELUM SELESAI: sisa ${sisa}. Jalankan lagi perintah yang sama.` : `SELESAI: ${process.argv[2]}`);
    process.exit(0);
}
