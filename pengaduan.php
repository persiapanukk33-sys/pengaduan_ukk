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

$message = '';
$status_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nisn = isset($user_data['nisn']) ? $user_data['nisn'] : '';
    $kelas = $user_data['kelas'];
    $jurusan = $user_data['jurusan'];

    $nama_pelapor = isset($_POST['is_anonim']) ? "Siswa Anonim" : $user_data['nama'];
    $id_kategori = isset($_POST['id_kategori']) ? intval($_POST['id_kategori']) : 0;
    $lokasi = $conn->real_escape_string($_POST['lokasi']);
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);

    $target_dir = "uploads/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if (!empty($_FILES['foto']['name'])) {

        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $newName = "LAPOR_" . time() . "_" . rand(100,999) . "." . $file_ext;

        if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_dir . $newName)) {

            $stmt = $conn->prepare("INSERT INTO pengaduan 
            (id_user, nama, nisn, kelas, jurusan, id_kategori, lokasi, deskripsi, foto, status, tanggal) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu', NOW())");

            $stmt->bind_param(
                "issssisss",
                $id_user,
                $nama_pelapor,
                $nisn,
                $kelas,
                $jurusan,
                $id_kategori,
                $lokasi,
                $deskripsi,
                $newName
            );

            if ($stmt->execute()) {
                // ================== PERBAIKAN LOG AKTIVITAS ==================
                $id_pengaduan_baru = $conn->insert_id; // Ambil ID pengaduan yang baru masuk
                $nama_log   = $conn->real_escape_string($nama_pelapor);
                $lokasi_log = $conn->real_escape_string($lokasi);

                $aksi = "Tambah Pengaduan";
                $detail = "User ($nama_log) mengirim pengaduan baru di lokasi: $lokasi_log";
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $waktu = date('Y-m-d H:i:s');

                // Query Log mencakup id_user, id_pengaduan, dan id_kategori
                $conn->query("INSERT INTO log_aktivitas (aksi, detail, id_user, id_pengaduan, id_kategori, ip_address, waktu) 
                              VALUES ('$aksi', '$detail', '$id_user', '$id_pengaduan_baru', '$id_kategori', '$ip_address', '$waktu')");
                // ===========================================================

                $message = "Laporan berhasil terkirim!";
                $status_type = "success";

            } else {
                $message = "Error Database: " . $conn->error;
                $status_type = "error";
            }

        } else {
            $message = "Gagal mengunggah foto.";
            $status_type = "error";
        }

    } else {
        $message = "Foto bukti wajib diunggah.";
        $status_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pengaduan - SIPAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --maroon:#800000; --maroon-gradient:linear-gradient(135deg,#800000 0%,#a52a2a 100%); }
        body{ font-family:'Plus Jakarta Sans',sans-serif; background:#f8f9fa; color:#2d3436; }
        .navbar{ background:var(--maroon-gradient); padding:16px 0; box-shadow:0 4px 15px rgba(0,0,0,0.1); }
        .navbar-brand{ font-weight:800; color:#ffffff !important; font-size:1.4rem; }
        .nav-link{ color:#ffffff !important; font-weight:600; font-size:0.95rem; }
        .header-bg{ background:var(--maroon-gradient); height:260px; padding-top:60px; border-radius:0 0 50px 50px; color:white; text-align:center; }
        .card-main{ background:#ffffff; border:none; border-radius:30px; box-shadow:0 20px 40px rgba(0,0,0,0.05); margin-top:-100px; padding:40px; }
        .user-box{ background:#fdf2f2; border-radius:18px; padding:18px; display:flex; align-items:center; gap:15px; margin-bottom:30px; }
        .avatar-box{ width:50px; height:50px; background:var(--maroon-gradient); color:white; border-radius:14px; display:flex; align-items:center; justify-content:center; font-weight:700; }
        .form-label{ font-size:0.8rem; text-transform:uppercase; font-weight:800; color:#95a5a6; margin-bottom:8px; }
        .form-control, .form-select{ border-radius:12px; padding:12px 16px; border:2px solid #f1f2f6; background:#fcfcfc; }
        .upload-container{ border:2px dashed #dcdde1; border-radius:18px; padding:35px; text-align:center; cursor:pointer; background:#fbfbfc; position: relative; overflow: hidden; }
        .btn-submit{ background:var(--maroon-gradient); color:white !important; border:none; border-radius:15px; padding:15px; font-weight:700; transition: 0.3s; cursor: pointer; }
        .btn-submit:hover{ transform: translateY(-3px); box-shadow: 0 10px 20px rgba(128,0,0,0.2); }
        .profile-circle{ width:38px; height:38px; object-fit:cover; border:2px solid rgba(255,255,255,0.8); }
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
                    <div class="avatar-box" style="width:38px;height:38px;font-size:0.8rem;border-radius:10px;">
                        <?= substr($user_data['nama'],0,1); ?>
                    </div>
                <?php endif; ?>
            </a>
        </div>
    </div>
</nav>

<div class="header-bg">
    <h2 class="fw-bold">Buat Pengaduan</h2>
    <p class="opacity-75">Sampaikan keluhanmu dengan cepat dan mudah</p>
</div>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card-main">
                <div class="user-box">
                    <div class="avatar-box text-uppercase"><?= substr($user_data['nama'],0,1); ?></div>
                    <div>
                        <h6 class="mb-0 fw-bold"><?= $user_data['nama'] ?></h6>
                        <small class="text-muted"><?= $user_data['kelas']?> • <?= $user_data['jurusan']?></small>
                    </div>
                </div>

                <form id="laporForm" method="POST" enctype="multipart/form-data">
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" name="is_anonim" id="anonSwitch">
                        <label class="form-check-label text-muted fw-bold" for="anonSwitch" style="font-size:0.85rem;">LAPOR SEBAGAI ANONIM</label>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                         <select class="form-select" name="id_kategori" id="katInput" required>
    <option value="">Pilih Kategori</option>
    <?php
    $kat = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
    while($k = $kat->fetch_assoc()){
        echo "<option value='".$k['id']."'>".$k['nama_kategori']."</option>";
    }
    ?>
</select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="lokasi" id="lokInput" class="form-control" placeholder="Lokasi spesifik..." required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Deskripsi Masalah</label>
                        <textarea name="deskripsi" id="deskInput" class="form-control" rows="4" placeholder="Jelaskan apa yang perlu diperbaiki..." required></textarea>
                    </div>

                    <div class="mb-5">
                        <label class="form-label">Bukti Foto</label>
                        <div class="upload-container" id="uploadArea">
                            <div id="placeholder-content" onclick="document.getElementById('fotoInput').click();">
                                <i class="fa-solid fa-image fa-2xl mb-3 text-muted"></i>
                                <p class="mb-0 small text-muted fw-bold">KLIK UNTUK UNGGAH FOTO</p>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="event.stopPropagation(); openCamera()">
                                    <i class="fa-solid fa-camera"></i> Gunakan Kamera
                                </button>
                            </div>
                            <img id="imagePreview" style="width:100%;max-height:250px;object-fit:contain;display:none;border-radius:12px;" onclick="document.getElementById('fotoInput').click();">
                            <video id="camera" autoplay playsinline style="width:100%;max-height:250px;display:none;border-radius:12px;"></video>
                            <div id="cameraControls" style="display:none;">
                                <button type="button" class="btn btn-danger mt-3" onclick="capturePhoto()"><i class="fa-solid fa-camera"></i> Ambil Foto</button>
                                <button type="button" class="btn btn-secondary mt-3" onclick="stopCamera()">Batal</button>
                            </div>
                        </div>
                        <input type="file" name="foto" id="fotoInput" class="d-none" accept="image/*">
                        <canvas id="canvas" style="display:none;"></canvas>
                    </div>

                    <button type="button" id="btnSubmitFake" class="btn btn-submit w-100">KIRIM LAPORAN SEKARANG</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Logic Foto/Kamera (Sama seperti kode awal Anda)
const fotoInput = document.getElementById('fotoInput');
const imagePreview = document.getElementById('imagePreview');
const placeholder = document.getElementById('placeholder-content');
const camera = document.getElementById("camera");
const canvas = document.getElementById("canvas");
const cameraControls = document.getElementById("cameraControls");
let streamInstance = null;

fotoInput.onchange = evt => {
    const [file] = fotoInput.files;
    if (file) {
        imagePreview.src = URL.createObjectURL(file);
        imagePreview.style.display = 'block';
        placeholder.style.display = 'none';
        stopCamera();
    }
}

function openCamera() {
    imagePreview.style.display = 'none'; placeholder.style.display = 'none';
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } }).then(stream => {
        streamInstance = stream; camera.srcObject = stream; camera.style.display = "block"; cameraControls.style.display = "block";
    }).catch(err => { alert("Akses kamera ditolak."); placeholder.style.display = 'block'; });
}

function capturePhoto() {
    const context = canvas.getContext("2d"); canvas.width = camera.videoWidth; canvas.height = camera.videoHeight;
    context.drawImage(camera, 0, 0); const dataURL = canvas.toDataURL("image/png");
    imagePreview.src = dataURL; imagePreview.style.display = "block"; stopCamera();
    fetch(dataURL).then(res => res.blob()).then(blob => {
        const file = new File([blob], "capture.png", { type: "image/png" });
        const container = new DataTransfer(); container.items.add(file); fotoInput.files = container.files;
    });
}

function stopCamera() {
    if (streamInstance) { streamInstance.getTracks().forEach(t => t.stop()); streamInstance = null; }
    camera.style.display = "none"; cameraControls.style.display = "none";
    if (imagePreview.style.display === 'none') { placeholder.style.display = 'block'; }
}

// Logic Validasi & Konfirmasi
document.getElementById('btnSubmitFake').addEventListener('click', function() {
    const kat = document.getElementById('katInput').value;
    const lok = document.getElementById('lokInput').value;
    const desk = document.getElementById('deskInput').value;

    if(!kat || !lok || !desk || fotoInput.files.length === 0) {
        Swal.fire({ icon: 'error', title: 'Oops...', text: 'Semua data dan foto wajib diisi!', confirmButtonColor: '#800000' });
        return;
    }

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
        if (result.isConfirmed) { document.getElementById('laporForm').submit(); }
    });
});

// Handling Result dari PHP
<?php if($message): ?>
    Swal.fire({
        icon: '<?= $status_type ?>',
        title: '<?= $status_type == "success" ? "Berhasil!" : "Gagal!" ?>',
        text: '<?= $message ?>',
        confirmButtonColor: '#800000'
    });
<?php endif; ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>