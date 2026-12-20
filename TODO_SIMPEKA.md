# SIMPEKA — Backlog dan Pekerjaan yang Belum Selesai

> Daftar ini memisahkan pekerjaan yang belum dikerjakan, belum diverifikasi, dan yang sengaja ditunda. Status diperbarui berdasarkan pemeriksaan proyek sampai 20 Desember 2026.

## 1. Status validasi teknis

Pemeriksaan berikut sudah berhasil:

- [x] Menjalankan seluruh Laravel test suite: **142 passed**.
- [x] Menjalankan Laravel Pint dan memastikan `vendor/bin/pint --test` berhasil.
- [x] Memastikan `composer validate` menghasilkan konfigurasi valid.
- [x] Menjalankan `npm install` dan memastikan tidak ditemukan vulnerabilities.
- [x] Menjalankan `npm run build` dan memastikan Vite production build berhasil.
- [x] Memastikan `git diff --check` tidak menemukan masalah whitespace.
- [x] Mengecualikan database lokal `simpeka_21` dari Git.

Catatan:

- Build Vite berhasil dengan satu peringatan opsional terkait package `fontaine`.
- Hasil pengujian otomatis tidak menggantikan pengujian manual pada perangkat dan browser.
- Status migrasi database produksi dan kecocokan konfigurasi `.env` masih perlu diverifikasi.

## 2. Prioritas tinggi — pemeriksaan UI dan alur pengguna

- [ ] Uji seluruh halaman karyawan pada ukuran mobile dan desktop: Beranda, Presensi, Riwayat, dan Cuti.
- [ ] Uji ulang halaman login pada mobile karena sebelumnya pernah dilaporkan mengalami glitch.
- [ ] Uji presensi dari perangkat fisik dengan izin lokasi aktif, lokasi ditolak, GPS tidak tersedia, di dalam radius, dan di luar radius.
- [ ] Uji alur lupa presensi pulang dari sisi karyawan dan admin sampai riwayat menampilkan hasil verifikasi.
- [ ] Uji penetapan Tidak Hadir setelah jam kerja berakhir, termasuk pengecualian cuti disetujui dan pengajuan cuti yang masih menunggu.
- [ ] Uji perubahan hari kerja dari pengaturan admin dan pastikan dampaknya konsisten di halaman karyawan, presensi, dan monitoring.
- [ ] Uji dialog konfirmasi, pesan validasi, dan notifikasi berhasil/gagal pada layar kecil.

## 3. Operasional dan deployment

- [ ] Pastikan database yang digunakan aplikasi sudah menjalankan seluruh migrasi terbaru.
- [ ] Pastikan `DB_DATABASE` pada `.env` menunjuk ke database project yang benar.
- [ ] Siapkan HTTPS pada server produksi karena browser memerlukan secure context untuk geolocation.
- [ ] Konfigurasikan Laravel Scheduler di server produksi.
- [ ] Pastikan scheduler mengaktifkan kembali karyawan setelah masa skors selesai.
- [ ] Siapkan backup database berkala dan retensi backup. Rekomendasi awal: backup harian dengan retensi 30 hari.
- [ ] Uji prosedur restore backup tanpa menimpa data produksi secara tidak sengaja.
- [ ] Pastikan zona waktu aplikasi, PHP, database, dan server konsisten.
- [ ] Pastikan database SQLite dan file runtime tidak ikut ter-commit.
- [ ] Tinjau `.env.example` dan pastikan tidak berisi kredensial asli.
- [ ] Uji penanganan kegagalan jaringan/server agar aplikasi tidak menampilkan presensi berhasil ketika penyimpanan gagal.

## 4. Fitur dan peningkatan yang belum dipastikan tersedia

- [ ] Pastikan apakah sudah ada halaman admin untuk membuat, mengubah, dan menonaktifkan admin tambahan. Perintah `simpeka:admin` merupakan mekanisme bootstrap admin awal.
- [ ] Tentukan apakah laporan membutuhkan ekspor PDF. Ekspor CSV kompatibel Excel sudah tersedia.
- [ ] Jika dibutuhkan, pertimbangkan ekspor `.xlsx` native.
- [ ] Evaluasi kebutuhan pagination dan filter tanggal pada riwayat serta laporan apabila volume data meningkat.
- [ ] Tinjau kebutuhan retensi data minimal tiga tahun.
- [ ] Lakukan pengujian keamanan tambahan untuk validasi input, otorisasi route, CSRF, session, dan akses data antar-karyawan.
- [ ] Uji aksesibilitas dasar: kontras, label input, fokus keyboard, dan pesan kesalahan.
- [ ] Evaluasi kebutuhan PWA sebelum menyatakan aplikasi mendukung PWA secara lengkap.

## 5. Ditunda atau tidak masuk ruang lingkup saat ini

Item berikut bukan bug yang harus segera dikerjakan:

- [ ] **Pemeriksaan durasi kerja terlalu singkat oleh admin.** Fitur disimpan dulu; ambang durasi minimal belum diputuskan.
- [ ] **Verifikasi alasan pulang lebih awal.** Untuk saat ini pulang lebih awal dicatat otomatis.
- [ ] **Fitur lembur.** Tidak dilanjutkan.
- [ ] **Pengajuan koreksi presensi oleh karyawan.** Tidak dibuat.
- [ ] **Saldo/jatah cuti tahunan.** Tidak digunakan pada rancangan saat ini.
- [ ] **QR Code presensi.** Tidak ditambahkan karena bukan bagian kebutuhan awal.
- [ ] **Pencegahan fake GPS secara mutlak.** Browser Geolocation tidak menjamin perlindungan penuh terhadap spoofing.

## 6. Urutan pengerjaan berikutnya

1. Selesaikan pemeriksaan migrasi dan konfigurasi database.
2. Lakukan pengujian manual seluruh alur admin dan karyawan.
3. Selesaikan konfigurasi operasional produksi: HTTPS, scheduler, backup, dan zona waktu.
4. Lakukan pemeriksaan keamanan dan aksesibilitas.
5. Evaluasi peningkatan fitur yang benar-benar dibutuhkan tanpa menghidupkan kembali fitur yang sengaja ditunda.

---

Terakhir diperbarui: 20 Desember 2026.