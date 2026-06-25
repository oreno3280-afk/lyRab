<?php
// C:\xampp\htdocs\fixnow\admin\cetak_nota.php
session_start();
include '../config/koneksi.php'; 

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    echo "Akses ditolak!";
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "ID Tiket tidak valid!";
    exit;
}

$id_tiket = mysqli_real_escape_string($koneksi, $_GET['id']);

// Ambil data detail lengkap tiket & keuangan
$query_tiket = "SELECT t.*, u.nama_lengkap, u.no_hp as no_hp_daftar, 
                       lk.harga_sparepart, lk.harga_jasa, lk.total_bayar
                FROM tiket_service t 
                JOIN users u ON t.user_id = u.id 
                LEFT JOIN laporan_keuangan lk ON t.id = lk.tiket_id
                WHERE t.id = '$id_tiket'";

$result_tiket = mysqli_query($koneksi, $query_tiket);
if (!$result_tiket || mysqli_num_rows($result_tiket) == 0) {
    echo "Data nota tidak ditemukan!";
    exit;
}

$data = mysqli_fetch_assoc($result_tiket);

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
    <title>Nota Transaksi #FN-<?= $data['id']; ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .container-action {
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
        }
        .btn {
            padding: 10px 20px;
            font-size: 13px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            border: none;
            text-decoration: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-download { background-color: #059669; color: white; }
        .btn-print { background-color: #2563eb; color: white; }
        .btn-close { background-color: #64748b; color: white; }
        
        #status-notif {
            font-size: 14px;
            color: #1e293b;
            font-weight: 600;
            margin-bottom: 15px;
            background: #e2e8f0;
            padding: 8px 16px;
            border-radius: 20px;
        }

        /* CARD NOTA UTAMA */
        #nota-box {
            background-color: #ffffff; 
            padding: 40px; 
            width: 520px; 
            color: #334155; 
            border: 1px solid #e2e8f0; 
            position: relative;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
            box-sizing: border-box;
        }
        .top-bar {
            position: absolute; top: 0; left: 0; width: 100%; height: 8px; background-color: #2563eb;
        }
        .header {
            text-align: center; margin-top: 10px; margin-bottom: 20px;
        }
        .header h1 {
            font-size: 24px; font-weight: 900; color: #2563eb; letter-spacing: 0.03em; text-transform: uppercase; margin: 0;
        }
        .header .sub1 {
            font-size: 12px; color: #64748b; font-weight: 600; margin-top: 4px; margin-bottom: 0;
        }
        .header .sub2 {
            font-size: 11px; color: #94a3b8; margin-top: 4px; margin-bottom: 0;
        }
        .divider {
            border-bottom: 2px dashed #cbd5e1; margin-top: 16px; margin-bottom: 16px;
        }
        .meta-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12px; margin-bottom: 20px; background-color: #f8fafc; padding: 14px; border-radius: 12px; border: 1px solid #f1f5f9;
        }
        .meta-grid p { margin: 0; padding: 2px 0; }
        .label-gray { color: #94a3b8; font-weight: 500; }
        .val-bold { font-weight: 700; color: #334155; }
        
        .section-title {
            font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; font-size: 10px; border-b: 1px solid #f1f5f9; padding-bottom: 4px; margin-top: 0; margin-bottom: 10px;
        }
        .info-row {
            display: grid; grid-template-columns: 140px 1fr; font-size: 12px; padding: 4px 0;
        }
        .info-row .lbl { color: #64748b; }
        .info-row .val { font-weight: 600; color: #334155; }

        .biaya-box {
            background-color: #f8fafc; padding: 6px; border-radius: 12px; border: 1px solid #f1f5f9; margin-top: 8px;
        }
        .biaya-row {
            display: flex; justify-content: space-between; font-size: 12px; padding: 8px 12px;
        }
        .biaya-row.border-top { border-top: 1px solid #e2e8f0; }
        .total-row {
            display: flex; justify-content: space-between; padding: 12px; background-color: #2563eb; color: #ffffff; border-radius: 8px; margin-top: 6px; font-weight: 900; font-size: 14px; letter-spacing: 0.02em;
        }
        .footer-note {
            text-align: center; font-size: 10px; color: #94a3b8; margin-top: 30px; border-top: 1px solid #f1f5f9; padding-top: 16px;
        }
        .footer-note p { margin: 0 0 4px 0; }
    </style>
</head>
<body>

    <div id="status-notif">⏳ Sedang memproses download otomatis gambar nota...</div>

    <div class="container-action">
        <button onclick="prosesUnduhNota()" class="btn btn-download">⬇️ Download Ulang JPG</button>
        <button onclick="window.print()" class="btn btn-print">🖨️ Cetak ke Printer (Ctrl+P)</button>
        <button onclick="window.close()" class="btn btn-close">❌ Tutup Tab</button>
    </div>

    <div id="nota-box">
        <div class="top-bar"></div>
        
        <div class="header">
            <h1>FIXNOW GADGET REPAIR</h1>
            <p class="sub1">Solusi Cepat & Terpercaya Perbaikan Smartphone Anda</p>
            <p class="sub2">Kutisari, Surabaya, Indonesia</p>
        </div>
        
        <div class="divider"></div>
        
        <div class="meta-grid">
            <div>
                <p class="label-gray">No. Nota / Tiket:</p>
                <p class="val-bold">#FN-<?= htmlspecialchars($data['id']); ?></p>
            </div>
            <div style="text-align: right;">
                <p class="label-gray">Status Pembayaran:</p>
                <p class="val-bold" style="color: #059669; text-transform: uppercase;">LUNAS / SELESAI</p>
            </div>
            <div style="margin-top: 6px;">
                <p class="label-gray">Tanggal Masuk:</p>
                <p class="val-bold"><?= date('d M Y', strtotime($data['created_at'])); ?></p>
            </div>
            <div style="text-align: right; margin-top: 6px;">
                <p class="label-gray">Tanggal Selesai:</p>
                <p class="val-bold"><?= date('d M Y H:i'); ?> WIB</p>
            </div>
        </div>
        
        <div style="margin-bottom: 20px;">
            <div class="section-title">Informasi Pelanggan & Unit</div>
            <div class="info-row">
                <span class="lbl">Nama Pelanggan</span>
                <span class="val">: <?= htmlspecialchars($data['nama_lengkap']); ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">No. WhatsApp</span>
                <span class="val">: <?= htmlspecialchars($no_hp_tampil); ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Perangkat Unit</span>
                <span class="val" style="color: #2563eb; text-transform: uppercase;">: <?= htmlspecialchars($data['merk_hp'] . ' ' . $data['tipe_hp']); ?></span>
            </div>
            <div class="info-row" style="border-top: 1px solid #f1f5f9; padding-top: 6px; margin-top: 4px;">
                <span class="lbl">Keluhan Kendala</span>
                <span class="val" style="font-weight: 500; color: #475569;">: <?= htmlspecialchars($text_keluhan); ?></span>
            </div>
        </div>
        
        <div>
            <div class="section-title">Rincian Komponen Biaya</div>
            <div class="biaya-box">
                <div class="biaya-row">
                    <span style="color: #64748b;">Biaya Penggantian Sparepart</span>
                    <span style="font-weight: 600; color: #334155;">Rp <?= number_format($data['harga_sparepart'], 0, ',', '.'); ?></span>
                </div>
                <div class="biaya-row border-top">
                    <span style="color: #64748b;">Biaya Jasa Teknisi</span>
                    <span style="font-weight: 600; color: #334155;">Rp <?= number_format($data['harga_jasa'], 0, ',', '.'); ?></span>
                </div>
                <div class="total-row">
                    <span>TOTAL AKHIR</span>
                    <span>Rp <?= number_format($data['total_bayar'], 0, ',', '.'); ?></span>
                </div>
            </div>
        </div>
        
        <div class="footer-note">
            <p style="font-weight: bold; color: #64748b;">Terima kasih atas kepercayaan Anda!</p>
            <p>Nota ini merupakan bukti pembayaran sah komponen service aplikasi FixNow.</p>
            <p style="font-size: 9px; color: #cbd5e1; letter-spacing: 0.05em; margin-top: 6px;">Sistem Otomatis Pembukuan - Kasir Gadget Center</p>
        </div>
    </div>

    <script>
        function prosesUnduhNota() {
            const element = document.getElementById('nota-box');
            const notif = document.getElementById('status-notif');
            
            notif.innerHTML = "⏳ Sedang memproses pembentukan file gambar...";
            notif.style.backgroundColor = "#e2e8f0";

            // Gunakan konfigurasi scale tinggi agar kualitas teks tajam / tidak pecah saat di-zoom
            const opsi = {
                scale: 3, 
                backgroundColor: '#ffffff',
                useCORS: true,
                logging: false
            };

            html2canvas(element, opsi).then(canvas => {
                const dataUrl = canvas.toDataURL('image/jpeg', 1.0);
                
                const link = document.createElement('a');
                link.download = 'Nota_Service_FN_ID_' + '<?= $data['id']; ?>' + '.jpg';
                link.href = dataUrl;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                notif.innerHTML = "✅ Gambar Berhasil Terunduh Otomatis!";
                notif.style.backgroundColor = "#d1fae5";
                notif.style.color = "#065f46";
            }).catch(error => {
                notif.innerHTML = "❌ Gagal mengonversi nota: " + error;
                notif.style.backgroundColor = "#fee2e2";
                notif.style.color = "#991b1b";
            });
        }

        // Jalankan trigger download otomatis 500ms setelah halaman selesai dimuat sempurna
        window.onload = function() {
            setTimeout(prosesUnduhNota, 600);
        };
    </script>
</body>
</html>