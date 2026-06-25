<?php
session_start();
include '../config/koneksi.php';

/*
|--------------------------------------------------------------------------
| VALIDASI SUPER ADMIN
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] != 'super_admin') {
    header("Location: ../login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA TIKET
|--------------------------------------------------------------------------
*/

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$data = mysqli_query($koneksi,"
SELECT
t.*,
u.nama_lengkap,
u.email,
u.no_hp
FROM tiket_service t
LEFT JOIN users u ON u.id=t.user_id
WHERE t.id='$id'
");

if(mysqli_num_rows($data)==0){
    die("Data tiket tidak ditemukan");
}

$row = mysqli_fetch_assoc($data);

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Detail Tiket</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100">

<div class="max-w-6xl mx-auto p-8">

    <div class="flex justify-between mb-6">

        <h1 class="text-3xl font-bold">
            Detail Tiket #<?= $row['id'] ?>
        </h1>

        <a href="javascript:history.back()"
           class="bg-slate-700 text-white px-4 py-2 rounded">
           Kembali
        </a>

    </div>

    <div class="grid md:grid-cols-2 gap-5">

        <div class="bg-white p-6 rounded-xl shadow">

            <h2 class="font-bold text-xl mb-4">
                Data Pelanggan
            </h2>

            <p><b>Nama :</b> <?= $row['nama_lengkap'] ?></p>
            <p><b>Email :</b> <?= $row['email'] ?></p>
            <p><b>No HP :</b> <?= $row['no_hp'] ?></p>

        </div>

        <div class="bg-white p-6 rounded-xl shadow">

            <h2 class="font-bold text-xl mb-4">
                Data Perangkat
            </h2>

            <p><b>Merk :</b> <?= $row['merk_hp'] ?></p>
            <p><b>Tipe :</b> <?= $row['tipe_hp'] ?></p>
            <p><b>Status :</b> <?= strtoupper($row['status']) ?></p>

        </div>

    </div>

    <div class="bg-white p-6 rounded-xl shadow mt-5">

        <h2 class="font-bold text-xl mb-4">
            Keluhan
        </h2>

        <?= nl2br(htmlspecialchars($row['keluhan'])) ?>

    </div>

    <div class="mt-6">

        <a href="hapus_tiket.php?id=<?= $row['id'] ?>"
           onclick="return confirm('Hapus tiket ini?')"
           class="bg-red-600 text-white px-5 py-3 rounded-lg">

           Hapus Tiket

        </a>

    </div>

</div>

</body>
</html>