<?php
$required_role = 'administrator';
include '../includes/db_connect.php';
include '../includes/check_auth.php';

$stmt = $pdo->prepare("SELECT nama_pengguna FROM Pengguna WHERE id_akun = ?");
$stmt->execute([$_SESSION['id_akun']]);
$user = $stmt->fetch();
$nama_user = $user['nama_pengguna'] ?? 'Administrator';

// Variabel untuk Filtering
$filter_kategori = $_GET['kategori'] ?? null;
// Mendefinisikan daftar kategori yang tersedia
$kategoris = ['Mental Health', 'Self Development', 'Stress Management', 'Healthy Habits']; 

$title = "Kelola Konten Edukasi"; // Judul default halaman

// Query dasar untuk mengambil data artikel
$sql = "
    SELECT K.id_artikel, K.judul_artikel, K.kategori, K.gambar, K.tanggal_diperbarui
    FROM Artikel K
";
$params = [];
$where_clauses = [];

// Menambahkan kondisi filter kategori ke query jika ada dan valid.
if ($filter_kategori && in_array($filter_kategori, $kategoris)) {
    $where_clauses[] = "K.kategori = :kategori";
    $params[':kategori'] = $filter_kategori;
    $title = "Kelola Konten Edukasi - " . htmlspecialchars($filter_kategori);
}

// Menggabungkan kondisi WHERE jika ada filter
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(' AND ', $where_clauses);
}

// Menambahkan klausa ORDER BY (diurutkan berdasarkan tanggal terbaru).
$sql .= " ORDER BY K.tanggal_diperbarui DESC";

// Mengeksekusi Query dan Penanganan Error
try {
    $stmt_artikel = $pdo->prepare($sql);
    // Menjalankan query yang sudah dibentuk dan mengambil hasilnya.
    $stmt_artikel->execute($params);
    $artikels = $stmt_artikel->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Menangani kesalahan database saat mengambil artikel.
    $artikels = [];
    $error_message = "Terjadi kesalahan database saat mengambil artikel.";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Konten Edukasi - Administrator</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body style="background-color: #f2f2f2;">

    <nav class="navbar navbar-expand-lg bg-white fixed-top shadow-sm border-bottom">
        <div class="container-fluid px-4">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between" id="navbarNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="kontenedukasi.php">Konten Edukasi</a></li>
                </ul>
                <ul class="navbar-nav align-items-center">
                    <a class="nav-link text-danger fw-semibold d-flex align-items-center" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container-fluid py-5" style="margin-top: 40px;">
        <div class="p-5 bg-white rounded shadow-sm">

            <div class="d-flex flex-wrap align-items-center gap-2 mb-4 border-bottom pb-3">

                <a href="kontenedukasi.php"
                    class="btn btn-sm filter-btn <?= (!$filter_kategori) ? 'active' : ''; ?>">
                    Semua Artikel
                </a>

                <?php foreach ($kategoris as $kategori) : ?>
                    <a href="?kategori=<?= urlencode($kategori); ?>"
                        class="btn btn-sm filter-btn <?= ($filter_kategori == $kategori) ? 'active' : ''; ?>">
                        <?= htmlspecialchars($kategori); ?>
                    </a>
                <?php endforeach; ?>

                <a href="form_artikel.php"
                    class="ms-auto btn btn-sm rounded-circle p-2 shadow-sm border-0"
                    style="background-color: #6D94C5; color: white; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;"
                    title="Tambah Artikel Baru">
                    <i class="fas fa-plus fa-lg"></i>
                </a>
            </div>
            <h3 class="fw-bold text-dark mb-4"><?= htmlspecialchars($title); ?></h3>

            <?php 
            // Menyimpan pesan error database ke session agar bisa ditampilkan oleh modal JS
            if (isset($error_message)) {
                $_SESSION['modal_error'] = $error_message;
            }
            ?>

            <?php if (empty($artikels)) : ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i> Belum ada artikel untuk kategori ini.
                </div>
            <?php else : ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mt-2">
                    <?php foreach ($artikels as $artikel) : ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm border-0 rounded-4 overflow-hidden">

                                <img src="<?= htmlspecialchars('../' . $artikel['gambar'] ?? '../assets/default-img.jpg'); ?>"
                                    class="card-img-top" alt="Artikel"
                                    style="height: 196px; object-fit: cover;">

                                <a href="detail_artikel.php?id=<?= $artikel['id_artikel']; ?>"</a>

                                <div class="card-body">
                                    <h5 class="fw-bold">
                                        <a href="detail_artikel.php?id=<?= $artikel['id_artikel']; ?>" class="text-dark text-decoration-none">
                                            <?= htmlspecialchars($artikel['judul_artikel']); ?>
                                        </a>
                                    </h5>

                                    <p class="small text-muted mt-2">
                                        <span class="fw-semibold"><?= htmlspecialchars($artikel['kategori']); ?></span> -
                                        <?= date('F d, Y', strtotime($artikel['tanggal_diperbarui'])); ?>
                                    </p>
                                    
                                    </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Menampilkan Modal Status
        function showStatusModal(isSuccess, title, message, redirectUrl) {
            var icon = $('#modalIcon');
            var btn = $('#statusModal').find('.btn-primary');
            var iconColor = isSuccess ? '#6D94C5' : '#dc3545';
            var iconClass = isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle';

            $('#modalTitle').text(title);
            $('#modalBodyText').text(message);

            // Mengganti ikon dan warna
            icon.removeClass().addClass('fas fa-3x mb-3').addClass(iconClass).css('color', iconColor);
            btn.css('background-color', iconColor).css('border-color', iconColor);

            var myModal = new bootstrap.Modal(document.getElementById('statusModal'));
            
            // Mengatur redirect jika diperlukan setelah modal ditutup
            if (redirectUrl) {
                $('#statusModal').off('hidden.bs.modal').on('hidden.bs.modal', function() {
                    // Redirect ke URL tanpa query string status/error
                    window.location.href = redirectUrl;
                });
            }
            
            myModal.show();
        }

        $(document).ready(function() {
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const message = urlParams.get('message');
            const error = urlParams.get('error');

            let isSuccess = false;
            let title = '';
            let body = '';
            let redirect = window.location.pathname; 

            // Memeriksa status sukses dari form_artikel atau detail_artikel
            if (status) {
                isSuccess = true;
                title = 'Berhasil!';
                
                if (status === 'success_delete') {
                    body = 'Artikel berhasil dihapus.';
                } else if (status === 'success' && message) {
                    // Decode URL message (dari form_artikel.php)
                    body = decodeURIComponent(message).replace(/\+/g, ' '); 
                }      
                if (body) {
                    if (urlParams.get('kategori')) {
                        redirect = redirect + '?kategori=' + urlParams.get('kategori');
                    }
                    showStatusModal(isSuccess, title, body, redirect);
                }
            // Memeriksa error dari form_artikel atau detail_artikel
            } else if (error) {
                isSuccess = false;
                title = 'Gagal!';
                body = decodeURIComponent(error).replace(/\+/g, ' '); 
                if (urlParams.get('kategori')) {
                    redirect = redirect + '?kategori=' + urlParams.get('kategori');
                }
                showStatusModal(isSuccess, title, body, redirect);
            }
          
        });
    </script>
</body>

</html>