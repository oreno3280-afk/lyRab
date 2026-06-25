<?php
// C:\xampp\htdocs\fixnow\pelanggan\chat.php
session_start();

// FIX: Jalur koneksi disesuaikan dengan folder config
include '../config/koneksi.php';

// Proteksi halaman pelanggan
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: ../login.php");
    exit;
}

// Pastikan parameter tiket_id ada di URL
if (!isset($_GET['tiket_id'])) {
    header("Location: dashboard.php");
    exit;
}

$tiket_id = mysqli_real_escape_string($koneksi, $_GET['tiket_id']);
$user_id  = $_SESSION['user_id'];
$nama_pelanggan = $_SESSION['nama_lengkap'];

// 1. Ambil detail info gadget dari tiket ini untuk header chat
$query_tiket = "SELECT t.*, u.nama_lengkap FROM tiket_service t JOIN users u ON t.user_id = u.id WHERE t.id = '$tiket_id' AND t.user_id = '$user_id'";
$res_tiket   = mysqli_query($koneksi, $query_tiket);

if (mysqli_num_rows($res_tiket) === 0) {
    echo "Tiket tidak ditemukan atau Anda tidak memiliki akses ke tiket ini.";
    exit;
}
$tiket = mysqli_fetch_assoc($res_tiket);

// 2. Proses Kirim Chat Baru jika tombol submit ditekan
if (isset($_POST['kirim_pesan'])) {
    $pesan_input = mysqli_real_escape_string($koneksi, $_POST['pesan']);
    
    if (trim($pesan_input) !== "") {
       $query_kirim = "INSERT INTO chat_service
(tiket_id, pengirim_id, pesan)
VALUES
('$tiket_id', '$user_id', '$pesan_input')";
        mysqli_query($koneksi, $query_kirim);
        
        // Refresh halaman agar chat terbaru langsung muncul di paling bawah
        header("Location: chat.php?tiket_id=" . $tiket_id);
        exit;
    }
}

// 3. Ambil semua riwayat chat untuk tiket ini
$query_chat = "
SELECT
c.*,
u.nama_lengkap,
u.role
FROM chat_service c
JOIN users u
ON c.pengirim_id=u.id
WHERE c.tiket_id='$tiket_id'
ORDER BY c.waktu ASC
";
$res_chat   = mysqli_query($koneksi, $query_chat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow - Konsultasi Chat</title>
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

        <div class="flex-1 flex flex-col h-screen bg-slate-100">
            <div class="bg-white p-4 border-b border-slate-200 shadow-sm flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <a href="dashboard.php" class="text-slate-400 hover:text-slate-600 font-bold text-lg">←</a>
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Konsultasi: <?= htmlspecialchars($tiket['merk_hp']) ?> <?= htmlspecialchars($tiket['tipe_hp']) ?></h2>
                        <p class="text-xs text-slate-500">Status Tiket: <span class="font-bold text-amber-600 uppercase"><?= htmlspecialchars($tiket['status']) ?></span></p>
                    </div>
                </div>
                <span class="text-xs bg-blue-50 text-blue-600 border border-blue-200 px-3 py-1 rounded-full font-medium">ID Tiket: #<?= htmlspecialchars($tiket['id']) ?></span>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-4" id="chat-box">
                <div class="flex justify-start">
                    <div class="bg-white border border-slate-200 p-3.5 rounded-2xl rounded-tl-none max-w-md shadow-xs">
                        <p class="text-xs font-bold text-blue-600 uppercase tracking-wide mb-1">Sistem Perbaikan (Keluhan Anda)</p>
                        <p class="text-sm text-slate-700">
                            <?php 
                                $clean_keluhan = $tiket['keluhan'];
                                if (preg_match('/\[Kontak Hubungi:\s*([^\]]+)\]/i', $clean_keluhan, $matches)) {
                                    $clean_keluhan = trim(str_replace($matches[0], '', $clean_keluhan));
                                }
                                echo htmlspecialchars($clean_keluhan);
                            ?>
                        </p>
                    </div>
                </div>

                <?php while($chat = mysqli_fetch_assoc($res_chat)): 
                    $is_me = ($chat['pengirim_id'] == $user_id);
                ?>
                    <div class="flex <?= $is_me ? 'justify-end' : 'justify-start' ?>">
                        <div class="<?= $is_me ? 'bg-blue-600 text-white rounded-br-none' : 'bg-white text-slate-800 border border-slate-200 rounded-tl-none' ?> p-3 rounded-2xl max-w-md shadow-xs">
                            <p class="text-[10px] font-bold opacity-75 mb-0.5">
                                <?= $is_me ? 'Anda' : 'Admin Bengkel (' . htmlspecialchars($chat['nama_lengkap']) . ')' ?>
                            </p>
                            <p class="text-sm leading-relaxed"><?= htmlspecialchars($chat['pesan']) ?></p>
                            <span class="block text-[9px] text-right mt-1 opacity-60">
                               <?= date('H:i', strtotime($chat['waktu'])) ?>
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <div class="p-4 bg-white border-t border-slate-200">
                <form action="" method="POST" class="flex gap-2">
                    <input type="text" name="pesan" required placeholder="Ketik pesan konsultasi ke teknisi admin di sini..." class="flex-1 px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-slate-50">
                    <button type="submit" name="kirim_pesan" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 rounded-xl transition text-sm cursor-pointer shadow-md">
                        Kirim
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        var chatBox = document.getElementById("chat-box");
        chatBox.scrollTop = chatBox.scrollHeight;
    </script>
</body>
</html>