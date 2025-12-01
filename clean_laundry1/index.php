<?php
session_start();
require __DIR__ . '/config/database.php';

// Ambil data layanan untuk ditampilkan di Homepage (tanpa status agar kompatibel)
$q_layanan = $conn->query("SELECT * FROM layanan ORDER BY harga_perkg ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clean Laundry - Layanan Laundry Profesional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0d6efd; --secondary: #6c757d; --accent: #0dcaf0; }
        body { font-family: 'Poppins', sans-serif; overflow-x: hidden; }
        
        /* Navbar */
        .navbar { transition: all 0.3s; padding: 15px 0; }
        .navbar.scrolled { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 10px 0; }
        .navbar.scrolled .nav-link, .navbar.scrolled .navbar-brand { color: #333 !important; }
        .nav-link { font-weight: 500; margin: 0 10px; }
        .btn-login { border-radius: 20px; padding: 8px 25px; font-weight: 600; }

        /* Hero Section */
        .hero { 
            background: linear-gradient(135deg, rgba(13, 110, 253, 0.9), rgba(13, 202, 240, 0.8)), url('/clean_laundry1/assets/img/logo.png') no-repeat center center;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            color: white;
            position: relative;
            margin-top: -76px; /* Offset navbar height */
            padding-top: 76px;
        }
        .hero-shapes { position: absolute; bottom: 0; left: 0; width: 100%; overflow: hidden; line-height: 0; }
        .search-box { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }

        /* Cards Service */
        .service-card { 
            border: none; border-radius: 15px; transition: all 0.3s; background: white; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.05); height: 100%; overflow: hidden;
        }
        .service-card:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(13, 110, 253, 0.15); }
        .service-icon { 
            width: 70px; height: 70px; background: rgba(13, 110, 253, 0.1); color: var(--primary);
            border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; margin-bottom: 20px;
        }

        /* Features */
        .feature-box { text-align: center; padding: 40px 20px; }
        .feature-box i { font-size: 40px; color: var(--primary); margin-bottom: 15px; display: inline-block; }

        /* Footer */
        footer { background: #212529; color: white; padding: 60px 0 20px; }
        .footer-link { color: #aaa; text-decoration: none; display: block; margin-bottom: 10px; transition: 0.3s; }
        .footer-link:hover { color: white; padding-left: 5px; }
        .social-btn { width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.1); display: inline-flex; align-items: center; justify-content: center; color: white; margin-right: 10px; transition: 0.3s; text-decoration: none; }
        .social-btn:hover { background: var(--primary); color: white; }
    </style>
    </head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="#"><i class="bi bi-water me-2"></i>Clean Laundry</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link text-white" href="#home">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#layanan">Layanan</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#tentang">Tentang</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#kontak">Kontak</a></li>
                    <li class="nav-item ms-lg-3">
                        <a href="login.php" class="btn btn-light btn-login text-primary">Login Admin</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <section id="home" class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <h1 class="display-4 fw-bold mb-4">Solusi Laundry Cepat, Bersih & Wangi</h1>
                    <p class="lead mb-4 opacity-75">Percayakan pakaian Anda pada kami. Menggunakan teknologi terkini dan deterjen ramah lingkungan untuk hasil terbaik.</p>
                    <div class="d-flex gap-3">
                        <a href="#layanan" class="btn btn-outline-light btn-lg rounded-pill px-4">Lihat Layanan</a>
                        <a href="#kontak" class="btn btn-light btn-lg rounded-pill px-4 text-primary fw-bold">Hubungi Kami</a>
                    </div>
                </div>
                <div class="col-lg-5 ms-auto">
                    <div class="search-box">
                        <h4 class="fw-bold text-dark mb-3"><i class="bi bi-search me-2"></i>Cek Status Cucian</h4>
                        <p class="text-muted mb-4">Masukkan nomor HP dan Nama untuk melacak progres laundry Anda.</p>
                        <form action="status_cucian.php" method="post">
                            <div class="mb-3">
                                <label class="form-label text-dark fw-bold">Nomor HP</label>
                                <input type="text" name="no_hp" class="form-control form-control-lg bg-light border-0" placeholder="0812..." required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-dark fw-bold">Nama Pelanggan</label>
                                <input type="text" name="nama_pelanggan" class="form-control form-control-lg bg-light border-0" placeholder="Nama Anda" required>
                            </div>
                            <button type="submit" name="cari" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold">Lacak Sekarang</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-shapes">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="#ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>
        </div>
    </section>

    <section id="layanan" class="py-5">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h6 class="text-primary fw-bold text-uppercase ls-2">Layanan Kami</h6>
                <h2 class="fw-bold">Pilih Paket Sesuai Kebutuhan</h2>
            </div>
            
            <div class="row g-4">
                <?php if($q_layanan && $q_layanan->num_rows > 0): ?>
                    <?php while($l = $q_layanan->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="service-card p-4 text-center">
                            <div class="service-icon mx-auto">
                                <i class="bi bi-basket"></i>
                            </div>
                            <h5 class="fw-bold mb-3"><?= htmlspecialchars($l['nama_layanan']) ?></h5>
                            <p class="text-muted small mb-4">Layanan terbaik untuk pakaian Anda dengan penanganan profesional.</p>
                            <h4 class="text-primary fw-bold mb-0">Rp <?= number_format($l['harga_perkg'],0,',','.') ?> <small class="fs-6 text-muted">/kg</small></h4>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-muted">Belum ada data layanan.</div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section id="tentang" class="py-5 bg-light">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <img src="/clean_laundry1/assets/img/logo.png" alt="Logo Clean Laundry" class="img-fluid rounded-4 shadow" width="300" height="300">
                </div>
                <div class="col-lg-6 ps-lg-5">
                    <h6 class="text-primary fw-bold text-uppercase">Tentang Clean Laundry</h6>
                    <h2 class="fw-bold mb-4">Kami Merawat Pakaian Anda Sepenuh Hati</h2>
                    <p class="text-muted mb-4">Clean Laundry hadir untuk memberikan solusi mencuci yang praktis dan higienis. Kami menggunakan teknologi modern dan deterjen berkualitas untuk menjaga serat pakaian Anda tetap awet.</p>
                    
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="bi bi-check-circle-fill text-success me-2"></i> <span>Tepat Waktu</span>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <i class="bi bi-check-circle-fill text-success me-2"></i> <span>Deterjen Premium</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="bi bi-check-circle-fill text-success me-2"></i> <span>Air Filter Higienis</span>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <i class="bi bi-check-circle-fill text-success me-2"></i> <span>Layanan Antar Jemput</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="kontak" class="py-5">
        <div class="container py-5">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-6">
                    <h2 class="fw-bold">Kunjungi Kami</h2>
                    <p class="text-muted">Kami siap melayani Anda setiap hari Senin - Sabtu.</p>
                </div>
            </div>
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="p-4 border rounded-4 h-100">
                        <i class="bi bi-geo-alt fs-1 text-primary mb-3 d-block"></i>
                        <h5 class="fw-bold">Alamat</h5>
                        <p class="text-muted mb-0">Jl. Mawar Melati No. 123<br>Kecamatan Bersih, Kota Rapi</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 border rounded-4 h-100">
                        <i class="bi bi-whatsapp fs-1 text-success mb-3 d-block"></i>
                        <h5 class="fw-bold">WhatsApp</h5>
                        <p class="text-muted mb-3">Hubungi kami untuk antar jemput</p>
                        <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-success rounded-pill px-4">Chat Sekarang</a>
                    </div>
                </div>
                <div class="col-md-4">
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-lg-4">
                    <h4 class="fw-bold mb-4"><i class="bi bi-water me-2"></i>Clean Laundry</h4>
                    <p class="text-white-50">Solusi laundry terpercaya untuk keluarga Anda. Cepat, bersih, dan harga terjangkau.</p>
                    <div class="mt-4">
                        <a href="#" class="social-btn"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="social-btn"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-btn"><i class="bi bi-twitter"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-6">
                    <h5 class="fw-bold mb-4">Navigasi</h5>
                    <a href="#home" class="footer-link">Beranda</a>
                    <a href="#layanan" class="footer-link">Layanan</a>
                    <a href="#tentang" class="footer-link">Tentang Kami</a>
                    <a href="#kontak" class="footer-link">Kontak</a>
                </div>
                <div class="col-lg-2 col-6">
                    <h5 class="fw-bold mb-4">Layanan</h5>
                    <a href="#" class="footer-link">Cuci Kiloan</a>
                    <a href="#" class="footer-link">Cuci Satuan</a>
                    <a href="#" class="footer-link">Dry Cleaning</a>
                    <a href="#" class="footer-link">strika</a>
                </div>
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-4">Newsletter</h5>
                    <p class="text-white-50">Dapatkan info promo terbaru.</p>
                    <div class="input-group">
                        <input type="text" class="form-control border-0" placeholder="Email Anda">
                        <button class="btn btn-primary"><i class="bi bi-send"></i></button>
                    </div>
                </div>
            </div>
            <div class="border-top border-secondary pt-4 text-center text-white-50">
                <p class="mb-0">&copy; <?= date('Y') ?> Clean Laundry. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                document.querySelector('.navbar').classList.add('scrolled');
                document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('text-white'));
            } else {
                document.querySelector('.navbar').classList.remove('scrolled');
                document.querySelectorAll('.nav-link').forEach(el => el.classList.add('text-white'));
            }
        });
    </script>
</body>
</html>
