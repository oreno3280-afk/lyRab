<?php
// C:\xampp\htdocs\fixnow\admin\dashboard.php
session_start();

include '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$nama_admin = $_SESSION['nama_lengkap'];

// Ambil parameter status dari URL untuk filter data (Default: menunggu)
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($koneksi, $_GET['status']) : 'menunggu';

// Validasi status menu agar aman
$allowed_status = ['menunggu', 'proses', 'selesai', 'ditolak'];
if (!in_array($status_filter, $allowed_status)) {
    $status_filter = 'menunggu';
}

// LOGIK CLEAN: Hanya memproses status utama bawaan sistem database awal
if ($status_filter == 'proses') {
    $where_sql = "WHERE t.status = 'diperbaiki'";
    $judul_halaman = "Panel Gadget Dalam Proses Pengerjaan";
} elseif ($status_filter == 'selesai') {
    $where_sql = "WHERE t.status = 'selesai'";
    $judul_halaman = "Panel Riwayat Service Selesai";
} elseif ($status_filter == 'ditolak') {
    $where_sql = "WHERE t.status = 'ditolak'";
    $judul_halaman = "Panel Daftar Service Ditolak";
} else {
    $where_sql = "WHERE t.status = 'menunggu'";
    $judul_halaman = "Panel Antrian Menunggu Konfirmasi";
}

// SQL Query JOIN data tiket dengan users
$query = "SELECT t.*, u.nama_lengkap, u.no_hp as no_hp_daftar 
          FROM tiket_service t 
          JOIN users u ON t.user_id = u.id 
          $where_sql 
          ORDER BY t.created_at DESC";
$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow Admin - <?= htmlspecialchars($judul_halaman) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-50 font-sans">

    <div class="flex min-h-screen">
        <!-- SIDEBAR KIRI -->
        <div class="w-64 bg-slate-900 text-white p-5 space-y-6 flex flex-col justify-between shadow-xl">
            <div class="space-y-6">
                <h1 class="text-2xl font-extrabold text-blue-500 text-center tracking-tight">FixNow Admin</h1>
                <div class="border-b border-slate-800 pb-4 text-center">
                    <p class="text-xs uppercase tracking-wider text-slate-500 font-bold">Teknisi Bengkel</p>
                    <p class="text-sm font-semibold text-slate-200 mt-1"><?= htmlspecialchars($nama_admin) ?></p>
                </div>
                
                <nav class="space-y-1.5">
                    <p class="text-[10px] font-bold text-slate-500 uppercase px-4 tracking-wider mb-1">Manajemen Service</p>
                    
                    <a href="dashboard.php?status=menunggu" class="flex items-center justify-between py-2.5 px-4 rounded-xl text-sm font-medium transition <?= $status_filter == 'menunggu' ? 'bg-blue-600 text-white font-semibold shadow-md' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                        <span>📋 Antrian Menunggu</span>
                    </a>
                    
                    <a href="dashboard.php?status=proses" class="flex items-center justify-between py-2.5 px-4 rounded-xl text-sm font-medium transition <?= $status_filter == 'proses' ? 'bg-blue-600 text-white font-semibold shadow-md' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                        <span>⚙️ Dalam Proses</span>
                    </a>
                    
                    <a href="dashboard.php?status=selesai" class="flex items-center justify-between py-2.5 px-4 rounded-xl text-sm font-medium transition <?= $status_filter == 'selesai' ? 'bg-blue-600 text-white font-semibold shadow-md' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                        <span>✅ Service Selesai</span>
                    </a>
                    
                    <a href="dashboard.php?status=ditolak" class="flex items-center justify-between py-2.5 px-4 rounded-xl text-sm font-medium transition <?= $status_filter == 'ditolak' ? 'bg-blue-600 text-white font-semibold shadow-md' : 'text-slate-400 hover:bg-slate-800 hover:text-white' ?>">
                        <span>❌ Service Ditolak</span>
                    </a>

                    <div class="pt-4">
                        <p class="text-[10px] font-bold text-slate-500 uppercase px-4 tracking-wider mb-1">Pelaporan Keuangan</p>
                        <a href="laporan.php" class="flex items-center py-2.5 px-4 rounded-xl text-sm font-medium text-slate-400 hover:bg-slate-800 hover:text-white transition">
                            <span>📊 Laporan Keuangan</span>
                        </a>
                    </div>
                </nav>
            </div>
            <div>
                <a href="../logout.php" onclick="return confirm('Yakin ingin keluar?')" class="block py-2.5 px-4 rounded-xl text-center font-medium bg-rose-950 text-rose-400 hover:bg-rose-900 transition text-sm">
                    Keluar Sistem
                </a>
            </div>
        </div>

        <!-- UTAMA KONTEN Halaman -->
        <div class="flex-1 p-8">
            <div class="mb-8">
                <h2 class="text-3xl font-bold text-slate-800"><?= htmlspecialchars($judul_halaman) ?></h2>
                <p class="text-slate-500 text-sm mt-1">Gunakan tombol proses di baris tabel untuk memindahkan status pengerjaan gadget.</p>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Pelanggan</th>
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Hubungi</th>
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Gadget</th>
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Keluhan</th>
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Tanggal Masuk</th>
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-4 text-center text-xs font-bold text-slate-500 uppercase tracking-wider">Aksi Terpisah</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200 text-sm text-slate-700">
                        <?php while($row = mysqli_fetch_assoc($result)): 
                            $text_keluhan = $row['keluhan'];
                            $no_hp_tampil = !empty($row['no_hp_daftar']) ? $row['no_hp_daftar'] : '-';
                            
                            if (preg_match('/\[Kontak Hubungi:\s*([^\]]+)\]/i', $text_keluhan, $matches)) {
                                $no_hp_tampil = trim($matches[1]); 
                                $text_keluhan = trim(str_replace($matches[0], '', $text_keluhan)); 
                            }
                        ?>
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-4 whitespace-nowrap font-medium text-slate-900">
                                <?= htmlspecialchars($row['nama_lengkap']) ?>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs font-mono">
                                <?php if ($no_hp_tampil !== '-'): ?>
                                    <a href="https://wa.me/<?= str_replace(['+', ' ', '-'], '', $no_hp_tampil) ?>" target="_blank" class="text-emerald-600 hover:underline bg-emerald-50 px-2 py-1 rounded-md border border-emerald-100 inline-block font-semibold">
                                        🟢 <?= htmlspecialchars($no_hp_tampil) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-slate-400 italic">No kontak kosong</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-semibold text-blue-600"><?= htmlspecialchars($row['merk_hp']) ?></span> 
                                <span class="text-slate-500 text-xs">(<?= htmlspecialchars($row['tipe_hp']) ?>)</span>
                            </td>
                            <td class="px-5 py-4 max-w-xs truncate text-slate-600"><?= htmlspecialchars($text_keluhan) ?></td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-500 font-medium">
                                <?= date('d M Y - H:i', strtotime($row['created_at'])) ?>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <?php if($row['status'] == 'menunggu'): ?>
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-md bg-amber-50 text-amber-700 border border-amber-200">Menunggu</span>
                                <?php elseif($row['status'] == 'diperbaiki'): ?>
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200">Diperbaiki</span>
                                <?php elseif($row['status'] == 'ditolak'): ?>
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-md bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">Selesai</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-center space-x-1.5">
                                <a href="detail_tiket.php?id=<?= $row['id'] ?>" class="inline-block bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white font-bold py-1.5 px-3 rounded-lg text-xs transition border border-blue-200 shadow-xs">
                                    ⚙️ Proses
                                </a>
                                <a href="chat.php?tiket_id=<?= $row['id'] ?>" class="inline-block bg-slate-100 text-slate-700 hover:bg-slate-700 hover:text-white font-bold py-1.5 px-3 rounded-lg text-xs transition border border-slate-300 shadow-xs">
                                    💬 Chat
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; if(mysqli_num_rows($result) == 0): ?>
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400 italic bg-slate-100/30">
                                Tidak ada data perbaikan gadget dengan status ini.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>