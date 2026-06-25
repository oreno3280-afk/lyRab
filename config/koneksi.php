<?php
$host = "localhost";
$user = "root";
$pass = ""; // <-- Coba kosongkan dulu
$db   = "fixnow_db";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    // Pesan error ini akan memberitahu kita apa yang sebenarnya terjadi
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>