<?php
session_start();
require __DIR__ . '/../config/database.php';

// Cek Sesi Pelanggan
if (!isset($_SESSION['pelanggan_id']) || !isset($_SESSION['transaksi_id'])) {
    header('Location: index.php');
    exit;
}

$id_trx = $conn->real_escape_string($_SESSION['transaksi_id']);
$id_pel = $conn->real_escape_string($_SESSION['pelanggan_id']);

// 1. Ambil Data Transaksi Utama
$q_trx = $conn->query("SELECT t.*, p.nama_pelanggan, p.no_hp, p.alamat 
                       FROM transaksi t 
                       JOIN pelanggan p ON t.id_pelanggan=p.id_pelanggan 
                       WHERE t.id_transaksi='$id_trx' AND t.id_pelanggan='$id_pel'");
$trx = $q_trx->fetch_assoc();

if (!$trx) {
    // Jika data tidak valid, logout paksa
    session_destroy();
    header('Location: index.php?error=notfound');
    exit;
}

// 2. Ambil Detail Item Laundry (Multi Layanan)
$q_items = $conn->query("SELECT td.*, l.nama_layanan, l.harga_perkg 
                         FROM transaksi_detail td 
                         JOIN layanan l ON td.id_layanan=l.id_layanan 
                         WHERE td.id_transaksi='$id_trx'");

// Logika Timeline Status
$status = $trx['status']; // Diterima, Proses, Selesai, Diambil
$step = 1;
if ($status == 'Proses') $step = 2;
if ($status == 'Selesai') $step = 3;
if ($status == 'Diambil') $step = 4;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan - Status Cucian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
        .card-status { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); overflow: hidden; }
        .header-bg { background: linear-gradient(135deg, #0d6efd, #0a58ca); color: white; padding: 30px 20px; text-align: center; }
        
        /* Timeline CSS */
        .timeline { display: flex; justify-content: space-between; margin: 30px 0; position: relative; }
        .timeline::before { content: ''; position: absolute; top: 15px; left: 0; right: 0; height: 3px; background: #e9ecef; z-index: 0; }
        .timeline-item { position: relative; z-index: 1; text-align: center; width: 25%; }
        .timeline-dot { width: 35px; height: 35px; background: #fff; border: 3px solid #e9ecef; border-radius: 50%; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #6c757d; transition: all 0.3s; }
        .timeline-text { font-size: 14px; color: #6c757d; font-weight: 500; }
        
        /* Active State */
        .timeline-item.active .timeline-dot { border-color: #0d6efd; background: #0d6efd; color: white; box-shadow: 0 0 0 4px rgba(13,110,253,0.2); }
        .timeline-item.active .timeline-text { color: #0d6efd; font-weight: bold; }
        .timeline-item.completed .timeline-dot { border-color: #198754; background: #198754; color: white; }
        
        .info-label { font-size: 13px; color: #888; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-size: 16px; font-weight: 600; color: #333; }
        .table-items th { background: #f8f9fa; font-size: 13px; color: #555; }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            
            <div class="card card-status">
                <div class="header-bg">
                    <h4 class="mb-1">Status Cucian</h4>
                    <div class="opacity-75">ID Transaksi: #<?= str_pad($trx['id_transaksi'], 6, '0', STR_PAD_LEFT) ?></div>
                </div>
                
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <h5 class="fw-bold"><?= htmlspecialchars($trx['nama_pelanggan']) ?></h5>
                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($trx['no_hp']) ?></span>
                    </div>

                    <div class="timeline">
                        <div class="timeline-item <?= $step >= 1 ? ($step > 1 ? 'completed' : 'active') : '' ?>">
                            <div class="timeline-dot"><i class="bi bi-box-seam"></i></div>
                            <div class="timeline-text">Diterima</div>
                        </div>
                        <div class="timeline-item <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : '' ?>">
                            <div class="timeline-dot"><i class="bi bi-water"></i></div>
                            <div class="timeline-text">Proses</div>
                        </div>
                        <div class="timeline-item <?= $step >= 3 ? ($step > 3 ? 'completed' : 'active') : '' ?>">
                            <div class="timeline-dot"><i class="bi bi-check-lg"></i></div>
                            <div class="timeline-text">Selesai</div>
                        </div>
                        <div class="timeline-item <?= $step >= 4 ? 'completed active' : '' ?>">
                            <div class="timeline-dot"><i class="bi bi-bag-check"></i></div>
                            <div class="timeline-text">Diambil</div>
                        </div>
                    </div>

                    <div class="alert alert-<?= $status == 'Selesai' ? 'success' : 'primary' ?> text-center mb-4">
                        Status saat ini: <strong><?= strtoupper($status) ?></strong>
                        <?php if($status == 'Selesai'): ?>
                            <br><small>Silakan datang untuk mengambil cucian Anda.</small>
                        <?php endif; ?>
                    </div>

                    <hr>

                    <h6 class="fw-bold mb-3"><i class="bi bi-list-ul me-2"></i>Rincian Laundry</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-items">
                            <thead>
                                <tr>
                                    <th>Layanan</th>
                                    <th class="text-end">Berat</th>
                                    <th class="text-end">Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_hitung = 0;
                                while($item = $q_items->fetch_assoc()): 
                                    $subtotal = $item['subtotal'];
                                    $total_hitung += $subtotal;
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nama_layanan']) ?></td>
                                    <td class="text-end"><?= $item['berat'] ?> kg</td>
                                    <td class="text-end">Rp <?= number_format($subtotal) ?></td>
                                </tr>
                                <?php endwhile; ?>
                                
                                <?php if($total_hitung == 0 && $trx['total_biaya'] > 0): 
                                    $total_hitung = $trx['total_biaya'];
                                ?>
                                <tr>
                                    <td>Laundry Kiloan (Reguler)</td>
                                    <td class="text-end"><?= $trx['berat_cucian'] ?> kg</td>
                                    <td class="text-end">Rp <?= number_format($trx['total_biaya']) ?></td>
                                </tr>
                                <?php endif; ?>

                                <tr class="table-light fw-bold">
                                    <td colspan="2">TOTAL TAGIHAN</td>
                                    <td class="text-end text-primary fs-5">Rp <?= number_format($total_hitung) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <a href="/clean_laundry1/logout.php" class="btn btn-outline-danger">
                            <i class="bi bi-box-arrow-left me-2"></i>Keluar / Cek Lainnya
                        </a>
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="bi bi-printer me-2"></i>Cetak Bukti
                        </button>
                    </div>

                </div>
            </div>

            <div class="text-center mt-3 text-muted">
                <small>&copy; <?= date('Y') ?> Clean Laundry Service</small>
            </div>

        </div>
    </div>
</div>

</body>
</html>
