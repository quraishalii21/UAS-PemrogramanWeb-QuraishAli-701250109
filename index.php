<?php
require_once 'ParkirMobil.php';

// Membuat OBJECT dari Class ParkirMobil
$parkir = new ParkirMobil();

$notifikasi = null;

// Proses Input Kendaraan Masuk (Check-In)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_in'])) {
    $notifikasi = $parkir->mobilMasuk(
        $_POST['plat_nomor'] ?? '',
        $_POST['jenis_mobil'] ?? '',
        $_POST['jam_masuk'] ?? ''
    );
}

// Proses Input Kendaraan Keluar (Check-Out)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_out'])) {
    $notifikasi = $parkir->mobilKeluar(
        $_POST['id'] ?? '',
        $_POST['jam_keluar'] ?? ''
    );
}

// Proses Hapus Data
if (isset($_GET['hapus'])) {
    $parkir->hapusData($_GET['hapus']);
    header('Location: index.php');
    exit;
}

// Proses Reset Semua Data
if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    $parkir->resetSemuaData();
    header('Location: index.php');
    exit;
}

// Mengambil data Output
$statistik = $parkir->hitungStatistik();
$parkirAktif = $parkir->getDaftarParkir('aktif');
$riwayatSelesai = $parkir->getDaftarParkir('selesai');
$waktuSekarang = date('Y-m-d\TH:i');

// =========================================================================
// VIEW HELPER (Frontend Only — Tidak Mengubah Logika Backend)
// =========================================================================
$definisiSlot = [
    ['kode' => 'A1', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'A2', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'A3', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'A4', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'A5', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'A6', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'A7', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'A8', 'zona' => 'Blok A', 'jenis' => 'City Car / Sedan'],
    ['kode' => 'B1', 'zona' => 'Blok B', 'jenis' => 'SUV / MPV'],
    ['kode' => 'B2', 'zona' => 'Blok B', 'jenis' => 'SUV / MPV'],
    ['kode' => 'B3', 'zona' => 'Blok B', 'jenis' => 'SUV / MPV'],
    ['kode' => 'B4', 'zona' => 'Blok B', 'jenis' => 'SUV / MPV'],
    ['kode' => 'B5', 'zona' => 'Blok B', 'jenis' => 'SUV / MPV'],
    ['kode' => 'B6', 'zona' => 'Blok B', 'jenis' => 'SUV / MPV'],
    ['kode' => 'B7', 'zona' => 'Blok B', 'jenis' => 'SUV / MPV'],
    ['kode' => 'C1', 'zona' => 'Blok C', 'jenis' => 'Mobil Box / Pickup'],
    ['kode' => 'C2', 'zona' => 'Blok C', 'jenis' => 'Mobil Box / Pickup'],
    ['kode' => 'C3', 'zona' => 'Blok C', 'jenis' => 'Mobil Box / Pickup'],
    ['kode' => 'C4', 'zona' => 'Blok C', 'jenis' => 'Mobil Box / Pickup'],
    ['kode' => 'C5', 'zona' => 'Blok C', 'jenis' => 'Mobil Box / Pickup'],
];

$petaSlot = [];
foreach ($definisiSlot as $slotDef) {
    $petaSlot[$slotDef['kode']] = [
        'kode'     => $slotDef['kode'],
        'zona'     => $slotDef['zona'],
        'jenis'    => $slotDef['jenis'],
        'occupied' => null,
    ];
}

$slotBerdasarkanId = [];
$jumlahPerBlok = ['Blok A' => 0, 'Blok B' => 0, 'Blok C' => 0];

// Tempatkan kendaraan aktif secara kronologis ke slot zona masing-masing (fallback ke slot kosong lain jika zona penuh)
foreach (array_reverse($parkirAktif) as $item) {
    $blok = $item['blok'] ?? 'Blok A';
    if (isset($jumlahPerBlok[$blok])) {
        $jumlahPerBlok[$blok]++;
    }

    $assignedCode = null;
    foreach ($petaSlot as $kode => $slot) {
        if ($slot['occupied'] === null && $slot['zona'] === $blok) {
            $assignedCode = $kode;
            break;
        }
    }
    if ($assignedCode === null) {
        foreach ($petaSlot as $kode => $slot) {
            if ($slot['occupied'] === null) {
                $assignedCode = $kode;
                break;
            }
        }
    }

    if ($assignedCode !== null) {
        $petaSlot[$assignedCode]['occupied'] = $item;
        $slotBerdasarkanId[$item['id']] = $assignedCode;
    }
}

$spotlightItem = !empty($parkirAktif) ? $parkirAktif[0] : null;
$okupansiPersen = $statistik['kapasitas'] > 0
    ? (int) round(($statistik['terisi'] / $statistik['kapasitas']) * 100)
    : 0;

// Data JSON untuk interaksi JS (pemilihan slot & timer langsung)
$aktifJsonList = [];
foreach ($parkirAktif as $item) {
    $tarifInfo = $parkir->getTarifDanBlok($item['jenis_mobil']);
    $aktifJsonList[] = [
        'id'             => $item['id'],
        'plat_nomor'     => $item['plat_nomor'],
        'jenis_mobil'    => $item['jenis_mobil'],
        'blok'           => $item['blok'],
        'slot_kode'      => $slotBerdasarkanId[$item['id']] ?? '-',
        'jam_masuk'      => $item['jam_masuk'],
        'jam_masuk_fmt'  => date('d M Y, H:i', strtotime($item['jam_masuk'])),
        'jam_masuk_ts'   => strtotime($item['jam_masuk']) * 1000,
        'jam_pertama'    => $tarifInfo['jam_pertama'],
        'jam_berikutnya' => $tarifInfo['jam_berikutnya'],
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkirPro — Sistem Pengelolaan Parkir Mobil</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-studio: #9aa6b2;
            --shell-bg: #ebeae4;
            --shell-border: rgba(255, 255, 255, 0.58);
            --card-bg: #ffffff;
            --card-soft: #f6f6f4;
            --card-border: rgba(24, 24, 27, 0.06);
            --ink-primary: #18191c;
            --ink-secondary: #686b73;
            --ink-muted: #989ba3;
            --amber: #f2c044;
            --amber-hover: #e5b232;
            --amber-soft: rgba(242, 192, 68, 0.16);
            --coral: #ee7546;
            --coral-soft: rgba(238, 117, 70, 0.14);
            --emerald: #179c63;
            --emerald-soft: rgba(23, 156, 99, 0.12);
            --blue-soft: rgba(59, 130, 246, 0.12);
            --blue-ink: #2563eb;
            --radius-shell: 28px;
            --radius-card: 20px;
            --radius-inner: 14px;
            --shadow-shell: 0 32px 72px -18px rgba(18, 25, 34, 0.34), 0 0 0 1px rgba(255, 255, 255, 0.38);
            --shadow-card: 0 4px 20px -4px rgba(17, 24, 39, 0.045);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--ink-primary);
            background:
                radial-gradient(circle at 15% 18%, rgba(255, 255, 255, 0.24) 0%, transparent 45%),
                radial-gradient(circle at 85% 82%, rgba(45, 58, 72, 0.28) 0%, transparent 50%),
                linear-gradient(145deg, #8b98a5 0%, #a4b0ba 48%, #798693 100%);
            padding: 24px 18px 40px;
            -webkit-font-smoothing: antialiased;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        /* Main Dashboard Shell */
        .app-shell {
            max-width: 1360px;
            margin: 0 auto;
            background: linear-gradient(180deg, rgba(237, 236, 230, 0.96) 0%, rgba(232, 231, 224, 0.98) 100%);
            backdrop-filter: blur(22px);
            border-radius: var(--radius-shell);
            border: 1.5px solid var(--shell-border);
            box-shadow: var(--shadow-shell);
            padding: 20px 22px 24px;
        }

        /* Top Navigation Bar */
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .brand-cluster {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .icon-circle-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.72);
            border: 1px solid rgba(24, 24, 27, 0.06);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--ink-primary);
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            cursor: pointer;
        }

        .icon-circle-btn:hover {
            background: #ffffff;
            transform: translateY(-1px);
            color: var(--ink-primary);
        }

        .brand-title {
            line-height: 1.15;
        }

        .brand-title h1 {
            font-size: 1.02rem;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.015em;
            color: var(--ink-primary);
        }

        .brand-title span {
            font-size: 0.74rem;
            color: var(--ink-secondary);
            font-weight: 500;
        }

        /* Segmented Nav Pill (Matches Reference Header) */
        .nav-pill-group {
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid rgba(24, 24, 27, 0.07);
            border-radius: 999px;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.035);
            flex-wrap: wrap;
        }

        .nav-pill-btn {
            border: none;
            background: transparent;
            color: var(--ink-secondary);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 7px 18px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .nav-pill-btn:hover {
            color: var(--ink-primary);
        }

        .nav-pill-btn.active {
            background: #6f7278;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(24, 24, 27, 0.16);
        }

        .nav-count-badge {
            font-size: 0.7rem;
            padding: 1px 7px;
            border-radius: 999px;
            background: rgba(24, 24, 27, 0.08);
            color: inherit;
            font-weight: 700;
        }

        .nav-pill-btn.active .nav-count-badge {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: #ffffff;
            border: 1px solid var(--card-border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-dot.open {
            background: var(--emerald);
            box-shadow: 0 0 0 4px var(--emerald-soft);
        }

        .status-dot.full {
            background: var(--coral);
            box-shadow: 0 0 0 4px var(--coral-soft);
        }

        .btn-reset-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: rgba(238, 117, 70, 0.12);
            color: #c24b1e;
            border: 1px solid rgba(238, 117, 70, 0.24);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-reset-pill:hover {
            background: var(--coral);
            color: #ffffff;
        }

        /* Alert Notification */
        .toast-alert {
            border-radius: 16px;
            padding: 12px 18px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 0.875rem;
            font-weight: 500;
            border: 1px solid transparent;
            box-shadow: var(--shadow-card);
            animation: slideDown 0.25s ease;
        }

        .toast-alert.is-success {
            background: #eefaf4;
            border-color: rgba(23, 156, 99, 0.25);
            color: #0e6b43;
        }

        .toast-alert.is-error {
            background: #fff2ee;
            border-color: rgba(238, 117, 70, 0.3);
            color: #b53f14;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Bento Grid Structure */
        .bento-main {
            display: grid;
            grid-template-columns: minmax(0, 1.82fr) minmax(320px, 1fr);
            gap: 16px;
            align-items: stretch;
        }

        .bento-col-left {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .bento-col-right {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .bento-sub-row {
            display: grid;
            grid-template-columns: minmax(220px, 0.72fr) minmax(0, 1.28fr);
            gap: 16px;
        }

        /* Card Base */
        .panel-card {
            background: var(--card-bg);
            border-radius: var(--radius-card);
            border: 1px solid var(--card-border);
            box-shadow: var(--shadow-card);
            padding: 20px 22px;
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .panel-title {
            font-size: 1.02rem;
            font-weight: 700;
            letter-spacing: -0.015em;
            margin: 0;
            color: var(--ink-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .panel-subtitle {
            font-size: 0.76rem;
            color: var(--ink-muted);
            font-weight: 500;
        }

        /* Zone Filter Pills (Matches Reference Zone A/B/C/D) */
        .zone-tabs {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .zone-pill {
            border: 1px solid rgba(24, 24, 27, 0.06);
            background: var(--card-soft);
            color: var(--ink-secondary);
            border-radius: 999px;
            padding: 8px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
        }

        .zone-pill:hover {
            background: #ecece8;
            color: var(--ink-primary);
        }

        .zone-pill.active {
            background: var(--amber);
            border-color: var(--amber);
            color: #18191c;
            box-shadow: 0 4px 12px rgba(242, 192, 68, 0.32);
        }

        .zone-pill small {
            font-size: 0.71rem;
            opacity: 0.78;
            font-weight: 700;
        }

        /* Parking Lot Floor Plan Grid */
        .parking-lot-board {
            background: #fdfdfc;
            border: 1px solid rgba(24, 24, 27, 0.06);
            border-radius: 18px;
            padding: 14px;
        }

        .parking-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
        }

        .parking-lane-divider {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 8px;
            margin: 2px 0;
            border-top: 1.5px dashed rgba(24, 24, 27, 0.09);
            border-bottom: 1.5px dashed rgba(24, 24, 27, 0.09);
            color: var(--ink-muted);
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            background: rgba(246, 246, 244, 0.65);
            border-radius: 8px;
            justify-content: space-between;
        }

        .parking-bay {
            position: relative;
            min-height: 98px;
            border-radius: 14px;
            border: 1px solid rgba(24, 24, 27, 0.06);
            background: #fafaf8;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 8px 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            user-select: none;
        }

        .parking-bay:hover {
            border-color: rgba(24, 24, 27, 0.16);
            background: #ffffff;
            transform: translateY(-1px);
        }

        .parking-bay.is-empty .bay-code {
            font-size: 0.84rem;
            font-weight: 600;
            color: #9ea2aa;
            letter-spacing: 0.02em;
        }

        .parking-bay.is-empty .bay-zone-hint {
            font-size: 0.64rem;
            color: #c2c5cc;
            margin-top: 2px;
            font-weight: 500;
        }

        .parking-bay.is-occupied {
            background: #ffffff;
            border-color: rgba(24, 24, 27, 0.08);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }

        .parking-bay.is-selected {
            background: var(--amber-soft);
            border: 1.5px solid var(--amber-hover);
            box-shadow: 0 6px 16px rgba(242, 192, 68, 0.26);
        }

        .parking-bay.is-dimmed {
            opacity: 0.28;
            filter: grayscale(0.4);
        }

        .bay-top-tag {
            position: absolute;
            top: 6px;
            left: 8px;
            font-size: 0.63rem;
            font-weight: 700;
            color: var(--ink-muted);
        }

        .bay-plate-badge {
            margin-top: 4px;
            font-size: 0.67rem;
            font-weight: 700;
            color: var(--ink-primary);
            background: var(--card-soft);
            padding: 2px 7px;
            border-radius: 6px;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            letter-spacing: 0.02em;
        }

        .parking-bay.is-selected .bay-plate-badge {
            background: #ffffff;
        }

        .car-svg-wrap {
            width: 34px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            filter: drop-shadow(0 5px 7px rgba(17, 24, 39, 0.18));
        }

        /* Statistik Ringkas Card (Matches "Environmental Info" Style) */
        .stat-stack {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .stat-tile {
            background: var(--card-soft);
            border-radius: var(--radius-inner);
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border: 1px solid rgba(24, 24, 27, 0.04);
        }

        .stat-tile-label {
            font-size: 0.76rem;
            color: var(--ink-secondary);
            font-weight: 600;
            margin-bottom: 2px;
        }

        .stat-tile-val {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--ink-primary);
            letter-spacing: -0.015em;
        }

        .stat-tile-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--ink-secondary);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            flex-shrink: 0;
        }

        /* Current Parked Spotlight Card (Matches "Current parked") */
        .spotlight-meta-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            background: var(--card-soft);
            border-radius: var(--radius-inner);
            padding: 12px 14px;
            margin-bottom: 14px;
        }

        .spotlight-meta-label {
            font-size: 0.72rem;
            color: var(--ink-muted);
            font-weight: 500;
            margin-bottom: 3px;
        }

        .spotlight-meta-value {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--ink-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .spotlight-footer {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .duration-display-label {
            font-size: 0.74rem;
            color: var(--ink-muted);
            font-weight: 500;
            margin-bottom: 2px;
        }

        .duration-clock {
            font-size: 1.85rem;
            font-weight: 700;
            letter-spacing: -0.03em;
            line-height: 1.05;
            color: var(--ink-primary);
        }

        .duration-est {
            font-size: 0.74rem;
            color: var(--emerald);
            font-weight: 600;
            margin-top: 3px;
        }

        .btn-dark-pill {
            background: #14151a;
            color: #ffffff;
            border: none;
            border-radius: 999px;
            padding: 10px 22px;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .btn-dark-pill:hover {
            background: #2b2d35;
            transform: translateY(-1px);
        }

        /* Parking Overview / Block Cards (Right Top, Matches Reference Overview + Control) */
        .overview-blocks {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 14px;
        }

        .zone-mini-card {
            border-radius: 14px;
            padding: 12px 10px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            min-height: 104px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .zone-mini-card:hover {
            transform: translateY(-2px);
        }

        .zone-mini-card.blok-a {
            background: linear-gradient(155deg, #2b3544 0%, #19202b 100%);
        }

        .zone-mini-card.blok-b {
            background: linear-gradient(155deg, #3c3329 0%, #221c16 100%);
        }

        .zone-mini-card.blok-c {
            background: linear-gradient(155deg, #273b36 0%, #172420 100%);
        }

        .zone-mini-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .live-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.63rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.85);
        }

        .live-tag::before {
            content: '';
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #f87171;
        }

        .zone-mini-rate {
            font-size: 0.84rem;
            font-weight: 700;
            margin-top: 8px;
        }

        .zone-mini-sub {
            font-size: 0.67rem;
            color: rgba(255, 255, 255, 0.72);
        }

        .gate-control-box {
            background: var(--card-soft);
            border-radius: 16px;
            padding: 13px 14px;
            border: 1px solid rgba(24, 24, 27, 0.05);
        }

        .gate-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .gate-progress-track {
            height: 7px;
            background: rgba(24, 24, 27, 0.08);
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .gate-progress-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--emerald) 0%, var(--amber) 100%);
            transition: width 0.35s ease;
        }

        .gate-status-pills {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .gate-badge-tile {
            border-radius: 10px;
            padding: 8px 10px;
            font-size: 0.76rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .gate-badge-tile.is-active-open {
            background: var(--coral);
            color: #ffffff;
        }

        .gate-badge-tile.is-muted {
            background: #e9e9e5;
            color: var(--ink-secondary);
        }

        /* Check-In Form Card (Matches "Book your parking") */
        .soft-field-box {
            background: var(--card-soft);
            border: 1px solid rgba(24, 24, 27, 0.06);
            border-radius: 14px;
            padding: 9px 14px 10px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .soft-field-box:focus-within {
            background: #ffffff;
            border-color: var(--amber-hover);
            box-shadow: 0 0 0 3px var(--amber-soft);
        }

        .soft-field-box label {
            display: block;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--ink-muted);
            margin-bottom: 3px;
        }

        .soft-field-input {
            width: 100%;
            border: none;
            background: transparent;
            padding: 0;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--ink-primary);
            outline: none;
        }

        .soft-field-input::placeholder {
            color: #b4b7be;
            font-weight: 500;
        }

        .btn-amber-pill {
            width: 100%;
            border: none;
            border-radius: 999px;
            background: var(--amber);
            color: #18191c;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 12px 18px;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 6px 18px rgba(242, 192, 68, 0.34);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-amber-pill:hover {
            background: var(--amber-hover);
            transform: translateY(-1px);
        }

        /* Data Tables Section */
        .lower-section {
            margin-top: 16px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .search-pill-input {
            background: var(--card-soft);
            border: 1px solid rgba(24, 24, 27, 0.07);
            border-radius: 999px;
            padding: 6px 14px 6px 34px;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--ink-primary);
            outline: none;
            width: 220px;
            transition: all 0.2s ease;
        }

        .search-pill-input:focus {
            background: #ffffff;
            border-color: var(--amber-hover);
            width: 250px;
        }

        .search-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        .search-wrap svg {
            position: absolute;
            left: 12px;
            color: var(--ink-muted);
            pointer-events: none;
        }

        .modern-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 6px;
        }

        .modern-table thead th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--ink-muted);
            font-weight: 700;
            padding: 6px 12px 8px;
            border: none;
        }

        .modern-table tbody tr {
            background: var(--card-soft);
            transition: background 0.15s ease, transform 0.15s ease;
        }

        .modern-table tbody tr:hover {
            background: #f0efe9;
        }

        .modern-table tbody td {
            padding: 11px 12px;
            font-size: 0.84rem;
            vertical-align: middle;
            border: none;
        }

        .modern-table tbody td:first-child {
            border-radius: 12px 0 0 12px;
        }

        .modern-table tbody td:last-child {
            border-radius: 0 12px 12px 0;
        }

        .plate-tag {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 8px;
            background: #18191c;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.8rem;
            letter-spacing: 0.04em;
        }

        .blok-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.73rem;
            font-weight: 700;
        }

        .blok-chip.blok-a { background: var(--blue-soft); color: var(--blue-ink); }
        .blok-chip.blok-b { background: var(--amber-soft); color: #9a6d04; }
        .blok-chip.blok-c { background: var(--coral-soft); color: #c24b1e; }

        .checkout-inline-form {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .checkout-dt-input {
            background: #ffffff;
            border: 1px solid rgba(24, 24, 27, 0.12);
            border-radius: 999px;
            padding: 5px 11px;
            font-size: 0.77rem;
            font-weight: 600;
            color: var(--ink-primary);
            outline: none;
        }

        .checkout-dt-input:focus {
            border-color: var(--amber-hover);
        }

        .btn-checkout-sm {
            background: #18191c;
            color: #ffffff;
            border: none;
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-checkout-sm:hover {
            background: var(--emerald);
        }

        .btn-delete-sm {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #c24b1e;
            background: rgba(238, 117, 70, 0.12);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-delete-sm:hover {
            background: var(--coral);
            color: #ffffff;
        }

        .empty-state-box {
            text-align: center;
            padding: 28px 16px;
            color: var(--ink-muted);
        }

        .empty-state-box p {
            margin: 8px 0 0;
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Tariff Matrix Table inside Tab */
        .tariff-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .tariff-card {
            background: var(--card-soft);
            border-radius: 16px;
            padding: 18px;
            border: 1px solid rgba(24, 24, 27, 0.05);
        }

        .view-hidden {
            display: none !important;
        }

        .pulse-highlight {
            animation: fieldPulse 0.9s ease;
        }

        @keyframes fieldPulse {
            0% { box-shadow: 0 0 0 0 rgba(242, 192, 68, 0.55); }
            100% { box-shadow: 0 0 0 10px rgba(242, 192, 68, 0); }
        }

        /* Responsive Adjustments */
        @media (max-width: 1120px) {
            .bento-main {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .app-shell {
                padding: 14px;
                border-radius: 22px;
            }
            .bento-sub-row {
                grid-template-columns: 1fr;
            }
            .zone-tabs {
                grid-template-columns: repeat(2, 1fr);
            }
            .parking-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
            .overview-blocks,
            .tariff-grid {
                grid-template-columns: 1fr;
            }
            .search-pill-input,
            .search-pill-input:focus {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .parking-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .spotlight-meta-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="app-shell">
    <!-- Top Header Navigation -->
    <header class="topbar">
        <div class="brand-cluster">
            <div class="icon-circle-btn" title="Sistem Pengelolaan Parkir Mobil">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
            </div>
            <div class="brand-title">
                <h1>Sistem Pengelolaan Parkir</h1>
                <span>Pemrograman Web 2 · PHP OOP</span>
            </div>
        </div>

        <nav class="nav-pill-group" aria-label="Navigasi Dashboard">
            <button type="button" class="nav-pill-btn active" data-view="dashboard">Dashboard</button>
            <button type="button" class="nav-pill-btn" data-view="aktif">
                Parkir Aktif <span class="nav-count-badge"><?= count($parkirAktif) ?></span>
            </button>
            <button type="button" class="nav-pill-btn" data-view="riwayat">
                Riwayat <span class="nav-count-badge"><?= count($riwayatSelesai) ?></span>
            </button>
            <button type="button" class="nav-pill-btn" data-view="tarif">Tarif &amp; Blok</button>
        </nav>

        <div class="topbar-actions">
            <div class="status-pill">
                <span class="status-dot <?= $statistik['tersedia'] > 0 ? 'open' : 'full' ?>"></span>
                <span><?= $statistik['tersedia'] > 0 ? 'Lahan Tersedia (' . $statistik['tersedia'] . ')' : 'Lahan Penuh' ?></span>
            </div>
            <div class="status-pill d-none d-sm-inline-flex tabular-nums" title="Waktu Server WIB">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span id="live-wib-clock"><?= date('H:i:s') ?> WIB</span>
            </div>
            <?php if (!empty($parkirAktif) || !empty($riwayatSelesai)): ?>
                <a href="?reset=1" class="btn-reset-pill" onclick="return confirm('Reset semua data parkir?')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                        <path d="M3 3v5h5"></path>
                    </svg>
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Notifikasi Validasi & Proses -->
    <?php if ($notifikasi !== null): ?>
        <div class="toast-alert <?= $notifikasi['status'] ? 'is-success' : 'is-error' ?>" role="alert" id="php-alert-banner">
            <div class="d-flex align-items-center gap-2">
                <?php if ($notifikasi['status']): ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                <?php else: ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                <?php endif; ?>
                <span><?= htmlspecialchars($notifikasi['pesan'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <button type="button" class="btn-close btn-sm" onclick="document.getElementById('php-alert-banner').remove()" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- BENTO DASHBOARD SECTION -->
    <section id="section-bento" class="bento-main">
        <!-- Kolom Kiri: Visualisasi Lahan + Statistik & Kendaraan Terpilih -->
        <div class="bento-col-left">
            <!-- Card: Visualisasi Lahan Parkir (20 Slot) -->
            <div class="panel-card">
                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">
                            Area Parkir Utama
                            <span class="panel-subtitle tabular-nums">· <?= $statistik['terisi'] ?>/<?= $statistik['kapasitas'] ?> Terisi</span>
                        </h2>
                    </div>
                    <span class="panel-subtitle d-none d-sm-inline">Klik mobil untuk detail atau slot kosong untuk Check-In</span>
                </div>

                <!-- Zone Filter Pills -->
                <div class="zone-tabs" role="tablist" aria-label="Filter Blok Parkir">
                    <button type="button" class="zone-pill active" data-zone="all">
                        Semua <small>(<?= $statistik['terisi'] ?>/20)</small>
                    </button>
                    <button type="button" class="zone-pill" data-zone="Blok A">
                        Blok A <small>(<?= $jumlahPerBlok['Blok A'] ?>/8)</small>
                    </button>
                    <button type="button" class="zone-pill" data-zone="Blok B">
                        Blok B <small>(<?= $jumlahPerBlok['Blok B'] ?>/7)</small>
                    </button>
                    <button type="button" class="zone-pill" data-zone="Blok C">
                        Blok C <small>(<?= $jumlahPerBlok['Blok C'] ?>/5)</small>
                    </button>
                </div>

                <!-- Visual Parking Floor Map -->
                <div class="parking-lot-board">
                    <div class="parking-grid" id="parking-grid">
                        <?php
                        $bayIndex = 0;
                        foreach ($petaSlot as $kode => $slot):
                            if ($bayIndex === 10):
                        ?>
                            <div class="parking-lane-divider">
                                <span>← Jalur Sirkulasi Kendaraan →</span>
                                <span>Zona A · Zona B · Zona C</span>
                            </div>
                        <?php
                            endif;
                            $bayIndex++;
                            $item = $slot['occupied'];
                            $isOccupied = $item !== null;
                            $isSelected = $isOccupied && $spotlightItem !== null && $item['id'] === $spotlightItem['id'];
                            $jenis = $isOccupied ? $item['jenis_mobil'] : $slot['jenis'];
                        ?>
                            <div
                                class="parking-bay <?= $isOccupied ? 'is-occupied' : 'is-empty' ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                data-zone="<?= htmlspecialchars($slot['zona'], ENT_QUOTES, 'UTF-8') ?>"
                                data-slot="<?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') ?>"
                                data-default-jenis="<?= htmlspecialchars($slot['jenis'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $isOccupied ? 'data-vehicle-id="' . htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') . '"' : '' ?>
                                title="<?= $isOccupied ? htmlspecialchars($item['plat_nomor'] . ' (' . $item['jenis_mobil'] . ')', ENT_QUOTES, 'UTF-8') : 'Slot ' . $kode . ' kosong — klik untuk Check-In' ?>"
                            >
                                <span class="bay-top-tag"><?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($isOccupied): ?>
                                    <div class="car-svg-wrap">
                                        <?php if ($jenis === 'City Car / Sedan'): ?>
                                            <!-- Top-Down Sedan SVG -->
                                            <svg viewBox="0 0 64 110" width="34" height="54" aria-hidden="true">
                                                <rect x="10" y="6" width="44" height="98" rx="18" fill="#e5e7eb" stroke="#9ca3af" stroke-width="2"/>
                                                <rect x="14" y="14" width="36" height="82" rx="14" fill="#f9fafb"/>
                                                <path d="M16 32 Q32 23 48 32 L45 48 Q32 44 19 48 Z" fill="#1f2937"/>
                                                <rect x="18" y="49" width="28" height="24" rx="5" fill="#374151"/>
                                                <path d="M19 75 Q32 79 45 75 L47 86 Q32 91 17 86 Z" fill="#1f2937"/>
                                                <rect x="6" y="34" width="5" height="9" rx="2" fill="#d1d5db"/>
                                                <rect x="53" y="34" width="5" height="9" rx="2" fill="#d1d5db"/>
                                                <rect x="16" y="8" width="9" height="4" rx="2" fill="#fef08a"/>
                                                <rect x="39" y="8" width="9" height="4" rx="2" fill="#fef08a"/>
                                                <rect x="16" y="99" width="9" height="3.5" rx="1.5" fill="#ef4444"/>
                                                <rect x="39" y="99" width="9" height="3.5" rx="1.5" fill="#ef4444"/>
                                            </svg>
                                        <?php elseif ($jenis === 'SUV / MPV'): ?>
                                            <!-- Top-Down SUV SVG -->
                                            <svg viewBox="0 0 68 114" width="35" height="54" aria-hidden="true">
                                                <rect x="8" y="6" width="52" height="102" rx="16" fill="#cbd5e1" stroke="#64748b" stroke-width="2"/>
                                                <rect x="13" y="13" width="42" height="88" rx="12" fill="#e2e8f0"/>
                                                <path d="M15 31 Q34 24 53 31 L50 47 Q34 44 18 47 Z" fill="#0f172a"/>
                                                <rect x="17" y="49" width="34" height="34" rx="4" fill="#334155"/>
                                                <line x1="21" y1="47" x2="21" y2="87" stroke="#64748b" stroke-width="2" stroke-linecap="round"/>
                                                <line x1="47" y1="47" x2="47" y2="87" stroke="#64748b" stroke-width="2" stroke-linecap="round"/>
                                                <path d="M18 86 Q34 89 50 86 L51 94 Q34 97 17 94 Z" fill="#0f172a"/>
                                                <rect x="4" y="33" width="5" height="10" rx="2" fill="#94a3b8"/>
                                                <rect x="59" y="33" width="5" height="10" rx="2" fill="#94a3b8"/>
                                                <rect x="15" y="8" width="10" height="4" rx="2" fill="#fef08a"/>
                                                <rect x="43" y="8" width="10" height="4" rx="2" fill="#fef08a"/>
                                                <rect x="15" y="102" width="10" height="3.5" rx="1.5" fill="#ef4444"/>
                                                <rect x="43" y="102" width="10" height="3.5" rx="1.5" fill="#ef4444"/>
                                            </svg>
                                        <?php else: ?>
                                            <!-- Top-Down Mobil Box / Pickup SVG -->
                                            <svg viewBox="0 0 70 116" width="36" height="54" aria-hidden="true">
                                                <rect x="10" y="6" width="50" height="104" rx="12" fill="#fed7aa" stroke="#ea580c" stroke-width="2"/>
                                                <rect x="14" y="11" width="42" height="34" rx="9" fill="#fff7ed"/>
                                                <path d="M17 24 Q35 18 53 24 L50 38 Q35 35 20 38 Z" fill="#1e293b"/>
                                                <rect x="13" y="47" width="44" height="58" rx="6" fill="#f3f4f6" stroke="#cbd5e1" stroke-width="1.5"/>
                                                <line x1="23" y1="53" x2="23" y2="99" stroke="#d1d5db" stroke-width="1.5"/>
                                                <line x1="35" y1="53" x2="35" y2="99" stroke="#d1d5db" stroke-width="1.5"/>
                                                <line x1="47" y1="53" x2="47" y2="99" stroke="#d1d5db" stroke-width="1.5"/>
                                                <rect x="5" y="25" width="5" height="10" rx="2" fill="#fdba74"/>
                                                <rect x="60" y="25" width="5" height="10" rx="2" fill="#fdba74"/>
                                                <rect x="16" y="7" width="9" height="4" rx="2" fill="#fef08a"/>
                                                <rect x="45" y="7" width="9" height="4" rx="2" fill="#fef08a"/>
                                                <rect x="16" y="105" width="9" height="3.5" rx="1.5" fill="#ef4444"/>
                                                <rect x="45" y="105" width="9" height="3.5" rx="1.5" fill="#ef4444"/>
                                            </svg>
                                        <?php endif; ?>
                                    </div>
                                    <span class="bay-plate-badge"><?= htmlspecialchars($item['plat_nomor'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="bay-code"><?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="bay-zone-hint"><?= htmlspecialchars($slot['zona'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Baris Bawah Kiri: Statistik Lahan + Kendaraan Terparkir Saat Ini -->
            <div class="bento-sub-row">
                <!-- Card: Statistik Lahan -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h2 class="panel-title">Statistik Lahan</h2>
                        <span class="panel-subtitle"><?= $statistik['kapasitas'] ?> Max</span>
                    </div>
                    <div class="stat-stack">
                        <div class="stat-tile">
                            <div>
                                <div class="stat-tile-label">Slot Terisi / Tersedia</div>
                                <div class="stat-tile-val tabular-nums"><?= $statistik['terisi'] ?> Mobil <span class="text-muted fw-normal fs-6">· <?= $statistik['tersedia'] ?> Kosong</span></div>
                            </div>
                            <span class="stat-tile-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"></path>
                                    <circle cx="7" cy="17" r="2"></circle>
                                    <circle cx="17" cy="17" r="2"></circle>
                                </svg>
                            </span>
                        </div>
                        <div class="stat-tile">
                            <div>
                                <div class="stat-tile-label">Total Pendapatan</div>
                                <div class="stat-tile-val tabular-nums text-success"><?= $parkir->formatRupiah($statistik['pendapatan']) ?></div>
                            </div>
                            <span class="stat-tile-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="1" x2="12" y2="23"></line>
                                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                </svg>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Card: Current Parked Spotlight -->
                <div class="panel-card" id="spotlight-card">
                    <div class="panel-header">
                        <h2 class="panel-title">Kendaraan Terparkir</h2>
                        <span class="panel-subtitle" id="spotlight-slot-badge">
                            <?= $spotlightItem ? htmlspecialchars(($slotBerdasarkanId[$spotlightItem['id']] ?? '-') . ' · ' . $spotlightItem['blok'], ENT_QUOTES, 'UTF-8') : 'Belum ada data' ?>
                        </span>
                    </div>

                    <?php if ($spotlightItem !== null): ?>
                        <?php $spotTarif = $parkir->getTarifDanBlok($spotlightItem['jenis_mobil']); ?>
                        <div id="spotlight-active-body">
                            <div class="spotlight-meta-grid">
                                <div>
                                    <div class="spotlight-meta-label">Tarif Dasar</div>
                                    <div class="spotlight-meta-value tabular-nums" id="spot-rate">
                                        <?= $parkir->formatRupiah($spotTarif['jam_pertama']) ?>/jam
                                    </div>
                                </div>
                                <div>
                                    <div class="spotlight-meta-label">Nomor Plat</div>
                                    <div class="spotlight-meta-value" id="spot-plate">
                                        <?= htmlspecialchars($spotlightItem['plat_nomor'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="spotlight-meta-label">Slot / Blok</div>
                                    <div class="spotlight-meta-value" id="spot-slot">
                                        Slot <?= htmlspecialchars($slotBerdasarkanId[$spotlightItem['id']] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>

                            <div class="spotlight-footer">
                                <div>
                                    <div class="duration-display-label">Durasi Berjalan</div>
                                    <div class="duration-clock tabular-nums" id="spot-timer" data-start-ms="<?= strtotime($spotlightItem['jam_masuk']) * 1000 ?>">00:00:00</div>
                                    <div class="duration-est tabular-nums" id="spot-est">Estimasi biaya: <?= $parkir->formatRupiah($spotTarif['jam_pertama']) ?></div>
                                </div>

                                <form method="POST" action="" class="d-flex align-items-center gap-2 flex-wrap">
                                    <input type="hidden" name="id" id="spot-form-id" value="<?= htmlspecialchars($spotlightItem['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="jam_keluar" id="spot-form-checkout" value="<?= $waktuSekarang ?>">
                                    <button type="submit" name="check_out" class="btn-dark-pill" title="Check-Out kendaraan ini dengan waktu sekarang">
                                        Check-Out
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state-box py-3">
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <rect x="3" y="4" width="18" height="16" rx="3"></rect>
                                <path d="M9 16V8h4a3 3 0 0 1 0 6H9"></path>
                            </svg>
                            <p>Belum ada kendaraan terparkir. Gunakan form Check-In di kanan.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Ringkasan Zona & Form Check-In -->
        <div class="bento-col-right">
            <!-- Card: Parking Overview & Status Gerbang -->
            <div class="panel-card">
                <div class="panel-header">
                    <h2 class="panel-title">Ringkasan Zona</h2>
                    <span class="panel-subtitle tabular-nums"><?= $okupansiPersen ?>% Okupansi</span>
                </div>

                <div class="overview-blocks">
                    <div class="zone-mini-card blok-a" onclick="filterZoneFromCard('Blok A')">
                        <div class="zone-mini-top">
                            <span>Blok A</span>
                            <span class="live-tag"><?= $jumlahPerBlok['Blok A'] ?>/8</span>
                        </div>
                        <div>
                            <div class="zone-mini-rate tabular-nums">Rp 5.000</div>
                            <div class="zone-mini-sub">City Car / Sedan</div>
                        </div>
                    </div>
                    <div class="zone-mini-card blok-b" onclick="filterZoneFromCard('Blok B')">
                        <div class="zone-mini-top">
                            <span>Blok B</span>
                            <span class="live-tag"><?= $jumlahPerBlok['Blok B'] ?>/7</span>
                        </div>
                        <div>
                            <div class="zone-mini-rate tabular-nums">Rp 6.000</div>
                            <div class="zone-mini-sub">SUV / MPV</div>
                        </div>
                    </div>
                    <div class="zone-mini-card blok-c" onclick="filterZoneFromCard('Blok C')">
                        <div class="zone-mini-top">
                            <span>Blok C</span>
                            <span class="live-tag"><?= $jumlahPerBlok['Blok C'] ?>/5</span>
                        </div>
                        <div>
                            <div class="zone-mini-rate tabular-nums">Rp 8.000</div>
                            <div class="zone-mini-sub">Box / Pickup</div>
                        </div>
                    </div>
                </div>

                <div class="gate-control-box">
                    <div class="gate-header">
                        <div>
                            <div class="fw-bold" style="font-size: 0.84rem;">Status Gerbang &amp; Kapasitas</div>
                            <div class="panel-subtitle">
                                <?= $statistik['tersedia'] > 0 ? 'Akses masuk terbuka otomatis' : 'Kapasitas penuh — gerbang masuk ditutup' ?>
                            </div>
                        </div>
                        <span class="badge rounded-pill <?= $statistik['tersedia'] > 0 ? 'text-bg-dark' : 'text-bg-danger' ?> tabular-nums">
                            <?= $statistik['tersedia'] ?> Slot
                        </span>
                    </div>
                    <div class="gate-progress-track">
                        <div class="gate-progress-fill" style="width: <?= $okupansiPersen ?>%;"></div>
                    </div>
                    <div class="gate-status-pills">
                        <div class="gate-badge-tile <?= $statistik['tersedia'] > 0 ? 'is-active-open' : 'is-muted' ?>">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 9.9-1"></path>
                            </svg>
                            <?= $statistik['tersedia'] > 0 ? 'Gerbang Aktif' : 'Gerbang Terkunci' ?>
                        </div>
                        <div class="gate-badge-tile is-muted tabular-nums">
                            <?= count($riwayatSelesai) ?> Selesai Hari Ini
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card: Form Check-In Mobil Masuk (Matches "Book your parking") -->
            <div class="panel-card flex-grow-1 d-flex flex-column justify-content-between" id="checkin-card">
                <div>
                    <div class="panel-header">
                        <h2 class="panel-title">Check-In Mobil Masuk</h2>
                        <span class="panel-subtitle">Otomatisasi Blok</span>
                    </div>

                    <form method="POST" action="" class="d-flex flex-column gap-3">
                        <div class="soft-field-box" id="field-plat-wrap">
                            <label for="plat_nomor">Nomor Plat Kendaraan</label>
                            <input
                                type="text"
                                id="plat_nomor"
                                name="plat_nomor"
                                class="soft-field-input text-uppercase"
                                placeholder="Contoh: BH 1234 XY"
                                required
                                autocomplete="off"
                            >
                        </div>

                        <div class="soft-field-box">
                            <label for="jenis_mobil">Jenis Mobil &amp; Penempatan Blok</label>
                            <select id="jenis_mobil" name="jenis_mobil" class="soft-field-input" required>
                                <option value="City Car / Sedan">City Car / Sedan (Blok A · Rp 5rb)</option>
                                <option value="SUV / MPV">SUV / MPV (Blok B · Rp 6rb)</option>
                                <option value="Mobil Box / Pickup">Mobil Box / Pickup (Blok C · Rp 8rb)</option>
                            </select>
                        </div>

                        <div class="soft-field-box">
                            <label for="jam_masuk">Waktu Masuk</label>
                            <input
                                type="datetime-local"
                                id="jam_masuk"
                                name="jam_masuk"
                                class="soft-field-input tabular-nums"
                                value="<?= $waktuSekarang ?>"
                                required
                            >
                        </div>

                        <button type="submit" name="check_in" class="btn-amber-pill mt-1">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <path d="M5 12h14"></path>
                                <path d="M12 5v14"></path>
                            </svg>
                            Catat Mobil Masuk
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- LOWER TABLES & TARIFF SECTION -->
    <section class="lower-section view-hidden" id="section-lower">
        <!-- Tabel 1: Mobil Sedang Terparkir -->
        <div class="panel-card view-hidden" id="section-aktif">
            <div class="panel-header flex-wrap">
                <div>
                    <h2 class="panel-title">
                        Mobil Sedang Terparkir
                        <span class="nav-count-badge"><?= count($parkirAktif) ?></span>
                    </h2>
                    <span class="panel-subtitle">Proses check-out kendaraan dan perhitungan tarif otomatis per jam</span>
                </div>
                <?php if (!empty($parkirAktif)): ?>
                    <div class="search-wrap">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" class="search-pill-input" id="search-aktif" placeholder="Cari plat atau blok...">
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($parkirAktif)): ?>
                <div class="empty-state-box">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M8 15h8"></path>
                        <path d="M9 9h.01"></path>
                        <path d="M15 9h.01"></path>
                    </svg>
                    <p>Tidak ada kendaraan yang sedang terparkir saat ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="modern-table" id="table-aktif">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Plat Nomor</th>
                                <th>Jenis &amp; Blok</th>
                                <th>Slot</th>
                                <th>Waktu Masuk</th>
                                <th>Durasi Live</th>
                                <th>Proses Check-Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($parkirAktif as $item): ?>
                                <?php
                                    $blokClass = $item['blok'] === 'Blok A' ? 'blok-a' : ($item['blok'] === 'Blok B' ? 'blok-b' : 'blok-c');
                                    $kodeSlot = $slotBerdasarkanId[$item['id']] ?? '-';
                                ?>
                                <tr data-search="<?= htmlspecialchars(strtolower($item['plat_nomor'] . ' ' . $item['blok'] . ' ' . $item['jenis_mobil']), ENT_QUOTES, 'UTF-8') ?>" onclick="selectVehicleById('<?= htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') ?>')" style="cursor: pointer;">
                                    <td class="tabular-nums fw-semibold text-muted"><?= $no++ ?></td>
                                    <td><span class="plate-tag"><?= htmlspecialchars($item['plat_nomor'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td>
                                        <span class="blok-chip <?= $blokClass ?>"><?= htmlspecialchars($item['blok'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <small class="d-block text-muted mt-1" style="font-size: 0.74rem;"><?= htmlspecialchars($item['jenis_mobil'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td class="fw-bold tabular-nums"><?= htmlspecialchars($kodeSlot, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="tabular-nums"><?= date('d/m/Y H:i', strtotime($item['jam_masuk'])) ?></td>
                                    <td class="tabular-nums fw-bold live-row-timer" data-start-ms="<?= strtotime($item['jam_masuk']) * 1000 ?>">--:--:--</td>
                                    <td onclick="event.stopPropagation();">
                                        <form method="POST" action="" class="checkout-inline-form">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="datetime-local" name="jam_keluar" class="checkout-dt-input tabular-nums" value="<?= $waktuSekarang ?>" required>
                                            <button type="submit" name="check_out" class="btn-checkout-sm">Check-Out</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tabel 2: Riwayat Kendaraan Keluar -->
        <div class="panel-card view-hidden" id="section-riwayat">
            <div class="panel-header flex-wrap">
                <div>
                    <h2 class="panel-title">
                        Riwayat Kendaraan Keluar
                        <span class="nav-count-badge"><?= count($riwayatSelesai) ?></span>
                    </h2>
                    <span class="panel-subtitle">Catatan transaksi selesai beserta rincian durasi dan total tarif</span>
                </div>
                <?php if (!empty($riwayatSelesai)): ?>
                    <div class="search-wrap">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" class="search-pill-input" id="search-riwayat" placeholder="Cari riwayat plat...">
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($riwayatSelesai)): ?>
                <div class="empty-state-box">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                    <p>Belum ada riwayat kendaraan keluar.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="modern-table" id="table-riwayat">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Plat Nomor</th>
                                <th>Blok</th>
                                <th>Masuk &amp; Keluar</th>
                                <th>Durasi</th>
                                <th>Total Biaya</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($riwayatSelesai as $item): ?>
                                <?php $blokClass = $item['blok'] === 'Blok A' ? 'blok-a' : ($item['blok'] === 'Blok B' ? 'blok-b' : 'blok-c'); ?>
                                <tr data-search="<?= htmlspecialchars(strtolower($item['plat_nomor'] . ' ' . $item['blok']), ENT_QUOTES, 'UTF-8') ?>">
                                    <td class="tabular-nums fw-semibold text-muted"><?= $no++ ?></td>
                                    <td><span class="plate-tag"><?= htmlspecialchars($item['plat_nomor'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><span class="blok-chip <?= $blokClass ?>"><?= htmlspecialchars($item['blok'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="tabular-nums">
                                        <span class="d-block fw-semibold" style="font-size: 0.8rem;">In: <?= date('d/m H:i', strtotime($item['jam_masuk'])) ?></span>
                                        <span class="d-block text-muted" style="font-size: 0.75rem;">Out: <?= date('d/m H:i', strtotime($item['jam_keluar'])) ?></span>
                                    </td>
                                    <td class="tabular-nums fw-semibold"><?= $item['durasi_jam'] ?> Jam</td>
                                    <td class="tabular-nums fw-bold text-success"><?= $parkir->formatRupiah($item['total_biaya']) ?></td>
                                    <td>
                                        <a href="?hapus=<?= urlencode($item['id']) ?>" class="btn-delete-sm" onclick="return confirm('Hapus riwayat ini?')">
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Card: Ketentuan Blok & Tarif -->
        <div class="panel-card view-hidden" id="section-tarif">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Ketentuan Blok &amp; Tarif Parkir</h2>
                    <span class="panel-subtitle">Pembulatan durasi ke atas per jam (minimal 1 jam)</span>
                </div>
            </div>
            <div class="tariff-grid">
                <div class="tariff-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="blok-chip blok-a">Blok A</span>
                        <span class="panel-subtitle">8 Slot Dedicated</span>
                    </div>
                    <div class="fw-bold mb-2">City Car / Sedan</div>
                    <div class="d-flex justify-content-between text-muted small mb-1">
                        <span>Jam Pertama</span>
                        <span class="fw-bold text-dark tabular-nums">Rp 5.000</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Jam Berikutnya</span>
                        <span class="fw-bold text-dark tabular-nums">Rp 3.000 / jam</span>
                    </div>
                </div>
                <div class="tariff-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="blok-chip blok-b">Blok B</span>
                        <span class="panel-subtitle">7 Slot Dedicated</span>
                    </div>
                    <div class="fw-bold mb-2">SUV / MPV</div>
                    <div class="d-flex justify-content-between text-muted small mb-1">
                        <span>Jam Pertama</span>
                        <span class="fw-bold text-dark tabular-nums">Rp 6.000</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Jam Berikutnya</span>
                        <span class="fw-bold text-dark tabular-nums">Rp 4.000 / jam</span>
                    </div>
                </div>
                <div class="tariff-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="blok-chip blok-c">Blok C</span>
                        <span class="panel-subtitle">5 Slot Dedicated</span>
                    </div>
                    <div class="fw-bold mb-2">Mobil Box / Pickup</div>
                    <div class="d-flex justify-content-between text-muted small mb-1">
                        <span>Jam Pertama</span>
                        <span class="fw-bold text-dark tabular-nums">Rp 8.000</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Jam Berikutnya</span>
                        <span class="fw-bold text-dark tabular-nums">Rp 5.000 / jam</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const activeVehicles = <?= json_encode($aktifJsonList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka).toLocaleString('id-ID');
    }

    function formatDurationHMS(diffMs) {
        const totalSec = Math.max(0, Math.floor(diffMs / 1000));
        const hrs = String(Math.floor(totalSec / 3600)).padStart(2, '0');
        const mins = String(Math.floor((totalSec % 3600) / 60)).padStart(2, '0');
        const secs = String(totalSec % 60).padStart(2, '0');
        return hrs + ':' + mins + ':' + secs;
    }

    function estimateFee(diffMs, jamPertama, jamBerikutnya) {
        const diffSec = Math.floor(diffMs / 1000);
        const jam = diffSec <= 0 ? 1 : Math.ceil(diffSec / 3600);
        if (jam === 1) return jamPertama;
        return jamPertama + ((jam - 1) * jamBerikutnya);
    }

    function updateTimersAndClock() {
        const now = new Date();
        const wibEl = document.getElementById('live-wib-clock');
        if (wibEl) {
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            wibEl.textContent = hh + ':' + mm + ':' + ss + ' WIB';
        }

        const spotTimer = document.getElementById('spot-timer');
        if (spotTimer) {
            const startMs = Number(spotTimer.getAttribute('data-start-ms'));
            const diffMs = now.getTime() - startMs;
            spotTimer.textContent = formatDurationHMS(diffMs);

            const currentId = document.getElementById('spot-form-id')?.value;
            const vehicle = activeVehicles.find(v => v.id === currentId);
            const estEl = document.getElementById('spot-est');
            if (vehicle && estEl) {
                const fee = estimateFee(diffMs, vehicle.jam_pertama, vehicle.jam_berikutnya);
                estEl.textContent = 'Estimasi biaya: ' + formatRupiah(fee);
            }
        }

        document.querySelectorAll('.live-row-timer').forEach(el => {
            const startMs = Number(el.getAttribute('data-start-ms'));
            el.textContent = formatDurationHMS(now.getTime() - startMs);
        });
    }

    function selectVehicleById(vehicleId) {
        const vehicle = activeVehicles.find(v => v.id === vehicleId);
        if (!vehicle) return;

        document.querySelectorAll('.parking-bay.is-occupied').forEach(bay => {
            bay.classList.toggle('is-selected', bay.getAttribute('data-vehicle-id') === vehicleId);
        });

        const badge = document.getElementById('spotlight-slot-badge');
        const rate = document.getElementById('spot-rate');
        const plate = document.getElementById('spot-plate');
        const slot = document.getElementById('spot-slot');
        const timer = document.getElementById('spot-timer');
        const formId = document.getElementById('spot-form-id');

        if (badge) badge.textContent = vehicle.slot_kode + ' · ' + vehicle.blok;
        if (rate) rate.textContent = formatRupiah(vehicle.jam_pertama) + '/jam';
        if (plate) plate.textContent = vehicle.plat_nomor;
        if (slot) slot.textContent = 'Slot ' + vehicle.slot_kode;
        if (timer) timer.setAttribute('data-start-ms', String(vehicle.jam_masuk_ts));
        if (formId) formId.value = vehicle.id;

        updateTimersAndClock();
    }

    // Interaksi Klik Slot Parkir
    document.querySelectorAll('.parking-bay').forEach(bay => {
        bay.addEventListener('click', () => {
            const vehicleId = bay.getAttribute('data-vehicle-id');
            if (vehicleId) {
                selectVehicleById(vehicleId);
            } else {
                const defaultJenis = bay.getAttribute('data-default-jenis');
                const selectJenis = document.getElementById('jenis_mobil');
                const platInput = document.getElementById('plat_nomor');
                const platWrap = document.getElementById('field-plat-wrap');

                if (selectJenis && defaultJenis) {
                    selectJenis.value = defaultJenis;
                }
                if (platInput) {
                    platInput.focus();
                }
                if (platWrap) {
                    platWrap.classList.remove('pulse-highlight');
                    void platWrap.offsetWidth;
                    platWrap.classList.add('pulse-highlight');
                }
            }
        });
    });

    // Filter Zona pada Peta Parkir
    function applyZoneFilter(zone) {
        document.querySelectorAll('.zone-pill').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-zone') === zone);
        });

        document.querySelectorAll('.parking-bay').forEach(bay => {
            const bayZone = bay.getAttribute('data-zone');
            bay.classList.toggle('is-dimmed', zone !== 'all' && bayZone !== zone);
        });
    }

    document.querySelectorAll('.zone-pill').forEach(btn => {
        btn.addEventListener('click', () => applyZoneFilter(btn.getAttribute('data-zone')));
    });

    function filterZoneFromCard(zone) {
        applyZoneFilter(zone);
        document.getElementById('parking-grid')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Navigasi Segmented Pill di Topbar
    const navButtons = document.querySelectorAll('.nav-pill-btn');
    const secBento = document.getElementById('section-bento');
    const secLower = document.getElementById('section-lower');
    const secAktif = document.getElementById('section-aktif');
    const secRiwayat = document.getElementById('section-riwayat');
    const secTarif = document.getElementById('section-tarif');

    navButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const view = btn.getAttribute('data-view');
            navButtons.forEach(b => b.classList.toggle('active', b === btn));

            if (view === 'dashboard') {
                secBento.classList.remove('view-hidden');
                secLower.classList.add('view-hidden');
                secAktif.classList.add('view-hidden');
                secRiwayat.classList.add('view-hidden');
                secTarif.classList.add('view-hidden');
            } else if (view === 'aktif') {
                secBento.classList.add('view-hidden');
                secLower.classList.remove('view-hidden');
                secAktif.classList.remove('view-hidden');
                secRiwayat.classList.add('view-hidden');
                secTarif.classList.add('view-hidden');
            } else if (view === 'riwayat') {
                secBento.classList.add('view-hidden');
                secLower.classList.remove('view-hidden');
                secAktif.classList.add('view-hidden');
                secRiwayat.classList.remove('view-hidden');
                secTarif.classList.add('view-hidden');
            } else if (view === 'tarif') {
                secBento.classList.add('view-hidden');
                secLower.classList.remove('view-hidden');
                secAktif.classList.add('view-hidden');
                secRiwayat.classList.add('view-hidden');
                secTarif.classList.remove('view-hidden');
            }
        });
    });

    // Pencarian Real-time Tabel
    function bindSearchFilter(inputId, tableId) {
        const input = document.getElementById(inputId);
        const table = document.getElementById(tableId);
        if (!input || !table) return;

        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach(row => {
                const text = row.getAttribute('data-search') || '';
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }

    bindSearchFilter('search-aktif', 'table-aktif');
    bindSearchFilter('search-riwayat', 'table-riwayat');

    // Sync default datetime-local Check-Out form dengan waktu lokal browser saat halaman dimuat
    updateTimersAndClock();
    setInterval(updateTimersAndClock, 1000);
</script>
</body>
</html>
