# SIMPEKA — Changelog Pengembangan

> Dokumen ini merangkum perubahan SIMPEKA dibandingkan ruang lingkup awal proyek dan kebutuhan pada dokumen referensi.  
> Status disusun berdasarkan riwayat pengembangan dan konfirmasi pengujian yang tersedia sampai 20 Desember 2026. Bagian yang belum diverifikasi ditandai secara eksplisit.

## 1. Ringkasan

SIMPEKA dikembangkan sebagai aplikasi web untuk pengelolaan presensi dan kepegawaian. Pengembangan berfokus pada autentikasi berbasis peran, presensi berbasis lokasi, pengelolaan karyawan, cuti, monitoring admin, laporan, serta penyesuaian antarmuka desktop dan mobile.

## 2. Fitur yang ditambahkan

### 2.1 Autentikasi dan hak akses
- Login dan logout untuk pengguna.
- Pemisahan hak akses admin dan karyawan.
- Pengguna yang akun atau status kepegawaiannya nonaktif tidak dapat melanjutkan sesi yang sudah berjalan.
- Sesi pengguna nonaktif diakhiri, sesi diinvalidasi, dan token CSRF diperbarui.
- Perintah bootstrap `php artisan simpeka:admin` untuk membuat admin awal dengan validasi nama, email, dan kata sandi.
- Pengujian fitur autentikasi dan pembatasan akses berdasarkan peran.

### 2.2 Pengelolaan status kepegawaian
- Status kepegawaian: Aktif, Skors, Resign, Diberhentikan, dan Kontrak Berakhir.
- Pencatatan tanggal dan alasan keluar untuk status yang memerlukan informasi tersebut.
- Akun otomatis dinonaktifkan ketika status kepegawaian bukan Aktif.
- Data masa skors meliputi tanggal mulai, tanggal selesai, dan alasan.
- Aktivasi kembali otomatis setelah masa skors berakhir, melalui scheduler dan pemeriksaan cadangan saat login/daftar karyawan.
- Riwayat perubahan status kepegawaian dan riwayat skors.
- Pencarian karyawan berdasarkan nama atau email.

### 2.3 Presensi berbasis lokasi
- Presensi masuk dan pulang menggunakan Geolocation API browser.
- Pengambilan lokasi dilakukan saat pengguna memeriksa lokasi atau melakukan tindakan presensi, bukan pelacakan lokasi terus-menerus.
- Pengaturan koordinat kantor dan radius geofence oleh admin.
- Validasi jarak dilakukan kembali di sisi server menggunakan perhitungan Haversine.
- Waktu presensi menggunakan waktu server.
- Pencegahan presensi masuk/pulang ganda.
- Presensi di luar radius kantor ditolak.
- Presensi sebelum jam masuk yang ditentukan ditolak.
- Keterlambatan dihitung berdasarkan jadwal dan toleransi yang dikonfigurasi.
- Presensi pada hari yang bukan hari kerja ditolak.
- Tampilan jam digital, tanggal, informasi shift, status GPS, lokasi kantor, radius, koordinat perangkat, dan perkiraan jarak.

### 2.4 Pengaturan jam kerja
- Pengaturan jam masuk dan pulang.
- Pengaturan toleransi keterlambatan.
- Pengaturan zona waktu.
- Pengaturan hari kerja yang dapat dipilih admin (Senin–Minggu).
- Default hari kerja Senin–Jumat.
- Karyawan mendapat informasi bahwa hari tersebut merupakan hari libur/non-hari kerja dan tidak perlu melakukan presensi.

### 2.5 Monitoring dan penanganan presensi
- Halaman monitoring presensi admin.
- Ringkasan presensi dan daftar karyawan yang perlu ditindaklanjuti.
- Penetapan status Tidak Hadir oleh admin setelah jam kerja berakhir.
- Karyawan yang memiliki cuti disetujui tidak dimasukkan ke daftar kandidat Tidak Hadir.
- Permohonan cuti yang masih menunggu keputusan menghalangi penetapan Tidak Hadir sampai diperiksa.
- Pencatatan admin yang memverifikasi ketidakhadiran.
- Penanganan lupa presensi pulang:
  - Sistem menampilkan status menunggu verifikasi setelah jam pulang terlewati.
  - Admin dapat memverifikasi bahwa karyawan lupa presensi pulang.
  - Waktu pulang tetap kosong dan tidak dibuat-buat.
  - Nama admin, waktu verifikasi, dan catatan verifikasi disimpan.
  - Karyawan dapat melihat status dan hasil verifikasi pada halaman/riwayat presensi.

### 2.6 Cuti
- Karyawan dapat mengajukan cuti/izin dengan kategori Cuti Tahunan, Izin, Sakit, dan Keperluan Mendesak.
- Admin dapat memeriksa dan menyetujui/menolak pengajuan.
- Riwayat pengajuan cuti ditampilkan kepada karyawan dan admin.
- Cuti yang disetujui tidak menonaktifkan status kepegawaian maupun akun.
- Halaman karyawan menampilkan informasi cuti yang sedang berlangsung dan sisa hari sampai tanggal akhir cuti.

### 2.7 Laporan dan riwayat
- Halaman laporan presensi dan cuti untuk admin.
- Ekspor data berbentuk CSV yang dapat dibuka dengan aplikasi spreadsheet seperti Microsoft Excel.
- Detail karyawan memuat riwayat status kepegawaian, skors, presensi, dan cuti.
- Riwayat presensi dan cuti pada detail karyawan dibatasi pada data terbaru yang ditampilkan di halaman.

### 2.8 Antarmuka pengguna
- Menu karyawan dipisah menjadi Beranda, Presensi, Riwayat, dan Cuti.
- Navigasi desktop menggunakan navbar.
- Navigasi mobile menggunakan navigasi bawah sesuai pola desain referensi.
- Halaman karyawan menampilkan fitur sesuai menu yang sedang dipilih, bukan menumpuk seluruh fitur pada satu halaman.
- Penambahan dialog konfirmasi pengajuan cuti dan dialog hasil presensi.
- Penambahan tampilan jam digital, status lokasi, jadwal kerja, dan informasi hasil presensi.
- Penyesuaian responsivitas halaman karyawan desktop dan mobile.

## 3. Perbaikan dan pembaruan

- Memperbaiki pemeriksaan akses agar sesi admin/karyawan yang akunnya dinonaktifkan tidak tetap dapat digunakan.
- Memperbaiki perhitungan ringkasan dashboard agar presensi tanpa waktu masuk (misalnya Tidak Hadir) tidak dihitung sebagai kehadiran masuk.
- Memperbaiki validasi agar karyawan tidak dapat melakukan presensi di luar radius kantor atau pada hari non-kerja.
- Memperbaiki alur agar pengajuan cuti yang masih menunggu keputusan tidak langsung dianggap sebagai ketidakhadiran.
- Memastikan karyawan yang sedang cuti tetap berstatus aktif.
- Memisahkan status kepegawaian dari status akun; status akun mengikuti status kepegawaian.
- Menambahkan riwayat perubahan status agar perubahan kepegawaian dapat ditelusuri.
- Menambahkan informasi admin dan waktu verifikasi untuk kejadian Tidak Hadir dan Lupa Presensi Pulang.
- Memperbaiki tampilan mobile setelah ditemukan masalah CSS/media query yang membuat layout mobile menyerupai desktop.
- Menyesuaikan pengujian setelah menu karyawan dipisahkan ke beberapa route.

## 4. Fitur yang dihapus atau sengaja tidak dimasukkan

Bagian ini mencatat keputusan ruang lingkup, bukan berarti seluruhnya pernah tersedia di aplikasi.

- **Jatah/saldo cuti tahunan tetap:** tidak digunakan pada rancangan saat ini. Pengajuan dan riwayat cuti tetap tersedia tanpa kuota tahunan yang membatasi.
- **Pengajuan koreksi presensi oleh karyawan:** tidak dibuat. Kasus lupa presensi pulang ditangani melalui verifikasi admin.
- **Fitur lembur:** tidak dilanjutkan karena berada di luar fokus kebutuhan awal.
- **Pilihan status akun manual pada form karyawan:** dihilangkan; status akun ditentukan otomatis berdasarkan status kepegawaian.
- **Status Finishing pada ringkasan dashboard:** tidak ditampilkan pada ringkasan Beranda sesuai keputusan desain.
- **QR Code untuk presensi:** tidak ditambahkan karena tidak menjadi mekanisme yang disebutkan dalam dokumen kebutuhan awal.
- **Pelacakan GPS terus-menerus:** tidak digunakan; lokasi hanya diambil ketika diperlukan untuk tindakan presensi.
- **Validasi akurasi GPS perangkat:** tidak dijadikan syarat wajib pada implementasi saat ini.

## 5. Batasan dan catatan implementasi

- Geolocation browser tidak dapat menjamin pencegahan fake GPS secara mutlak. PWA juga tidak dapat sepenuhnya membuktikan bahwa koordinat perangkat asli.
- Ekspor yang tersedia adalah CSV kompatibel Excel, bukan berkas `.xlsx` native.
- Jam digital di halaman diperbarui di sisi browser berdasarkan waktu server saat halaman dimuat; pencatatan waktu presensi yang sah tetap ditentukan oleh server.
- Aktivasi skors otomatis memerlukan Laravel Scheduler berjalan di server produksi. Konfigurasi cron produksi belum dapat dianggap selesai hanya karena scheduler sudah didefinisikan di aplikasi.
- Riwayat status yang dibuat sebelum fitur pencatatan riwayat diterapkan tidak dapat direkonstruksi sepenuhnya. Data awal hanya dapat diisi dari informasi yang masih tersedia.
- Dukungan multi-admin dimungkinkan oleh model peran admin, tetapi alur UI khusus untuk mengelola banyak admin perlu dipastikan terpisah.
- Kesesuaian visual dengan Figma merupakan acuan implementasi; belum ada verifikasi pixel-perfect menyeluruh.

## 6. Status verifikasi pengujian

- Pengujian autentikasi pernah dikonfirmasi lulus oleh pengguna.
- Sejumlah pengujian presensi GPS, cuti, status kepegawaian, laporan, dan pengaturan jam kerja pernah dikonfirmasi lulus pada tahap sebelumnya.
- Pada hasil pengujian terakhir yang dibagikan, masih terlihat dua pengujian gagal:
  - `MonitoringPresensiTest`: `admin can finalize missing attendance as absent`
  - `DashboardDataTest`: `employee menu routes show only the selected feature`
- Setelah perubahan hari kerja, database SQLite pengguna juga menampilkan error `no such column: hari_kerja`. Migrasi perlu dipastikan sudah dijalankan pada database yang benar sebelum pengujian ulang.
- Karena itu, jangan menganggap seluruh test suite saat ini lulus sampai `php artisan migrate` dan `php artisan test` dijalankan ulang dan hasilnya diperiksa.

## 7. Acuan ruang lingkup awal

Pengembangan mengacu pada kebutuhan awal SIMPEKA yang mencakup autentikasi admin/karyawan, presensi masuk dan pulang berbasis GPS, pemantauan keterlambatan, riwayat presensi, pengajuan dan persetujuan cuti, pengelolaan karyawan, laporan/ekspor, keamanan berbasis peran, responsivitas, dan penyimpanan data historis.

---
Terakhir diperbarui: 20 Desember 2026.
