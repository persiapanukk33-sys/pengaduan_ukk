<?php
session_start();
include 'koneksi.php';

// --- PROTEKSI LOGIN ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login_user.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user = null;

// Mengambil data user dengan Prepared Statement
$stmt = $conn->prepare("SELECT * FROM user WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    session_destroy();
    header("Location: login_user.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPAS - Pengaduan Sarana Sekolah</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        :root {
            --maroon: #800000;
            --maroon-light: #a52a2a;
            --maroon-gradient: linear-gradient(135deg, #800000 0%, #a52a2a 100%);
            --bg-soft: #f8f9fa;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #fdfafa;
            color: #2d3436;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        a { text-decoration: none !important; }

        /* NAVBAR */
        .navbar {
            background: var(--maroon-gradient);
            padding: 16px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .navbar-brand { font-weight: 800; color: #fff !important; font-size: 1.4rem; }
        .navbar-brand img { height: 35px; margin-right: 12px; }
        .nav-link { 
            color: #fff !important; 
            font-weight: 600; 
            font-size: 0.95rem; 
            transition: all 0.3s ease; 
            opacity: 0.9; 
        }
        .nav-link:hover { opacity: 1; transform: translateY(-1px); }

        /* HERO */
        .hero { 
            background: linear-gradient(135deg, #fff0f0 0%, #ffe6e6 100%);
            padding: 100px 0 140px;
            border-radius: 0 0 60px 60px;
        }
        .hero h1 { color: var(--maroon); font-weight: 800; font-size: 3rem; line-height: 1.2; min-height: 120px; }

        /* ANIMASI FLOATING UNTUK GAMBAR */
        @keyframes floating {
            0% { transform: translateY(0px) rotate(2deg); }
            50% { transform: translateY(-20px) rotate(4deg); }
            100% { transform: translateY(0px) rotate(2deg); }
        }
        .img-floating {
            animation: floating 4s ease-in-out infinite;
        }

        /* CURSOR TYPEWRITER */
        .typed-cursor {
            color: var(--maroon);
            font-size: 2.5rem;
            margin-left: 5px;
        }

        /* BUTTON */
        .btn-maroon { 
            background: var(--maroon-gradient); 
            color: white !important; 
            padding: 15px 35px; 
            border-radius: 16px; 
            font-weight: 700; 
            border: none; 
            box-shadow: 0 10px 20px rgba(128,0,0,0.2); 
            transition: 0.3s; 
        }
        .btn-maroon:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 15px 25px rgba(128,0,0,0.3); 
        }

        /* FEATURES & CARDS */
        .section-title { font-weight: 800; color: var(--maroon); margin-bottom: 50px; }
        .feature-card { 
            background: white; 
            border-radius: 25px; 
            padding: 40px 30px; 
            transition: 0.4s; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); 
            height: 100%; 
        }
        .feature-card:hover { 
            transform: translateY(-10px); 
            background: var(--maroon-gradient); 
            color: white !important; 
        }
        .feature-card:hover p, .feature-card:hover h5 { color: white !important; }
        
        .feature-card .icon-box { 
            width: 70px; 
            height: 70px; 
            background: #fff5f5; 
            border-radius: 20px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 30px; 
            margin-bottom: 25px; 
            transition: 0.4s; 
        }
        .feature-card:hover .icon-box { background: rgba(255,255,255,0.2); }

        /* PROFILE AVATAR */
        .avatar-box { 
            width: 38px; 
            height: 38px; 
            background: var(--maroon-gradient); 
            color: white; 
            border-radius: 10px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 700; 
            font-size: 0.8rem; 
        }

        /* FOOTER */
        .main-footer { background: white; padding: 30px 0; margin-top: auto; border-top: 1px solid #eee; }
        .footer-content { display: flex; justify-content: center; align-items: center; gap: 10px; color: #636e72; font-size: 0.9rem; }
        .footer-content b { color: var(--maroon); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container d-flex justify-content-between">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="uploads/sipas.png" alt="Logo">
            <span>SIPAS</span>
        </a>
        <div class="d-flex align-items-center gap-4">
            <a class="nav-link" href="index.php">Beranda</a>
            <a class="nav-link" href="riwayat.php">Riwayat</a>
            <a href="profil.php" title="Profil Saya">
                <?php if (!empty($user['foto'])): ?>
                    <img src="img/<?= htmlspecialchars($user['foto']); ?>" class="rounded-circle" width="38" height="38" style="object-fit: cover; border: 2px solid white;">
                <?php else: ?>
                    <div class="avatar-box"><?= strtoupper(substr($user['nama'], 0, 1)); ?></div>
                <?php endif; ?>
            </a>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right" data-aos-duration="1000">
                <h1>Halo, <?= htmlspecialchars($user['nama']); ?>!<br><span id="typing-text"></span></h1>
                <p class="mt-3 mb-5">
                    Mari berkontribusi menjaga sekolah. Laporkan kerusakan fasilitas yang kamu temukan agar segera diperbaiki oleh tim sarpras.
                </p>
                <a href="pengaduan.php" class="btn btn-maroon">
                    Buat Laporan Sekarang
                    <i class="fa-solid fa-arrow-right ms-2"></i>
                </a>
            </div>
            <div class="col-lg-6 text-center d-none d-lg-block" data-aos="zoom-in" data-aos-duration="1200">
                <img src="https://img.freepik.com/free-vector/customer-support-flat-design-illustration_23-2148889374.jpg"
                     class="img-fluid rounded-5 shadow-lg img-floating"
                     style="max-height:400px;" alt="Support">
            </div>
        </div>
    </div>
</section>

<section class="py-5 mt-5">
    <div class="container text-center">
        <h2 class="section-title" data-aos="fade-up">Fitur Unggulan</h2>
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-card">
                    <div class="icon-box mx-auto">🛠️</div>
                    <h5 class="fw-bold">Pelaporan Cepat</h5>
                    <p class="text-muted small">Hanya butuh waktu kurang dari 2 menit untuk mengirim laporan kerusakan.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-card">
                    <div class="icon-box mx-auto">📷</div>
                    <h5 class="fw-bold">Lampiran Foto</h5>
                    <p class="text-muted small">Ambil foto kerusakan langsung dari HP agar laporanmu lebih valid.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-card">
                    <div class="icon-box mx-auto">📊</div>
                    <h5 class="fw-bold">Pantau Realtime</h5>
                    <p class="text-muted small">Lihat progres perbaikan apakah sedang diproses atau sudah selesai.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container text-center">
        <h2 class="section-title" data-aos="fade-up">Kenapa Harus Peduli Sekolah?</h2>
        <div class="row g-4 justify-content-center">
            <div class="col-md-3" data-aos="flip-left" data-aos-delay="100">
                <div class="feature-card">
                    <div class="icon-box mx-auto"><i class="fas fa-shield-alt"></i></div>
                    <h5 class="fw-bold">Lingkungan Aman</h5>
                    <p class="text-muted small">Sekolah yang aman membuat semua merasa nyaman dan terlindungi.</p>
                </div>
            </div>
            <div class="col-md-3" data-aos="flip-left" data-aos-delay="200">
                <div class="feature-card">
                    <div class="icon-box mx-auto"><i class="fas fa-book"></i></div>
                    <h5 class="fw-bold">Belajar Nyaman</h5>
                    <p class="text-muted small">Suasana nyaman memudahkan belajar dan fokus setiap saat.</p>
                </div>
            </div>
            <div class="col-md-3" data-aos="flip-left" data-aos-delay="300">
                <div class="feature-card">
                    <div class="icon-box mx-auto"><i class="fas fa-school"></i></div>
                    <h5 class="fw-bold">Fasilitas Terawat</h5>
                    <p class="text-muted small">Fasilitas yang selalu terawat mendukung proses belajar maksimal.</p>
                </div>
            </div>
            <div class="col-md-3" data-aos="flip-left" data-aos-delay="400">
                <div class="feature-card">
                    <div class="icon-box mx-auto"><i class="fas fa-broom"></i></div>
                    <h5 class="fw-bold">Sekolah Lebih Rapi</h5>
                    <p class="text-muted small">Sekolah yang rapi menciptakan disiplin dan lingkungan yang menyenangkan.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="main-footer">
    <div class="container">
        <div class="footer-content">
            <span>&copy; <?= date('Y'); ?></span>
            <span class="mx-1">|</span>
            <span>Aplikasi <b>SIPAS SEKOLAH</b></span>
            <span class="mx-1">|</span>
            <span class="d-none d-md-inline">Semua Hak Dilindungi</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://unpkg.com/typed.js@2.0.16/dist/typed.umd.js"></script>

<script>
    // Inisialisasi AOS
    AOS.init({
        once: true,
        duration: 800,
        easing: 'ease-in-out'
    });

    // Inisialisasi Typed.js
    var typed = new Typed('#typing-text', {
        strings: ['Fasilitas Rusak?', 'Butuh Perbaikan?', 'Lapor Sekarang!'],
        typeSpeed: 60,
        backSpeed: 40,
        loop: true,
        backDelay: 2000
    });
</script>
</body>
</html>