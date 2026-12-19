# SIMPEKA — Backlog dan Pekerjaan yang Belum Selesai

> Daftar ini memisahkan pekerjaan yang belum dikerjakan, belum diverifikasi, dan yang sengaja ditunda. Item yang sudah selesai tidak dicantumkan sebagai pekerjaan baru.

## 1. Prioritas segera — validasi database dan pengujian

- [ ] Jalankan `php artisan migrate` pada database SQLite yang benar agar kolom `hari_kerja` tersedia.
- [ ] Pastikan `DB_DATABASE` pada `.env` menunjuk ke `database/database.sqlite` milik project yang sedang dijalankan.
- [ ] Periksa `php artisan migrate:status` jika migrasi tidak berjalan atau kolom masih belum ditemukan.
- [ ] Jalankan ulang `php artisan test`.
- [ ] Perbaiki dan verifikasi dua pengujian yang sebelumnya gagal:
  - [ ] `MonitoringPresensiTest`: `admin can finalize missing attendance as absent`
  - [ ] `DashboardDataTest`: `employee menu routes show only the selected feature`
- [ ] Jalankan kembali pengujian setelah perubahan terbaru pada verifikasi lupa presensi pulang dan hari kerja.
- [ ] Catat hasil pengujian terbaru agar status kelulusan suite tidak berdasarkan hasil lama.

> Jangan gunakan `php artisan migrate:fresh` pada database yang berisi data penting karena perintah tersebut menghapus dan membangun ulang tabel.

## 2. Prioritas tinggi — pemeriksaan UI dan alur pengguna

- [ ] Uji ulang seluruh halaman karyawan pada ukuran mobile dan desktop: Beranda, Presensi, Riwayat, dan Cuti.
- [ ] Uji ulang halaman login pada mobile karena sebelumnya pernah dilaporkan mengalami glitch. Perbaikan khusus halaman login belum terkonfirmasi.
- [ ] Uji alur presensi dari perangkat fisik dengan izin lokasi aktif, lokasi ditolak, GPS tidak tersedia, di dalam radius, dan di luar radius.
- [ ] Uji alur lupa presensi pulang dari sisi karyawan dan admin sampai riwayat menampilkan hasil verifikasi.
- [ ] Uji penetapan Tidak Hadir setelah jam kerja berakhir, termasuk pengecualian cuti disetujui dan pengajuan cuti yang masih menunggu.
- [ ] Uji perubahan hari kerja dari pengaturan admin dan pastikan dampaknya konsisten di halaman karyawan, presensi, dan monitoring.
- [ ] Uji seluruh dialog konfirmasi, pesan validasi, dan notifikasi berhasil/gagal pada layar kecil.

## 3. Operasional dan deployment

- [ ] Siapkan konfigurasi HTTPS pada server produksi karena browser memerlukan secure context untuk geolocation.
- [ ] Konfigurasikan Laravel Scheduler di server produksi, misalnya cron yang menjalankan `php artisan schedule:run` setiap menit.
- [ ] Pastikan proses scheduler benar-benar menjalankan aktivasi kembali karyawan setelah masa skors selesai.
- [ ] Siapkan strategi backup database berkala dan retensi backup. Rekomendasi awal pada dokumen kebutuhan adalah backup harian dengan retensi 30 hari; implementasi dan pemulihan backup perlu diuji.
- [ ] Uji prosedur restore backup tanpa menimpa data produksi secara tidak sengaja.
- [ ] Pastikan zona waktu aplikasi, PHP, database, dan server konsisten.
- [ ] Pastikan direktori database SQLite dan file runtime tidak ikut ter-commit ke repository.
- [ ] Tinjau konfigurasi `.env.example` dan pastikan tidak berisi kredensial asli.
- [ ] Uji penanganan kegagalan jaringan/server agar aplikasi tidak menampilkan presensi berhasil ketika penyimpanan gagal.

## 4. Fitur dan peningkatan yang belum dipastikan tersedia

- [ ] Pastikan apakah sudah ada halaman admin untuk membuat, mengubah, dan menonaktifkan admin tambahan. Perintah `simpeka:admin` baru merupakan mekanisme bootstrap admin awal.
- [ ] Tentukan apakah laporan perlu ekspor PDF. Ekspor CSV kompatibel Excel sudah tersedia; ekspor PDF belum terkonfirmasi.
- [ ] Jika dibutuhkan, pertimbangkan ekspor `.xlsx` native. Saat ini format ekspor yang diketahui adalah CSV.
- [ ] Evaluasi kebutuhan pagination/filter tanggal pada riwayat dan laporan apabila volume data meningkat.
- [ ] Tinjau kebutuhan retensi data minimal tiga tahun dan pastikan kebijakan tersebut diterapkan pada database serta backup.
- [ ] Lakukan pengujian keamanan tambahan untuk validasi input, otorisasi setiap route, CSRF, session, dan akses data antar-karyawan.
- [ ] Uji aksesibilitas dasar: kontras, label input, fokus keyboard, dan pesan kesalahan.
- [ ] Evaluasi kebutuhan PWA (manifest, service worker, instalasi, dan perilaku offline) sebelum menyatakan aplikasi mendukung PWA. Kemampuan PWA lengkap belum terkonfirmasi.

## 5. Ditunda atau tidak masuk ruang lingkup saat ini

Item berikut bukan bug yang harus segera dikerjakan. Item ini sengaja ditahan berdasarkan keputusan ruang lingkup.

- [ ] **Pemeriksaan durasi kerja terlalu singkat oleh admin.** Ide sudah dibahas, misalnya presensi masuk 12.30 dan pulang 12.32, tetapi pengguna meminta fitur ini disimpan dulu. Belum ada implementasi atau keputusan ambang durasi minimal.
- [ ] **Verifikasi alasan pulang lebih awal.** Untuk saat ini pulang lebih awal dicatat otomatis; verifikasi alasan untuk semua kasus tidak disepakati sebagai kewajiban.
- [ ] **Fitur lembur.** Tidak dilanjutkan.
- [ ] **Pengajuan koreksi presensi oleh karyawan.** Tidak dibuat.
- [ ] **Saldo/jatah cuti tahunan.** Tidak digunakan pada rancangan saat ini.
- [ ] **QR Code presensi.** Tidak ditambahkan karena bukan bagian dari mekanisme pada kebutuhan awal.
- [ ] **Pencegahan fake GPS secara mutlak.** Browser Geolocation tidak menyediakan jaminan anti-spoofing yang kuat. Jangan mengklaim sistem dapat mendeteksi atau mencegah seluruh fake GPS tanpa mekanisme tambahan yang layak.

## 6. Urutan pengerjaan yang disarankan

1. Selesaikan migrasi database dan pastikan database yang digunakan benar.
2. Perbaiki dua pengujian yang sebelumnya gagal, lalu jalankan seluruh test suite.
3. Uji ulang alur utama admin dan karyawan di desktop serta mobile.
4. Selesaikan konfigurasi operasional produksi: HTTPS, scheduler, backup, dan zona waktu.
5. Baru evaluasi peningkatan yang belum dipastikan dibutuhkan, tanpa memasukkan kembali fitur yang sudah sengaja ditunda.

---
Terakhir diperbarui: 20 Desember 2026.
