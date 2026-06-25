<?php
// C:\xampp\htdocs\fixnow\admin\laporan.php
session_start();
include '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Ambil parameter filter dari URL (jika ada), default ke bulan & tahun berjalan
$filter_tipe = isset($_GET['filter_tipe']) ? $_GET['filter_tipe'] : 'bulan'; // 'hari' atau 'bulan'
$hari_pilihan = isset($_GET['hari']) ? $_GET['hari'] : date('Y-m-d');
$bulan_pilihan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_pilihan = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// 1. QUERY KONDISI FILTER UNTUK REKAPITULASI DATA
if ($filter_tipe === 'hari') {
    $where_clause = "WHERE DATE(lk.tanggal_transaksi) = '$hari_pilihan'";
    $label_periode = "Hari Ini (" . date('d M Y', strtotime($hari_pilihan)) . ")";
} else {
    $where_clause = "WHERE MONTH(lk.tanggal_transaksi) = '$bulan_pilihan' AND YEAR(lk.tanggal_transaksi) = '$tahun_pilihan'";
    $nama_bulan = date('F', mktime(0, 0, 0, $bulan_pilihan, 10));
    $label_periode = "Bulan " . $nama_bulan . " " . $tahun_pilihan;
}

// 2. AMBIL TOTAL STATISTIK KEUANGAN (KOTOR, JASA, SPAREPART)
$query_stats = "SELECT 
                    SUM(lk.total_bayar) as total_kotor,
                    SUM(lk.harga_jasa) as total_jasa,
                    SUM(lk.harga_sparepart) as total_sparepart,
                    COUNT(lk.id) as total_service_selesai
                FROM laporan_keuangan lk
                $where_clause";
$res_stats = mysqli_query($koneksi, $query_stats);
$stats = mysqli_fetch_assoc($res_stats);

$total_kotor     = $stats['total_kotor'] ?? 0;
$total_jasa      = $stats['total_jasa'] ?? 0;
$total_sparepart = $stats['total_sparepart'] ?? 0;
$total_unit      = $stats['total_service_selesai'] ?? 0;

// 3. QUERY TABEL DATA RINCIAN DEVICE & TRANSAKSI (RELASI)
$query_rincian = "SELECT 
                    lk.*, 
                    t.merk_hp, t.tipe_hp, t.keluhan,
                    u.nama_lengkap as nama_pelanggan
                  FROM laporan_keuangan lk
                  JOIN tiket_service t ON lk.tiket_id = t.id
                  JOIN users u ON t.user_id = u.id
                  $where_clause
                  ORDER BY lk.tanggal_transaksi DESC";
$result_rincian = mysqli_query($koneksi, $query_rincian);

// 4. DATA GRAFIK BULANAN (UNTUK DIAGRAM BATANG CHART.JS - TAHUN BERJALAN)
$chart_data = array_fill(1, 12, 0);
$query_chart = "SELECT MONTH(tanggal_transaksi) as bulan, SUM(total_bayar) as total 
                FROM laporan_keuangan 
                WHERE YEAR(tanggal_transaksi) = '$tahun_pilihan'
                GROUP BY MONTH(tanggal_transaksi)";
$res_chart = mysqli_query($koneksi, $query_chart);
while ($row = mysqli_fetch_assoc($res_chart)) {
    $chart_data[(int)$row['bulan']] = (int)$row['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow Admin - Akuntabilitas Keuangan</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-100 font-sans min-h-screen flex">

    <div class="w-64 bg-[#0f172a] text-slate-300 flex flex-col justify-between p-4 min-h-screen fixed left-0 top-0">
        <div>
            <div class="mb-8 px-2 py-4 border-b border-slate-700/50">
                <h1 class="text-2xl font-black text-blue-500 tracking-wide">FixNow Admin</h1>
                <p class="text-[11px] text-slate-500 font-medium uppercase mt-2 tracking-wider">Teknisi Bengkel</p>
                <p class="text-sm font-bold text-white mt-0.5"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin FixNow'); ?></p>
            </div>

            <div class="space-y-1.5">
                <p class="text-[10px] font-bold text-slate-500 uppercase px-2 mb-2 tracking-wider">Manajemen Keuangan</p>
                <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition hover:bg-slate-800">
                    <i class="fa-solid fa-arrow-left text-base"></i> Kembali ke Antrian
                </a>
                <a href="laporan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition bg-blue-600 text-white shadow-md">
                    <i class="fa-solid fa-chart-line text-base"></i> Laporan Keuangan
                </a>
            </div>
        </div>

        <a href="../logout.php" class="flex items-center gap-3 px-3 py-2.5 bg-rose-950/40 text-rose-400 hover:bg-rose-900/60 rounded-xl text-sm font-bold transition border border-rose-900/30">
            <i class="fa-solid fa-right-from-bracket text-base"></i> Keluar Sistem
        </a>
    </div>

    <div class="flex-1 pl-64 p-8">
        
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Laporan Akuntabilitas Keuangan Bengkel</h2>
                <p class="text-sm text-slate-500 mt-0.5">Monitoring pendapatan riil berdasarkan unit device servis yang telah selesai.</p>
            </div>
            
            <a href="cetak_laporan.php?filter_tipe=<?= $filter_tipe; ?>&hari=<?= $hari_pilihan; ?>&bulan=<?= $bulan_pilihan; ?>&tahun=<?= $tahun_pilihan; ?>" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm shadow-sm transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> Cetak Dokumen Laporan (PDF/Print)
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm mb-6 flex flex-wrap items-center justify-between gap-4">
            <form method="GET" action="" class="flex items-center gap-4 flex-wrap">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Metode Analisis</label>
                    <select name="filter_tipe" id="filter_tipe" onchange="switchFilterInput()" class="bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none">
                        <option value="bulan" <?= $filter_tipe === 'bulan' ? 'selected' : ''; ?>>Rekap bulanan</option>
                        <option value="hari" <?= $filter_tipe === 'hari' ? 'selected' : ''; ?>>Rekap per Hari Spesifik</option>
                    </select>
                </div>

                <div id="input_hari_container" class="hidden">
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Pilih Hari</label>
                    <input type="date" name="hari" value="<?= $hari_pilihan; ?>" class="bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-sm outline-none">
                </div>

                <div id="input_bulan_container" class="flex gap-2">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Bulan</label>
                        <select name="bulan" class="bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-sm outline-none">
                            <?php for($m=1; $m<=12; $m++): $m_pad = str_pad($m, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= $m_pad; ?>" <?= $bulan_pilihan === $m_pad ? 'selected' : ''; ?>><?= date('F', mktime(0,0,0,$m,10)); ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Tahun</label>
                        <select name="tahun" class="bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-sm outline-none">
                            <option value="2026" <?= $tahun_pilihan === '2026' ? 'selected' : ''; ?>>2026</option>
                            <option value="2025" <?= $tahun_pilihan === '2025' ? 'selected' : ''; ?>>2025</option>
                        </select>
                    </div>
                </div>

                <div class="self-end">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-1.5 rounded-lg text-sm transition cursor-pointer">
                        <i class="fa-solid fa-filter mr-1"></i> Terapkan Filter
                    </button>
                </div>
            </form>
            
            <div class="text-right">
                <span class="text-xs text-slate-400 font-bold block uppercase tracking-wider">Periode Aktif Saat Ini</span>
                <span class="text-base font-black text-blue-600"><?= $label_periode; ?></span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs text-slate-400 font-bold block uppercase tracking-wider">Total Uang Masuk (Kotor)</span>
                    <span class="text-2xl font-black text-slate-800 block mt-1">Rp <?= number_format($total_kotor, 0, ',', '.'); ?></span>
                    <span class="text-[11px] text-slate-400 font-medium block mt-0.5">Dari total <?= $total_unit; ?> unit device selesai</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-inner">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs text-slate-400 font-bold block uppercase tracking-wider">Omset Jasa Teknisi</span>
                    <span class="text-2xl font-black text-emerald-600 block mt-1">Rp <?= number_format($total_jasa, 0, ',', '.'); ?></span>
                    <span class="text-[11px] text-slate-400 font-medium block mt-0.5">Keuntungan bersih murni skill bengkel</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shadow-inner">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs text-slate-400 font-bold block uppercase tracking-wider">Perputaran Dana Sparepart</span>
                    <span class="text-2xl font-black text-amber-600 block mt-1">Rp <?= number_format($total_sparepart, 0, ',', '.'); ?></span>
                    <span class="text-[11px] text-slate-400 font-medium block mt-0.5">Akumulasi modal komponen hardware</span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shadow-inner">
                    <i class="fa-solid fa-box-open"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm mb-6">
            <h3 class="font-bold text-slate-800 text-sm uppercase tracking-wide mb-4"><i class="fa-solid fa-chart-bar mr-2 text-blue-500"></i>Tren Pendapatan Bulanan Tahun <?= $tahun_pilihan; ?></h3>
            <div class="w-full h-64">
                <canvas id="grafikBatangKeuangan"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h3 class="font-bold text-slate-800 text-sm uppercase tracking-wide"><i class="fa-solid fa-table-list mr-2 text-slate-500"></i>Rincian Device Masuk Periode Terpilih</h3>
                <span class="text-xs bg-blue-100 text-blue-700 font-bold px-2.5 py-1 rounded-full"><?= mysqli_num_rows($result_rincian); ?> Transaksi Terdata</span>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-100 text-xs text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5">No</th>
                            <th class="px-6 py-3.5">Tanggal Bayar</th>
                            <th class="px-6 py-3.5">Pelanggan</th>
                            <th class="px-6 py-3.5">Unit Device</th>
                            <th class="px-6 py-3.5">Kerusakan / Kendala</th>
                            <th class="px-6 py-3.5">Biaya Sparepart</th>
                            <th class="px-6 py-3.5">Biaya Jasa</th>
                            <th class="px-6 py-3.5">Total Bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-medium text-slate-700">
                        <?php 
                        $no = 1;
                        if(mysqli_num_rows($result_rincian) > 0):
                            while($row = mysqli_fetch_assoc($result_rincian)): 
                        ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 text-slate-400 font-bold"><?= $no++; ?></td>
                                <td class="px-6 py-4 text-xs font-semibold text-slate-500"><?= date('d-m-Y H:i', strtotime($row['tanggal_transaksi'])); ?></td>
                                <td class="px-6 py-4 font-bold text-slate-800"><?= htmlspecialchars($row['nama_pelanggan']); ?></td>
                                <td class="px-6 py-4"><span class="bg-slate-100 border border-slate-200 rounded-md px-2 py-0.5 text-xs font-bold uppercase text-blue-600"><?= htmlspecialchars($row['merk_hp'] . ' ' . $row['tipe_hp']); ?></span></td>
                                <td class="px-6 py-4 text-xs max-w-xs truncate"><?= htmlspecialchars($row['keluhan']); ?></td>
                                <td class="px-6 py-4 text-slate-500">Rp <?= number_format($row['harga_sparepart'], 0, ',', '.'); ?></td>
                                <td class="px-6 py-4 text-emerald-600">Rp <?= number_format($row['harga_jasa'], 0, ',', '.'); ?></td>
                                <td class="px-6 py-4 font-black text-slate-900">Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="8" class="text-center py-10 text-slate-400 font-semibold italic bg-slate-50/50">
                                    <i class="fa-solid fa-folder-open text-2xl block mb-2 text-slate-300"></i>
                                    Belum ada transaksi servis selesai pada periode ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function switchFilterInput() {
            const tipe = document.getElementById('filter_tipe').value;
            const containerHari = document.getElementById('input_hari_container');
            const containerBulan = document.getElementById('input_bulan_container');

            if(tipe === 'hari') {
                containerHari.classList.remove('hidden');
                containerBulan.classList.add('hidden');
            } else {
                containerHari.classList.add('hidden');
                containerBulan.classList.remove('hidden');
            }
        }

        // Jalankan saat load halaman pertama kali agar input sinkron
        window.onload = function() {
            switchFilterInput();
        };

        // INTEGRASI GENERATE CHART.JS DIAGRAM BATANG
        const ctx = document.getElementById('grafikBatangKeuangan').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{
                    label: 'Total Pendapatan Bengkel (Rp)',
                    data: [
                        <?= $chart_data[1]; ?>, <?= $chart_data[2]; ?>, <?= $chart_data[3]; ?>, 
                        <?= $chart_data[4]; ?>, <?= $chart_data[5]; ?>, <?= $chart_data[6]; ?>, 
                        <?= $chart_data[7]; ?>, <?= $chart_data[8]; ?>, <?= $chart_data[9]; ?>, 
                        <?= $chart_data[10]; ?>, <?= $chart_data[11]; ?>, <?= $chart_data[12]; ?>
                    ],
                    backgroundColor: '#2563eb',
                    borderColor: '#1d4ed8',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) { return 'Rp ' + value.toLocaleString('id-ID'); }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>