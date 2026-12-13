<?php

class ParkirMobil
{
    // ENCAPSULATION: Property dibuat private agar tidak dapat diubah langsung dari luar class
    private $dataParkir = [];
    private $kapasitasMaksimal = 20;
    private $sessionKey = 'uas_parkir_mobil';

    // Constructor: otomatis berjalan saat Object dibuat
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = [];
        }

        $this->dataParkir = $_SESSION[$this->sessionKey];
    }

    // METHOD 1 (Private - Encapsulation): Validasi data saat kendaraan masuk (LOGIKA 1: if & PERULANGAN: foreach)
    private function validasiCheckIn($platNomor, $jenisMobil, $jamMasuk)
    {
        if (empty($platNomor) || empty($jenisMobil) || empty($jamMasuk)) {
            return 'Nomor plat, jenis mobil, dan jam masuk wajib diisi.';
        }

        $jenisValid = ['City Car / Sedan', 'SUV / MPV', 'Mobil Box / Pickup'];
        if (!in_array($jenisMobil, $jenisValid, true)) {
            return 'Jenis mobil tidak terdaftar dalam sistem.';
        }

        $statistik = $this->hitungStatistik();
        if ($statistik['tersedia'] <= 0) {
            return 'Kapasitas lahan parkir penuh (maksimal ' . $this->kapasitasMaksimal . ' mobil).';
        }

        // Cek duplikasi plat nomor yang masih terparkir aktif
        foreach ($this->dataParkir as $item) {
            if ($item['status'] === 'aktif' && $item['plat_nomor'] === $platNomor) {
                return 'Mobil dengan plat nomor ' . $platNomor . ' masih terparkir di ' . $item['blok'] . '.';
            }
        }

        return true;
    }

    // METHOD 2: Menentukan kode blok parkir dan skema tarif berdasarkan jenis mobil (LOGIKA 2: switch-case)
    public function getTarifDanBlok($jenisMobil)
    {
        switch ($jenisMobil) {
            case 'City Car / Sedan':
                return [
                    'blok'           => 'Blok A',
                    'jam_pertama'    => 5000,
                    'jam_berikutnya' => 3000,
                    'badge'          => 'bg-info text-dark'
                ];
            case 'SUV / MPV':
                return [
                    'blok'           => 'Blok B',
                    'jam_pertama'    => 6000,
                    'jam_berikutnya' => 4000,
                    'badge'          => 'bg-primary'
                ];
            case 'Mobil Box / Pickup':
                return [
                    'blok'           => 'Blok C',
                    'jam_pertama'    => 8000,
                    'jam_berikutnya' => 5000,
                    'badge'          => 'bg-warning text-dark'
                ];
            default:
                return [
                    'blok'           => 'Blok Umum',
                    'jam_pertama'    => 5000,
                    'jam_berikutnya' => 3000,
                    'badge'          => 'bg-secondary'
                ];
        }
    }

    // METHOD 3: Proses Check-In kendaraan masuk
    public function mobilMasuk($platNomor, $jenisMobil, $jamMasuk)
    {
        $platBersih = strtoupper(trim($platNomor));
        $hasilValidasi = $this->validasiCheckIn($platBersih, $jenisMobil, $jamMasuk);

        if ($hasilValidasi !== true) {
            return ['status' => false, 'pesan' => $hasilValidasi];
        }

        $infoTarif = $this->getTarifDanBlok($jenisMobil);

        $dataBaru = [
            'id'          => uniqid('prk_'),
            'plat_nomor'  => $platBersih,
            'jenis_mobil' => $jenisMobil,
            'blok'        => $infoTarif['blok'],
            'jam_masuk'   => $jamMasuk,
            'jam_keluar'  => null,
            'durasi_jam'  => 0,
            'total_biaya' => 0,
            'status'      => 'aktif'
        ];

        $this->dataParkir[] = $dataBaru;
        $_SESSION[$this->sessionKey] = $this->dataParkir;

        return [
            'status' => true,
            'pesan'  => 'Check-in berhasil. Silakan arahkan kendaraan ' . $platBersih . ' ke ' . $infoTarif['blok'] . '.'
        ];
    }

    // METHOD 4: Proses Check-Out dan perhitungan tarif parkir (PERULANGAN: foreach & LOGIKA 3: if-else)
    public function mobilKeluar($id, $jamKeluar)
    {
        if (empty(trim($jamKeluar))) {
            return ['status' => false, 'pesan' => 'Waktu keluar kendaraan wajib diisi.'];
        }

        foreach ($this->dataParkir as $index => $item) {
            if ($item['id'] === $id && $item['status'] === 'aktif') {
                $timestampMasuk = strtotime($item['jam_masuk']);
                $timestampKeluar = strtotime($jamKeluar);

                if ($timestampKeluar < $timestampMasuk) {
                    return ['status' => false, 'pesan' => 'Jam keluar tidak boleh lebih awal dari jam masuk.'];
                }

                $selisihDetik = $timestampKeluar - $timestampMasuk;
                $durasiJam = ($selisihDetik <= 0) ? 1 : (int) ceil($selisihDetik / 3600);

                $tarif = $this->getTarifDanBlok($item['jenis_mobil']);
                if ($durasiJam === 1) {
                    $totalBiaya = $tarif['jam_pertama'];
                } else {
                    $totalBiaya = $tarif['jam_pertama'] + (($durasiJam - 1) * $tarif['jam_berikutnya']);
                }

                $this->dataParkir[$index]['jam_keluar'] = $jamKeluar;
                $this->dataParkir[$index]['durasi_jam'] = $durasiJam;
                $this->dataParkir[$index]['total_biaya'] = $totalBiaya;
                $this->dataParkir[$index]['status'] = 'selesai';

                $_SESSION[$this->sessionKey] = $this->dataParkir;

                return [
                    'status' => true,
                    'pesan'  => 'Check-out ' . $item['plat_nomor'] . ' selesai. Durasi: ' . $durasiJam . ' jam | Biaya: ' . $this->formatRupiah($totalBiaya)
                ];
            }
        }

        return ['status' => false, 'pesan' => 'Data kendaraan aktif tidak ditemukan.'];
    }

    // METHOD 5: Mengambil daftar parkir berdasarkan status ('aktif' atau 'selesai') (PERULANGAN: foreach)
    public function getDaftarParkir($status = 'aktif')
    {
        $hasil = [];

        foreach ($this->dataParkir as $item) {
            if ($item['status'] === $status) {
                $hasil[] = $item;
            }
        }

        return array_reverse($hasil);
    }

    // METHOD 6: Menghitung statistik slot terisi, slot tersedia, dan total pendapatan (PERULANGAN: foreach)
    public function hitungStatistik()
    {
        $slotTerisi = 0;
        $totalPendapatan = 0;

        foreach ($this->dataParkir as $item) {
            if ($item['status'] === 'aktif') {
                $slotTerisi++;
            } else {
                $totalPendapatan += $item['total_biaya'];
            }
        }

        return [
            'kapasitas'  => $this->kapasitasMaksimal,
            'terisi'     => $slotTerisi,
            'tersedia'   => $this->kapasitasMaksimal - $slotTerisi,
            'pendapatan' => $totalPendapatan
        ];
    }

    // METHOD 7: Menghapus data transaksi tertentu berdasarkan ID
    public function hapusData($id)
    {
        foreach ($this->dataParkir as $index => $item) {
            if ($item['id'] === $id) {
                unset($this->dataParkir[$index]);
                $this->dataParkir = array_values($this->dataParkir);
                $_SESSION[$this->sessionKey] = $this->dataParkir;
                return true;
            }
        }

        return false;
    }

    // METHOD 8: Mereset seluruh data sesi parkir
    public function resetSemuaData()
    {
        $this->dataParkir = [];
        $_SESSION[$this->sessionKey] = [];
    }

    // METHOD 9: Format nominal ke Rupiah
    public function formatRupiah($angka)
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}
