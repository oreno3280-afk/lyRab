<?php
// C:\xampp\htdocs\fixnow\pelanggan\buat_tiket.php
session_start();

include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama_pelanggan = $_SESSION['nama_lengkap'];

$pesan = "";
$status = "";

if (isset($_POST['kirim_tiket'])) {
    $merk_hp   = mysqli_real_escape_string($koneksi, $_POST['merk_hp']);
    $tipe_hp   = mysqli_real_escape_string($koneksi, $_POST['tipe_hp']);
    $imei      = mysqli_real_escape_string($koneksi, $_POST['imei']);
    $no_hp_alt = mysqli_real_escape_string($koneksi, $_POST['no_hp_aktif']); // Ambil input nomor hp baru
    $keluhan_input = mysqli_real_escape_string($koneksi, $_POST['keluhan']);
    
    // Gabungkan nomor hp aktif ke dalam kolom keluhan dengan format rapi agar terbaca sistem admin
    $keluhan = "[Kontak Hubungi: " . $no_hp_alt . "] " . $keluhan_input;

    // Proses Upload Foto Kerusakan
    $foto_nama = $_FILES['foto_kerusakan']['name'];
    $foto_tmp  = $_FILES['foto_kerusakan']['tmp_name'];
    
    if ($foto_nama != "") {
        $ekstensi_valid = ['png', 'jpg', 'jpeg'];
        $x = explode('.', $foto_nama);
        $ekstensi = strtolower(end($x));
        
        $nama_foto_baru = time() . '_' . rand(100, 999) . '.' . $ekstensi;
        
        if (in_array($ekstensi, $ekstensi_valid)) {
            if (!is_dir('../assets/uploads/')) {
                mkdir('../assets/uploads/', 0777, true);
            }
            
            if (move_uploaded_file($foto_tmp, '../assets/uploads/' . $nama_foto_baru)) {
                $query = "INSERT INTO tiket_service (user_id, merk_hp, tipe_hp, imei, keluhan, foto_kerusakan, status) 
                          VALUES ('$user_id', '$merk_hp', '$tipe_hp', '$imei', '$keluhan', '$nama_foto_baru', 'menunggu')";
                
                if (mysqli_query($koneksi, $query)) {
                    $pesan = "Tiket perbaikan berhasil dibuat! Silakan pantau perkembangannya.";
                    $status = "sukses";
                } else {
                    $pesan = "Gagal menyimpan data ke sistem.";
                    $status = "gagal";
                }
            } else {
                $pesan = "Gagal mengunggah foto kerusakan.";
                $status = "gagal";
            }
        } else {
            $pesan = "Format gambar harus JPG, JPEG, atau PNG!";
            $status = "gagal";
        }
    } else {
        $pesan = "Anda wajib menyertakan foto kerusakan HP!";
        $status = "gagal";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow - Ajukan Perbaikan</title>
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
                    <a href="dashboard.php" class="block py-2.5 px-4 rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition">
                        📱 Riwayat Service
                    </a>
                    <a href="buat_tiket.php" class="block py-2.5 px-4 rounded-xl bg-blue-600 font-semibold text-white shadow-md">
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

        <div class="flex-1 p-8 max-w-4xl">
            <div class="mb-6">
                <h2 class="text-3xl font-bold text-slate-800">Form Ajukan Perbaikan HP</h2>
                <p class="text-slate-500 text-sm mt-1">Isi formulir spesifikasi kerusakan gadget Anda dengan benar.</p>
            </div>

            <?php if ($pesan != ""): ?>
                <div class="mb-6 p-4 rounded-xl text-sm font-medium <?= $status == 'sukses' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                    <?= $status == 'sukses' ? '🟢' : '⚠️' ?> <?= $pesan ?>
                </div>
            <?php endif; ?>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <form action="" method="POST" enctype="multipart/form-data" class="space-y-5">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Merk HP</label>
                            <input type="text" name="merk_hp" required placeholder="Contoh: Samsung, iPhone" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-slate-50/50">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Tipe HP</label>
                            <input type="text" name="tipe_hp" required placeholder="Contoh: Galaxy S23, iPhone 14" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-slate-50/50">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor HP / WhatsApp Aktif (Untuk Dihubungi Saat Selesai)</label>
                        <input type="text" name="no_hp_aktif" required placeholder="Masukkan nomor HP yang bisa dihubungi admin saat ini (Contoh: 081234567xxx)" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-slate-50/50">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor IMEI (Opsional)</label>
                        <input type="text" name="imei" placeholder="Masukkan 15 digit nomor IMEI jika tahu" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-slate-50/50">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Detail Keluhan / Kerusakan</label>
                        <textarea name="keluhan" rows="4" required placeholder="Ceritakan kronologi kerusakan gadget Anda di sini..." class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-slate-50/50"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Foto Kondisi Fisik Kerusakan HP</label>
                        <input type="file" name="foto_kerusakan" required class="w-full px-4 py-2 rounded-xl border border-slate-300 text-sm bg-slate-50 text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    </div>

                    <div class="pt-2 flex gap-3">
                        <button type="submit" name="kirim_tiket" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-xl shadow-md transition text-sm cursor-pointer">
                            Kirim Pengajuan
                        </button>
                        <a href="dashboard.php" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold py-3 px-6 rounded-xl transition text-sm text-center">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

</body>
</html>