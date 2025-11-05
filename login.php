<?php
session_start();
require_once 'includes/db_connect.php'; // Pastikan path benar

$error = '';
$registration_success = '';

// Pesan sukses dari proses registrasi
if (isset($_SESSION['registration_success'])) {
    $registration_success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

// Cek jika user sudah login
if (!empty($_SESSION['id_akun'])) {
    $role = $_SESSION['role'] ?? '';

    // Default halaman redirect berdasarkan role
    $redirect_pages = [
        'administrator' => 'kontenedukasi.php',
        'konselor'      => 'pelaporankasus.php',
        'mahasiswa'     => 'konseling.php'
    ];

    if (isset($redirect_pages[$role])) {
        header("Location: {$role}/{$redirect_pages[$role]}");
        exit;
    }
}

// Login handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Cek akun berdasarkan username atau email
    $stmt = $pdo->prepare(
        "SELECT id_akun, password FROM akun WHERE username = :user OR email = :user"
    );
    $stmt->execute(['user' => $username]);
    $akun = $stmt->fetch();

    if ($akun && password_verify($password, $akun['password'])) {
        $id_akun = $akun['id_akun'];
        $_SESSION['id_akun'] = $id_akun;

        $role_priority = ['administrator', 'konselor', 'mahasiswa'];

        foreach ($role_priority as $role_key) {
            $table = $role_key === 'mahasiswa' ? 'pengguna' : $role_key;

            $role_check = $pdo->prepare("SELECT 1 FROM $table WHERE id_akun = ?");
            $role_check->execute([$id_akun]);

            if ($role_check->fetch()) {
                $_SESSION['role'] = $role_key;

                $redirect_map = [
                    'administrator' => 'kontenedukasi.php',
                    'konselor'      => 'pelaporankasus.php',
                    'mahasiswa'     => 'konseling.php'
                ];

                header("Location: {$role_key}/{$redirect_map[$role_key]}");
                exit;
            }
        }

        $error = 'Tidak dapat menentukan peran pengguna. Hubungi administrator.';
        unset($_SESSION['id_akun']);

    } else {
        $error = 'Username atau password yang Anda masukkan tidak valid.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Layanan Kesehatan Mental</title>

    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="bg-light d-flex vh-100 align-items-center justify-content-center">
    <div class="col-12 col-sm-8 col-md-6 col-lg-4">
        <div class="login-form">

            <h1 class="text-primary-blue text-center">Login</h1>
            <p class="text-secondary-light text-center">Kami Senang Kamu Kembali</p>

            <form method="POST" name="loginForm" action="login.php">
                <div class="mb-4">
                    <input type="text" class="form-control" name="username" placeholder="Username" required>
                </div>

                <div class="mb-5">
                    <input type="password" class="form-control" name="password" placeholder="Password" required>
                </div>

                <button type="submit" class="btn btn-login-custom w-50">
                    Login
                </button>
            </form>

            <div class="mt-4 text-center">
                Belum punya akun?
                <a href="register.php" class="text-primary-blue-link">Register</a>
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
            <?php if ($registration_success): ?>
                // Sukses Registrasi (Warna Biru)
                showStatusModal(true, 'Registrasi Sukses!', '<?= str_replace(["\r", "\n"], '', htmlspecialchars($registration_success)) ?>');
            <?php endif; ?>

            <?php if ($error): ?>
                // Login Gagal (Warna Merah)
                showStatusModal(false, 'Login Gagal', '<?= str_replace(["\r", "\n"], '', htmlspecialchars($error)) ?>');
            <?php endif; ?>
        });
    </script>
</body>
</html>