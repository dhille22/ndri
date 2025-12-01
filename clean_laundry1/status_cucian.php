<?php
require __DIR__ . '/config/database.php';

$found = false;
$trx = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['id'])) {
    // Bisa cari by ID (GET) atau by HP (POST)
    
    if (isset($_POST['cari'])) {
        $hp = $conn->real_escape_string($_POST['no_hp'] ?? '');
        $nama = $conn->real_escape_string($_POST['nama_pelanggan'] ?? '');
        
        // Cari transaksi TERBARU dari nomor HP ini
        $sql = "SELECT t.*, p.nama_pelanggan, p.no_hp 
                FROM transaksi t 
                JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan 
                WHERE p.no_hp LIKE '%$hp%' AND p.nama_pelanggan LIKE '%$nama%' 
                ORDER BY t.tanggal_masuk DESC LIMIT 1";
    } elseif (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $sql = "SELECT t.*, p.nama_pelanggan, p.no_hp 
                FROM transaksi t 
                JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan 
                WHERE t.id_transaksi = $id";
    }

    if (isset($sql)) {
        $q = $conn->query($sql);
        if ($q && $q->num_rows > 0) {
            $trx = $q->fetch_assoc();
            $found = true;
            
            // Ambil detail items
            $id_trx = $trx['id_transaksi'];
            $q_items = $conn->query("SELECT td.*, l.nama_layanan 
                                     FROM transaksi_detail td 
                                     JOIN layanan l ON td.id_layanan=l.id_layanan 
                                     WHERE td.id_transaksi='$id_trx'");
                                     
            // Logika Timeline
            $status = $trx['status'];
            $step = 1;
            if ($status == 'Proses') $step = 2;
            if ($status == 'Selesai') $step = 3;
            if ($status == 'Diambil') $step = 4;
        } else {
            $error = "Data tidak ditemukan. Pastikan Nomor HP dan Nama sesuai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Cek Laundry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .timeline { display: flex; justify-content: space-between; margin: 40px 0; position: relative; }
        .timeline::before { content: ''; position: absolute; top: 20px; left: 0; right: 0; height: 4px; background: #e9ecef; z-index: 0; border-radius: 10px; }
        .timeline-item { position: relative; z-index: 1; text-align: center; width: 25%; }
        .timeline-dot { width: 45px; height: 45px; background: #fff; border: 4px solid #e9ecef; border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #adb5bd; transition: all 0.3s; }
        .timeline-text { font-weight: 600; color: #adb5bd; font-size: 14px; }
        
        /* Active State */
        .timeline-item.active .timeline-dot { border-color: #0d6efd; background: #0d6efd; color: white; box-shadow: 0 0 0 5px rgba(13,110,253,0.1); }
        .timeline-item.active .timeline-text { color: #0d6efd; }
        .timeline-item.completed .timeline-dot { border-color: #198754; background: #198754; color: white; }
        .timeline-item.completed .timeline-text { color: #198754; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-primary"><i class="bi bi-search me-2"></i>Hasil Pencarian</h2>
                    <a href="index.php" class="text-decoration-none text-secondary">&larr; Kembali ke Beranda</a>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger text-center shadow-sm p-4 rounded-4">
                        <i class="bi bi-exclamation-circle fs-1 d-block mb-3"></i>
                        <h5>Maaf!</h5>
                        <p><?= $error ?></p>
                        <a href="index.php" class="btn btn-outline-danger mt-2">Coba Lagi</a>
                    </div>
                <?php endif; ?>

                <?php if ($found && $trx): ?>
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="card-header bg-primary text-white text-center py-4">
                        <h5 class="mb-0">Halo, <?= htmlspecialchars($trx['nama_pelanggan']) ?>!</h5>
                        <p class="mb-0 opacity-75">Ini status cucian terbaru kamu</p>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4 bg-light p-3 rounded-3">
                            <div>
                                <small class="text-muted d-block">No. Nota</small>
                                <span class="fw-bold text-dark">#<?= str_pad($trx['id_transaksi'], 6, '0', STR_PAD_LEFT) ?></span>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block">Tanggal Masuk</small>
                                <span class="fw-bold text-dark"><?= date('d M Y, H:i', strtotime($trx['tanggal_masuk'])) ?></span>
                            </div>
                        </div>

                        <div class="timeline">
                            <div class="timeline-item <?= $step >= 1 ? ($step > 1 ? 'completed' : 'active') : '' ?>">
                                <div class="timeline-dot"><i class="bi bi-basket"></i></div>
                                <div class="timeline-text">Diterima</div>
                            </div>
                            <div class="timeline-item <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : '' ?>">
                                <div class="timeline-dot"><i class="bi bi-water"></i></div>
                                <div class="timeline-text">Dicuci</div>
                            </div>
                            <div class="timeline-item <?= $step >= 3 ? ($step > 3 ? 'completed' : 'active') : '' ?>">
                                <div class="timeline-dot"><i class="bi bi-stars"></i></div>
                                <div class="timeline-text">Selesai</div>
                            </div>
                            <div class="timeline-item <?= $step >= 4 ? 'completed active' : '' ?>">
                                <div class="timeline-dot"><i class="bi bi-bag-check"></i></div>
                                <div class="timeline-text">Diambil</div>
                            </div>
                        </div>

                        <h6 class="fw-bold mt-5 mb-3">Rincian Item</h6>
                        <ul class="list-group list-group-flush border rounded-3 mb-4">
                            <?php 
                            $total_list = 0;
                            while($item = $q_items->fetch_assoc()): 
                                $total_list += $item['subtotal'];
                            ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <div class="fw-bold"><?= $item['nama_layanan'] ?></div>
                                    <small class="text-muted"><?= $item['berat'] ?> Unit/Kg</small>
                                </div>
                                <span class="fw-bold">Rp <?= number_format($item['subtotal']) ?></span>
                            </li>
                            <?php endwhile; ?>
                            
                            <?php if($total_list == 0 && $trx['total_biaya'] > 0): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>Laundry Reguler (Data Lama)</div>
                                <span class="fw-bold">Rp <?= number_format($trx['total_biaya']) ?></span>
                            </li>
                            <?php endif; ?>
                        </ul>

                        <div class="alert alert-info text-center border-0 bg-info bg-opacity-10 text-primary">
                            <i class="bi bi-info-circle me-1"></i>
                            Total Tagihan: <strong>Rp <?= number_format($trx['total_biaya'] ?: $total_list) ?></strong>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4">Cek Lagi</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
