<?php
// Path File: C:\xampp\htdocs\fixnow\superadmin\dashboard.php
session_start();
include '../config/koneksi.php'; 

// Proteksi Halaman Super Admin / Owner
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login.php");
    exit;
}

// 1. Ambil Tanggal Hari Ini & Tahun Ini untuk Keperluan Statistik
$hari_ini = date('Y-m-d');
$tahun_ini = date('Y');

// 2. Kueri Hitung Jumlah Pelanggan Terdaftar (Role: pelanggan)
$q_total_user = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role = 'pelanggan'");
$total_pelanggan = mysqli_fetch_assoc($q_total_user)['total'] ?? 0;

// Hitung Total Transaksi Tiket Masuk Secara Keseluruhan
$q_total_tiket = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tiket_service");
$total_tiket_all = mysqli_fetch_assoc($q_total_tiket)['total'] ?? 0;


// 3. Kueri Hitung Statistik Pesanan Hari Ini (Sesuai Aktivitas Monitor)
$q_menunggu = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tiket_service WHERE DATE(created_at) = '$hari_ini' AND status = 'menunggu'");
$menunggu_hari_ini = mysqli_fetch_assoc($q_menunggu)['total'] ?? 0;

$q_proses = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tiket_service WHERE DATE(created_at) = '$hari_ini' AND (status = 'diperbaiki' OR status = 'dicek' OR status = 'menunggu_persetujuan')");
$proses_hari_ini = mysqli_fetch_assoc($q_proses)['total'] ?? 0;

$q_selesai = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tiket_service WHERE DATE(created_at) = '$hari_ini' AND status = 'selesai'");
$selesai_hari_ini = mysqli_fetch_assoc($q_selesai)['total'] ?? 0;

// FIX TOTAL CANCEL: Membaca status diambil, ditolak, kosong, atau null tanpa batasan hari ini agar semua riwayat terhitung sempurna
$q_ditolak = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tiket_service WHERE status = 'diambil' OR status = 'ditolak' OR TRIM(status) = '' OR status IS NULL");
$ditolak_hari_ini = mysqli_fetch_assoc($q_ditolak)['total'] ?? 0;


// 4. Kueri Grafik Transaksi Keuangan Bulanan (Januari - Desember)
$pendapatan_bulanan = array_fill(1, 12, 0);
$pengeluaran_bulanan = array_fill(1, 12, 0); 

$q_grafik = mysqli_query($koneksi, "
    SELECT MONTH(tanggal_transaksi) as bulan, 
           SUM(total_bayar) as total_pendapatan,
           SUM(harga_sparepart) as total_pengeluaran_modal
    FROM laporan_keuangan
    WHERE YEAR(tanggal_transaksi) = '$tahun_ini'
    GROUP BY MONTH(tanggal_transaksi)
");

while ($row = mysqli_fetch_assoc($q_grafik)) {
    $m = (int)$row['bulan'];
    $pendapatan_bulanan[$m] = (int)$row['total_pendapatan'];
    $pengeluaran_bulanan[$m] = (int)$row['total_pengeluaran_modal'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow Owner - Super Admin Panel</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-100 font-sans min-h-screen flex">

    <div class="w-64 bg-[#0f172a] text-slate-300 flex flex-col justify-between p-4 min-h-screen fixed left-0 top-0 z-50">
        <div>
            <div class="mb-6 px-2 py-4 border-b border-slate-700/50">
                <h1 class="text-2xl font-black text-blue-500 tracking-wide">FixNow Owner</h1>
                <p class="text-[10px] text-slate-500 font-bold uppercase mt-1 tracking-wider">Hak Akses Tertinggi</p>
                <p class="text-sm font-bold text-white mt-0.5">Super Admin</p>
            </div>

            <div class="space-y-1">
                <p class="text-[10px] font-bold text-slate-500 uppercase px-2 mb-2 tracking-wider">Analisis & Bisnis</p>
                <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-600 text-white rounded-xl text-sm font-semibold shadow-md transition">
                    <i class="fa-solid fa-chart-pie text-base"></i> Ringkasan Bisnis
                </a>
                <a href="kelola_pengguna.php" class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-800 hover:text-slate-200 rounded-xl text-sm font-semibold transition">
                    <i class="fa-solid fa-users-gear text-base"></i> Kelola Pengguna
                </a>

                <p class="text-[10px] font-bold text-slate-500 uppercase px-2 pt-4 mb-2 tracking-wider">Kontrol Penuh Servis</p>
                <a href="list_order.php?status=menunggu" class="flex items-center justify-between px-3 py-2 hover:bg-slate-800 rounded-xl text-xs font-medium transition">
                    <span>⏳ Antrian Menunggu</span>
                </a>
                <a href="list_order.php?status=proses" class="flex items-center justify-between px-3 py-2 hover:bg-slate-800 rounded-xl text-xs font-medium transition">
                    <span>🛠️ Dalam Proses</span>
                </a>
                <a href="list_order.php?status=selesai" class="flex items-center justify-between px-3 py-2 hover:bg-slate-800 rounded-xl text-xs font-medium transition">
                    <span>✅ Service Selesai</span>
                </a>
                <a href="list_order.php?status=ditolak" class="flex items-center justify-between px-3 py-2 hover:bg-slate-800 rounded-xl text-xs font-medium transition">
                    <span>❌ Service Ditolak</span>
                </a>
            </div>
        </div>

        <a href="../logout.php" class="flex items-center gap-3 px-3 py-2.5 bg-rose-950/40 text-rose-400 hover:bg-rose-900/60 rounded-xl text-sm font-bold transition border border-rose-900/30">
            <i class="fa-solid fa-power-off text-base"></i> Keluar Owner
        </a>
    </div>

    <div class="flex-1 pl-64 p-8">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-800">Laporan Eksekutif Perusahaan</h2>
            <p class="text-sm text-slate-500 mt-0.5">Pantau total perkembangan unit bisnis reparasi gadget FixNow secara real-time.</p>
        </div>

        <div class="grid grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Total Pelanggan Terdaftar</span>
                <h2 class="text-4xl font-black text-slate-800 mt-2"><?= $total_pelanggan; ?> <span class="text-lg font-bold text-slate-400">Orang</span></h2>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <span class="text-xs font-bold text-blue-400 uppercase tracking-wider block">Total Transaksi Tiket Masuk</span>
                <h2 class="text-4xl font-black text-blue-600 mt-2"><?= $total_tiket_all; ?> <span class="text-lg font-bold text-blue-400">Unit</span></h2>
            </div>
        </div>

        <div class="mb-8">
            <div class="flex items-center gap-2 mb-4">
                <i class="fa-solid fa-bolt text-amber-500"></i>
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Aktivitas Monitor Pesanan</h3>
            </div>
            <div class="grid grid-cols-4 gap-4">
                <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4">
                    <span class="text-xs font-bold text-amber-600 block">Antrian Menunggu</span>
                    <p class="text-2xl font-black text-amber-800 mt-1"><?= $menunggu_hari_ini; ?> <span class="text-xs font-semibold">Unit</span></p>
                </div>
                <div class="bg-indigo-50 border border-indigo-200 rounded-2xl p-4">
                    <span class="text-xs font-bold text-indigo-600 block">Dalam Proses</span>
                    <p class="text-2xl font-black text-indigo-800 mt-1"><?= $proses_hari_ini; ?> <span class="text-xs font-semibold">Unit</span></p>
                </div>
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4">
                    <span class="text-xs font-bold text-emerald-600 block">Selesai Hari Ini</span>
                    <p class="text-2xl font-black text-emerald-800 mt-1"><?= $selesai_hari_ini; ?> <span class="text-xs font-semibold">Unit</span></p>
                </div>
                <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4">
                    <span class="text-xs font-bold text-rose-600 block">Ditolak/Cancel</span>
                    <p class="text-2xl font-black text-rose-800 mt-1"><?= $ditolak_hari_ini; ?> <span class="text-xs font-semibold">Unit</span></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">Visualisasi Tren Transaksi Keuangan</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Pantau perbandingan omset masuk harian/bulanan dengan modal sparepart untuk validasi kejujuran data admin.</p>
                </div>
                <span class="bg-blue-100 text-blue-700 text-xs px-3 py-1 rounded-full font-bold">Tahun <?= $tahun_ini; ?></span>
            </div>
            <div class="w-full h-80">
                <canvas id="canvasOmsetOwner"></canvas>
            </div>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('canvasOmsetOwner').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [
                    {
                        label: 'Total Pendapatan (Rp)',
                        data: <?= json_encode(array_values($pendapatan_bulanan)); ?>,
                        backgroundColor: '#2563eb', 
                        borderRadius: 6,
                    },
                    {
                        label: 'Pengeluaran Modal Sparepart (Rp)',
                        data: <?= json_encode(array_values($pengeluaran_bulanan)); ?>,
                        backgroundColor: '#f43f5e', 
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>