<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$adminName = $_SESSION['admin_username'] ?? 'Administrator';

// Query Hybrid (Sama dengan laporan.php)
$sql = "SELECT 
            t.id_transaksi, p.nama_pelanggan, t.tanggal_masuk, t.status, t.total_biaya, t.berat_cucian,
            l_old.nama_layanan as layanan_lama, l_old.harga_perkg as harga_lama,
            GROUP_CONCAT(l_new.nama_layanan SEPARATOR ', ') as layanan_baru
        FROM transaksi t
        JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
        LEFT JOIN layanan l_old ON t.id_layanan = l_old.id_layanan
        LEFT JOIN transaksi_detail td ON t.id_transaksi = td.id_transaksi
        LEFT JOIN layanan l_new ON td.id_layanan = l_new.id_layanan
        WHERE DATE(t.tanggal_masuk) BETWEEN ? AND ?
        GROUP BY t.id_transaksi
        ORDER BY t.tanggal_masuk DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $from, $to);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        h3, p { text-align: center; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #333; padding: 8px; text-align: left; }
        th { background: #eee; }
        .text-end { text-align: right; }
        .footer { margin-top: 40px; text-align: right; padding-right: 50px; }
    </style>
    </head>
<body onload="window.print()">
    <h3>LAPORAN TRANSAKSI LAUNDRY</h3>
    <p>Periode: <?= date('d/m/Y', strtotime($from)) ?> s/d <?= date('d/m/Y', strtotime($to)) ?></p>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tgl</th>
                <th>Pelanggan</th>
                <th>Layanan</th>
                <th>Status</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $grand_total = 0;
            if($res){ while($r = $res->fetch_assoc()): 
                if ($r['layanan_baru']) {
                    $layanan = $r['layanan_baru'];
                    $total = $r['total_biaya'];
                } else {
                    $layanan = $r['layanan_lama'];
                    $total = $r['total_biaya'] > 0 ? $r['total_biaya'] : ($r['berat_cucian'] * $r['harga_lama']);
                }
                $grand_total += $total;
            ?>
            <tr>
                <td>#<?= $r['id_transaksi'] ?></td>
                <td><?= date('d/m/y', strtotime($r['tanggal_masuk'])) ?></td>
                <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
                <td><?= htmlspecialchars(substr($layanan, 0, 50)) . (strlen($layanan)>50?'...':'') ?></td>
                <td><?= $r['status'] ?></td>
                <td class="text-end">Rp <?= number_format($total, 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; } ?>
            <tr>
                <th colspan="5" class="text-end">GRAND TOTAL</th>
                <th class="text-end">Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p>Dicetak pada: <?= date('d/m/Y H:i') ?></p>
        <br><br><br>
        <p>( <?= htmlspecialchars($adminName) ?> )</p>
    </div>
</body>
</html>
