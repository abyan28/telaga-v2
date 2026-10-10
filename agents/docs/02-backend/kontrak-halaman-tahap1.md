# Kontrak Halaman Tahap 1 (Backend → UI)

Diterbitkan Claude (Backend) untuk Task 1.19–1.21 dan 1.29 (Gemini). Semua halaman memakai props bersama `api-contract-conventions.md` §3 (tipe di `resources/js/types/shared.ts`). Halaman React **belum ada** untuk komponen bertanda "baru"; backend sudah merender nama komponen Inertia berikut dan semua aksi diuji. Pesan galat berbahasa Indonesia datang dari backend (`lang/id`); tampilkan apa adanya.

Aturan umum: field galat validasi muncul di `errors.<field>`; pesan sukses di `flash.sukses`, galat umum di `flash.galat`, info di `flash.info`. Pesan untuk akun/OTP **sengaja generik** (jangan menambah teks yang membedakan "email ada/tidak ada").

## 1. Halaman tamu (guest)

| Komponen Inertia | Rute (nama) | Props | Aksi (method, nama rute, field) |
|---|---|---|---|
| `auth/login` (ada, starter) | `GET /login` (`login`) | `status?`, `canResetPassword` | `POST login.store`: `email`, `password`, `remember?`. Galat di `errors.email`. Akun belum terverifikasi dialihkan ke `verification.notice` |
| `auth/daftar` (baru) | `GET /daftar` (`daftar`) | `passwordRules` | `POST daftar.simpan`: `nama_lengkap`, `email`, `password`, `password_confirmation`. Selalu redirect ke `verification.notice` (juga bila email sudah ada) |
| `auth/verifikasi-otp` (baru) | `GET /verifikasi-email` (`verification.notice`) | `email_tersamar`, `jeda_kirim_ulang_detik`, `ttl_menit`, `status?` | `POST verification.verify`: `kode` (6 digit). `POST verification.send` (kirim ulang; galat di `errors.kode`) |
| `auth/lupa-sandi` (baru) | `GET /lupa-sandi` (`password.request`) | `status?` | `POST password.email`: `email` → redirect ke `password.kode` |
| `auth/lupa-sandi-kode` (baru) | `GET /lupa-sandi/kode` (`password.kode`) | `email_tersamar`, `jeda_kirim_ulang_detik`, `ttl_menit`, `status?` | `POST password.kode.verifikasi`: `kode` → redirect ke `password.reset` |
| `auth/atur-sandi` (baru) | `GET /atur-sandi` (`password.reset`) | `passwordRules` | `POST password.update`: `password`, `password_confirmation` → redirect login + `flash.sukses` |
| `auth/terima-undangan` (baru) | `GET /undangan/{token}` (`undangan.tampil`) | `token`, `nama`, `email`, `passwordRules` | `POST undangan.simpan` (`/undangan/{token}`): `password`, `password_confirmation` |

Kata sandi minimal 12 karakter (validasi backend; `passwordRules` untuk atribut `passwordrules` input).

## 2. Halaman pengguna login

| Komponen | Rute (nama) | Props / aksi |
|---|---|---|
| `auth/confirm-password` (ada) | `GET konfirmasi-sandi` (`password.confirm`) | `POST password.confirm.store`: `password` |
| `settings/profile` (ada; **hapus isian nama**, hapus bagian hapus-akun) | `profile.edit`, `PATCH profile.update` | field `email`. Mengganti email → akun belum terverifikasi lagi dan diarahkan ke `verification.notice` |
| `settings/security` (ada; hanya ganti kata sandi) | `security.edit`, `PUT user-password.update` | `current_password`, `password`, `password_confirmation`; props `passwordRules` |
| `notifikasi/index` (baru) | `GET /notifikasi` (`komunikasi.notifikasi.lihat`) | `data[]` {`id_notifikasi`,`jenis`,`judul`,`isi`,`tautan`,`dibaca`,`waktu`}, `meta`, `filter.hanya_belum_dibaca`, `izin`, `belum_dibaca`. Aksi: `POST komunikasi.notifikasi.baca` (`/notifikasi/{id}/baca`), `POST komunikasi.notifikasi.baca_semua`. Props bersama juga membawa `notifikasi.belum_dibaca` (lencana) |

## 3. Halaman admin (Task 1.20)

Semua butuh login + email terverifikasi + permission pada kolom "Izin". Tanpa izin → 403.

| Komponen (baru) | Rute (nama) | Izin | Props |
|---|---|---|---|
| `admin/pengguna/index` | `GET /admin/pengguna` (`identitas.pengguna.lihat`) | `identitas.pengguna.lihat` | `data[]` {`id_pengguna`,`nama`,`email`,`status_akun` (`aktif`/`ditangguhkan`/`dinonaktifkan`),`email_terverifikasi`,`role[]` {`kode`,`nama`}}, `meta`, `filter` {`q`,`status`,`role`}, `izin` {`dapat_undang`,`dapat_ubah_status`,`dapat_kelola_role`}, `role_tersedia[]` {`kode`,`nama`}. Query: `q`, `status`, `role`, `page` |
| (aksi) undang staf | `POST /admin/pengguna/undangan` (`identitas.pengguna.undang`) | `identitas.pengguna.undang` | `nama_lengkap`, `email`, `kode_role` (bukan `wali_murid`; `admin_utama` hanya oleh Admin Utama), `id_orang?`. Galat di `errors.email` |
| (aksi) ubah status | `PATCH /admin/pengguna/{id}/status` (`identitas.pengguna.ubah_status`) | `identitas.pengguna.ubah_status` | `status_akun`, `alasan` (wajib). Galat di `errors.status_akun` bila melanggar aturan (diri sendiri, Admin Utama minimal 2) |
| (aksi) beri role | `POST /admin/pengguna/{id}/role` (`identitas.role.beri`) | `identitas.role.kelola` | `kode_role`. Galat di `errors.kode_role` |
| (aksi) cabut role | `DELETE /admin/pengguna/{id}/role/{id_role}` (`identitas.role.cabut`) | `identitas.role.kelola` | — |
| `admin/kecocokan-orang/index` | `GET /admin/kecocokan-orang` (`identitas.orang.tinjau_kecocokan`) | `identitas.orang.tinjau_kecocokan` | `data[]` {`id_kecocokan_orang`,`status`,`alasan` (`nama_sama`/`email_kontak_sama`),`orang_baru` {`id_orang`,`nama`,`email`},`kandidat` {`id_orang`,`nama`,`punya_akun`,`sebagai[]`}}, `meta`, `filter.status` (`menunggu`/`ditautkan`/`dibiarkan`), `izin` |
| (aksi) tautkan / biarkan | `POST /admin/kecocokan-orang/{id}/tautkan` (`identitas.orang.tautkan`), `.../biarkan` (`identitas.orang.biarkan`) | sama | `catatan?`. Galat di `errors.kecocokan` |

Halaman pengaturan sistem, profil sekolah, dan audit log (Task 1.21): layanan backend (`PengaturanService`, `AuditLogger`, tabel) sudah ada, **kontrak halaman dan rute CRUD-nya belum diterbitkan**; Claude menerbitkannya sebagai tambahan sebelum Task 1.21 dikerjakan (lihat catatan di `tasklist.md`).

## 4. Dokumen privat

| Rute (nama) | Keterangan |
|---|---|
| `POST /dokumen` (`dokumen.dokumen.unggah`) | multipart: `kode_jenis`, `berkas`, `id_dokumen?` (menambah versi), `judul?`. Galat di `errors.berkas`. `flash.id_versi_dokumen` berisi id versi baru |
| `GET /dokumen/versi/{id}/unduh` (`dokumen.versi.unduh`) | unduhan terotorisasi (attachment); tidak ada URL publik |
| `POST /dokumen/versi/{id}/verifikasi` (`dokumen.versi.verifikasi`) | `status` (`disetujui`/`ditolak`), `catatan` (wajib bila ditolak) |

Batas: PDF/JPG/PNG maks 5 MB (dokumen); JPG/PNG/WebP maks 2 MB (gambar). Nilai dapat diubah admin di pengaturan.

## 5. Catatan perubahan terhadap starter kit

- Registrasi publik bawaan, 2FA, passkey, dan hapus akun dihapus (DEC-041, DEC-071, DEC-100). Rute `register`, `two-factor.*`, `passkey.*`, `profile.destroy` **tidak ada**.
- `auth.user` pada props bersama sementara dipertahankan untuk halaman bawaan; pindah ke `auth.pengguna` pada Task 1.18.
