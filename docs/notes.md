## Temuan
- [done] icon aksi tab kelas terlalu mepet, tolong dikasih jarak yg cukup ya. Cek juga kasus yg sama di halaman yg lain. Bukankah sebelumnya kita sepat mendiskusikan masalah jarak antar icon ya? Kok ini kejadian lagi ya?
- [done] kenapa hanya 1 atau bahkan beberapa kolom saja ya yang ada asc/desc saat diklik?
- [done] Gradient motion di halaman login masih ada celah di sisi tepi kanan. Bisa coba cek "D:\Laravel\Telaga\referensi\bug\halaman login.jpg".
- [done] Bagaimana menurutmu kalau latar gradient motion di halaman login, diubah jadi animasi air gitu ya? Berhubung nama sistemnya telaga dan identik dengan air. Lalu ketika hover, airnya agak bergelombang mengikuti hover dan ketika diklik muncul riak air gitu

- [done] background air di halaman login saat dibuka di HP, awalnya normal, namun tiba2 airnya berubah jadi selalu bergemericik gitu seakan-akan ada yg menyentuh layar secara terus menerus. ketika disentuh di layar hp juga tidak ada efek kayak habis nyentuh air. Efeknya normal ketika dibuka halamannya as a desktop.
- [done] uji coba pengiriman email menggunakan brevo (jika tidak bisa, pakai mailjet)
- [done] keluarkan task proses deployment ke hosting/server dalam tasklist progres pengembangan sistem (perhitungan persentasenya), sebab seharusnya proses itu dilakukan ketika sistemnya sudah ready/selesai 100%. Bukankah begitu?
- [done] Lalu kenapa aku gak melihat proses testing dalam tasklist ya? Tolong tambahkan proses pengujian seperti black box testing, integration & security testing, performance & compatibility testing, alpha testing, usability testing, audit UI/UX. Bagaimana menurutmu?
- [done] Lalu terkait optimasi sistem, bagaimana dengan penerapan eager loading, lazy loading, query optimization, database indexing, caching, pagination, chunking, deferred loading, dll agar sistemnya bisa diakses secara optimal? Bagaimana dengan pencegahan N+1 query problem serta pencegahan masalah lain yg membuat sistem kurang optimal?
- [done] Bagaimana dengan sistem keamanan sistemnya? terutam untuk mencegah serangan seperti sql injection, cross-site scripting, csrf, broken access control/IDOR, brute force, web defacement, Malicious File Upload Attack, Unrestricted File Upload Vulnerability, dll?

- ilustrasi landing page bagian adab perlu diperbaiki agar icon-nya gak ambigu.
- tombol buka google maps menghalangi pilihan visual map.
- ini aku cek datatable toolbar action di halaman murid, kenapa ada jaraknya jauh banget dengan tombol Ekspor EMIS? cek juga ya halaman lainnya.
- lalu saat icon search diklik, apakah bisa dibuat bergeser ke kiri sehingga tidak mendorong tombol ekspor emis dan tambah murid ke bawah? cek juga ya halaman lainnya.
- Apa perbedaan eskpor emis dan dan icon download? basisnya kan sama saja mereka download datanya. apakah bisa dieliminasi salah satu? soalnya jadi redundan walau yg di-download gak sama. cek halaman lainnya ya.
- kenapa jarak antar menu (bukan sub menu ya) jauh banget ya? Bisa agak didekatkan lagi biar scroll-nya tidak terlalu jauh?
- oh iya, ketika kamu pakai ikon "x" dalam lingkaran gitu ya ketika tidak ada data pada datatabel? Bisa coba kamu ganti gak? Kelihatan kayak icon "close".
- "D:\Laravel\Telaga\referensi\bug\localhost_8000_staf_murid_3_ubah.png" dan "D:\Laravel\Telaga\referensi\bug\localhost_8000_staf_murid.png" ini bug apa ya? Btw ini gak terjadi di sini doang. Tadi pas lihat profil murid juga keluar bug mirip kayak gini. Tapi kalau page-nya coba di-refresh, balik normal lagi. itu yg di profil murid, icon loading-nya begitu terus dan baru hilang kalau di-refresh page-nya. coba cek halaman lain juga ya.
- kenapa pas mau ubah data murid, bagian/seksi riwayat kelas dan surat tetap muncul ya?
- untuk halaman yg punya scroll panjang seperti halaman profil murid, apakah bisa dibagi pertab seperti yg kamu lakukan saat ubah data itu? lalu apakah halaman profilnya itu bisa didesain agar lebih mudah dibaca gak? jadi gak cuma kartu besar terus diisi dengan data per baris gitu, soalnya kalau dilihat agak susah bacanya. mungkin bisa dibuat desainnya dulu. mungkin nanti bisa diterapkan ke halaman lain juga yg menyajikan banyak data.
- File Upload Field pada sistem ini apakah bisa ditambah icon? Jangan cuma kasih tulisan saja, dilihatnya agak aneh gitu.
- [planned] apa mekanisme di sistem ini ketika misal ada guru yg lupa absen pulang?
- untuk url-nya nanti apakah bisa diubah seperti ini: alkautsarceria.sch.id untuk landing page dan telaga.alkautsarceria.sch.id dashboard sistemnya. Ini masih rencana dan bisa kita diskusikan dulu.
- setelah perbaikan ini, buatkan skenario uji lengkap dengan bahasa yg mudah dipahami dan layout paragraf yg enak dan mudah dibaca. skenarionya mencakup berbagai role akun ya dan bisa dalam versi sukses dan gagalnya. nanti bakal aku coba sendiri.
- tambahkan footer copyright di dashboard ya. untuk letaknya lebih baik di sisi kiri (sidebar) atau sisi kanan (isi/konten) ya?
- merapikan kartu desain login dan signup ppdb
- kita pernah bahas masalah kepanjangan dari TELAGA (Teknologi Layanan Akademik & Guru Al Kautsar) kan? Nah, itu bisa ditambahkan ke dalam sistem ini gak? Dan kira2 penempatannya di mana saja?