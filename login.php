<?php
// C:\xampp\htdocs\fixnow\login.php
session_start();

$pesan = "";
$jalur_koneksi = 'config/koneksi.php';

if (!file_exists($jalur_koneksi)) {
    $pesan = "File koneksi.php tidak ditemukan di dalam folder config!";
} else {
    include $jalur_koneksi;
}

if (isset($_POST['login']) && file_exists($jalur_koneksi)) {
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password'];
    
    $query  = "SELECT * FROM users WHERE email = '$email' AND status = 'aktif'";
    $result = mysqli_query($koneksi, $query);
    
    if ($result && mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Verifikasi password (Mendukung Bcrypt bawaan database lu)
        if (password_verify($password, $row['password'])) {
            $_SESSION['login']        = true;
            $_SESSION['user_id']      = $row['id'];
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
            $_SESSION['role']         = $row['role'];
            
            // Redirect ke halaman dashboard masing-masing sesuai folder proyek lu
            if ($row['role'] == 'super_admin') {
                header("Location: superadmin/dashboard.php");
            } elseif ($row['role'] == 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: pelanggan/dashboard.php");
            }
            exit;
        } else {
            $pesan = "Password yang Anda masukkan salah.";
        }
    } else {
        $pesan = "Email tidak ditemukan atau akun Anda dinonaktifkan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow - Masuk Sistem</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">

    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md border border-slate-200">
        <div class="text-center mb-6">
            <h1 class="text-3xl font-extrabold text-blue-600 tracking-tight">FixNow</h1>
            <p class="text-slate-500 text-sm mt-1">Silakan masuk ke akun Anda</p>
        </div>

        <?php if ($pesan != ""): ?>
            <div class="mb-4 p-3.5 rounded-xl text-sm font-medium bg-rose-50 text-rose-700 border border-rose-200">
                ⚠️ <?= $pesan ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Alamat Email</label>
                <input type="email" name="email" required placeholder="admin@fixnow.com / pelanggan@gmail.com" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
            </div>

            <button type="submit" name="login" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-xl shadow-lg transition duration-200 text-sm cursor-pointer">
                Masuk Aplikasi
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-slate-500">
            Belum punya akun? <a href="register.php" class="text-blue-600 hover:underline font-medium">Daftar sekarang</a>
        </div>
    </div>

</body>
</html>