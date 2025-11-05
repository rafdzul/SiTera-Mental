<?php
$required_role = 'administrator'; 
include '../includes/db_connect.php';
include '../includes/check_auth.php'; 

// Mengambil dan memvalidasi ID artikel dari URL
$id_artikel = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Mengarahkan jika ID tidak ditemukan
if (!$id_artikel) {
    header('Location: kontenedukasi.php?error=' . urlencode('Artikel tidak ditemukan.'));
    exit();
}

// Menyusun query untuk mengambil detail artikel
$sql = "
    SELECT 
        id_artikel, 
        judul_artikel, 
        kategori, 
        isi,
        gambar, 
        sumber, 
        DATE(tanggal_diperbarui) AS tanggal_update
    FROM Artikel 
    WHERE id_artikel = :id_artikel
";

try {
    // Menyiapkan dan mengeksekusi statement SQL
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_artikel' => $id_artikel]);
    $artikel = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Menangani kesalahan database
    header('Location: kontenedukasi.php?error=' . urlencode('Kesalahan database saat mengambil detail artikel.'));
    exit();
}


// Memeriksa apakah artikel ditemukan
if (!$artikel) {
    // Mengarahkan jika data tidak ditemukan
    header('Location: kontenedukasi.php?error=' . urlencode('Artikel tidak ditemukan.'));
    exit();
}

// Menerapkan logika penghapusan artikel via POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id_to_delete = filter_input(INPUT_POST, 'id_artikel', FILTER_VALIDATE_INT);

    if ($id_to_delete && $id_to_delete == $artikel['id_artikel']) {

        // Memulai transaksi database
        $pdo->beginTransaction();
        try {
            // Memastikan menghapus artikel dari tabel favorit lebih dulu (Mencegah foreign key error)
            $stmt_fav = $pdo->prepare("DELETE FROM Artikel_Favorit WHERE id_artikel = ?");
            $stmt_fav->execute([$id_to_delete]);

            // Menghapus artikel dari tabel utama
            $stmt_del = $pdo->prepare("DELETE FROM Artikel WHERE id_artikel = ?");
            $stmt_del->execute([$id_to_delete]);

            // Meng-commit transaksi
            $pdo->commit();

            // Mengarahkan ke halaman daftar artikel dan menampilkan pesan sukses
            header('Location: kontenedukasi.php?status=success_delete');
            exit();
        } catch (PDOException $e) {
            // Membatalkan transaksi jika menemukan kesalahan
            $pdo->rollBack();
            // Mengarahkan ke halaman daftar artikel dan menampilkan pesan kesalahan
            header('Location: kontenedukasi.php?error=' . urlencode('Gagal menghapus artikel: ' . $e->getMessage()));
            exit();
        }
    } else {
        // Mengarahkan jika ID tidak valid
        header('Location: kontenedukasi.php?error=' . urlencode('ID artikel tidak valid untuk dihapus.'));
        exit();
    }
}

// Menetapkan judul halaman
$title = $artikel['judul_artikel'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Artikel: <?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #6D94C5;
        }

        .text-primary-blue {
            color: var(--primary-blue) !important;
        }
    </style>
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

            <article>
                <div class="d-flex align-items-center gap-3 mb-4">
                    <a href="kontenedukasi.php" class="btn btn-primary rounded-circle shadow-sm"
                        style="width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center; background-color: #6D94C5; border-color: #6D94C5;"
                        title="Kembali ke Daftar Artikel">
                        <i class="fas fa-arrow-left"></i>
                    </a>

                    <span class="btn btn-primary shadow-sm"
                        style="pointer-events: none; background-color: #6D94C5; border-color: #6D94C5; font-weight: 600;">
                        Kelola Artikel
                    </span>

                    <div class="ms-auto d-flex gap-2">
                        <a href="form_artikel.php?id=<?= $artikel['id_artikel'] ?>"
                            class="btn btn-primary d-flex align-items-center"
                            style="background-color: #6D94C5; border-color: #6D94C5;"
                            title="Mengedit Artikel">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                        <form id="delete-form" method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_artikel" value="<?= $artikel['id_artikel'] ?>">

                            <button type="submit"
                                class="btn btn-danger d-flex align-items-center"
                                title="Menghapus Artikel">
                                <i class="fas fa-trash-alt me-1"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>

                <h1 class="mb-3 fw-bold text-primary-black"><?= htmlspecialchars($artikel['judul_artikel']) ?></h1>

                <div class="mb-4 border-bottom pb-3">
                    <span
                        class="badge rounded-pill me-2"
                        style="background-color: #6D94C5 !important; color: white !important; font-size: 1.0rem !important;">
                        <?= htmlspecialchars($artikel['kategori']) ?>
                    </span>
                    <small class="text-muted">Diperbarui:
                        <?= htmlspecialchars($artikel['tanggal_update']) ?></small>
                </div>

                <?php if (!empty($artikel['gambar'])): ?>
                    <div class="mb-4 text-center">
                        <img src="<?= htmlspecialchars('../' . $artikel['gambar']) ?>" class="img-fluid rounded-3"
                            alt="<?= htmlspecialchars($artikel['judul_artikel']) ?>"
                            style="max-height: 400px; width: 100%; object-fit: cover;">
                    </div>
                <?php endif; ?>

                <section class="article-content mb-5" style="line-height: 1.8;">
                    <p><?= nl2br(htmlspecialchars($artikel['isi'])) ?></p>
                </section>

                <footer class="text-end border-top pt-3">
                    <p class="mb-0 text-muted">Sumber:
                        <?= !empty($artikel['sumber']) ? htmlspecialchars($artikel['sumber']) : 'Tidak disebutkan' ?>
                    </p>
                </footer>

            </article>
        </div>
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

    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content text-center rounded-4 shadow-lg border-0">
                <div class="modal-header border-0 pb-0">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-0 px-4">
                    <i class="fas fa-question-circle fa-3x mb-3 text-warning"></i>
                    <h5 class="fw-bold">Konfirmasi Penghapusan</h5>
                    <p class="text-muted small mb-3">Apakah yakin ingin menghapus artikel ini? Tindakan ini tidak dapat dibatalkan.</p>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary w-50" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-sm btn-danger w-50" id="confirmDeleteBtn">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mendefinisikan fungsi untuk menampilkan Modal Status
        function showStatusModal(isSuccess, title, message) {
            var icon = $('#statusModal #modalIcon');
            var btn = $('#statusModal').find('.btn-primary');
            var iconColor = isSuccess ? '#6D94C5' : '#dc3545';
            var iconClass = isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle';

            $('#statusModal #modalTitle').text(title);
            $('#statusModal #modalBodyText').text(message);

            // Menetapkan ikon dan warna berdasarkan status
            icon.removeClass().addClass('fas fa-3x mb-3').addClass(iconClass).css('color', iconColor);
            btn.css('background-color', iconColor).css('border-color', iconColor);

            // Menampilkan modal
            var myModal = new bootstrap.Modal(document.getElementById('statusModal'));
            myModal.show();
        }

        $(document).ready(function() {
            var deleteForm = $('#delete-form');
            
            // Mengganti konfirmasi default (alert) dengan Modal Konfirmasi Bootstrap
            deleteForm.on('submit', function(e) {
                e.preventDefault(); // Membatalkan pengiriman form bawaan
                var confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
                confirmModal.show();
            });
            
            // Menerapkan logika saat tombol 'Ya, Hapus' di modal konfirmasi diklik
            $('#confirmDeleteBtn').on('click', function() {
                // Menandai form sebagai sudah disubmit
                deleteForm.data('submitted', true);
                
                // Menutup modal konfirmasi
                var confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmModal'));
                confirmModal.hide();

                // Melanjutkan proses penghapusan (mengirim POST request)
                deleteForm.off('submit').submit(); 
            });
            
            // Mengelola logika saat modal konfirmasi ditutup/dibatalkan
            $('#confirmModal').on('hidden.bs.modal', function() {
                // Memeriksa apakah form belum ditandai sebagai disubmit (artinya aksi dibatalkan pengguna)
                if (!deleteForm.data('submitted')) {
                    // Menampilkan Modal Status untuk memberitahu pembatalan
                    showStatusModal(false, 'Pembatalan', 'Penghapusan dibatalkan.');
                }
                // Mereset flag setelah modal konfirmasi ditutup
                deleteForm.data('submitted', false); 
            });
        });
    </script>
</body>

</html>