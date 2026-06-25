<?php
// C:\xampp\htdocs\fixnow\admin\detail_tiket.php
session_start();
include '../config/koneksi.php'; 

// Proteksi halaman admin/teknisi
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Ambil ID tiket dari URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}
$id_tiket = mysqli_real_escape_string($koneksi, $_GET['id']);

// PROSES UPDATE STATUS & INPUT KEUANGAN (CRUD)
if (isset($_POST['update_status'])) {
    $status_baru = mysqli_real_escape_string($koneksi, $_POST['status_pengerjaan']);
    
    mysqli_begin_transaction($koneksi);

    try {
        // 1. Update Status Tiket di tabel tiket_service
        $query_update = "UPDATE tiket_service SET status = '$status_baru' WHERE id = '$id_tiket'";
        mysqli_query($koneksi, $query_update);
        
        // 2. Logika Pembukuan Keuangan Berdasarkan Status Baru
        if ($status_baru === 'selesai') {
            $harga_sparepart = isset($_POST['harga_sparepart']) ? (int)$_POST['harga_sparepart'] : 0;
            $harga_jasa      = isset($_POST['harga_jasa']) ? (int)$_POST['harga_jasa'] : 0;
            $total_bayar     = $harga_sparepart + $harga_jasa;
            
            $cek_keuangan = mysqli_query($koneksi, "SELECT id FROM laporan_keuangan WHERE tiket_id = '$id_tiket'");
            
            if (mysqli_num_rows($cek_keuangan) > 0) {
                $query_keuangan = "UPDATE laporan_keuangan 
                                   SET harga_sparepart = '$harga_sparepart', harga_jasa = '$harga_jasa', total_bayar = '$total_bayar' 
                                   WHERE tiket_id = '$id_tiket'";
            } else {
                $query_keuangan = "INSERT INTO laporan_keuangan (tiket_id, harga_sparepart, harga_jasa, total_bayar) 
                                   VALUES ('$id_tiket', '$harga_sparepart', '$harga_jasa', '$total_bayar')";
            }
            // Perbaikan Bug Typo dari $koneuangan menjadi $koneksi & $query_keuangan yang benar
            mysqli_query($koneksi, $query_keuangan);
        } else {
            // JIKA STATUS DIGANTI JADI DITOLAK ATAU ANTRIAN LAGI, HAPUS DARI LAPORAN KEUANGAN SUPAYA REKAP TIDAK SALAH KELOLA
            mysqli_query($koneksi, "DELETE FROM laporan_keuangan WHERE tiket_id = '$id_tiket'");
        }
        
        mysqli_commit($koneksi);
        
        echo "<script>
                alert('Status pengerjaan & laporan keuangan berhasil diperbarui!');
                window.location.href = 'detail_tiket.php?id=" . $id_tiket . "';
              </script>";
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        echo "<script>alert('Gagal memperbarui data: " . $e->getMessage() . "');</script>";
    }
}

// QUERY DATA TIKET & DATA KEUANGAN JIKA ADA
$query_tiket = "SELECT t.*, u.nama_lengkap, u.no_hp as no_hp_daftar, 
                       lk.harga_sparepart, lk.harga_jasa, lk.total_bayar
                FROM tiket_service t 
                JOIN users u ON t.user_id = u.id 
                LEFT JOIN laporan_keuangan lk ON t.id = lk.tiket_id
                WHERE t.id = '$id_tiket'";

$result_tiket = mysqli_query($koneksi, $query_tiket);

if (!$result_tiket || mysqli_num_rows($result_tiket) == 0) {
    echo "<script>alert('Data tiket tidak ditemukan!'); window.location.href = 'dashboard.php';</script>";
    exit;
}

$data = mysqli_fetch_assoc($result_tiket);

// Bersihkan format nomor keluhan kontak
$text_keluhan = $data['keluhan'];
$no_hp_tampil = !empty($data['no_hp_daftar']) ? $data['no_hp_daftar'] : '-';
if (preg_match('/\[Kontak Hubungi:\s*([^\]]+)\]/i', $text_keluhan, $matches)) {
    $no_hp_tampil = trim($matches[1]);
    $text_keluhan = trim(str_replace($matches[0], '', $text_keluhan));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow Admin - Detail Perbaikan</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                <p class="text-[10px] font-bold text-slate-500 uppercase px-2 mb-2 tracking-wider">Manajemen Service</p>
                <a href="dashboard.php?status=menunggu" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?= ($data['status'] == 'menunggu') ? 'bg-blue-600 text-white shadow-md' : 'hover:bg-slate-800 hover:text-slate-200'; ?>">
                    <i class="fa-solid fa-clipboard-list text-base"></i> Antrian Menunggu
                </a>
                <a href="dashboard.php?status=proses" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?= ($data['status'] == 'diperbaiki' || $data['status'] == 'proses') ? 'bg-blue-600 text-white shadow-md' : 'hover:bg-slate-800 hover:text-slate-200'; ?>">
                    <i class="fa-solid fa-gears text-base"></i> Dalam Proses
                </a>
                <a href="dashboard.php?status=selesai" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?= ($data['status'] == 'selesai') ? 'bg-blue-600 text-white shadow-md' : 'hover:bg-slate-800 hover:text-slate-200'; ?>">
                    <i class="fa-solid fa-circle-check text-base"></i> Service Selesai
                </a>
                <a href="dashboard.php?status=ditolak" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?= ($data['status'] == 'ditolak') ? 'bg-blue-600 text-white shadow-md' : 'hover:bg-slate-800 hover:text-slate-200'; ?>">
                    <i class="fa-solid fa-circle-xmark text-base"></i> Service Ditolak
                </a>
            </div>
        </div>

        <a href="../logout.php" class="flex items-center gap-3 px-3 py-2.5 bg-rose-950/40 text-rose-400 hover:bg-rose-900/60 rounded-xl text-sm font-bold transition border border-rose-900/30">
            <i class="fa-solid fa-right-from-bracket text-base"></i> Keluar Sistem
        </a>
    </div>

    <div class="flex-1 pl-64 p-8">
        <div class="flex items-center gap-4 mb-6">
            <a href="dashboard.php" class="p-2.5 bg-white hover:bg-slate-200 border border-slate-200 text-slate-600 rounded-xl transition text-sm">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Tindakan Proses Perbaikan</h2>
                <p class="text-sm text-slate-500 mt-0.5">Kelola status pengerjaan dan catat pembukuan biaya servis.</p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-6">
            <div class="col-span-2 space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-box text-amber-600"></i>
                        <h3 class="font-bold text-slate-800">Data Tiket Masuk</h3>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Nama Pelanggan</p>
                            <p class="font-bold text-slate-700 mt-0.5"><?= htmlspecialchars($data['nama_lengkap']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Kontak Aktif (WhatsApp)</p>
                            <p class="font-bold text-emerald-600 mt-0.5"><?= htmlspecialchars($no_hp_tampil); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Merk Perangkat</p>
                            <p class="font-bold text-blue-600 mt-0.5 uppercase"><?= htmlspecialchars($data['merk_hp']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tipe / Model HP</p>
                            <p class="font-bold text-slate-700 mt-0.5"><?= htmlspecialchars($data['tipe_hp']); ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-screws-turn text-slate-500"></i>
                        <h3 class="font-bold text-slate-800">Deskripsi Masalah / Keluhan</h3>
                    </div>
                    <div class="w-full bg-slate-50 border border-slate-200 rounded-xl p-4 text-sm text-slate-700 font-medium">
                        <?= nl2br(htmlspecialchars($text_keluhan)); ?>
                    </div>
                </div>

                <?php if ($data['status'] === 'selesai' && !empty($data['total_bayar'])): ?>
                <div class="bg-emerald-50/50 rounded-2xl border border-emerald-200 p-6 shadow-sm space-y-3">
                    <div class="flex items-center justify-between border-b border-emerald-100 pb-3">
                        <div class="flex items-center gap-2 text-emerald-800">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                            <h3 class="font-bold">Rincian Pembukuan Laporan Keuangan</h3>
                        </div>
                        <a href="cetak_nota.php?id=<?= $data['id']; ?>" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 rounded-xl text-xs transition flex items-center gap-2 shadow-sm decoration-none">
                            <i class="fa-solid fa-print"></i> Cetak Nota JPG
                        </a>
                    </div>
                    <div class="grid grid-cols-3 gap-4 text-sm font-semibold text-slate-700">
                        <div class="p-3 bg-white border border-emerald-100 rounded-xl">
                            <span class="text-xs text-slate-400 block font-normal">Biaya Sparepart</span>
                            Rp <?= number_format($data['harga_sparepart'], 0, ',', '.'); ?>
                        </div>
                        <div class="p-3 bg-white border border-emerald-100 rounded-xl">
                            <span class="text-xs text-slate-400 block font-normal">Biaya Jasa Teknisi</span>
                            Rp <?= number_format($data['harga_jasa'], 0, ',', '.'); ?>
                        </div>
                        <div class="p-3 bg-emerald-600 text-white rounded-xl shadow-inner">
                            <span class="text-xs text-emerald-200 block font-normal">Total Pendapatan</span>
                            Rp <?= number_format($data['total_bayar'], 0, ',', '.'); ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-span-1">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 sticky top-8">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-gear text-purple-600"></i>
                        <h3 class="font-bold text-slate-800">Kendali Status</h3>
                    </div>

                    <form action="" method="POST" class="space-y-4">
                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-2">Status Pengerjaan Saat Ini</label>
                            <select id="statusSelect" name="status_pengerjaan" onchange="toggleFormKeuangan()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500 transition cursor-pointer">
                                <option value="menunggu" <?= ($data['status'] == 'menunggu') ? 'selected' : ''; ?>>⏳ Menunggu Antrian</option>
                                <option value="diperbaiki" <?= ($data['status'] == 'diperbaiki' || $data['status'] == 'proses') ? 'selected' : ''; ?>>🛠️ Proses Perbaikan / Bongkar</option>
                                <option value="selesai" <?= ($data['status'] == 'selesai') ? 'selected' : ''; ?>>✅ Selesai / Siap Diambil</option>
                                <option value="ditolak" <?= ($data['status'] == 'ditolak') ? 'selected' : ''; ?>>❌ Service Ditolak / Cancel</option>
                            </select>
                        </div>

                        <div id="formKeuangan" class="hidden space-y-3 bg-slate-50 p-4 border border-slate-200 rounded-xl transition duration-300">
                            <p class="text-xs font-bold text-blue-600 uppercase tracking-wider mb-1"><i class="fa-solid fa-calculator mr-1"></i> Input Biaya Pendapatan</p>
                            
                            <div>
                                <label class="text-xs font-semibold text-slate-600 block mb-1">Harga Sparepart (Rp)</label>
                                <input type="number" id="inputSparepart" name="harga_sparepart" oninput="hitungTotal()" value="<?= $data['harga_sparepart'] ?? 0; ?>" placeholder="0" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="text-xs font-semibold text-slate-600 block mb-1">Harga Jasa Teknisi (Rp)</label>
                                <input type="number" id="inputJasa" name="harga_jasa" oninput="hitungTotal()" value="<?= $data['harga_jasa'] ?? 0; ?>" placeholder="0" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <div class="pt-2 border-t border-slate-200 text-right">
                                <span class="text-xs text-slate-400 font-medium block">Total Kalkulasi Otomatis:</span>
                                <span id="labelTotal" class="text-sm font-black text-slate-800">Rp 0</span>
                            </div>
                        </div>

                        <button type="submit" name="update_status" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl text-sm shadow-md transition text-center block cursor-pointer">
                            Simpan Perubahan Status
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleFormKeuangan() {
            const selectStatus = document.getElementById('statusSelect');
            const formKeuangan = document.getElementById('formKeuangan');
            
            if (selectStatus.value === 'selesai') {
                formKeuangan.classList.remove('hidden');
                hitungTotal();
            } else {
                formKeuangan.classList.add('hidden');
            }
        }

        function hitungTotal() {
            const sparepart = parseInt(document.getElementById('inputSparepart').value) || 0;
            const jasa = parseInt(document.getElementById('inputJasa').value) || 0;
            const total = sparepart + jasa;
            
            document.getElementById('labelTotal').textContent = "Rp " + total.toLocaleString('id-ID');
        }

        window.onload = function() {
            toggleFormKeuangan();
        };
    </script>
</body>
</html>