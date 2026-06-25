<?php
// C:\xampp\htdocs\fixnow\pelanggan\dashboard.php
session_start();

// Jalur pemanggilan file koneksi di dalam folder config
include '../config/koneksi.php';

// Proteksi halaman: pastikan yang login adalah pelanggan
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama_pelanggan = $_SESSION['nama_lengkap'];

// Ambil riwayat tiket service milik pelanggan ini
$query = "SELECT * FROM tiket_service WHERE user_id = '$user_id' ORDER BY created_at DESC";
$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow - Dashboard Pelanggan</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-50 font-sans">

    <div class="flex min-h-screen">
        <div class="w-64 bg-slate-900 text-white p-5 space-y-6 flex flex-col justify-between">
            <div class="space-y-6">
                <h1 class="text-2xl font-extrabold text-blue-500 text-center tracking-tight">FixNow</h1>
                <div class="border-b border-slate-800 pb-4 text-center">
                    <p class="text-xs uppercase tracking-wider text-slate-500 font-bold">Selamat Datang</p>
                    <p class="text-sm font-semibold text-slate-200 mt-1"><?= htmlspecialchars($nama_pelanggan) ?></p>
                </div>
                <nav class="space-y-1">
                    <a href="dashboard.php" class="block py-2.5 px-4 rounded-xl bg-blue-600 font-semibold text-white shadow-md">
                        📱 Riwayat Service
                    </a>
                    <a href="buat_tiket.php" class="block py-2.5 px-4 rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition">
                        ➕ Ajukan Perbaikan
                    </a>
                </nav>
            </div>
            
            <div>
                <a href="../logout.php" onclick="return confirm('Yakin ingin keluar?')" class="block py-2.5 px-4 rounded-xl text-center font-medium bg-rose-950 text-rose-400 hover:bg-rose-900 transition text-sm">
                    Keluar Akun
                </a>
            </div>
        </div>

        <div class="flex-1 p-8">
            <div class="mb-8">
                <h2 class="text-3xl font-bold text-slate-800">Status Perbaikan Gadget</h2>
                <p class="text-slate-500 text-sm mt-1">Pantau perkembangan status perbaikan handphone Anda secara real-time.</p>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Perangkat</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Keluhan</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Tanggal Masuk</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-center text-xs font-bold text-slate-500 uppercase tracking-wider">Konsultasi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200 text-sm text-slate-700">
                        <?php while($row = mysqli_fetch_assoc($result)): 
                            // Logika membersihkan teks nomor HP kustom agar keluhan aslinya saja yang tampil di tabel
                            $text_keluhan = $row['keluhan'];
                            if (preg_match('/\[Kontak Hubungi:\s*([^\]]+)\]/', $text_keluhan, $matches)) {
                                $text_keluhan = trim(str_replace($matches[0], '', $text_keluhan));
                            }
                        ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-semibold text-slate-900"><?= htmlspecialchars($row['merk_hp']) ?></div>
                                <div class="text-slate-500 text-xs mt-0.5"><?= htmlspecialchars($row['tipe_hp']) ?></div>
                            </td>
                            <td class="px-6 py-4 max-w-xs truncate"><?= htmlspecialchars($text_keluhan) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-500">
                                <?= date('d M Y', strtotime($row['created_at'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if($row['status'] == 'menunggu'): ?>
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">Menunggu Antrian</span>
                                <?php elseif(in_array($row['status'], ['dicek', 'menunggu_persetujuan'])): ?>
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 border border-blue-200">Sedang Dicek</span>
                                <?php elseif($row['status'] == 'diperbaiki'): ?>
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">Proses Perbaikan</span>
                                <?php else: ?>
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Selesai / Diambil</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <a href="chat.php?tiket_id=<?= $row['id'] ?>" class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-blue-50 hover:text-blue-600 text-slate-700 font-semibold py-1.5 px-3.5 rounded-xl text-xs transition border border-slate-200">
                                    💬 Hubungi Admin
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; if(mysqli_num_rows($result) == 0): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400 italic bg-slate-200/20">
                                Anda belum pernah mengajukan perbaikan service HP.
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