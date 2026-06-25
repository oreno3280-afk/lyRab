<?php
// C:\xampp\htdocs\fixnow\admin\cetak_laporan.php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "Akses ilegal ditolak!";
    exit;
}

$filter_tipe = isset($_GET['filter_tipe']) ? $_GET['filter_tipe'] : 'bulan';
$hari_pilihan = isset($_GET['hari']) ? $_GET['hari'] : date('Y-m-d');
$bulan_pilihan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_pilihan = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

if ($filter_tipe === 'hari') {
    $where_clause = "WHERE DATE(lk.tanggal_transaksi) = '$hari_pilihan'";
    $label_periode = date('d F Y', strtotime($hari_pilihan));
} else {
    $where_clause = "WHERE MONTH(lk.tanggal_transaksi) = '$bulan_pilihan' AND YEAR(lk.tanggal_transaksi) = '$tahun_pilihan'";
    $nama_bulan = date('F', mktime(0, 0, 0, $bulan_pilihan, 10));
    $label_periode = $nama_bulan . " " . $tahun_pilihan;
}

// Ambil total statistik rekap
$query_stats = "SELECT 
                    SUM(lk.total_bayar) as total_kotor,
                    SUM(lk.harga_jasa) as total_jasa,
                    SUM(lk.harga_sparepart) as total_sparepart,
                    COUNT(lk.id) as total_unit
                FROM laporan_keuangan lk $where_clause";
$stats = mysqli_fetch_assoc(mysqli_query($koneksi, $query_stats));

// Ambil list detail data relasi
$query_rincian = "SELECT lk.*, t.merk_hp, t.tipe_hp, u.nama_lengkap FROM laporan_keuangan lk
                  JOIN tiket_service t ON lk.tiket_id = t.id
                  JOIN users u ON t.user_id = u.id
                  $where_clause ORDER BY lk.tanggal_transaksi ASC";
$result = mysqli_query($koneksi, $query_rincian);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan_Keuangan_FixNow_<?= $label_periode; ?></title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 12px; color: #333; margin: 0; padding: 30px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px double #000; padding-bottom: 10px; }
        .header h1 { margin: 0; font-size: 22px; color: #111; letter-spacing: 1px; }
        .header p { margin: 4px 0 0 0; font-size: 12px; color: #555; }
        .meta-info { margin-bottom: 20px; font-size: 13px; font-weight: bold; }
        
        /* Box Ringkasan */
        .ringkasan-box { display: flex; justify-content: space-between; margin-bottom: 25px; gap: 15px; }
        .card { flex: 1; padding: 12px; border: 1px solid #ccc; border-radius: 6px; background: #fbfbfb; }
        .card span { font-size: 10px; text-transform: uppercase; color: #666; font-weight: bold; display: block; }
        .card p { margin: 6px 0 0 0; font-size: 16px; font-weight: 900; }

        /* Tabel */
        table { w-index: 100%; width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #666; padding: 8px 10px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; text-transform: uppercase; font-size: 11px; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }

        .footer { text-align: right; margin-top: 50px; font-size: 12px; }
        .space-tanda-tangan { margin-top: 60px; font-weight: bold; text-decoration: underline; }

        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>FIXNOW GADGET REPAIR CENTER</h1>
        <p>Laporan Rekapitulasi Akuntabilitas Keuangan Bengkel Masuk</p>
        <p style="font-size: 10px; font-style: italic;">Kutisari, Surabaya, Indonesia - Telp: 081234567890</p>
    </div>

    <div class="meta-info">
        Periode Laporan: <?= $label_periode; ?> (Sistem Otomatis)<br>
        Tanggal Cetak Dokumen: <?= date('d M Y H:i:s'); ?> WIB
    </div>

    <div class="ringkasan-box">
        <div class="card">
            <span>Total Unit Selesai</span>
            <p><?= $stats['total_unit'] ?? 0; ?> Device</p>
        </div>
        <div class="card">
            <span>Omset Jasa Skill</span>
            <p>Rp <?= number_format($stats['total_jasa'] ?? 0, 0, ',', '.'); ?></p>
        </div>
        <div class="card">
            <span>Perputaran Sparepart</span>
            <p>Rp <?= number_format($stats['total_sparepart'] ?? 0, 0, ',', '.'); ?></p>
        </div>
        <div class="card" style="background-color: #f2f2f2;">
            <span>Total Uang Masuk Kotor</span>
            <p>Rp <?= number_format($stats['total_kotor'] ?? 0, 0, ',', '.'); ?></p>
        </div>
    </div>

    <h3 style="margin-bottom: 8px; text-transform: uppercase; font-size: 12px;">Rincian Log Transaksi Unit Device:</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 15%;">Tgl Transaksi</th>
                <th style="width: 20%;">Nama Pelanggan</th>
                <th style="width: 25%;">Unit Device (Merk/Tipe)</th>
                <th style="width: 11%;" class="text-right">Sparepart</th>
                <th style="width: 11%;" class="text-right">Jasa</th>
                <th style="width: 13%;" class="text-right">Total Bayar</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            if(mysqli_num_rows($result) > 0):
                while($row = mysqli_fetch_assoc($result)):
            ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= date('d-m-Y H:i', strtotime($row['tanggal_transaksi'])); ?></td>
                    <td class="font-bold"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                    <td style="text-transform: uppercase; font-size: 11px; font-weight: bold; color: #111;"><?= htmlspecialchars($row['merk_hp'] . ' ' . $row['tipe_hp']); ?></td>
                    <td class="text-right">Rp <?= number_format($row['harga_sparepart'], 0, ',', '.'); ?></td>
                    <td class="text-right">Rp <?= number_format($row['harga_jasa'], 0, ',', '.'); ?></td>
                    <td class="text-right font-bold">Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?></td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="7" style="text-align: center; font-style: italic; padding: 20px;">Tidak ada transaksi keuangan pada periode terpilih.</td>
                </tr>
            <?php endif; ?>
            <tr style="background-color: #f9f9f9;">
                <td colspan="4" class="font-bold text-right">AKUMULASI TOTAL AKHIR:</td>
                <td class="font-bold text-right">Rp <?= number_format($stats['total_sparepart'] ?? 0, 0, ',', '.'); ?></td>
                <td class="font-bold text-right">Rp <?= number_format($stats['total_jasa'] ?? 0, 0, ',', '.'); ?></td>
                <td class="font-bold text-right" style="font-size: 13px; background-color: #eaeaea;">Rp <?= number_format($stats['total_kotor'] ?? 0, 0, ',', '.'); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p>Surabaya, <?= date('d M Y'); ?></p>
        <p>Kepala Teknisi / Administrator</p>
        <div class="space-tanda-tangan">Admin FixNow</div>
    </div>

    <script>
        window.print();
    </script>
</body>
</html>