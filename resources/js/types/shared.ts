// Tipe bersama sesuai agents/docs/02-backend/api-contract-conventions.md.
// Backend menerbitkan bentuk props; perubahan yang merusak wajib dicatat di tasklist/PR.

export type KodeLingkup =
    | 'semua'
    | 'kelas'
    | 'anak'
    | 'sendiri'
    | 'pendaftaran_sendiri';

export type Pengguna = {
    id_pengguna: number;
    nama: string;
    email: string | null;
    email_terverifikasi: boolean;
    /** Kode role, mis. 'admin_utama', 'guru', 'wali_murid'. */
    role: string[];
};

export type AuthBersama = {
    pengguna: Pengguna | null;
    /** Kode permission `modul.objek.tindakan`; hanya petunjuk UI, bukan kontrol keamanan. */
    izin: string[];
};

export type Flash = {
    sukses: string | null;
    galat: string | null;
    info: string | null;
};

export type PropsBersama = {
    name: string;
    auth: AuthBersama;
    flash: Flash;
    notifikasi: { belum_dibaca: number };
    tahun_ajaran_aktif: { id_tahun_ajaran: number; nama: string } | null;
    profil_sekolah: { nama: string; logo: string | null };
    sidebarOpen: boolean;
};

/** Meta pagination sisi server. */
export type Meta = {
    halaman: number;
    per_halaman: number;
    total: number;
};

/** Halaman daftar: data + meta + filter aktif + izin aksi. */
export type HalamanDaftar<T, F = Record<string, string | null>> = {
    data: T[];
    meta: Meta;
    filter: F;
    izin: Record<string, boolean>;
};

/** Halaman detail: data + izin per aksi (mis. dapat_ubah). */
export type HalamanDetail<T> = {
    data: T;
    izin: Record<string, boolean>;
    riwayat?: unknown[];
};

/** Nilai uang dikirim sebagai string desimal dua digit ("250000.00"); diformat di UI, tidak dihitung. */
export type Rupiah = string;

/** Format error validasi Inertia/Laravel: pesan Indonesia per field. */
export type GalatValidasi = Record<string, string>;
