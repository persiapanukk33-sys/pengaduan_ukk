<?php
session_start();
include "koneksi.php";

$error = "";

if(isset($_POST['login'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Query mencari admin berdasarkan email & password
    $query = mysqli_query($conn, "SELECT * FROM admin WHERE email='$email' AND password='$password'");
    $data = mysqli_fetch_assoc($query);

    if($data){
        // Perbaikan: Menyimpan data ke dalam array session 'admin' agar sinkron dengan halaman lain
        $_SESSION['admin'] = [
            'id_admin' => $data['id_admin'],
            'email'    => $data['email']
        ];

        // Log Aktivitas
        if(function_exists('tambah_log')){
            // Mengirimkan $data['id_admin'] agar kolom id_admin di database terisi (tidak NULL)
            tambah_log($conn, "Login Admin", "Admin $email masuk ke sistem", $data['id_admin']);
        }

        header("Location: dashboard_admin.php");
        exit;
    } else {
        $error = "Email atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login Admin | SIPAS SEKOLAH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{ --maroon: #800000; }
        body{ background: #fdfafb; font-family: 'Poppins', sans-serif; }
        .card{ border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .btn-maroon{ background: var(--maroon); color: white; border-radius: 25px; padding: 10px; font-weight: 600; width: 100%; border: none; }
        .btn-maroon:hover{ background: #a52a2a; color: white; }
    </style>
</head>
<body class="vh-100 d-flex align-items-center">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card p-4">
                <h3 class="text-center mb-4 fw-bold" style="color: var(--maroon);">Login Admin</h3>
                <?php if($error): ?>
                    <div class="alert alert-danger py-2 small text-center"><?= $error ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="small fw-bold">Email</label>
                        <input type="email" name="email" class="form-control rounded-pill" required>
                    </div>
                    <div class="mb-4">
                        <label class="small fw-bold">Password</label>
                        <input type="password" name="password" class="form-control rounded-pill" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-maroon">Masuk</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>