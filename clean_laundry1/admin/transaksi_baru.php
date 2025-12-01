<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/header.php';

$error = '';
$success = '';

// Proses Simpan Transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_transaksi'])) {
    $pelanggan_id = (int)$_POST['pelanggan_id'];
    $tanggal_masuk = $_POST['tanggal_masuk'];
    $layanan = $_POST['layanan'] ?? []; // Array ID Layanan
    $berat = $_POST['berat'] ?? [];     // Array Berat/Jumlah
    $keterangan = $_POST['keterangan'] ?? '';

    if (empty($pelanggan_id) || empty($layanan)) {
        $error = 'Pelanggan dan minimal 1 layanan harus diisi!';
    } else {
        $conn->begin_transaction();
        try {
            // 1. Simpan Data Utama Transaksi (tanggal_masuk disimpan sebagai DATE)
            $tanggal_masuk_db = substr($tanggal_masuk, 0, 10);
            $stmt = $conn->prepare("INSERT INTO transaksi (id_pelanggan, tanggal_masuk, status, total_biaya) VALUES (?, ?, 'Diterima', 0)");
            $stmt->bind_param('is', $pelanggan_id, $tanggal_masuk_db);
            $stmt->execute();
            $transaksi_id = $conn->insert_id;

            $total_biaya = 0;

            // 2. Simpan Detail Item (Looping array layanan)
            $stmt_detail = $conn->prepare("INSERT INTO transaksi_detail (id_transaksi, id_layanan, berat, subtotal) VALUES (?, ?, ?, ?)");
            
            foreach ($layanan as $index => $id_layanan) {
                $qty = (float)$berat[$index];
                if ($qty > 0) {
                    // Ambil harga terbaru dari database
                    $q_harga = $conn->query("SELECT harga_perkg FROM layanan WHERE id_layanan = " . (int)$id_layanan);
                    $d_harga = $q_harga->fetch_assoc();
                    $harga = $d_harga['harga_perkg'];
                    
                    $subtotal = $harga * $qty;
                    $total_biaya += $subtotal;

                    $stmt_detail->bind_param('iidd', $transaksi_id, $id_layanan, $qty, $subtotal);
                    $stmt_detail->execute();
                }
            }

            // 3. Update Total Akhir
            $conn->query("UPDATE transaksi SET total_biaya = $total_biaya WHERE id_transaksi = $transaksi_id");

            $conn->commit();
            // Redirect langsung ke cetak nota
            echo "<script>window.location='cetak_nota.php?id=$transaksi_id';</script>";
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Gagal menyimpan: " . $e->getMessage();
        }
    }
}

// Ambil Data untuk Dropdown
$pelanggan = $conn->query("SELECT * FROM pelanggan ORDER BY nama_pelanggan");
$layanan_list = $conn->query("SELECT * FROM layanan ORDER BY nama_layanan"); // Hapus filter status jika error
?>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-cart-plus"></i> Transaksi Baru (Multi Item)</h5>
    </div>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        
        <form method="post" id="formTransaksi">
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Pelanggan</label>
                    <select class="form-select" name="pelanggan_id" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php while ($p = $pelanggan->fetch_assoc()): ?>
                            <option value="<?= $p['id_pelanggan'] ?>"><?= htmlspecialchars($p['nama_pelanggan']) ?> (<?= $p['no_hp'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Tanggal Masuk</label>
                    <input type="datetime-local" class="form-control" name="tanggal_masuk" value="<?= date('Y-m-d\TH:i') ?>" required>
                </div>
            </div>

            <div class="table-responsive mb-3">
                <table class="table table-bordered bg-light" id="tabelLayanan">
                    <thead class="table-secondary">
                        <tr>
                            <th width="50%">Layanan / Paket</th>
                            <th width="20%">Berat / Jumlah</th>
                            <th width="25%">Subtotal</th>
                            <th width="5%"></th>
                        </tr>
                    </thead>
                    <tbody id="containerLayanan">
                        <tr class="item-row">
                            <td>
                                <select class="form-select select-layanan" name="layanan[]" required onchange="hitungRow(this)">
                                    <option value="" data-harga="0">-- Pilih Layanan --</option>
                                    <?php 
                                    $layanan_list->data_seek(0);
                                    while ($l = $layanan_list->fetch_assoc()): 
                                    ?>
                                        <option value="<?= $l['id_layanan'] ?>" data-harga="<?= $l['harga_perkg'] ?>">
                                            <?= htmlspecialchars($l['nama_layanan']) ?> - Rp <?= number_format($l['harga_perkg']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </td>
                            <td>
                                <input type="number" class="form-control input-berat" name="berat[]" step="0.01" min="0.1" value="1" oninput="hitungRow(this)" required>
                            </td>
                            <td>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" class="form-control input-subtotal" readonly value="0">
                                </div>
                            </td>
                            <td>
                                <button type="button" class="btn btn-danger btn-sm hapus-row" onclick="hapusBaris(this)"><i class="bi bi-x"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <button type="button" class="btn btn-success btn-sm" onclick="tambahBaris()"><i class="bi bi-plus-circle"></i> Tambah Layanan Lain</button>
            </div>

            <div class="row align-items-center border-top pt-3">
                <div class="col-md-6">
                    <label class="form-label">Catatan (Opsional)</label>
                    <textarea class="form-control" name="keterangan" rows="2" placeholder="Cth: Baju luntur pisahkan..."></textarea>
                </div>
                <div class="col-md-6 text-end">
                    <h4 class="fw-bold text-primary mb-3">Total: <span id="totalAkhir">Rp 0</span></h4>
                    <a href="transaksi.php" class="btn btn-secondary me-2">Batal</a>
                    <button type="submit" name="create_transaksi" class="btn btn-primary btn-lg"><i class="bi bi-save"></i> Simpan & Cetak</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function hitungRow(element) {
    let row = element.closest('tr');
    let select = row.querySelector('.select-layanan');
    let harga = parseFloat(select.options[select.selectedIndex].getAttribute('data-harga')) || 0;
    let berat = parseFloat(row.querySelector('.input-berat').value) || 0;
    
    let subtotal = harga * berat;
    row.querySelector('.input-subtotal').value = subtotal.toLocaleString('id-ID');
    
    hitungTotalSemua();
}

function hitungTotalSemua() {
    let total = 0;
    document.querySelectorAll('.input-subtotal').forEach(input => {
        let val = input.value.replace(/\./g, '');
        total += parseFloat(val) || 0;
    });
    document.getElementById('totalAkhir').innerText = 'Rp ' + total.toLocaleString('id-ID');
}

function tambahBaris() {
    let container = document.getElementById('containerLayanan');
    let firstRow = container.querySelector('tr');
    let newRow = firstRow.cloneNode(true);
    
    // Reset nilai di baris baru
    newRow.querySelector('.select-layanan').value = "";
    newRow.querySelector('.input-berat').value = "1";
    newRow.querySelector('.input-subtotal').value = "0";
    
    container.appendChild(newRow);
}

function hapusBaris(btn) {
    let rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) {
        btn.closest('tr').remove();
        hitungTotalSemua();
    } else {
        alert("Minimal harus ada 1 layanan!");
    }
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
