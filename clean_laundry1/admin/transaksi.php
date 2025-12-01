<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/header.php';

// LOGIC HAPUS: Tetap dipertahankan
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete'])){
    $id=(int)$_POST['id'];
    $conn->query('DELETE FROM transaksi WHERE id_transaksi='.(int)$id);
}

// QUERY DATA: Ditambahkan pengambilan kolom 'no_hp' dari tabel pelanggan
$sql='SELECT t.id_transaksi, p.nama_pelanggan pelanggan, p.no_hp, l.nama_layanan layanan, 
      t.berat_cucian, l.harga_perkg, t.tanggal_masuk, t.status, t.total_biaya 
      FROM transaksi t 
      JOIN pelanggan p ON p.id_pelanggan=t.id_pelanggan 
      LEFT JOIN layanan l ON l.id_layanan=t.id_layanan 
      ORDER BY t.id_transaksi DESC';
$rows=$conn->query($sql);
?>

<div class="card">
  <div class="d-flex justify-content-between align-items-center">
    <div>
        <h4 class="mb-0">Riwayat Transaksi</h4>
        <small class="text-muted">Data transaksi yang sudah masuk</small>
    </div>
    <a href="transaksi_baru.php" class="btn btn-primary btn-lg">
        <i class="bi bi-plus-circle-fill me-2"></i>Buat Transaksi Baru
    </a>
  </div>
</div>

<div class="card mt-3">
  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead>
            <tr>
                <th>ID</th>
                <th>Pelanggan</th>
                <th>Layanan Utama</th>
                <th>Total Biaya</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if($rows){ while($r=$rows->fetch_assoc()): 
            // Hitung total jika kolom total_biaya masih kosong (untuk data lama)
            $total = $r['total_biaya'] !== null ? $r['total_biaya'] : ($r['harga_perkg'] * $r['berat_cucian']); 
            
            // Siapkan Link WhatsApp
            $hp = preg_replace('/^0/', '62', $r['no_hp']); // Ubah 08xx jadi 628xx
            $pesan = "Halo kak {$r['pelanggan']}, status laundry #{$r['id_transaksi']} saat ini: *{$r['status']}*. Total: Rp " . number_format($total,0,',','.');
            $waLink = "https://wa.me/{$hp}?text=" . urlencode($pesan);
        ?>
        <tr>
            <td>#<?= $r['id_transaksi'] ?></td>
            <td>
                <?= htmlspecialchars($r['pelanggan']) ?><br>
                <small class="text-muted"><?= htmlspecialchars($r['no_hp']) ?></small>
            </td>
            <td><?= htmlspecialchars($r['layanan'] ?? 'Multi Layanan') ?></td>
            <td class="fw-bold">Rp <?= number_format($total,0,',','.') ?></td>
            <td><?= date('d/m/Y', strtotime($r['tanggal_masuk'])) ?></td>
            <td>
                <?php $badge = match($r['status']){ 'Selesai'=>'success','Diambil'=>'secondary', 'Diterima'=>'info', default=>'warning'}; ?>
                <span class="badge text-bg-<?= $badge ?>"><?= htmlspecialchars($r['status']) ?></span>
            </td>
            <td>
                <div class="btn-group">
                    <a href="cetak_nota.php?id=<?= $r['id_transaksi'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Nota">
                        <i class="bi bi-printer"></i>
                    </a>
                    <a href="<?= $waLink ?>" target="_blank" class="btn btn-success btn-sm" title="Kirim WA">
                        <i class="bi bi-whatsapp"></i>
                    </a>
                    <form method="post" onsubmit="return confirm('Hapus transaksi?')" class="d-inline">
                        <input type="hidden" name="id" value="<?= (int)$r['id_transaksi'] ?>" />
                        <button name="delete" class="btn btn-outline-danger btn-sm" style="border-top-left-radius:0; border-bottom-left-radius:0">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endwhile; } ?>
        </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
