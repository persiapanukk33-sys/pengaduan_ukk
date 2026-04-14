<?php
session_start();
include 'koneksi.php';

// Proteksi Halaman Admin
if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// ================== LOGIKA PHP ASLI ==================
if(isset($_GET['hapus'])){
    $id = intval($_GET['hapus']);
    $cek = $conn->query("SELECT * FROM pengaduan WHERE id=$id");
    if($cek && $cek->num_rows > 0){
        $data_lama = $cek->fetch_assoc();
        $nama_pelapor = $conn->real_escape_string($data_lama['nama']);
        $lokasi_brg   = $conn->real_escape_string($data_lama['lokasi']);
        $hapus = $conn->query("DELETE FROM pengaduan WHERE id=$id");
        if($hapus){
            $admin_user = is_array($_SESSION['admin']) ? ($_SESSION['admin']['username'] ?? 'Admin') : $_SESSION['admin'];
            $aksi = "Hapus Pengaduan";
            $detail = "Admin ($admin_user) menghapus pengaduan dari: $nama_pelapor (Lokasi: $lokasi_brg)";
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $conn->query("INSERT INTO log_aktivitas (aksi, detail, ip_address) VALUES ('$aksi', '$detail', '$ip_address')");
            header("Location: data_pengaduan.php?status=deleted");
            exit;
        }
    }
}

$result = $conn->query("SELECT * FROM pengaduan ORDER BY tanggal DESC");

$total_data = $result ? $result->num_rows : 0; 

$notif = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE konfirmasi_user='Sudah' AND status='Selesai'");
$total_konfirmasi = ($notif) ? $notif->fetch_assoc()['total'] : 0;

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Data Pengaduan | SIPAS SEKOLAH</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
:root { 
    --maroon: #800000; 
    --maroon-hover: #a52a2a;
    --bg-light: #fdfafb; 
}

body { 
    background: var(--bg-light); 
    font-family: 'Poppins', sans-serif; 
    margin: 0; 
}

/* ================== TAMPILAN ASLI ================== */

.navbar-mobile {
    background: var(--maroon);
    padding: 15px 20px;
    display: none;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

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

.main-content { margin-left: 280px; padding: 30px; transition: all 0.3s; }

.box { 
    background: white; 
    border-radius: 15px; 
    padding: 25px; 
    box-shadow: 0 5px 20px rgba(0,0,0,0.05); 
    border: 1px solid #eee; 
}

.table thead { background: var(--maroon); color: white; }
.table thead th { border: none; padding: 15px; font-size: 0.9rem; }
.table tbody td { padding: 15px; font-size: 0.85rem; border-bottom: 1px solid #f1f1f1; }

.badge-status { font-size: 0.75rem; padding: 6px 12px; border-radius: 20px; }
.btn-maroon { background-color: var(--maroon); color: white; border-radius: 8px; font-size: 0.8rem; padding: 6px 12px; }
.btn-maroon:hover { background-color: var(--maroon-hover); color: white; }

.overlay {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1050;
}

/* ================== RESPONSIVE ASLI ================== */

@media (max-width: 991px) {
    .navbar-mobile { display: flex; }

    .sidebar { left: -280px; }
    .sidebar.show { left: 0; }

    .main-content { margin-left: 0; padding: 20px; }

    .overlay.active { display: block; }
}

@media (max-width: 768px) {
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    table {
        min-width: 900px;
    }
}

@media (max-width: 480px) {
    .box { padding: 15px; }

    h2 { font-size: 18px; }

    .table thead th,
    .table tbody td {
        font-size: 12px;
        padding: 10px;
    }

    .btn {
        font-size: 11px !important;
        padding: 5px 8px !important;
    }
}

/* ================== FIX TAMBAHAN (TANPA MERUBAH DESAIN) ================== */

html, body {
    overflow-x: hidden;
}

.d-flex {
    width: 100%;
}

@media (max-width: 991px) {
    .main-content {
        width: 100%;
        max-width: 100%;
    }
}

.box {
    width: 100%;
}

.table-responsive {
    width: 100%;
}
/* ===== FIX TEXT HILANG MOBILE ===== */
@media (max-width:768px){

.table thead{
display:none;
}

.table tbody tr{
display:block;
background:#fff;
border-radius:12px;
padding:12px;
margin-bottom:12px;
box-shadow:0 3px 10px rgba(0,0,0,0.05);
}

.table tbody td{
display:block;
border:none !important;
padding:6px 0;
font-size:12px;
}

.table tbody td:before{
display:block;
font-weight:600;
color:#666;
margin-bottom:2px;
}

.table tbody td:nth-child(1):before{content:"No";}
.table tbody td:nth-child(2):before{content:"Tanggal";}
.table tbody td:nth-child(3):before{content:"Pelapor";}
.table tbody td:nth-child(4):before{content:"Lokasi";}
.table tbody td:nth-child(5):before{content:"Status";}
.table tbody td:nth-child(6):before{content:"Aksi";}

}
/* ===== FIX TOMBOL AKSI MOBILE ===== */
@media (max-width:768px){

.table tbody td:last-child{
display:block !important;
}

.table tbody td:last-child .d-flex{
display:flex !important;
justify-content:flex-start !important;
gap:6px;
margin-top:5px;
}

.table tbody td:last-child .btn{
padding:6px 10px !important;
font-size:12px !important;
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

<!-- FIX FLEX -->
<div class="d-flex flex-row">

    <div class="sidebar shadow" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.png">
            <span>SIPAS SEKOLAH</span>
        </div>

        <a href="dashboard_admin.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="data_pengaduan.php" class="active"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
        <a href="kategori.php"><i class="fa fa-tags"></i> Kelola Kategori</a>
        <a href="admin_user.php"><i class="fa fa-users-cog"></i> Kelola User</a>
        <a href="laporan.php"><i class="fa fa-chart-line"></i> Laporan</a>
        <a href="log_aktivitas.php"><i class="fa fa-history"></i> Log Aktivitas</a>
        <hr class="text-white-50 my-4">
        <a href="logout_admin.php" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content flex-fill">

        <h2 class="fw-bold text-dark mb-1">Data Pengaduan</h2>
        <p class="text-muted mb-4 small">Kelola dan pantau semua laporan fasilitas sekolah.</p>

        <?php if($total_konfirmasi > 0): ?>
        <div class="alert alert-light border-start border-4 border-maroon mb-4 shadow-sm py-3" style="font-size: 0.9rem;">
            <i class="fa fa-bell text-maroon me-2"></i>
            Ada <b><?= $total_konfirmasi ?></b> laporan yang sudah dikonfirmasi selesai oleh user.
        </div>
        <?php endif; ?>

        <div class="box">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0">Daftar Laporan</h5>
                <span class="text-muted small">Total: <?= $total_data ?> data</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Pelapor</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php $no=1; while($row=$result->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?= $no++ ?></td>

                            <td>
                                <div class="fw-bold"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                <div class="text-muted" style="font-size: 10px;">
                                    <?= date('H:i', strtotime($row['tanggal'])) ?> WIB
                                </div>
                            </td>

                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($row['nama']) ?></div>
                                <div class="text-muted" style="font-size: 10px;">
                                    NISN: <?= htmlspecialchars($row['nisn'] ?? '-') ?>
                                </div>
                            </td>

                            <td>
                                <div class="badge bg-light text-dark border mb-1" style="font-size: 10px;">
                                    #<?= htmlspecialchars($row['id_kategori']) ?>
                                </div>
                                <div class="small">
                                    <i class="fa fa-map-marker-alt text-danger"></i>
                                    <?= htmlspecialchars($row['lokasi']) ?>
                                </div>
                            </td>

                            <td>
                                <?php 
                                    $st = $row['status'];
                                    $bg = ($st == 'Selesai') ? 'bg-success' : (($st == 'Diproses') ? 'bg-warning text-dark' : 'bg-secondary');
                                ?>
                                <span class="badge <?= $bg ?> badge-status"><?= $st ?></span>
                            </td>

                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="detail_pengaduan.php?id=<?= $row['id'] ?>" class="btn btn-maroon btn-sm">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <button onclick="hapusData(<?= $row['id'] ?>, '<?= addslashes($row['nama']) ?>')" 
                                    class="btn btn-outline-danger btn-sm">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>

                </table>
            </div>

        </div>
    </div>
</div>

<script>
const btn = document.getElementById('btnHamburger');
const menu = document.getElementById('sidebarMenu');
const overlay = document.getElementById('overlay');

btn.onclick = () => {
    menu.classList.toggle('show');
    overlay.classList.toggle('active');
};

overlay.onclick = () => {
    menu.classList.remove('show');
    overlay.classList.remove('active');
};

function hapusData(id, nama) {
    Swal.fire({
        title: 'Hapus Pengaduan?',
        text: "Laporan dari " + nama + " akan dihapus secara permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "data_pengaduan.php?hapus=" + id;
        }
    })
}

const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('status') === 'deleted') {
    Swal.fire({
        title: 'Berhasil!',
        text: 'Data pengaduan telah dihapus.',
        icon: 'success',
        confirmButtonColor: '#800000'
    });
    window.history.replaceState({}, document.title, window.location.pathname);
}
</script>

</body>
</html>