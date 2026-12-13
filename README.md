# Sistem Pengelolaan Parkir Mobil

Aplikasi web berbasis PHP OOP untuk memenuhi Ujian Akhir Semester (UAS) mata kuliah **Pemrograman Web 2**.

## Fitur Utama
- **Check-In Kendaraan:** Mencatat plat nomor, jenis mobil, waktu masuk, serta penetapan blok parkir otomatis (`Blok A`, `Blok B`, `Blok C`).
- **Validasi Parkir:** Mengecek input kosong, kapasitas maksimal 20 slot, duplikasi plat nomor aktif, serta validasi waktu keluar.
- **Check-Out & Kalkulasi Tarif:** Menghitung durasi parkir (pembulatan ke atas per jam, minimal 1 jam) dan tarif otomatis sesuai jenis kendaraan.
- **Monitoring & Riwayat:** Menampilkan statistik slot terisi/tersedia, total pendapatan, daftar mobil terparkir, dan riwayat kendaraan keluar.

## Penerapan Konsep Teknis
- **OOP PHP:** `class ParkirMobil`, instansiasi object `$parkir`, property `private` (encapsulation), dan 9 method.
- **Logika:** Percabangan `if / else` pada validasi kapasitas, duplikasi plat, waktu keluar, dan perhitungan jam pertama; `switch-case` pada penentuan blok dan tarif kendaraan.
- **Perulangan:** `foreach` pada validasi plat ganda, perhitungan statistik, filter status parkir, dan rendering tabel.
- **Styling:** Bootstrap 5.3.

## Cara Menjalankan
1. Simpan folder proyek di dalam direktori `laragon/www` atau `xampp/htdocs`.
2. Aktifkan server Apache.
3. Akses melalui browser di `http://localhost/Sistem Pengelolaan Parkir Mobil/`.
