<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/header.php';
 $from = $_GET['from'] ?? date('Y-m-01');
 $to = $_GET['to'] ?? date('Y-m-d');

 // Query Hybrid: Bisa baca data Lama (Single Item) & Baru (Multi Item)
 $sql = "SELECT 
             t.id_transaksi,
             p.nama_pelanggan,
             t.tanggal_masuk,
             t.status,
             t.total_biaya,
             t.berat_cucian,
             l_old.nama_layanan as layanan_lama,
             l_old.harga_perkg as harga_lama,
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

<div class="card">
  <form method="get" class="row g-2 align-items-center">
    <div class="col-auto"><label>Dari:</label></div>
    <div class="col-auto"><input type="date" class="form-control" name="from" value="<?= htmlspecialchars($from) ?>" /></div>
    <div class="col-auto"><label>Sampai:</label></div>
    <div class="col-auto"><input type="date" class="form-control" name="to" value="<?= htmlspecialchars($to) ?>" /></div>
    <div class="col-auto">
        <button class="btn btn-primary">Tampilkan</button>
        <a class="btn btn-secondary" href="cetak_laporan.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>" target="_blank">
            <i class="bi bi-printer"></i> Cetak
        </a>
    </div>
  </form>
  </div>

<div class="card mt-3">
  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Pelanggan</th>
                <th>Layanan</th>
                <th>Total Tagihan</th>
                <th>Tanggal Masuk</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php 
        $grand_total = 0;
        if($res){ 
            while($r = $res->fetch_assoc()): 
                if ($r['layanan_baru']) {
                    $layanan_tampil = $r['layanan_baru'] . ' <span class="badge bg-info text-dark" style="font-size:0.6em">Multi</span>';
                    $total_final = $r['total_biaya'];
                } else {
                    $layanan_tampil = htmlspecialchars($r['layanan_lama'] ?? '-');
                    $total_final = $r['total_biaya'] > 0 ? $r['total_biaya'] : ($r['berat_cucian'] * $r['harga_lama']);
                }
                $grand_total += $total_final;
        ?>
            <tr>
                <td>#<?= $r['id_transaksi'] ?></td>
                <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
                <td><small><?= $layanan_tampil ?></small></td>
                <td>Rp <?= number_format($total_final, 0, ',', '.') ?></td>
                <td><?= date('d/m/Y', strtotime($r['tanggal_masuk'])) ?></td>
                <td>
                    <?php 
                    $badge = match($r['status']){ 'Selesai'=>'success','Diambil'=>'secondary', 'Proses'=>'warning', default=>'primary'}; 
                    ?>
                    <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($r['status']) ?></span>
                </td>
            </tr>
        <?php endwhile; } ?>
            <tr class="fw-bold table-active">
                <td colspan="3" class="text-end">GRAND TOTAL PENDAPATAN</td>
                <td colspan="3" class="fs-5 text-primary">Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
            </tr>
        </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
