<?php

session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'super_admin') {
    die("Akses ditolak");
}

$id = (int)$_GET['id'];

mysqli_query($koneksi,"
DELETE FROM laporan_keuangan
WHERE tiket_id='$id'
");

mysqli_query($koneksi,"
DELETE FROM tiket_service
WHERE id='$id'
");

header("Location: ".$_SERVER['HTTP_REFERER']);
exit;