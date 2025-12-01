<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: /clean_laundry1/login.php'); exit; }
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/header.php';

// Hitung metrik ringkas
$q = $conn->query("SELECT 
     (SELECT COUNT(*) FROM pelanggan) AS pelanggan,
     (SELECT COUNT(*) FROM layanan) AS layanan,
     (SELECT COUNT(*) FROM transaksi WHERE DATE(tanggal_masuk)=CURDATE()) AS trx_hari_ini");
$row = $q->fetch_assoc();

// Data Grafik: Pendapatan 7 Hari Terakhir
$chartQ = $conn->query("SELECT DATE(tanggal_masuk) as tgl, SUM(total_biaya) as total 
                         FROM transaksi 
                         WHERE tanggal_masuk >= DATE(NOW()) - INTERVAL 7 DAY 
                         GROUP BY DATE(tanggal_masuk) 
                         ORDER BY tgl ASC");
$labels = [];
$data = [];
while($c = $chartQ->fetch_assoc()){
    $labels[] = date('d M', strtotime($c['tgl']));
    $data[] = (int)$c['total'];
}
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-primary text-white">
            <div class="card-body p-4">
                <h3 class="mb-1">Halo, <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>!</h3>
                <div>Siap mengelola laundry hari ini?</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-md-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-primary bg-opacity-10 p-3 rounded text-primary">
            <i class="bi bi-people fs-3"></i>
        </div>
        <div>
            <div class="text-muted small">Total Pelanggan</div>
            <div class="fs-4 fw-bold"><?= number_format($row['pelanggan']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-success bg-opacity-10 p-3 rounded text-success">
            <i class="bi bi-basket fs-3"></i>
        </div>
        <div>
            <div class="text-muted small">Layanan Tersedia</div>
            <div class="fs-4 fw-bold"><?= number_format($row['layanan']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="bg-warning bg-opacity-10 p-3 rounded text-warning">
            <i class="bi bi-receipt fs-3"></i>
        </div>
        <div>
            <div class="text-muted small">Transaksi Hari Ini</div>
            <div class="fs-4 fw-bold"><?= number_format($row['trx_hari_ini']) ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Grafik Pendapatan (7 Hari Terakhir)</h5>
    </div>
    <div class="card-body">
        <canvas id="incomeChart" style="max-height: 350px;"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('incomeChart');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: 'Pendapatan (Rp)',
            data: <?= json_encode($data) ?>,
            backgroundColor: '#0d6efd',
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        }
    }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
