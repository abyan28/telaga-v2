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

## Tentang Turnstile

Formulir `/lupa-kata-sandi` dilindungi Turnstile, dan kamu tidak perlu berinteraksi dengannya. **Pemilik projek sudah mengirim formulir itu sendiri** (B4a dan B4b) dan menuliskan pesan yang tampil di bagian "Hasil dari pemilik projek" di bawah. Mulailah dari B4a-cek.

## Hasil dari pemilik projek

Pesan setelah mengirim `tidakada@contoh.test`:

> Lupa Kata Sandi
> Silakan cek email Anda.
> Jika email itu terdaftar, kami sudah mengirim petunjuk berikutnya. Periksa juga folder spam.
> Kembali ke Halaman Masuk

Pesan setelah mengirim `bendahara@contoh.test`:

> Lupa Kata Sandi
> Silakan cek email Anda.
> Jika email itu terdaftar, kami sudah mengirim petunjuk berikutnya. Periksa juga folder spam.
> Kembali ke Halaman Masuk

## Catatan data

- Akun `bendahara` dengan email `bendahara@contoh.test`. Kata sandinya `password`, kecuali sudah diubah di pemeriksaan sebelumnya.
- Email tidak dikirim sungguhan, tetapi ditulis ke `storage/logs/laravel.log`. Tautan di email bisa terpotong baris dan memuat `=3D`. Gabungkan potongannya dan ganti `=3D` dengan `=`.
- Kata sandi yang pernah bocor di internet sengaja ditolak. Pakai `Telaga#Uji2026`.
- Halaman `/lupa-kata-sandi` hanya terbuka saat belum masuk. Keluar dulu jika sedang masuk.

## Butir pemeriksaan

| Kode | Langkah | Harapan |
|---|---|---|
| B4a-cek | Bandingkan kedua pesan di "Hasil dari pemilik projek". | Kedua pesan sama persis dan tidak membocorkan apakah email terdaftar. |
| B4b-cek | Cari di `storage/logs/laravel.log` email atur ulang kata sandi. | Ada email ke `bendahara@contoh.test`, dan tidak ada email ke `tidakada@contoh.test`. |
| B4c | Buka tautan atur ulang dari log. Isi kata sandi baru `Telaga#Uji2026` dan konfirmasinya, simpan. | Berhasil, lalu diarahkan ke halaman masuk atau langsung masuk. |
| B4d | Masuk sebagai `bendahara` dengan kata sandi baru. Keluar, lalu coba masuk dengan kata sandi lama. | Kata sandi baru berhasil, kata sandi lama ditolak. |
| B5 | Keluar. Buka lagi tautan atur ulang yang sama dari B4c. | Ditolak dengan pesan jelas berbahasa Indonesia (tautan sudah dipakai atau tidak berlaku). Tidak ada galat. |
| B6 | Buka `/lupa-kata-sandi` di lebar 360 × 740, mode terang lalu gelap. Jangan berinteraksi dengan widget Turnstile, cukup lihat tampilannya. | Formulir dan widget Turnstile utuh, tanpa geser ke samping. Catat jika kotak Turnstile tetap berlatar putih di mode gelap. |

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
