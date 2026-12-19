# AUDIT SIMPEKA

**Nama proyek:** SIMPEKA — Sistem Informasi Presensi Karyawan  
**Repository:** https://github.com/ikhsansi02/simpeka  
**Branch yang diperiksa:** `main`  
**Tanggal audit:** 19 Desember 2026  
**Jenis audit:** Pemeriksaan statis source code berdasarkan file yang tersedia di repository GitHub.  
**Status:** Audit awal — belum menjalankan aplikasi, migration, maupun test suite.

---

## 1. Ringkasan

SIMPEKA menggunakan Laravel dengan Blade, Eloquent ORM, dan Vite. Struktur dasar autentikasi, pengelolaan akun karyawan, persetujuan cuti oleh admin, serta model dan migration presensi sudah tersedia.

Namun, fitur inti sistem presensi belum selesai. Dashboard admin masih menggunakan data dummy, dashboard karyawan belum menyediakan aksi presensi, dan belum ditemukan alur pengajuan cuti dari sisi karyawan maupun fitur laporan/ekspor.

**Kesimpulan sementara:** proyek masih berada pada tahap fondasi dan prototipe fitur. Belum siap digunakan sebagai sistem presensi operasional sebelum alur presensi, cuti, otorisasi, dan pelaporan dilengkapi serta diuji.

## 2. Teknologi dan struktur

Teridentifikasi dari `composer.json` dan `package.json`:

- PHP `^8.3`
- Laravel `^13.17`
- Vite `^8.0`
- Tailwind CSS `^4.0`
- Blade untuk halaman web
- Eloquent ORM untuk akses database
- SQLite tercantum sebagai konfigurasi pengembangan awal melalui script Laravel.

Area source code yang diperiksa:

- `routes/web.php`
- `app/Http/Controllers/`
- `app/Models/`
- `database/migrations/`
- `resources/views/`
- `config/auth.php`
- `composer.json`, `package.json`
- `tests/Feature/AuthenticationTest.php`

## 3. Temuan audit

Prioritas:
- **P1 — Tinggi:** menghambat fitur inti atau berpotensi menimbulkan masalah keamanan/otorisasi.
- **P2 — Sedang:** perlu diselesaikan sebelum aplikasi dianggap lengkap.
- **P3 — Rendah:** perapian, pemeliharaan, atau peningkatan kualitas.

### 3.1 Fitur presensi belum tersedia

**Prioritas: P1 — Belum diimplementasikan**

Bukti:
- `resources/views/karyawan/dashboard.blade.php` menampilkan tombol disabled dengan teks “Presensi Belum Tersedia”.
- View tersebut menyatakan fitur presensi GPS akan diaktifkan setelah proses presensi dibuat.
- `routes/web.php` belum memiliki route untuk presensi masuk atau pulang.
- Belum ditemukan controller yang menangani pencatatan presensi.

Dampak:
- Karyawan belum dapat melakukan presensi melalui aplikasi.
- Data koordinat dan waktu belum dapat direkam melalui alur aplikasi.

Rekomendasi:
1. Buat endpoint/route presensi masuk dan pulang.
2. Ambil waktu resmi dari server, bukan mempercayai waktu perangkat.
3. Minta izin lokasi dari browser saat pengguna melakukan presensi.
4. Validasi koordinat dan akurasi lokasi di server sesuai aturan lokasi kerja.
5. Pastikan satu karyawan hanya memiliki satu record per tanggal sesuai aturan bisnis.
6. Tangani kondisi GPS ditolak, tidak tersedia, timeout, dan jaringan gagal.
7. Jangan menampilkan presensi berhasil sebelum penyimpanan server terkonfirmasi.

Catatan: GPS dari browser bukan bukti mutlak bahwa seseorang berada di lokasi; perlakukan sebagai validasi pendukung.

### 3.2 Dashboard admin masih memakai data dummy

**Prioritas: P1 — Data belum merepresentasikan kondisi sistem**

Bukti:
- `app/Http/Controllers/DashboardController.php`, method `admin()`, mengisi jumlah karyawan, hadir, terlambat, dan cuti menunggu dengan angka tetap.
- Data presensi terbaru dan pengajuan cuti terbaru dibuat menggunakan objek/collection dummy.
- Grafik presensi 7 hari menggunakan array angka tetap.
- Hanya daftar karyawan terbaru yang diambil dari database.

Dampak:
- Statistik dashboard dapat menampilkan informasi yang tidak sesuai dengan database.
- Admin dapat mengambil keputusan berdasarkan data yang tidak nyata.

Rekomendasi:
- Ganti angka tetap dengan query agregasi database.
- Ambil presensi dan cuti terbaru dari relasi/model sebenarnya.
- Hitung keterlambatan berdasarkan pengaturan jam kerja dan toleransi.
- Buat query grafik berdasarkan rentang tanggal yang konsisten dengan zona waktu aplikasi.
- Tambahkan empty state jika belum ada data.

### 3.3 Pengajuan cuti dari sisi karyawan belum ditemukan

**Prioritas: P1 — Alur fitur belum lengkap**

Bukti:
- `routes/web.php` hanya menyediakan route admin untuk daftar cuti dan perubahan status.
- `CutiController` hanya menangani daftar dan persetujuan/penolakan oleh admin.
- Dashboard karyawan hanya menampilkan ringkasan dan riwayat cuti.

Dampak:
- Belum ada alur yang terlihat bagi karyawan untuk mengajukan cuti melalui aplikasi.

Rekomendasi:
- Tambahkan form dan route pengajuan cuti.
- Isi `pengguna_id` dari user yang sedang login, jangan dari input bebas.
- Validasi tanggal mulai tidak melewati tanggal selesai.
- Tentukan aturan bentrok tanggal dan pengajuan ganda.
- Batasi karyawan hanya dapat melihat pengajuan miliknya.
- Simpan status awal sebagai `Menunggu`.
- Catat admin peninjau dan waktu peninjauan saat keputusan dibuat.

### 3.4 Laporan dan ekspor belum ditemukan

**Prioritas: P2 — Belum ditemukan pada source yang diperiksa**

Bukti:
- Belum ditemukan route/controller khusus riwayat presensi admin atau ekspor Excel/PDF.
- Model dan migration presensi sudah tersedia, tetapi belum ada fitur pelaporan yang menggunakannya secara lengkap.

Rekomendasi:
- Buat halaman laporan dengan filter tanggal, karyawan, dan status.
- Pastikan laporan hanya dapat diakses admin.
- Tambahkan ekspor Excel/PDF setelah format laporan disepakati.
- Uji kesesuaian hasil laporan dengan data sumber.

### 3.5 Otorisasi role masih dilakukan di controller

**Prioritas: P2 — Perlu konsistensi dan penguatan**

Bukti:
- Route admin dikelompokkan dengan prefix `admin`, tetapi group tersebut hanya berada di bawah middleware `auth`.
- Pengecekan role dilakukan menggunakan `abort_unless(...role...)` di method controller.
- Dashboard admin dan karyawan juga melakukan pengecekan role secara langsung.

Dampak:
- Pemeriksaan role tersebar di banyak method dan berisiko terlewat ketika route/fitur baru ditambahkan.

Rekomendasi:
- Buat middleware role, misalnya `role:admin` dan `role:karyawan`.
- Pasang middleware pada route group sesuai peran.
- Tetap lakukan pemeriksaan kepemilikan data pada resource milik karyawan.
- Tambahkan test untuk akses lintas role dan akses tanpa autentikasi.

Catatan: pengecekan role yang sudah ada merupakan lapisan perlindungan saat ini; rekomendasi middleware bertujuan membuat aturan lebih konsisten.

### 3.6 Model `User` dan `Pengguna` serta tabel `users` dan `pengguna`

**Prioritas: P2 — Perlu keputusan arsitektur**

Bukti:
- `app/Models/User.php` menggunakan tabel default `users`.
- `app/Models/Pengguna.php` secara eksplisit menggunakan tabel `pengguna` dan menjadi model autentikasi aplikasi.
- `config/auth.php` mengarahkan provider `users` ke `App\Models\Pengguna`.
- Migration bawaan membuat tabel `users`, sedangkan migration khusus membuat tabel `pengguna`.

Dampak:
- Ada dua representasi akun yang berpotensi membingungkan pengembangan berikutnya.
- Tabel `users` masih dibuat oleh migration meskipun provider autentikasi utama menggunakan `Pengguna`.

Rekomendasi:
- Pastikan apakah tabel `users` memang diperlukan oleh fitur lain.
- Jika tidak diperlukan, rencanakan penghapusan/penyederhanaan secara hati-hati melalui migration baru, bukan mengubah migration yang sudah digunakan pada lingkungan bersama.
- Jadikan `Pengguna` sebagai sumber akun utama jika memang itu keputusan desain sistem.
- Perbarui test dan dokumentasi sesuai keputusan tersebut.

### 3.7 Penanganan password

**Prioritas: P2 — Perlu verifikasi perilaku**

Bukti:
- `Pengguna` mendefinisikan cast password `hashed`.
- `KaryawanController::store()` membuat akun menggunakan `Pengguna::create()`.
- `KaryawanController::update()` mengisi password baru dari request lalu memperbarui model.

Catatan:
- Cast `hashed` Laravel dirancang untuk melakukan hashing otomatis saat atribut password disimpan.
- Karena itu, jangan menambahkan hashing manual secara sembarangan tanpa memahami cast yang sudah digunakan.
- Perlu test bahwa password tersimpan sebagai hash, login dengan password benar berhasil, dan password lama tidak tersimpan sebagai teks biasa.

Rekomendasi:
- Pertahankan satu mekanisme hashing yang konsisten.
- Tambahkan validasi dan test untuk pembuatan serta penggantian password.
- Pastikan password tidak pernah dikirim kembali ke view atau log.

### 3.8 Validasi relasi dan aturan data presensi

**Prioritas: P2 — Fondasi ada, alur belum lengkap**

Bukti:
- Migration `presensi` memiliki foreign key ke `pengguna` dan `pengaturan_jam_kerja`.
- Migration menambahkan unique constraint pada kombinasi `pengguna_id` dan `tanggal`.
- Koordinat masuk diwajibkan dan koordinat pulang nullable.
- Migration `cuti` memiliki relasi karyawan dan peninjau.

Penilaian:
- Constraint satu presensi per karyawan per tanggal merupakan perlindungan data yang baik.
- Aturan database belum menggantikan validasi bisnis pada proses presensi.
- Perlu dipastikan bagaimana sistem menangani presensi pulang, koreksi data, hari libur, dan perubahan pengaturan jam kerja.

Rekomendasi:
- Tambahkan validasi server-side dan transaksi database pada proses presensi.
- Uji unique constraint ketika dua request masuk hampir bersamaan.
- Tentukan apakah pengaturan jam kerja yang digunakan disimpan sebagai snapshot pada presensi atau selalu mengacu pada konfigurasi terbaru.

### 3.9 Test otomatis masih berupa contoh dasar

**Prioritas: P1 — Kualitas belum terverifikasi**

Bukti:
- `tests/Feature/AuthenticationTest.php` masih berupa test contoh yang mengharapkan `GET /` menghasilkan status 200.
- `routes/web.php` mengarahkan `/` ke route login melalui redirect.
- Test tersebut berpotensi gagal karena respons route root adalah redirect, bukan halaman 200 langsung.
- Belum ditemukan test khusus untuk login, role, CRUD karyawan, cuti, atau presensi pada file yang diperiksa.

Rekomendasi:
- Ubah test root agar memeriksa redirect ke login, atau ikuti redirect dan periksa halaman login.
- Tambahkan test autentikasi admin/karyawan.
- Tambahkan test akses role yang tidak sesuai.
- Tambahkan test validasi dan CRUD karyawan.
- Tambahkan test pengajuan dan persetujuan cuti.
- Tambahkan test presensi, koordinat, waktu, dan duplikasi tanggal.

Catatan: test belum dijalankan dalam audit ini. Potensi kegagalan disimpulkan dari ketidaksesuaian assertion dan route.

## 4. Status fitur terhadap kebutuhan SIMPEKA

| Fitur | Status dari source yang diperiksa | Catatan |
|---|---|---|
| Login/logout | Sebagian tersedia | Login memakai `Pengguna`; perlu pengujian |
| Role admin/karyawan | Sebagian tersedia | Pemeriksaan role tersebar di controller |
| CRUD karyawan | Tersedia | Perlu test dan pemeriksaan alur password |
| Dashboard admin | Sebagian/dummy | Banyak statistik dan daftar masih data contoh |
| Dashboard karyawan | Sebagian tersedia | Ringkasan data ada, aksi presensi belum tersedia |
| Presensi masuk/pulang | Belum ditemukan | Route/controller belum ditemukan |
| GPS saat presensi | Belum ditemukan pada alur aplikasi | Kolom koordinat sudah ada di database |
| Riwayat presensi | Sebagian | Dashboard karyawan menampilkan beberapa record terakhir |
| Pengajuan cuti karyawan | Belum ditemukan | Route/form pengajuan belum ditemukan |
| Persetujuan cuti admin | Sebagian tersedia | Admin dapat mengubah status |
| Laporan admin | Belum ditemukan | Perlu halaman dan filter laporan |
| Ekspor Excel/PDF | Belum ditemukan | Belum ada implementasi yang ditemukan |
| PWA | Belum ditemukan | Belum tampak manifest/service worker pada file yang diperiksa |

Status “belum ditemukan” berarti tidak terlihat pada source yang diperiksa; bukan klaim bahwa fitur mustahil ada di luar file yang tersedia.

## 5. Kesiapan PWA

Belum ditemukan implementasi PWA pada pemeriksaan awal. Untuk menjadikan SIMPEKA PWA, rencanakan:

1. Web App Manifest dengan nama, ikon, warna tema, dan `display`.
2. Service worker untuk cache aset statis dan halaman yang aman diakses offline.
3. Strategi update cache dan versi aplikasi.
4. Halaman fallback saat offline.
5. Uji instalasi di browser Android dan desktop.

**Penting untuk presensi:** jangan menyatakan presensi berhasil ketika perangkat offline. Jika nantinya ada antrean lokal, tampilkan status “menunggu sinkronisasi” dan konfirmasi berhasil hanya setelah server menerima serta memvalidasi transaksi. Lokasi hanya diminta saat tindakan presensi, bukan dilacak terus-menerus.

## 6. Urutan pengerjaan yang disarankan

1. **Selesaikan autentikasi dan otorisasi:** pastikan provider, model akun, role, dan middleware konsisten.
2. **Implementasikan presensi:** masuk/pulang, waktu server, GPS, aturan jam kerja, dan pencegahan duplikasi.
3. **Implementasikan pengajuan cuti:** form karyawan, riwayat milik sendiri, dan persetujuan admin.
4. **Ganti data dummy dashboard:** seluruh statistik berasal dari database.
5. **Implementasikan laporan:** filter dan ekspor sesuai kebutuhan.
6. **Tambahkan automated tests:** mencakup alur utama dan batas akses.
7. **Implementasikan PWA:** setelah alur online inti stabil.
8. **Uji keamanan dan operasional:** HTTPS, konfigurasi production, backup, logging, dan pemulihan data.

## 7. Batasan audit

Audit ini dilakukan melalui pembacaan file source yang dapat diakses dari repository GitHub. Hal-hal berikut belum dilakukan:

- Menjalankan aplikasi secara lokal.
- Menjalankan `php artisan test` atau PHPUnit.
- Menjalankan migration pada database bersih.
- Memeriksa data aktual di database.
- Menguji alur UI di browser/perangkat.
- Melakukan penetration test atau pengujian keamanan dinamis.
- Memeriksa seluruh konfigurasi deployment/hosting dan environment production.

Karena itu, temuan dalam dokumen ini adalah hasil pemeriksaan statis dan perlu diverifikasi melalui pengujian sebelum dijadikan keputusan final.

## 8. Referensi file utama

- `routes/web.php`
- `app/Http/Controllers/AuthController.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/Admin/KaryawanController.php`
- `app/Http/Controllers/Admin/CutiController.php`
- `app/Models/User.php`
- `app/Models/Pengguna.php`
- `app/Models/Presensi.php`
- `app/Models/Cuti.php`
- `app/Models/PengaturanJamKerja.php`
- `config/auth.php`
- `database/migrations/`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/karyawan/dashboard.blade.php`
- `tests/Feature/AuthenticationTest.php`

---

**Dokumen ini adalah baseline audit awal SIMPEKA.** Perbarui status dan tanggal setiap kali audit lanjutan atau perbaikan kode dilakukan.
