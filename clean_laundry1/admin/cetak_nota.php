<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);

// Ambil Data Utama
$q = $conn->query("SELECT t.*, p.nama_pelanggan, p.no_hp, p.alamat 
                   FROM transaksi t 
                   JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan 
                   WHERE t.id_transaksi=$id");
$trx = $q->fetch_assoc();
if(!$trx) die("Transaksi tidak ditemukan");

// Ambil Detail Item
$items = $conn->query("SELECT td.*, l.nama_layanan, l.harga_perkg 
                       FROM transaksi_detail td 
                       JOIN layanan l ON td.id_layanan=l.id_layanan 
                       WHERE td.id_transaksi=$id");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Nota #<?= $id ?></title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; width: 58mm; margin: 0; padding: 5px; }
        .center { text-align: center; }
        .line { border-bottom: 1px dashed #000; margin: 5px 0; }
        .flex { display: flex; justify-content: space-between; }
        .bold { font-weight: bold; }
        @media print { @page { margin: 0; } body { margin: 0; } }
    </style>
    </head>
<body onload="window.print()">
    <div class="center">
        <div class="bold" style="font-size: 14px;">CLEAN LAUNDRY</div>
        <div>Jl. Contoh No. 123, Kota Anda</div>
        <div>WA: 0812-3456-7890</div>
    </div>
    <div class="line"></div>
    <div>Nota: #<?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></div>
    <div>Tgl : <?= date('d/m/Y H:i', strtotime($trx['tanggal_masuk'])) ?></div>
    <div>Plg : <?= htmlspecialchars($trx['nama_pelanggan']) ?></div>
    <div class="line"></div>
    
    <?php 
    $total = 0;
    while($item = $items->fetch_assoc()): 
        $subtotal = $item['subtotal'];
        $total += $subtotal;
    ?>
    <div style="margin-bottom: 2px;">
        <div class="bold"><?= htmlspecialchars($item['nama_layanan']) ?></div>
        <div class="flex">
            <span><?= $item['berat'] ?> kg x <?= number_format($item['harga_perkg']) ?></span>
            <span><?= number_format($subtotal) ?></span>
        </div>
    </div>
    <?php endwhile; ?>
    
    <?php if($items->num_rows == 0): 
        $total = $trx['total_biaya'] ?: ($trx['berat_cucian'] * 0); // Sesuaikan logika harga lama jika perlu
    ?>
    <div class="flex">
        <span>Laundry Kiloan (<?= $trx['berat_cucian'] ?> kg)</span>
        <span><?= number_format($total) ?></span>
    </div>
    <?php endif; ?>

    <div class="line"></div>
    <div class="flex bold" style="font-size: 13px;">
        <span>TOTAL</span>
        <span>Rp <?= number_format($trx['total_biaya'] ?: $total) ?></span>
    </div>
    <div class="line"></div>
    <div class="center" style="margin-top: 10px;">
        Terima Kasih<br>
        Barang yang tidak diambil > 1 bulan<br>bukan tanggung jawab kami.
    </div>
</body>
</html>
