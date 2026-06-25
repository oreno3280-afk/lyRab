<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login.php");
    exit;
}

$status_filter = $_GET['status'] ?? 'menunggu';

switch ($status_filter) {

    case 'proses':
        $where = "WHERE t.status IN ('diperbaiki','dicek','menunggu_persetujuan')";
        $judul = "Daftar Service Dalam Proses";
    break;

    case 'selesai':
        $where = "WHERE t.status='selesai'";
        $judul = "Riwayat Service Selesai";
    break;

    case 'ditolak':
        $where = "WHERE t.status IN ('ditolak','diambil')";
        $judul = "Riwayat Service Ditolak / Cancel";
    break;

    default:
        $where = "WHERE t.status='menunggu'";
        $judul = "Antrian Menunggu";
}

$query = mysqli_query($koneksi,"
SELECT
t.*,
u.nama_lengkap,
u.no_hp
FROM tiket_service t
JOIN users u ON u.id=t.user_id
$where
ORDER BY t.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= $judul ?></title>

<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>
<body class="bg-slate-100 font-sans">

<div class="flex min-h-screen">

    <!-- SIDEBAR -->
    <div class="w-64 bg-[#0f172a] text-white p-5">

        <h1 class="text-2xl font-black text-blue-500 mb-6">
            FixNow Owner
        </h1>

        <div class="space-y-2">

            <a href="dashboard.php"
               class="block px-4 py-3 rounded-xl hover:bg-slate-800">
               📊 Dashboard
            </a>

            <a href="list_order.php?status=menunggu"
               class="block px-4 py-3 rounded-xl hover:bg-slate-800">
               ⏳ Antrian Menunggu
            </a>

            <a href="list_order.php?status=proses"
               class="block px-4 py-3 rounded-xl hover:bg-slate-800">
               🛠️ Dalam Proses
            </a>

            <a href="list_order.php?status=selesai"
               class="block px-4 py-3 rounded-xl hover:bg-slate-800">
               ✅ Service Selesai
            </a>

            <a href="list_order.php?status=ditolak"
               class="block px-4 py-3 rounded-xl hover:bg-slate-800">
               ❌ Service Ditolak
            </a>

        </div>

    </div>

    <!-- CONTENT -->
    <div class="flex-1 p-8">

        <h2 class="text-3xl font-bold text-slate-800 mb-6">
            <?= $judul ?>
        </h2>

        <div class="bg-white rounded-2xl shadow overflow-hidden">

            <table class="w-full">

                <thead class="bg-slate-50">
                    <tr>

                        <th class="p-4 text-left">Pelanggan</th>
                        <th class="p-4 text-left">No HP</th>
                        <th class="p-4 text-left">Perangkat</th>
                        <th class="p-4 text-left">Keluhan</th>
                        <th class="p-4 text-left">Tanggal</th>
                        <th class="p-4 text-left">Status</th>
                        <th class="p-4 text-center">Aksi</th>

                    </tr>
                </thead>

                <tbody>

                <?php while($row=mysqli_fetch_assoc($query)): ?>

                    <tr class="border-t">

                        <td class="p-4">
                            <?= htmlspecialchars($row['nama_lengkap']) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars($row['no_hp']) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars($row['merk_hp']) ?>
                            -
                            <?= htmlspecialchars($row['tipe_hp']) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars(substr($row['keluhan'],0,60)) ?>
                        </td>

                        <td class="p-4">
                            <?= date('d M Y H:i',strtotime($row['created_at'])) ?>
                        </td>

                        <td class="p-4">

                            <span class="px-3 py-1 rounded-full bg-slate-100 text-xs font-bold">
                                <?= strtoupper($row['status']) ?>
                            </span>

                        </td>

                        <td class="p-4 text-center space-x-2">

                            <a href="detail_tiket.php?id=<?= $row['id'] ?>"
                                class="bg-blue-600 text-white px-3 py-2 rounded-lg text-xs">
                                Detail
                            </a>

                            <a href="hapus_tiket.php?id=<?= $row['id'] ?>"
                               onclick="return confirm('Hapus tiket ini?')"
                               class="bg-red-600 text-white px-3 py-2 rounded-lg text-xs">
                               Hapus
                            </a>

                        </td>

                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>