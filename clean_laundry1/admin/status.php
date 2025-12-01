<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/header.php';

// Proses Update Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    
    // Update status
    $conn->query("UPDATE transaksi SET status='$status' WHERE id_transaksi=$id");
    
    // Jika status diambil, set tanggal selesai/diambil jika perlu (opsional)
    // if($status == 'Diambil') ...
}

// Query Data (Support Multi Item dengan GROUP_CONCAT)
$sql = "SELECT t.id_transaksi, p.nama_pelanggan, p.no_hp, t.tanggal_masuk, t.status, t.total_biaya,
        GROUP_CONCAT(l.nama_layanan SEPARATOR ', ') as daftar_layanan
        FROM transaksi t 
        JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan 
        LEFT JOIN transaksi_detail td ON t.id_transaksi = td.id_transaksi
        LEFT JOIN layanan l ON td.id_layanan = l.id_layanan
        GROUP BY t.id_transaksi 
        ORDER BY t.tanggal_masuk DESC";
$rows = $conn->query($sql);
?>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-list-check"></i> Update Status Cucian</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID & Tgl</th>
                        <th>Pelanggan</th>
                        <th>Item Layanan</th>
                        <th>Status Saat Ini</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($rows && $rows->num_rows > 0): ?>
                        <?php while($r = $rows->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong>#<?= $r['id_transaksi'] ?></strong><br>
                                <small class="text-muted"><?= date('d/m/y H:i', strtotime($r['tanggal_masuk'])) ?></small>
                            </td>
                            <td>
                                <?= htmlspecialchars($r['nama_pelanggan']) ?><br>
                                <small><i class="bi bi-whatsapp"></i> <?= $r['no_hp'] ?></small>
                            </td>
                            <td>
                                <small class="text-secondary">
                                    <?= mb_strimwidth($r['daftar_layanan'] ?? 'Multi Item', 0, 50, '...') ?>
                                </small>
                            </td>
                            <td>
                                <?php 
                                    $cls = match($r['status']) {
                                        'Selesai' => 'success',
                                        'Diambil' => 'secondary',
                                        'Proses' => 'primary',
                                        default => 'warning'
                                    };
                                ?>
                                <span class="badge bg-<?= $cls ?>"><?= $r['status'] ?></span>
                            </td>
                            <td>
                                <form method="post" class="d-flex gap-2">
                                    <input type="hidden" name="id" value="<?= $r['id_transaksi'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width: 130px;">
                                        <option value="Diterima" <?= $r['status']=='Diterima'?'selected':'' ?>>Diterima</option>
                                        <option value="Proses" <?= $r['status']=='Proses'?'selected':'' ?>>Proses</option>
                                        <option value="Selesai" <?= $r['status']=='Selesai'?'selected':'' ?>>Selesai</option>
                                        <option value="Diambil" <?= $r['status']=='Diambil'?'selected':'' ?>>Diambil</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-primary">
                                        <i class="bi bi-save"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center">Belum ada data transaksi.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

