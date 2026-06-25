<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['tiket_id'])) {
    die("Tiket tidak ditemukan");
}

$tiket_id = (int)$_GET['tiket_id'];

$tiket = mysqli_query($koneksi,"
SELECT *
FROM tiket_service
WHERE id='$tiket_id'
");

if(mysqli_num_rows($tiket)==0){
    die("Tiket tidak ditemukan");
}

$tiketData = mysqli_fetch_assoc($tiket);

if(isset($_POST['kirim'])){

    $pesan = trim($_POST['pesan']);

    // ambil user admin yg login
    $admin_id = $_SESSION['user_id'];

   // echo "ADMIN ID = ".$admin_id."<br>";

    if($pesan != ''){

        $sql = mysqli_query($koneksi,"
        INSERT INTO chat_service
        (
            tiket_id,
            pengirim_id,
            pesan
        )
        VALUES
        (
            '$tiket_id',
            '$admin_id',
            '$pesan'
        )
        ");

        if(!$sql){
            die("ERROR SQL : ".mysqli_error($koneksi));
        }

    }

    header("Location: chat.php?tiket_id=".$tiket_id);
    exit;
}

$data = mysqli_query($koneksi,"
SELECT
c.*,
u.nama_lengkap
FROM chat_service c
LEFT JOIN users u
ON c.pengirim_id=u.id
WHERE c.tiket_id='$tiket_id'
ORDER BY c.id ASC
");
?>

<!DOCTYPE html>

<html>
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Chat Service</title>

<script src="https://cdn.tailwindcss.com"></script>

</head>

<body class="bg-slate-100">

<div class="max-w-5xl mx-auto p-6">

```
<div class="p-5 border-b flex justify-between items-center">

    <div>

        <h1 class="text-2xl font-bold">
            Chat Konsultasi Service
        </h1>

        <p class="text-gray-500">
            Tiket #<?= $tiket_id ?>
        </p>

    </div>

    <a href="dashboard.php?status=proses"
   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow transition">

   🏠  Kembali ke Dashboard

</a>

</div>

    <div class="h-[500px] overflow-y-auto p-5 space-y-3">

        <?php while($row=mysqli_fetch_assoc($data)): ?>

            <?php
            $isAdmin =
($row['pengirim_id'] == $_SESSION['user_id']);
            ?>

            <div class="<?= $isAdmin ? 'text-right' : 'text-left'; ?>">

                <div
                class="inline-block max-w-lg px-4 py-3 rounded-xl
                <?= $isAdmin
                ? 'bg-blue-600 text-white'
                : 'bg-gray-200'; ?>">

                    <div class="text-xs font-bold mb-1">

                        <?= htmlspecialchars($row['nama_lengkap']) ?>

                    </div>

                    <?= nl2br(htmlspecialchars($row['pesan'])) ?>

                </div>

            </div>

        <?php endwhile; ?>

    </div>

    <form method="POST"
          class="border-t p-4 flex gap-3">

        <input
            type="text"
            name="pesan"
            required
            placeholder="Ketik pesan..."
            class="flex-1 border rounded-lg px-4 py-3">

        <button
            type="submit"
            name="kirim"
            class="bg-blue-600 text-white px-6 rounded-lg">

            Kirim

        </button>

    </form>

</div>
```

</div>

</body>
</html>
