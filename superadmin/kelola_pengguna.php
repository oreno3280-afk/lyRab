<?php
session_start();

$host = "localhost";
$db   = "fixnow_db";
$user = "root";
$pass = "";

try {
    $koneksi = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $koneksi->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error koneksi: " . $e->getMessage());
}

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login.php");
    exit;
}

$pesan_sukses = '';
$pesan_error  = '';

// ── HAPUS ──────────────────────────────────────────────────────────────────
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    // Jangan hapus diri sendiri
    if ($id_hapus === (int)$_SESSION['id']) {
        $pesan_error = "Tidak bisa menghapus akun sendiri!";
    } else {
        $stmt = $koneksi->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id_hapus]);
        header("Location: kelola_pengguna.php?sukses=hapus");
        exit;
    }
}

// ── TAMBAH AKUN ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nama     = trim($_POST['nama_lengkap']);
    $email    = trim($_POST['email']);
    $no_hp    = trim($_POST['no_hp']);
    $role     = $_POST['role'];
    $password = $_POST['password'];

    // Validasi role hanya admin / super_admin
    if (!in_array($role, ['admin', 'super_admin'])) {
        $pesan_error = "Role tidak valid!";
    } elseif (empty($nama) || empty($email) || empty($no_hp) || empty($password)) {
        $pesan_error = "Semua field wajib diisi!";
    } else {
        // Cek email duplikat
        $cek = $koneksi->prepare("SELECT id FROM users WHERE email = ?");
        $cek->execute([$email]);
        if ($cek->rowCount() > 0) {
            $pesan_error = "Email sudah terdaftar!";
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins  = $koneksi->prepare("INSERT INTO users (nama_lengkap, email, password, no_hp, role, status, created_at, updated_at) VALUES (?,?,?,?,?,'aktif',NOW(),NOW())");
            $ins->execute([$nama, $email, $hash, $no_hp, $role]);
            header("Location: kelola_pengguna.php?sukses=tambah");
            exit;
        }
    }
}

// ── EDIT AKUN ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id_edit  = (int)$_POST['id'];
    $nama     = trim($_POST['nama_lengkap']);
    $email    = trim($_POST['email']);
    $no_hp    = trim($_POST['no_hp']);
    $role     = $_POST['role'];
    $status   = $_POST['status'];
    $password = trim($_POST['password']);

    if (empty($nama) || empty($email) || empty($no_hp)) {
        $pesan_error = "Nama, email, dan no HP wajib diisi!";
    } else {
        // Cek duplikat email (selain id yg diedit)
        $cek = $koneksi->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $cek->execute([$email, $id_edit]);
        if ($cek->rowCount() > 0) {
            $pesan_error = "Email sudah digunakan akun lain!";
        } else {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $upd  = $koneksi->prepare("UPDATE users SET nama_lengkap=?, email=?, no_hp=?, role=?, status=?, password=?, updated_at=NOW() WHERE id=?");
                $upd->execute([$nama, $email, $no_hp, $role, $status, $hash, $id_edit]);
            } else {
                $upd = $koneksi->prepare("UPDATE users SET nama_lengkap=?, email=?, no_hp=?, role=?, status=?, updated_at=NOW() WHERE id=?");
                $upd->execute([$nama, $email, $no_hp, $role, $status, $id_edit]);
            }
            header("Location: kelola_pengguna.php?sukses=edit");
            exit;
        }
    }
}

// ── PESAN SUKSES ──────────────────────────────────────────────────────────
if (isset($_GET['sukses'])) {
    if ($_GET['sukses'] === 'hapus')  $pesan_sukses = "User berhasil dihapus.";
    if ($_GET['sukses'] === 'tambah') $pesan_sukses = "Akun baru berhasil dibuat.";
    if ($_GET['sukses'] === 'edit')   $pesan_sukses = "Data user berhasil diperbarui.";
}

// ── AMBIL DATA UNTUK EDIT (jika ada ?edit=id) ─────────────────────────────
$data_edit = null;
if (isset($_GET['edit'])) {
    $stmt_edit = $koneksi->prepare("SELECT * FROM users WHERE id = ?");
    $stmt_edit->execute([(int)$_GET['edit']]);
    $data_edit = $stmt_edit->fetch(PDO::FETCH_ASSOC);
}

// ── AMBIL SEMUA USER ──────────────────────────────────────────────────────
$stmt = $koneksi->prepare("SELECT * FROM users ORDER BY id DESC");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna – FixNow</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100 font-sans min-h-screen flex">

<!-- ══ SIDEBAR (sama persis dengan dashboard) ══════════════════════════════ -->
<div class="w-64 bg-[#0f172a] text-slate-300 flex flex-col justify-between p-4 min-h-screen fixed left-0 top-0 z-50">
    <div>
        <div class="mb-6 px-2 py-4 border-b border-slate-700/50">
            <h1 class="text-2xl font-black text-blue-500 tracking-wide">FixNow Owner</h1>
            <p class="text-[10px] text-slate-500 font-bold uppercase mt-1 tracking-wider">Hak Akses Tertinggi</p>
            <p class="text-sm font-bold text-white mt-0.5">Super Admin</p>
        </div>
        <div class="space-y-1">
            <p class="text-[10px] font-bold text-slate-500 uppercase px-2 mb-2 tracking-wider">Analisis & Bisnis</p>
            <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-800 hover:text-slate-200 rounded-xl text-sm font-semibold transition">
                <i class="fa-solid fa-chart-pie text-base"></i> Ringkasan Bisnis
            </a>
            <a href="kelola_pengguna.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-600 text-white rounded-xl text-sm font-semibold shadow-md transition">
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
<!-- ══ END SIDEBAR ══════════════════════════════════════════════════════════ -->

<div class="flex-1 pl-64 p-8">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <a href="dashboard.php" class="flex items-center gap-2 text-slate-500 hover:text-blue-600 transition text-sm font-semibold">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <span class="text-slate-300">|</span>
            <h2 class="text-2xl font-bold text-slate-800">Kelola Pengguna</h2>
        </div>
        <button onclick="document.getElementById('modalTambah').classList.remove('hidden')"
                class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-4 py-2.5 rounded-xl shadow transition">
            <i class="fa-solid fa-user-plus"></i> Buat Akun Admin / Super Admin
        </button>
    </div>

    <!-- Alert -->
    <?php if ($pesan_sukses): ?>
    <div class="mb-4 flex items-center gap-2 bg-emerald-50 border border-emerald-300 text-emerald-700 text-sm font-semibold px-4 py-3 rounded-xl">
        <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($pesan_sukses) ?>
    </div>
    <?php endif; ?>
    <?php if ($pesan_error): ?>
    <div class="mb-4 flex items-center gap-2 bg-rose-50 border border-rose-300 text-rose-700 text-sm font-semibold px-4 py-3 rounded-xl">
        <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($pesan_error) ?>
    </div>
    <?php endif; ?>

    <!-- Tabel -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase tracking-wider">
                    <th class="px-4 py-3 text-left font-bold">#</th>
                    <th class="px-4 py-3 text-left font-bold">Nama Lengkap</th>
                    <th class="px-4 py-3 text-left font-bold">Email</th>
                    <th class="px-4 py-3 text-left font-bold">No. HP</th>
                    <th class="px-4 py-3 text-left font-bold">Role</th>
                    <th class="px-4 py-3 text-left font-bold">Status</th>
                    <th class="px-4 py-3 text-center font-bold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach($users as $i => $row): ?>
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-4 py-3 text-slate-400 font-mono"><?= $i + 1 ?></td>
                    <td class="px-4 py-3 font-semibold text-slate-800"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($row['email']) ?></td>
                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($row['no_hp']) ?></td>
                    <td class="px-4 py-3">
                        <?php
                        $role_class = match($row['role']) {
                            'super_admin' => 'bg-purple-100 text-purple-700',
                            'admin'       => 'bg-blue-100 text-blue-700',
                            default       => 'bg-slate-100 text-slate-600',
                        };
                        ?>
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $role_class ?>">
                            <?= htmlspecialchars($row['role']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $row['status'] === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                            <?= htmlspecialchars($row['status']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <!-- Tombol Edit -->
                            <button onclick='bukaEdit(<?= json_encode($row) ?>)'
                                    class="flex items-center gap-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-xs font-bold px-3 py-1.5 rounded-lg transition">
                                <i class="fa-solid fa-pen-to-square text-xs"></i> Edit
                            </button>
                            <!-- Tombol Hapus -->
                            <a href="?hapus=<?= $row['id'] ?>"
                               onclick="return confirm('Yakin ingin menghapus akun <?= htmlspecialchars(addslashes($row['nama_lengkap'])) ?>?')"
                               class="flex items-center gap-1 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold px-3 py-1.5 rounded-lg transition">
                                <i class="fa-solid fa-trash text-xs"></i> Hapus
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ══ MODAL TAMBAH AKUN ════════════════════════════════════════════════════ -->
<div id="modalTambah" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-800 text-base"><i class="fa-solid fa-user-plus text-blue-500 mr-2"></i>Buat Akun Admin / Super Admin</h3>
            <button onclick="document.getElementById('modalTambah').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <form method="POST" class="px-6 py-5 space-y-4">
            <input type="hidden" name="aksi" value="tambah">
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required placeholder="Contoh: Budi Santoso"
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Email</label>
                <input type="email" name="email" required placeholder="email@fixnow.com"
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">No. HP</label>
                <input type="text" name="no_hp" required placeholder="08xxxxxxxxxx"
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Role</label>
                <select name="role" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                    <option value="admin">Admin</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Password</label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter"
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl text-sm transition">
                    <i class="fa-solid fa-plus mr-1"></i> Buat Akun
                </button>
                <button type="button" onclick="document.getElementById('modalTambah').classList.add('hidden')"
                        class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-sm transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ══ MODAL EDIT AKUN ══════════════════════════════════════════════════════ -->
<div id="modalEdit" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-bold text-slate-800 text-base"><i class="fa-solid fa-pen-to-square text-amber-500 mr-2"></i>Edit Data Pengguna</h3>
            <button onclick="document.getElementById('modalEdit').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>
        <form method="POST" class="px-6 py-5 space-y-4">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" id="edit_nama" required
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Email</label>
                <input type="email" name="email" id="edit_email" required
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">No. HP</label>
                <input type="text" name="no_hp" id="edit_nohp" required
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Role</label>
                    <select name="role" id="edit_role" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <option value="pelanggan">Pelanggan</option>
                        <option value="admin">Admin</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Status</label>
                    <select name="status" id="edit_status" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Password Baru <span class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span></label>
                <input type="password" name="password" placeholder="Isi untuk ganti password"
                       class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-amber-500 hover:bg-amber-600 text-white font-bold py-2.5 rounded-xl text-sm transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Perubahan
                </button>
                <button type="button" onclick="document.getElementById('modalEdit').classList.add('hidden')"
                        class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-sm transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaEdit(data) {
    document.getElementById('edit_id').value     = data.id;
    document.getElementById('edit_nama').value   = data.nama_lengkap;
    document.getElementById('edit_email').value  = data.email;
    document.getElementById('edit_nohp').value   = data.no_hp;
    document.getElementById('edit_role').value   = data.role;
    document.getElementById('edit_status').value = data.status;
    document.getElementById('modalEdit').classList.remove('hidden');
}
</script>
</body>
</html>