<?php
// Memulai session untuk menyimpan pesan sukses
session_start(); 
include 'includes/db_connect.php'; // Koneksi database PDO

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Ambil dan bersihkan data input
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    // Validasi Sisi Server
    if (empty($nama_lengkap) || empty($username) || empty($email) || empty($password) || empty($konfirmasi_password)) {
        $error = 'Semua field wajib diisi.';
    } elseif ($password !== $konfirmasi_password) {
        // 💥 PERUBAHAN: Pesan error khusus untuk konfirmasi password
        $error = 'Password dan Konfirmasi Password tidak cocok.'; 
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        // Validasi duplikasi dan insert Transaksional
        try {
            // Cek duplikasi username atau email
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM akun WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetchColumn() > 0) {
                $error = 'Username atau Email sudah terdaftar.';
            } else {
                // Mulai transaksi database
                $pdo->beginTransaction();
                
                // Hash password untuk keamanan
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // 2. Insert ke tabel akun
                $stmt = $pdo->prepare("INSERT INTO akun (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password]);
                $id_akun = $pdo->lastInsertId();

                // 3. Insert ke tabel pengguna (sebagai role default)
                $stmt = $pdo->prepare("INSERT INTO pengguna (id_akun, nama_pengguna) VALUES (?, ?)");
                $stmt->execute([$id_akun, $nama_lengkap]);

                // Commit perubahan jika semua query sukses
                $pdo->commit();
                
                // 4. Simpan pesan sukses ke session & Redirect
                $_SESSION['registration_success'] = 'Akun berhasil dibuat! Silakan Login.';
                header('Location: login.php');
                exit; 
            }
        } catch (PDOException $e) {
            // Rollback jika ada error saat transaksi
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Registrasi gagal karena kesalahan server.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Layanan Kesehatan Mental</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="bg-light d-flex vh-100 align-items-center justify-content-center"> 
    <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-5"> 
        <div class="login-form">

        <h1 class="text-primary-blue text-center">Register</h1>
        <p class="text-secondary-light text-center">Mari kenali dirimu lebih dalam</p>

        <form method="POST" name="registerForm" action="register.php">
            <div class="mb-3">
                <input type="text" class="form-control" name="nama_lengkap" placeholder="Nama Lengkap" required>
            </div>
            <div class="mb-3">
                <input type="text" class="form-control" name="username" placeholder="Username" required>
            </div>
            <div class="mb-3">
                <input type="email" class="form-control" name="email" placeholder="Email" required>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-4">
                        <input type="password" class="form-control" name="password" placeholder="Password" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-4">
                        <input type="password" class="form-control" name="konfirmasi_password" placeholder="Konfirmasi Password" required>
                    </div>
                </div>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-login-custom w-50">Register</button>
            </div>
        </form>

        <div class="mt-4 text-center">
            Sudah punya akun?
            <a href="login.php" class="text-primary-blue-link">Login</a>
        </div>

    </div>
</div>

<div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content text-center rounded-4 shadow-lg border-0">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-0 px-4">
                <i id="modalIcon" class="fas fa-check-circle fa-3x mb-3" style="color: #6D94C5;"></i>
                <h5 id="modalTitle" class="fw-bold">Status Aksi</h5>
                <p id="modalBodyText" class="text-muted small mb-3">Pesan akan ditampilkan di sini.</p>
                <button type="button" class="btn btn-sm btn-primary w-100" data-bs-dismiss="modal"
                    style="background-color: #6D94C5; border-color: #6D94C5;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>

<script>
    // Fungsi untuk menampilkan Modal Kustom
    function showStatusModal(isSuccess, title, message) {
        var icon = $('#modalIcon');
        // Warna biru untuk sukses (#6D94C5), Merah untuk error/gagal (#dc3545)
        var iconColor = isSuccess ? '#6D94C5' : '#dc3545';

        $('#modalTitle').text(title);
        $('#modalBodyText').text(message);

        // Ganti ikon
        if (isSuccess) {
            icon.removeClass('fa-exclamation-triangle').addClass('fa-check-circle');
        } else {
            icon.removeClass('fa-check-circle').addClass('fa-exclamation-triangle');
        }
        icon.css('color', iconColor);

        var myModal = new bootstrap.Modal(document.getElementById('statusModal'));
        myModal.show();
    }

    // Pemicu Modal saat dokumen siap (ready)
    $(document).ready(function() {
        <?php if (isset($error) && $error): ?>
            // Registrasi Gagal (Warna Merah)
            showStatusModal(false, 'Registrasi Gagal', '<?= str_replace(["\r", "\n"], '', htmlspecialchars($error)) ?>');
        <?php endif; ?>
    });
</script>

</body>

</html>