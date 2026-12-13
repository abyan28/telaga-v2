/**
 * Peramban uji akhir yang merekam sendiri setiap tindakan (docs/prompt/uji-akhir.md).
 *
 * Setiap tombol, formulir, unduhan, dan galat yang terjadi ditulis ke pengujian/uji-akhir/jejak.jsonl.
 * uji.mjs membaca jejak itu untuk menentukan tombol mana yang benar-benar sudah dijalankan, jadi semua skrip uji
 * wajib membuka peramban lewat buka() di berkas ini.
 *
 *   import { buka, masuk, foto, ambil, email } from '../../../scripts/uji-akhir/rekam.mjs';
 *   const { page, tutup } = await buka({ lebar: 1366, tinggi: 768 });
 *   await masuk(page, 'bendahara');
 *   ...
 *   await tutup();
 */
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';

export const AKAR = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
export const KERJA = path.join(AKAR, 'pengujian/uji-akhir');
export const ALAMAT = 'http://telaga.test';
export const JEJAK = path.join(KERJA, 'jejak.jsonl');

/** Memuat paket npm uji yang dipasang di luar projek, agar package.json projek tidak berubah. */
export function paket(nama) {
    const tempat = ['pengujian/uji-akhir/node', 'pengujian/uji-total/alat'].map((t) => path.join(AKAR, t)).find((t) => fs.existsSync(path.join(t, 'node_modules', nama)));
    if (!tempat) throw new Error(`Paket ${nama} belum terpasang di pengujian/uji-akhir/node.`);
    return createRequire(path.join(tempat, 'package.json'))(nama);
}

const acak = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 5);
const jam = () => new Date().toISOString();

/** Menambah satu baris jejak dan mengembalikan kodenya (J...). */
export function catatJejak(isi) {
    const baris = { id: `J${acak()}`, waktu: jam(), ...isi };
    fs.mkdirSync(KERJA, { recursive: true });
    fs.appendFileSync(JEJAK, JSON.stringify(baris) + '\n');
    return baris.id;
}

/** Membuka bungkus nilai Livewire ([nilai, {s: 'arr'}]) menjadi nilai biasa. */
export function buang(nilai) {
    if (Array.isArray(nilai) && nilai.length === 2 && nilai[1] && typeof nilai[1] === 'object' && 's' in nilai[1]) return buang(nilai[0]);
    if (Array.isArray(nilai)) return nilai.map(buang);
    if (nilai && typeof nilai === 'object') return Object.fromEntries(Object.entries(nilai).map(([k, v]) => [k, buang(v)]));
    return nilai;
}

/** Nama komponen Livewire menjadi kunci daftar, misalnya "Keuangan/KategoriKas" atau "portal/sistem.login". */
export function kunciKomponen(nama) {
    const panel = /^App\\Filament\\(?:Resources|Pages)\\(\w+)\\(\w+)/.exec(nama ?? '');
    return panel ? `${panel[1]}/${panel[2]}` : `portal/${nama}`;
}

/** Nilai isian yang dikirim, dipendekkan. Kata sandi dan berkas tidak ditulis. */
function ringkas(data, awalan = '') {
    const hasil = {};
    for (const [k, v] of Object.entries(data ?? {})) {
        if (/sandi|password|token|captcha|turnstile/i.test(k) || v === null || v === '' || v === undefined) continue;
        if (typeof v === 'object') Object.assign(hasil, ringkas(v, `${awalan}${k}.`));
        else hasil[awalan + k] = String(v).slice(0, 60);
        if (Object.keys(hasil).length > 25) break;
    }
    return hasil;
}

const DIAM = /^(__lazyLoad|\$|_|pullNotifications|loadTable|sortTable|gotoPage|nextPage|previousPage|resetTable|applyTable|getForm|getSchema|callSchema|segarkan|htmlPratinjau|updateTable|loadDeferred|_startUpload|_finishUpload|_uploadErrored)/;

/**
 * Membuka peramban yang terekam.
 *
 * @param {{lebar?: number, tinggi?: number, mode?: 'light'|'dark', mesin?: 'chromium'|'firefox'|'webkit'|'msedge', lokasi?: {latitude: number, longitude: number, accuracy?: number}, gerak?: 'reduce'|'no-preference', terlihat?: boolean, sentuh?: boolean, rekam?: boolean}} pilihan
 */
export async function buka(pilihan = {}) {
    const { lebar = 1366, tinggi = 768, mode = 'light', mesin = 'chromium', lokasi = null, gerak = 'no-preference', terlihat = false, sentuh = false, rekam = true } = pilihan;
    const pw = paket('playwright');
    const peramban = await (mesin === 'msedge' ? pw.chromium : pw[mesin]).launch({ headless: !terlihat, ...(mesin === 'msedge' ? { channel: 'msedge' } : {}) });
    const konteks = await peramban.newContext({
        viewport: { width: lebar, height: tinggi }, colorScheme: mode, reducedMotion: gerak, locale: 'id-ID', acceptDownloads: true, hasTouch: sentuh,
        ...(lokasi ? { geolocation: lokasi, permissions: ['geolocation'] } : {}),
    });
    konteks.setDefaultTimeout(20000);
    await konteks.addInitScript((m) => { if (m === 'dark') localStorage.setItem('filament:theme:mode', 'dark'); }, mode);
    const keadaan = { akun: null, mesin, lebar, mode, tunda: new Set() };

    if (rekam) await pasangPerekam(konteks, keadaan);

    const page = await konteks.newPage();
    page.telaga = keadaan;

    return {
        peramban, konteks, page,
        /** Menunggu perekaman terakhir selesai, lalu menutup peramban. */
        async tutup() {
            await Promise.allSettled([...keadaan.tunda]);
            await peramban.close();
        },
    };
}

/** Memasang pendengar permintaan Livewire, unduhan, galat, dan klik pada semua halaman di konteks ini. */
async function pasangPerekam(konteks, keadaan) {
    const dasar = (page) => ({ akun: keadaan.akun, url: page.url().replace(ALAMAT, ''), mesin: keadaan.mesin, lebar: page.viewportSize()?.width ?? keadaan.lebar, mode: keadaan.mode });

    await konteks.exposeBinding('__telagaCatat', ({ page }, isi) => {
        const kunci = isi.komponen ? kunciKomponen(isi.komponen) : null;

        if (isi.jenis === 'klik') {
            catatJejak({ ...dasar(page), jenis: 'klik', kunci, teks: isi.teks, tujuan: isi.tujuan });
        } else {
            const aksi = isi.aksi === 'callMountedAction' || !isi.aksi ? page.telagaAksi : isi.aksi;
            if (kunci && aksi) catatJejak({ ...dasar(page), jenis: 'aksi', kunci: `${kunci}#${aksi}`, tahap: 'tolak', sisi: 'peramban', pesan: isi.pesan });
        }
    });

    await konteks.addInitScript(() => {
        // Nama komponen terdekat yang menaungi unsur ini.
        const komponen = (el) => {
            for (let akar = el?.closest?.('[wire\\:snapshot]'); akar; akar = akar.parentElement?.closest('[wire\\:snapshot]')) {
                try {
                    const nama = JSON.parse(akar.getAttribute('wire:snapshot')).memo.name;
                    if (nama && !/^Filament\\|^filament\./.test(nama)) return nama;
                } catch { /* akar tanpa snapshot yang terbaca */ }
            }
            return null;
        };
        let antre = [];
        document.addEventListener('invalid', (e) => {
            const form = e.target.form;
            const aksi = ['wire:submit', 'wire:submit.prevent'].map((a) => form?.getAttribute(a)).find(Boolean)?.replace(/\(.*/, '');
            const nama = komponen(form ?? e.target);
            antre.push(e.target);
            clearTimeout(window.__telagaTunda);
            window.__telagaTunda = setTimeout(() => { window.__telagaCatat({ jenis: 'tolak', komponen: nama, aksi, pesan: antre.slice(0, 8).map((el) => `${el.name || el.id || el.tagName}: ${window.pesanBawaanPeramban?.(el) || el.validationMessage}`).join(' | ') }); antre = []; }, 150);
        }, true);
        document.addEventListener('click', (e) => {
            const a = e.target.closest?.('a[href]');
            if (a) window.__telagaCatat({ jenis: 'klik', komponen: komponen(a), teks: (a.getAttribute('aria-label') || a.innerText || a.title || '').replace(/\s+/g, ' ').trim().slice(0, 80), tujuan: a.getAttribute('href').slice(0, 200) });
        }, true);
    });

    konteks.on('page', (page) => {
        page.telaga = keadaan;
        const tunggu = (kerja) => { const janji = kerja().catch(() => {}); keadaan.tunda.add(janji); janji.finally(() => keadaan.tunda.delete(janji)); };
        const gambar = async (id, jeda = 700) => {
            await page.waitForTimeout(jeda);
            await page.screenshot({ path: path.join(KERJA, 'layar', `${id}.png`) });
        };

        page.on('pageerror', (e) => catatJejak({ ...dasar(page), jenis: 'galat', sisi: 'skrip', pesan: String(e.message).slice(0, 300) }));
        page.on('console', (m) => { if (m.type() === 'error' && !/Failed to load resource/.test(m.text())) catatJejak({ ...dasar(page), jenis: 'galat', sisi: 'konsol', pesan: m.text().slice(0, 300) }); });
        page.on('download', (unduhan) => tunggu(async () => {
            const berkas = `${acak()}-${unduhan.suggestedFilename()}`;
            await unduhan.saveAs(path.join(KERJA, 'unduhan', berkas));
            catatJejak({ ...dasar(page), jenis: 'unduh', berkas: `unduhan/${berkas}`, tujuan: unduhan.url().replace(ALAMAT, '').slice(0, 200) });
        }));

        page.on('response', (jawab) => {
            const alamat = jawab.url();
            if (!alamat.startsWith(ALAMAT)) return;
            if (jawab.status() >= 500) tunggu(async () => { const id = catatJejak({ ...dasar(page), jenis: 'galat', sisi: 'server', status: jawab.status(), pesan: `${jawab.status()} ${jawab.request().method()} ${alamat.replace(ALAMAT, '')}` }); await gambar(id, 300); });
            if (jawab.request().method() !== 'POST' || !/\/livewire[^/]*\/update/.test(alamat)) return;

            tunggu(async () => {
                const kirim = jawab.request().postDataJSON()?.components ?? [];
                const terima = (await jawab.json().catch(() => null))?.components ?? [];

                for (const [i, satu] of kirim.entries()) {
                    const sebelum = JSON.parse(satu.snapshot);
                    const sesudah = terima[i] ? JSON.parse(terima[i].snapshot) : null;
                    const nama = sebelum.memo?.name;

                    // Pemberitahuan (toast) menentukan apakah tindakan terakhir diterima atau ditolak aturan.
                    if (/Notifications$/.test(nama ?? '')) {
                        for (const pesan of buang(Object.values(buang(sesudah?.data?.notifications) ?? {}))) {
                            if (pesan?.title && page.telagaTerakhir && !page.telagaPesan?.has(pesan.id)) {
                                (page.telagaPesan ??= new Set()).add(pesan.id);
                                page.telagaTerakhir.pesan.push(`[${pesan.status ?? 'info'}] ${pesan.title}${pesan.body ? `: ${pesan.body}` : ''}`.slice(0, 300));
                            }
                        }
                        continue;
                    }

                    const dulu = buang(sebelum.data?.mountedActions) ?? [];
                    const kini = buang(sesudah?.data?.mountedActions) ?? [];
                    const salah = Object.entries(sesudah?.memo?.errors ?? {}).map(([k, v]) => `${k}: ${[v].flat()[0]}`);
                    const terpasang = kini.at(-1)?.name ?? null;
                    const komponen = kunciKomponen(nama);

                    for (const panggil of satu.calls ?? []) {
                        const cara = panggil.method;
                        if (DIAM.test(cara) && cara !== '$set') continue;
                        const tulis = async (kunci, tahap, tambahan = {}) => {
                            const terakhir = { pesan: [] };
                            if (tahap !== 'buka' && tahap !== 'batal') { page.telagaTerakhir = terakhir; await new Promise((r) => setTimeout(r, 1200)); }
                            const ditolak = terakhir.pesan.some((p) => p.startsWith('[danger]'));
                            const id = catatJejak({ ...dasar(page), jenis: 'aksi', kunci, tahap: ditolak ? 'tolak' : tahap, sisi: 'server', status: jawab.status(), pesan: terakhir.pesan.join(' || ') || undefined, ...tambahan });
                            await gambar(id, tahap === 'buka' ? 700 : 0);
                        };

                        if (cara === 'mountAction') {
                            const aksi = panggil.params?.[0];
                            page.telagaAksi = terpasang ?? aksi;
                            if (kini.length > dulu.length) tunggu(() => tulis(`${komponen}#${aksi}`, 'buka'));
                            else tunggu(() => tulis(`${komponen}#${aksi}`, jawab.ok() && salah.length === 0 ? 'berhasil' : 'tolak', { kesalahan: salah }));
                        } else if (cara === 'callMountedAction') {
                            const aksi = dulu.at(-1)?.name ?? page.telagaAksi;
                            const selesai = jawab.ok() && salah.length === 0 && (kini.length < dulu.length || kini.length === 0);
                            tunggu(() => tulis(`${komponen}#${aksi}`, selesai ? 'berhasil' : 'tolak', { kesalahan: salah, isian: ringkas({ ...buang(dulu.at(-1)?.data), ...satu.updates }) }));
                        } else if (cara === 'unmountAction') {
                            if (dulu.length) tunggu(() => tulis(`${komponen}#${dulu.at(-1).name}`, 'batal'));
                        } else if (!cara.startsWith('$')) {
                            tunggu(() => tulis(`${komponen}#${cara}`, jawab.ok() && salah.length === 0 ? 'berhasil' : 'tolak', { kesalahan: salah, isian: ringkas({ ...buang(sebelum.data?.data ?? sebelum.data?.isian), ...satu.updates }) }));
                        }
                    }
                }
            });
        });
    });
}

/** Mengganti mode terang atau gelap di halaman yang sedang terbuka, di panel staf, portal, maupun halaman publik. */
export async function aturMode(page, mode) {
    await page.emulateMedia({ colorScheme: mode });
    await page.evaluate((m) => document.documentElement.classList.toggle('dark', m === 'dark'), mode);
    if (page.telaga) page.telaga.mode = mode;
}

/** Kata sandi terakhir satu akun. Yang diganti saat uji dicatat di pengujian/uji-akhir/akun.json, misalnya {"guru": "..."}. */
export function sandiAkun(akun) {
    const berkas = path.join(KERJA, 'akun.json');
    return (fs.existsSync(berkas) ? JSON.parse(fs.readFileSync(berkas, 'utf8'))[akun] : null) ?? 'password';
}

/** Masuk sebagai satu akun. Kembalikan true bila berhasil masuk. */
export async function masuk(page, akun, sandi = sandiAkun(akun)) {
    if (page.telaga) page.telaga.akun = akun;
    await page.goto(`${ALAMAT}/login`, { waitUntil: 'networkidle' });
    await page.locator('form[wire\\:submit="masuk"] input:not([type=checkbox]):not([type=hidden])').first().fill(akun);
    await page.locator('form[wire\\:submit="masuk"] input[type=password]').first().fill(sandi);
    await page.locator('form[wire\\:submit="masuk"] button[type=submit]').click();
    await page.waitForURL((u) => !u.pathname.endsWith('/login'), { timeout: 30000 }).catch(() => {});
    await page.waitForLoadState('networkidle').catch(() => {});
    return !page.url().endsWith('/login');
}

/** Tangkapan layar seukuran layar. Kembalikan letaknya untuk dipakai sebagai bukti. */
export async function foto(page, nama, unsur = null) {
    await page.waitForTimeout(1000);
    const berkas = `layar/${nama.replace(/\.png$/, '').replace(/[^\w.-]+/g, '-')}.png`;
    await (unsur ?? page).screenshot({ path: path.join(KERJA, berkas) });
    return berkas;
}

/** Mengambil alamat unduhan dengan sesi masuk halaman ini, misalnya PDF yang terbuka di tab. */
export async function ambil(page, alamat, nama) {
    const jawab = await page.request.get(alamat.startsWith('http') ? alamat : ALAMAT + alamat);
    const berkas = `unduhan/${nama}`;
    const isi = await jawab.body();
    if (jawab.ok()) fs.writeFileSync(path.join(KERJA, berkas), isi);
    const id = catatJejak({ akun: page.telaga?.akun, jenis: 'unduh', tujuan: alamat, status: jawab.status(), tipe: jawab.headers()['content-type'], berkas: jawab.ok() ? berkas : undefined });
    return { id, status: jawab.status(), berkas: jawab.ok() ? berkas : null, ukuran: isi.length };
}

/**
 * Email yang ditulis ke storage/logs/laravel.log, terbaru di akhir: kepada, subjek, isi teks, html, dan tautannya.
 *
 * @param {string} kepada alamat email penerima; kosong berarti semua
 */
export function email(kepada = '') {
    const berkas = path.join(AKAR, 'storage/logs/laravel.log');
    if (!fs.existsSync(berkas)) return [];
    const urai = (teks) => Buffer.from(teks.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, h) => String.fromCharCode(parseInt(h, 16))), 'latin1').toString('utf8');
    return fs.readFileSync(berkas, 'latin1').split(/(?=^\[[^\]]+\] \w+\.DEBUG: From: )/m).slice(1).map((satu) => {
        const bagian = (jenis) => urai(new RegExp(`Content-Type: text/${jenis}[\\s\\S]*?\\r?\\n\\r?\\n([\\s\\S]*?)\\r?\\n--`).exec(satu)?.[1] ?? '');
        const html = bagian('html');
        return {
            waktu: /^\[([^\]]+)\]/.exec(satu)?.[1], kepada: /^To: (.+)$/m.exec(satu)?.[1]?.trim() ?? '', subjek: urai((/^Subject: (.+(?:\r?\n[ \t].+)*)/m.exec(satu)?.[1] ?? '').replace(/=\?utf-8\?Q\?(.*?)\?=\s*/gi, (_, t) => t.replace(/_/g, ' '))),
            teks: bagian('plain'), html, tautan: [...new Set([...html.matchAll(/href="([^"]+)"/g)].map((m) => m[1].replaceAll('&amp;', '&')))],
        };
    }).filter((e) => e.kepada.includes(kepada));
}
