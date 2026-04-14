<?php  
session_start();  
include 'koneksi.php';  

if (!isset($_SESSION['user_id'])) {  
    header("Location: login_user.php");  
    exit();  
}  

$id_user = $_SESSION['user_id'];  
$user_query = $conn->query("SELECT * FROM user WHERE id = '$id_user'");  
$user_data = $user_query->fetch_assoc();  
$nisn_user = $user_data['nisn'] ?? '';  

/* =========================================
   PROSES UPLOAD BUKTI PERBAIKAN
========================================= */
$berhasil = false; // Flag untuk trigger alert sukses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_perbaikan'])) {

    $id_pengaduan = intval($_POST['id_pengaduan']);
    
    if(isset($_FILES['foto_bukti']) && $_FILES['foto_bukti']['error'] === UPLOAD_ERR_OK){

        $file = $_FILES['foto_bukti'];
        $allowed = ['jpg','jpeg','png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {

            $nama_file = 'bukti_selesai_'.time().'_'.$id_pengaduan.'.'.$ext;
            $tujuan = 'uploads/'.$nama_file;

            if (move_uploaded_file($file['tmp_name'], $tujuan)) {

                $pesan_user = "User telah mengirimkan foto bukti perbaikan.";
                $jenis = "user";

                $stmt = $conn->prepare("
                    INSERT INTO tanggapan 
                    (id_pengaduan, id_user, jenis, tanggapan, foto_bukti, created_at) 
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");

                if(!$stmt){
                    die("Prepare gagal: " . $conn->error);
                }

                $stmt->bind_param('iisss', $id_pengaduan, $id_user, $jenis, $pesan_user, $nama_file);

                if(!$stmt->execute()){
                    die("Execute gagal: " . $stmt->error);
                }

                $conn->query("UPDATE pengaduan SET status='Selesai' WHERE id='$id_pengaduan' AND nisn='$nisn_user'");
                
                // Set flag berhasil untuk memicu SweetAlert di bagian bawah
                $berhasil = true; 
            }
        }
    }
}

/* =========================================
   QUERY DATA
========================================= */
$keyword = $_GET['keyword'] ?? '';  
$kategori_filter = $_GET['kategori'] ?? '';  
$tgl_filter = $_GET['tanggal'] ?? '';  

$query = "SELECT * FROM pengaduan WHERE nisn='$nisn_user'";  

if ($keyword != '') {  
    $query .= " AND (lokasi LIKE '%$keyword%' OR deskripsi LIKE '%$keyword%')";  
}  
if ($kategori_filter != '') {  
    $query .= " AND id_kategori='$kategori_filter'";  
}  
if ($tgl_filter != '') {  
    $query .= " AND DATE(tanggal)='$tgl_filter'";  
}  

$query .= " ORDER BY tanggal DESC";  
$data = $conn->query($query);  

$kategori_list = $conn->query("SELECT DISTINCT id_kategori FROM pengaduan WHERE nisn='$nisn_user'");  
?>  


<!DOCTYPE html>  
<html lang="id">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Riwayat - SIPAS</title>  
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">  
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">  
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">  
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root{ --maroon:#800000; --maroon-gradient:linear-gradient(135deg,#800000 0%,#a52a2a 100%);}
        body{ font-family:'Plus Jakarta Sans',sans-serif; background:#f8f9fa; }
        .navbar{ background:var(--maroon-gradient); padding:16px 0; box-shadow:0 4px 15px rgba(0,0,0,0.1);}
        .navbar-brand{ font-weight:800; color:#fff!important; font-size:1.4rem;}
        .nav-link{ color:#fff!important; font-weight:600; font-size:.95rem;}
        .profile-circle{ width:38px; height:38px; object-fit:cover; border:2px solid rgba(255,255,255,.8);}
        .header-bg{ background:var(--maroon-gradient); height:260px; padding-top:60px; border-radius:0 0 50px 50px; color:white; text-align:center;}
        .filter-card{ background:#fff; border-radius:25px; margin-top:-100px; padding:30px; box-shadow:0 10px 30px rgba(0,0,0,0.05);}
        .card-history{ border-radius:25px; background:white; border:none; transition:.3s; box-shadow:0 5px 15px rgba(0,0,0,0.02); margin-bottom:20px;}
        .status-badge{ font-size:10px; padding:6px 14px; border-radius:50px; font-weight:700;}
        .btn-maroon{ background:var(--maroon-gradient); color:white!important; border-radius:12px; font-weight:700; border:none;}
        .img-preview{ width:100%; height:180px; object-fit:cover; border-radius:15px; margin-bottom:15px; cursor:pointer;}
        .box-tanggapan{ background:#fff5f5; border-left:4px solid var(--maroon); padding:15px; border-radius:12px; margin-top:15px;}
        .notif-admin-tanya { background: #fff3cd; border: 1px dashed #ffc107; color: #856404; padding: 12px; border-radius: 12px; font-size: 0.8rem; margin-top: 15px; display: flex; align-items: center; gap: 10px; }
        .preview-upload { width: 100%; height: 120px; object-fit: cover; border-radius: 10px; display: none; margin-bottom: 10px; border: 2px solid var(--maroon); }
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
            <img src="uploads/sipas.png" style="height:35px;margin-right:12px;">
            <span>SIPAS</span>
        </a>  
        <div class="d-flex align-items-center gap-4">
            <a class="nav-link" href="index.php">Beranda</a>  
            <a class="nav-link" href="riwayat.php">Riwayat</a>  
            <a href="profil.php">
                <?php if (!empty($user_data['foto'])): ?>  
                    <img src="img/<?= $user_data['foto']; ?>" class="rounded-circle profile-circle">  
                <?php else: ?>  
                    <div style="width:38px;height:38px;background:var(--maroon-gradient);color:white;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.8rem;">
                        <?= substr($user_data['nama'],0,1); ?>  
                    </div>  
                <?php endif; ?>  
            </a>  
        </div>  
    </div>  
</nav>  

<div class="header-bg">  
    <h2 class="fw-bold">Riwayat Laporan</h2>  
    <p class="opacity-75">Pantau status perbaikan fasilitas sekolah</p>  
</div>  

<div class="container mb-5">  
    <div class="filter-card mb-4">  
        <form method="GET" class="row g-3">  
            <div class="col-md-4">  
                <input type="text" name="keyword" class="form-control" placeholder="Cari lokasi atau deskripsi..." value="<?= htmlspecialchars($keyword) ?>">  
            </div>  
            <div class="col-md-3">  
                <select name="kategori" class="form-select">  
                    <option value="">Semua Kategori</option>  
                    <?php while($k=$kategori_list->fetch_assoc()): ?>  
                        <option value="<?= $k['id_kategori'] ?>" <?= ($kategori_filter==$k['id_kategori'])?'selected':'' ?>>ID Kategori: <?= $k['id_kategori'] ?></option>  
                    <?php endwhile; ?>  
                </select>  
            </div>  
            <div class="col-md-3">  
                <input type="date" name="tanggal" class="form-control" value="<?= $tgl_filter ?>">  
            </div>  
            <div class="col-md-2">  
                <button class="btn btn-maroon w-100">Filter</button>  
            </div>  
        </form>  
    </div>  

    <div class="row">  
    <?php while($row=$data->fetch_assoc()): ?>  
        <div class="col-md-6">  
            <div class="card card-history p-4">  
                <div class="d-flex justify-content-between mb-2">  
                    <span class="status-badge bg-primary text-white"><?= $row['status'] ?></span>  
                    <small class="text-muted"><?= date('d M Y', strtotime($row['tanggal'])) ?></small>  
                </div>  

                <?php if(!empty($row['foto'])): ?>  
                    <small class="text-muted d-block mb-1">Kondisi Awal:</small>
                    <img src="uploads/<?= $row['foto'] ?>" class="img-preview" onclick="window.open(this.src)">  
                <?php endif; ?>  

                <h5 class="fw-bold"><?= htmlspecialchars($row['lokasi']) ?></h5>  
                <p class="small text-muted mt-2"><?= nl2br(htmlspecialchars($row['deskripsi'])) ?></p>  

                <?php
                $idp = $row['id'];
                $q_tanggapan = $conn->query("SELECT * FROM tanggapan WHERE id_pengaduan='$idp' ORDER BY id_tanggapan DESC");
                
                $has_notif_tanya = false;
                $foto_sesudah = "";
                $tanggapan_admin_teks = "";

                while($t = $q_tanggapan->fetch_assoc()){
                    if(strpos(strtolower($t['tanggapan']), 'perbaiki') !== false){
                        $has_notif_tanya = true;
                    }
                    if(!empty($t['id_admin']) && empty($tanggapan_admin_teks)){
                        $tanggapan_admin_teks = $t['tanggapan'];
                    }
                    if(!empty($t['foto_bukti']) && empty($foto_sesudah)){
                        $foto_sesudah = $t['foto_bukti'];
                    }
                }

                if(!empty($tanggapan_admin_teks)): 
                ?>
                <div class="box-tanggapan">
                    <div class="fw-bold mb-1" style="font-size:0.85rem;"><i class="fa fa-user-shield me-1"></i> Respon Admin</div>
                    <div class="small text-dark"><?= htmlspecialchars($tanggapan_admin_teks) ?></div>
                    
                    <?php if(!empty($foto_sesudah)): ?>
                        <div class="mt-3">
                            <small class="text-success fw-bold d-block mb-1">Bukti Perbaikan (Kondisi Sesudah):</small>
                            <img src="uploads/<?= $foto_sesudah ?>" class="img-fluid rounded shadow-sm" style="max-height:150px; cursor:pointer;" onclick="window.open(this.src)">
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if($has_notif_tanya && $row['status'] != 'Selesai'): ?>
                <div class="notif-admin-tanya">
                    <i class="fa fa-bell fa-bounce"></i>
                    <span>Admin menunggu konfirmasi perbaikan dari Anda.</span>
                </div>

                <form method="POST" enctype="multipart/form-data" class="mt-3" onsubmit="return konfirmasiKirim(event, this);">
                    <input type="hidden" name="id_pengaduan" value="<?= $idp ?>">
                    <input type="hidden" name="proses_perbaikan" value="1">
                    <img id="preview-<?= $idp ?>" class="preview-upload">
                    <div class="input-group input-group-sm mb-2">
                        <input type="file" name="foto_bukti" id="file-<?= $idp ?>" accept="image/*" class="form-control" onchange="previewFile(<?= $idp ?>)" required>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" onclick="document.getElementById('file-<?= $idp ?>').click()">
                           <i class="fa fa-camera me-1"></i> Pilih Foto Bukti
                        </button>
                        <button type="submit" class="btn btn-maroon btn-sm flex-fill">
                           <i class="fa fa-check-circle me-1"></i> Kirim & Selesaikan
                        </button>
                    </div>
                </form>
                <?php endif; ?>

            </div>  
        </div>  
    <?php endwhile; ?>  
    </div>  
</div>  

<script>
// Validasi Konfirmasi sebelum Kirim
function konfirmasiKirim(event, form) {
    event.preventDefault(); 
    Swal.fire({
        title: 'Kirim Laporan?',
        text: "Laporan yang dikirim tidak dapat diubah kembali.",
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        cancelButtonColor: '#aaa',
        confirmButtonText: 'Ya, Kirim!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
}

// Preview File Gambar
function previewFile(id) {
    const file = document.getElementById('file-' + id).files[0];
    const preview = document.getElementById('preview-' + id);
    const reader = new FileReader();
    reader.onloadend = function () {
        preview.src = reader.result;
        preview.style.display = "block";
    }
    if (file) { reader.readAsDataURL(file); } 
    else { preview.src = ""; preview.style.display = "none"; }
}

// Alert Berhasil setelah proses PHP selesai
<?php if ($berhasil): ?>
Swal.fire({
    title: 'Berhasil!',
    text: 'Bukti perbaikan telah berhasil dikirim.',
    icon: 'success',
    confirmButtonColor: '#800000'
}).then(() => {
    window.location = 'riwayat.php';
});
<?php endif; ?>
</script>
<!-- FOOTER -->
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
</body>
</html>