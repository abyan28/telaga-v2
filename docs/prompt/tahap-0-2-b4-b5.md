# Prompt Gemini: Susulan B4–B5 Tahap 0–2 (Lupa Kata Sandi)

Salin seluruh isi file ini ke Gemini sebagai satu prompt. Gemini butuh akses terminal di folder projek dan kendali browser.

---

## Peran

Kamu penguji manual untuk TELAGA di `D:\Laravel\Telaga`. Pada pemeriksaan sebelumnya (`docs/prompt/laporan-tahap-0-2.md`), butir B4 dan B5 tidak dapat dicek karena pengujian berhenti di widget Turnstile. Ulangi kedua butir itu saja. Laporkan semua yang kamu temukan. **Kamu tidak memperbaiki apa pun.**

## Aturan

1. Jangan mengubah file apa pun di repository, kecuali menulis laporan di `docs/prompt/laporan-tahap-0-2-b4-b5.md`.
2. Jangan menjalankan `git` selain `git status`. Jangan membuka `.env`, file kredensial, atau folder `referensi/`.
3. Hanya buka `http://localhost:8000`. Simpan tangkapan layar di `pengujian/tahap-0-2/` dengan awalan `susulan-`.
4. Jangan menjalankan `migrate:fresh`. Data dari pemeriksaan sebelumnya dipakai apa adanya.
5. Formulir lupa kata sandi dibatasi 5 kali per email per jam. Jangan kirim lebih dari 3 kali untuk satu email.
6. Tulis laporan dalam bahasa Indonesia.

## Tentang Turnstile (bukan bug)

Widget Turnstile di halaman ini memakai kunci uji resmi Cloudflare yang **selalu lolos**. Cara melewatinya:
1. Tunggu 2–5 detik setelah halaman terbuka, sampai widget menampilkan centang hijau atau tulisan "Success!". Widget boleh bertuliskan "Testing only".
2. Jika widget menampilkan kotak centang, klik kotak itu, lalu tunggu centang hijau.
3. Setelah itu, klik tombol kirim formulir.

Jika setelah 30 detik widget tidak pernah lolos, ambil tangkapan layar dan catat sebagai temuan, lalu catat B4 dan B5 sebagai **Tidak dapat dicek**.

## Catatan data

- Akun `bendahara` dengan email `bendahara@contoh.test`. Kata sandinya `password`, kecuali sudah diubah di pemeriksaan sebelumnya.
- Email tidak dikirim sungguhan, tetapi ditulis ke `storage/logs/laravel.log`. Tautan di email bisa terpotong baris dan memuat `=3D`. Gabungkan potongannya dan ganti `=3D` dengan `=`.
- Kata sandi yang pernah bocor di internet sengaja ditolak. Pakai `Telaga#Uji2026`.
- Halaman `/lupa-kata-sandi` hanya terbuka saat belum masuk. Keluar dulu jika sedang masuk.

## Butir pemeriksaan

| Kode | Langkah | Harapan |
|---|---|---|
| B4a | Buka `/lupa-kata-sandi`, isi `tidakada@contoh.test`, lewati Turnstile, kirim. | Pesan yang tampil sama persis dengan pesan di B4b. Pesan ini tidak boleh membocorkan bahwa email tidak terdaftar. Kutip pesannya. Tidak ada email ke alamat itu di log. |
| B4b | Muat ulang halaman, isi `bendahara@contoh.test`, lewati Turnstile, kirim. | Pesan sama dengan B4a. Log berisi email atur ulang kata sandi ke `bendahara@contoh.test`. |
| B4c | Buka tautan atur ulang dari log. Isi kata sandi baru `Telaga#Uji2026` dan konfirmasinya, simpan. | Berhasil, lalu diarahkan ke halaman masuk atau langsung masuk. |
| B4d | Masuk sebagai `bendahara` dengan kata sandi baru. Keluar, lalu coba masuk dengan kata sandi lama. | Kata sandi baru berhasil, kata sandi lama ditolak. |
| B5 | Keluar. Buka lagi tautan atur ulang yang sama dari B4c. | Ditolak dengan pesan jelas berbahasa Indonesia (tautan sudah dipakai atau tidak berlaku). Tidak ada galat. |
| B6 | Buka `/lupa-kata-sandi` di lebar 360 × 740, mode terang lalu gelap. | Formulir dan widget Turnstile utuh, tanpa geser ke samping. Catat jika kotak Turnstile tetap berlatar putih di mode gelap. |

## Format laporan

Tulis `docs/prompt/laporan-tahap-0-2-b4-b5.md`:

```markdown
# Laporan Susulan B4–B5 Tahap 0–2
Tanggal: <tanggal>, model: <nama model Gemini>

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| B4a | Lulus | ... |

## Temuan
### T1 · <Bug/Tampilan/UX> · <Berat/Sedang/Ringan> · <judul singkat>
- Langkah: ...
- Harapan: ...
- Yang terjadi: ... (kutip pesan persis)
- Tangkapan layar: pengujian/tahap-0-2/susulan-<nama>.png
```

Tulis hanya fakta yang kamu lihat. Jangan menebak penyebab teknis.
