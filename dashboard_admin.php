<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// Statistik
$total = $conn->query("SELECT COUNT(*) as total FROM pengaduan")->fetch_assoc()['total'] ?? 0;
$menunggu = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Menunggu'")->fetch_assoc()['total'] ?? 0;
$diproses = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Diproses'")->fetch_assoc()['total'] ?? 0;
$selesai = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Selesai'")->fetch_assoc()['total'] ?? 0;

$terbaru = $conn->query("SELECT * FROM pengaduan ORDER BY id DESC LIMIT 5");

// Grafik Bulanan
$bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$jumlah_menunggu = $jumlah_diproses = $jumlah_selesai = [];
for($i=1;$i<=12;$i++){
    $jumlah_menunggu[] = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE MONTH(tanggal)=$i AND status='Menunggu'")->fetch_assoc()['total'] ?? 0;
    $jumlah_diproses[] = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE MONTH(tanggal)=$i AND status='Diproses'")->fetch_assoc()['total'] ?? 0;
    $jumlah_selesai[] = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE MONTH(tanggal)=$i AND status='Selesai'")->fetch_assoc()['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | SIPAS SEKOLAH</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root { 
            --maroon: #800000; 
            --maroon-hover: #a52a2a;
            --bg-light: #fdfafb; 
        }

        body { background: var(--bg-light); font-family: 'Poppins', sans-serif; margin: 0; }

        /* Navbar Mobile */
        .navbar-mobile {
            background: var(--maroon);
            padding: 15px 20px;
            display: none; /* Sembunyi di desktop */
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        /* Sidebar Base */
        .sidebar { 
            width: 280px; 
            min-height: 100vh; 
            background: var(--maroon); 
            color: white; 
            padding: 25px 15px; 
            position: fixed;
            left: 0;
            top: 0;
            transition: all 0.3s ease;
            z-index: 1100;
        }

        .sidebar-logo { text-align: center; margin-bottom: 30px; }
        .sidebar-logo img { width: 65px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); padding: 5px; }
        .sidebar-logo span { display: block; margin-top: 15px; font-weight: 700; text-transform: uppercase; }

        .sidebar a { 
            display: flex; align-items: center; color: rgba(255,255,255,0.8); 
            padding: 12px 20px; border-radius: 10px; text-decoration: none; margin-bottom: 8px; transition: 0.3s; 
        }
        .sidebar a i { width: 25px; font-size: 1.1rem; }
        .sidebar a:hover { background: var(--maroon-hover); color: white; padding-left: 25px; }
        .sidebar a.active { background: white; color: var(--maroon); font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }

        /* Content Area */
        .main-content { margin-left: 280px; padding: 30px; transition: all 0.3s; }

        /* Card Stat UI Kotak */
        .card-stat {
            border-radius: 15px; color: white; padding: 20px; position: relative;
            overflow: hidden; border: none; transition: transform 0.3s ease;
        }
        .card-stat:hover { transform: translateY(-5px); }
        .card-stat i { position: absolute; right: -10px; bottom: -10px; font-size: 4rem; opacity: 0.2; }

        .bg-maroon-dark { background: #4a0000; }
        .bg-maroon-main { background: var(--maroon); }
        .bg-maroon-light { background: #a52a2a; }
        .bg-maroon-soft { background: #c04040; }

        .box { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; }

        /* Responsive Mobile */
        @media (max-width: 991px) {
            .navbar-mobile { display: flex; }
            .sidebar { left: -280px; } 
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; padding: 20px; }
            
            .overlay {
                display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.5); z-index: 1050;
            }
            .overlay.active { display: block; }
        }
        /* ===== FIX RESPONSIVE DASHBOARD ===== */

html, body{
overflow-x:hidden;
}

.main-content{
width:100%;
max-width:100%;
}

/* card statistik hp */
@media (max-width:768px){

.card-stat{
padding:15px;
}

.card-stat h3{
font-size:18px;
}

.card-stat small{
font-size:11px;
}

}

/* tabel aktivitas mobile */
@media (max-width:768px){

.table-responsive{
overflow-x:auto;
-webkit-overflow-scrolling:touch;
}

table{
min-width:500px;
}

}

/* chart supaya tidak kepotong */
@media (max-width:768px){

#myChart{
height:250px !important;
}

}

/* spacing mobile */
@media (max-width:480px){

.main-content{
padding:15px;
}

h2{
font-size:18px;
}

.box{
padding:15px;
}

}
    </style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<div class="navbar-mobile">
    <button class="btn text-white p-0" id="btnHamburger">
        <i class="fa fa-bars fs-3"></i>
    </button>
    <span class="text-white fw-bold">SIPAS SEKOLAH</span>
    <img src="uploads/sipas.png" width="35" class="rounded-circle border">
</div>

<div class="d-flex">
    <div class="sidebar shadow" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.png" alt="Logo">
            <span>SIPAS SEKOLAH</span>
        </div>
        <a href="dashboard_admin.php" class="active"><i class="fa fa-home"></i> Dashboard</a>
        <a href="data_pengaduan.php"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
        <a href="kategori.php"><i class="fa fa-tags"></i> Kelola Kategori</a>
        <a href="admin_user.php"><i class="fa fa-users-cog"></i> Kelola User</a>
        <a href="laporan.php"><i class="fa fa-chart-line"></i> Laporan</a>
        <a href="log_aktivitas.php"><i class="fa fa-history"></i> Log Aktivitas</a>
        <hr class="text-white-50 my-4">
        <a href="logout_admin.php" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content flex-fill">
        <h2 class="fw-bold text-dark mb-1">Dashboard Admin</h2>
        <p class="text-muted mb-4 small">Pantau statistik pengaduan sekolah hari ini.</p>

        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="card-stat bg-maroon-dark">
                    <small class="opacity-75">Total</small>
                    <h3 class="m-0 fw-bold"><?= $total ?></h3>
                    <i class="fa fa-folder-open"></i>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card-stat bg-maroon-main">
                    <small class="opacity-75">Menunggu</small>
                    <h3 class="m-0 fw-bold"><?= $menunggu ?></h3>
                    <i class="fa fa-clock"></i>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card-stat bg-maroon-light">
                    <small class="opacity-75">Proses</small>
                    <h3 class="m-0 fw-bold"><?= $diproses ?></h3>
                    <i class="fa fa-gears"></i>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card-stat bg-maroon-soft">
                    <small class="opacity-75">Selesai</small>
                    <h3 class="m-0 fw-bold"><?= $selesai ?></h3>
                    <i class="fa fa-check-double"></i>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7 mb-4">
                <div class="box h-100">
                    <h5 class="fw-bold mb-4">Aktivitas Terkini</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" style="font-size: 0.85rem;">
                            <tbody>
                                <?php while($row = $terbaru->fetch_assoc()): ?>
                                <tr>
                                    <td class="py-3">
                                        <div class="fw-bold"><?= htmlspecialchars($row['nama']) ?></div>
                                        <div class="text-muted" style="font-size: 10px;"><?= htmlspecialchars($row['lokasi']) ?></div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-maroon-main rounded-pill px-3"><?= $row['status'] ?></span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5 mb-4">
                <div class="box h-100">
                    <h5 class="fw-bold mb-4 text-center">Statistik</h5>
                    <canvas id="myChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Logic Hamburger
    const btn = document.getElementById('btnHamburger');
    const menu = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('overlay');

    btn.onclick = () => { menu.classList.toggle('show'); overlay.classList.toggle('active'); };
    overlay.onclick = () => { menu.classList.remove('show'); overlay.classList.remove('active'); };

    // Chart
    const ctx = document.getElementById('myChart');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($bulan) ?>,
            datasets: [
                { label: 'Menunggu', data: <?= json_encode($jumlah_menunggu) ?>, backgroundColor: '#800000' },
                { label: 'Proses', data: <?= json_encode($jumlah_diproses) ?>, backgroundColor: '#a52a2a' },
                { label: 'Selesai', data: <?= json_encode($jumlah_selesai) ?>, backgroundColor: '#c04040' }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true }, x: { grid: { display: false } } }
        }
    });
</script>
</body>
</html>