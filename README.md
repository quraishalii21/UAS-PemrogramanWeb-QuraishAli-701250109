# Sistem Pengelolaan Parkir Mobil

Project web PHP OOP untuk memenuhi tugas Ujian Akhir Semester (UAS) mata kuliah **Pemrograman Web 2**.

## Fitur Aplikasi
- **Check-In Kendaraan:** Input nomor plat, jenis mobil, dan waktu masuk dengan pembagian blok otomatis (`Blok A`, `Blok B`, `Blok C`).
- **Validasi Input:** Mengecek form kosong, jenis mobil yang valid, batas kapasitas maksimal 20 slot, dan mencegah plat nomor yang sama masuk dua kali selama masih parkir.
- **Monitoring Slot & Zona:** Peta visual 20 slot parkir (`A1–A8`, `B1–B7`, `C1–C5`) lengkap dengan filter per blok dan detail kendaraan yang sedang parkir.
- **Check-Out & Hitung Tarif:** Menghitung lama parkir otomatis (dibulatkan ke atas per jam, minimal 1 jam) dan total biaya sesuai jenis kendaraan.
- **Riwayat & Reset Data:** Menampilkan daftar kendaraan keluar, total pendapatan, hapus per transaksi, dan reset semua data sesi.

## Pembagian Blok & Tarif
| Jenis Mobil | Blok | Jam Pertama | Jam Berikutnya |
| :--- | :--- | :--- | :--- |
| City Car / Sedan | Blok A (8 Slot) | Rp 5.000 | Rp 3.000 / jam |
| SUV / MPV | Blok B (7 Slot) | Rp 6.000 | Rp 4.000 / jam |
| Mobil Box / Pickup | Blok C (5 Slot) | Rp 8.000 | Rp 5.000 / jam |

## Struktur File & Konsep yang Dipakai
- `ParkirMobil.php`: Berisi class `ParkirMobil` dengan property `private` (encapsulation) seperti `$dataParkir`, `$kapasitasMaksimal`, `$sessionKey`, serta method `__construct()`, `validasiCheckIn()`, `getTarifDanBlok()`, `mobilMasuk()`, `mobilKeluar()`, `getDaftarParkir()`, `hitungStatistik()`, `hapusData()`, `resetSemuaData()`, dan `formatRupiah()`.
- `index.php`: Instansiasi object `$parkir = new ParkirMobil()`, pemrosesan form `POST` / `GET`, dan tampilan dashboard menggunakan Bootstrap 5.3.
- Logika percabangan memakai `if / else` dan `switch-case`, sedangkan perulangan memakai `foreach`.

## Cara Menjalankan
1. Simpan folder project ke dalam `laragon/www` atau `htdocs`.
2. Jalankan Apache di Laragon / XAMPP.
3. Buka browser lalu akses `http://localhost/Sistem%20Pengelolaan%20Parkir%20Mobil/`.
