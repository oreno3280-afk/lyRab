<?php
// C:\xampp\htdocs\fixnow\register.php
$jalur_koneksi = 'config/koneksi.php';

$pesan = "";
$status = "";

if (!file_exists($jalur_koneksi)) {
    $pesan = "File koneksi.php tidak ditemukan di dalam folder config!";
    $status = "gagal";
} else {
    include $jalur_koneksi;
}

if (isset($_POST['register']) && file_exists($jalur_koneksi)) {
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $no_hp    = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat   = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    
    // Validasi duplikasi email
    $cek_email = mysqli_query($koneksi, "SELECT email FROM users WHERE email = '$email'");
    if (mysqli_num_rows($cek_email) > 0) {
        $pesan = "Email sudah terdaftar! Silakan gunakan email lain.";
        $status = "gagal";
    } else {
        $query = "INSERT INTO users (nama_lengkap, email, password, no_hp, alamat, role, status) 
                  VALUES ('$nama', '$email', '$password', '$no_hp', '$alamat', 'pelanggan', 'aktif')";
        if (mysqli_query($koneksi, $query)) {
            $pesan = "Registrasi sukses! Silakan klik link login di bawah.";
            $status = "sukses";
        } else {
            $pesan = "Gagal mendaftarkan akun, periksa query SQL Anda.";
            $status = "gagal";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FixNow - Registrasi Pelanggan</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">

    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md border border-slate-200">
        <div class="text-center mb-6">
            <h1 class="text-3xl font-extrabold text-blue-600 tracking-tight">FixNow</h1>
            <p class="text-slate-500 text-sm mt-1">Buat akun pelanggan baru Anda</p>
        </div>

        <?php if ($pesan != ""): ?>
            <div class="mb-4 p-3.5 rounded-xl text-sm font-medium <?= $status == 'sukses' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                <?= $status == 'sukses' ? '🟢' : '🔴' ?> <?= $pesan ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required placeholder="Contoh: Muhammad Firman" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Email</label>
                <input type="email" name="email" required placeholder="nama@gmail.com" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor HP</label>
                <input type="text" name="no_hp" required placeholder="08123456xxx" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Alamat</label>
                <textarea name="alamat" rows="2" placeholder="Alamat rumah lengkap Anda..." class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"></textarea>
            </div>

            <button type="submit" name="register" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-xl shadow-lg transition duration-200 text-sm cursor-pointer">
                Daftar Akun
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-slate-500">
            Sudah punya akun? <a href="login.php" class="text-blue-600 hover:underline font-medium">Login disini</a>
        </div>
    </div>

</body>
</html>