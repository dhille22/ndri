<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/header.php';

// Pastikan tabel pengeluaran ada
$conn->query("CREATE TABLE IF NOT EXISTS pengeluaran (
    id_pengeluaran INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE,
    keterangan VARCHAR(255),
    jumlah DECIMAL(12,2)
)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['add'])) {
        $tgl = $_POST['tanggal'];
        $ket = $_POST['keterangan'];
        $jml = $_POST['jumlah'];
        $conn->query("INSERT INTO pengeluaran (tanggal, keterangan, jumlah) VALUES ('$tgl', '$ket', '$jml')");
    }
    if(isset($_POST['delete'])) {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM pengeluaran WHERE id_pengeluaran=$id");
    }
    // Redirect setelah aksi POST untuk mencegah konfirmasi pengiriman ulang (PRG pattern)
    header('Location: /clean_laundry1/admin/pengeluaran.php');
    exit;
}

$rows = $conn->query("SELECT * FROM pengeluaran ORDER BY tanggal DESC");
?>

<div class="card">
    <h4>Catat Pengeluaran</h4>
    <form method="post" class="row g-2">
        <div class="col-md-3">
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-md-5">
            <input type="text" name="keterangan" class="form-control" placeholder="Nama Pengeluaran (Contoh: Beli Deterjen)" required>
        </div>
        <div class="col-md-3">
            <input type="number" name="jumlah" class="form-control" placeholder="Jumlah (Rp)" required>
        </div>
        <div class="col-md-1">
            <button type="submit" name="add" class="btn btn-primary w-100"><i class="bi bi-plus"></i></button>
        </div>
    </form>
</div>

<div class="card mt-3">
    <table class="table table-striped align-middle">
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Jumlah</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php while($r = $rows->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                <td><?= htmlspecialchars($r['keterangan']) ?></td>
                <td class="text-danger fw-bold">Rp <?= number_format($r['jumlah']) ?></td>
                <td>
                    <form method="post" onsubmit="return confirm('Hapus?')">
                        <input type="hidden" name="id" value="<?= $r['id_pengeluaran'] ?>">
                        <button name="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
