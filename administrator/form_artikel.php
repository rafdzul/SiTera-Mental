<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$required_role = 'administrator';
include '../includes/db_connect.php';
include '../includes/check_auth.php';

// Menginisialisasi dan Mengambil Data
$id_artikel = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$is_edit = $id_artikel > 0;
$kategoris = ['Mental Health', 'Self Development', 'Stress Management', 'Healthy Habits'];
$judul_halaman = $is_edit ? "Mengedit Konten" : "Menambah Konten";
$errors = [];
$success_message = '';

// Menginisialisasi data form
$data = [
    'judul' => '',
    'kategori' => '',
    'sumber' => '',
    'gambar' => '',
    'gambar_baru' => '',
    'isi' => ''
];

// Mengambil data dari database (Jika mode Edit)
if ($is_edit) {
    $stmt = $pdo->prepare("SELECT judul_artikel, kategori, sumber, gambar, isi FROM Artikel WHERE id_artikel = ?");
    $stmt->execute([$id_artikel]);
    $artikel = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($artikel) {
        $data['judul'] = $artikel['judul_artikel'];
        $data['kategori'] = $artikel['kategori'];
        $data['sumber'] = $artikel['sumber'];
        $data['gambar'] = $artikel['gambar'];
        $data['isi'] = $artikel['isi'];
    } else {
        // Mengarahkan jika artikel tidak ditemukan
        header('Location: kontenedukasi.php?error=' . urlencode('Artikel tidak ditemukan.'));
        exit();
    }
}

// Memproses Logika Penanganan POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Memproses Submission Lengkap

    // Mengambil dan mensanitasi data form
    $data['judul'] = trim(filter_input(INPUT_POST, 'judul', FILTER_SANITIZE_SPECIAL_CHARS));
    $data['kategori'] = filter_input(INPUT_POST, 'kategori', FILTER_SANITIZE_SPECIAL_CHARS);
    $data['sumber'] = trim(filter_input(INPUT_POST, 'sumber', FILTER_SANITIZE_SPECIAL_CHARS));
    $data['gambar'] = filter_input(INPUT_POST, 'gambar', FILTER_SANITIZE_URL); 
    $data['gambar_baru'] = ''; 
    $data['isi'] = trim($_POST['isi_konten']);

    // Melakukan Validasi Dasar
    if (empty($data['judul'])) $errors[] = "Judul Konten wajib diisi.";
    if (empty($data['kategori']) || !in_array($data['kategori'], $kategoris)) $errors[] = "Kategori tidak valid.";
    if (empty($data['isi'])) $errors[] = "Isi Konten wajib diisi."; 
    if (empty($data['sumber'])) $errors[] = "Sumber wajib diisi.";

    // Menangani Gambar (Mengunggah)
    if (!empty($_FILES['foto_sampul']['name']) && $_FILES['foto_sampul']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = '../assets/images/artikel/'; 
        // Memastikan direktori unggah tersedia
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        $file_ext = strtolower(pathinfo($_FILES['foto_sampul']['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($file_ext, $allowed_ext)) {
            $errors[] = "Ekstensi file tidak didukung. Harap menggunakan JPG, PNG, atau WEBP.";
        } elseif ($_FILES['foto_sampul']['size'] > 5 * 1024 * 1024) { 
            $errors[] = "Mengunggah file terlalu besar. Maksimal 5MB.";
        } else {
            $new_filename = 'artikel_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            $web_path = 'assets/images/artikel/' . $new_filename; 

            // Memindahkan file yang diunggah
            if (move_uploaded_file($_FILES['foto_sampul']['tmp_name'], $upload_path)) {
                $data['gambar_baru'] = $web_path; // Menyimpan path baru
            } else {
                $errors[] = "Gagal memindahkan file foto sampul. Memeriksa izin folder.";
            }
        }
    } else if (!$is_edit && empty($data['gambar'])) {
           $errors[] = "Mengupload Foto Sampul wajib untuk artikel baru.";
    }


    // Melakukan penyimpanan jika tidak ada error
    if (empty($errors)) {
        try {
            // Menentukan path gambar yang akan disimpan (Gambar Baru > Gambar Lama)
            $final_gambar = !empty($data['gambar_baru']) ? $data['gambar_baru'] : $data['gambar'];

            // Menerapkan Logika Penghapusan File Lama
            if ($is_edit && !empty($data['gambar']) && !empty($data['gambar_baru']) && ($data['gambar'] !== $data['gambar_baru'])) {
                $file_to_delete = '../' . $data['gambar'];
                // Memeriksa apakah file lama ada sebelum menghapus
                if (file_exists($file_to_delete)) {
                    @unlink($file_to_delete); // Menghapus file fisik
                }
            }

            if ($is_edit) {
                // Memperbarui data ke Database
                $sql = "UPDATE Artikel SET judul_artikel=?, kategori=?, sumber=?, gambar=?, isi=?, tanggal_diperbarui=NOW() WHERE id_artikel=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$data['judul'], $data['kategori'], $data['sumber'], $final_gambar, $data['isi'], $id_artikel]);
                $success_message = "Artikel berhasil diperbarui!";
            } else {
                // Menyisipkan data baru ke Database
                $sql = "INSERT INTO Artikel (judul_artikel, kategori, sumber, gambar, isi, tanggal_diperbarui) VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$data['judul'], $data['kategori'], $data['sumber'], $final_gambar, $data['isi']]);
                $success_message = "Artikel baru berhasil ditambahkan!";
            }

            // Mengarahkan dengan pesan sukses
            header('Location: kontenedukasi.php?status=success&message=' . urlencode($success_message));
            exit();
        } catch (PDOException $e) {
            // Menangani kegagalan menyimpan data ke database
            $errors[] = "Gagal menyimpan data ke database. Error: " . $e->getMessage();
            if (!empty($data['gambar_baru']) && file_exists('../' . $data['gambar_baru'])) {
                @unlink('../' . $data['gambar_baru']);
                $data['gambar_baru'] = '';
            }
        }
    } else {
        // Membersihkan: Menghapus gambar baru jika gagal validasi
        if (!empty($data['gambar_baru']) && file_exists('../' . $data['gambar_baru'])) {
            @unlink('../' . $data['gambar_baru']);
            $data['gambar_baru'] = '';
        }
    }
}

// Menentukan gambar yang akan ditampilkan
$display_gambar = !empty($data['gambar_baru']) ? $data['gambar_baru'] : $data['gambar'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_halaman) ?> - Administrator</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .btn-custom-blue {
            background-color: #6D94C5;
            border-color: #6D94C5;
            color: white;
            font-weight: 600;
        }

        .btn-custom-blue:hover {
            background-color: #5D7EB2;
            border-color: #5D7EB2;
            color: white;
        }

        .btn-success-custom {
            background-color: #5cb85c;
            border-color: #5cb85c;
            color: white;
            font-weight: 600;
        }

        .btn-success-custom:hover {
            background-color: #4cae4c;
            border-color: #4cae4c;
        }

        .btn-header-nonactive {
            pointer-events: none;
            background-color: #5D7EB2;
            border-color: #5D7EB2;
            color: white;
            font-weight: 600;
        }

        .placeholder-box {
            min-height: 20px;
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 0.5rem;
            padding: 1rem;
            flex-shrink: 0; 
        }

        .placeholder-box .form-control,
        .placeholder-box .form-select {
            border: 1px solid #ddd;
            box-shadow: none;
            background-color: white;
            padding: 10px 15px;
        }

        #isi_konten {
            text-align: left !important; 
        }

        .btn-back-circle {
            width: 40px; 
            height: 40px; 
            display: inline-flex; 
            align-items: center; 
            justify-content: center;
            padding: 0;
        }

        .row.g-5 {
            display: flex; 
            flex-wrap: wrap; 
            align-items: stretch; 
        }
    
        .row.g-5 > .col-md-6 {
            display: flex;
            flex-direction: column; 
        }

        .flex-grow-1 {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .flex-grow-1 .form-control,
        .flex-grow-1 .form-select {
            height: 100%;
        }

        .upload-area {
            position: relative;
            min-height: 200px; 
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 2px dashed #ccc; 
            border-radius: 10px;
            overflow: hidden; 
            flex-grow: 1; 
            padding: 1rem;
            transition: all 0.3s ease; 
        }

        .upload-area.has-image {
            border: 1px solid #ddd; 
            padding: 0.5rem;
            min-height: auto;
        }

        .upload-area .overlay-upload-btn {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(0, 0, 0, 0.4); 
            color: white;
            font-size: 1.25rem;
            font-weight: bold;
            cursor: pointer;
            opacity: 0; 
            transition: opacity 0.3s ease;
            border-radius: 10px;
        }

        .upload-area:hover .overlay-upload-btn,
        .upload-area.has-image .overlay-upload-btn {
            opacity: 1; 
            background-color: rgba(0, 0, 0, 0.2); 
            color: black;
            font-size: 0.9rem;
        }

        .upload-area .overlay-upload-btn:hover {
            background-color: rgba(0, 0, 0, 0.4); 
        }

        .upload-area .preview-image {
            max-width: 100%;
            max-height: 180px; 
            object-fit: contain; 
            display: block;
            border-radius: 8px;
        }

        .upload-area .placeholder-text {
            color: #888;
            font-size: 0.9rem;
            text-align: center;
        }
    </style>
</head>

<body style="background-color: #f7f7f7;">
    <nav class="navbar navbar-expand-lg bg-white fixed-top shadow-sm border-bottom">
        <div class="container-fluid px-4">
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

            <form method="POST" enctype="multipart/form-data" action="form_artikel.php<?= $is_edit ? '?id=' . $id_artikel : '' ?>">

                <div class="d-flex align-items-center gap-3 mb-5">
                    <a href="kontenedukasi.php" class="btn btn-custom-blue rounded-circle shadow-sm btn-back-circle"
                        title="Kembali">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <button type="button" class="btn btn-custom-blue shadow-sm btn-header-nonactive">
                        <?= $judul_halaman ?>
                    </button>
                </div>

                <div class="row g-5">
                    <div class="col-md-6">
                        <label for="judul" class="form-label fw-bold mb-1">Judul Konten</label>
                        <div class="placeholder-box p-0 mb-2">
                            <input type="text" class="form-control border-0" id="judul" name="judul"
                                value="<?= htmlspecialchars($data['judul']) ?>"
                                placeholder="Judul artikel" required>
                        </div>

                        <label for="kategori" class="form-label fw-bold mb-1">Kategori</label>
                        <div class="placeholder-box p-0 mb-2">
                            <select class="form-select border-0" id="kategori" name="kategori" required>
                                <option value="" disabled selected>Pilih Kategori</option>
                                <?php foreach ($kategoris as $kat) : ?>
                                    <option value="<?= $kat ?>"
                                        <?= $data['kategori'] == $kat ? 'selected' : '' ?>>
                                        <?= $kat ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <label for="sumber" class="form-label fw-bold mb-1">Sumber</label>
                        <div class="placeholder-box p-0"> 
                            <input type="text" class="form-control border-0" id="sumber" name="sumber"
                                value="<?= htmlspecialchars($data['sumber']) ?>"
                                placeholder="Sumber artikel" required>
                        </div>

                        <input type="hidden" name="gambar" value="<?= htmlspecialchars($data['gambar']) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold mb-1">Foto Sampul</label>
                        <div id="uploadArea" class="upload-area <?= !empty($display_gambar) ? 'has-image' : '' ?>">
                            
                            <img id="previewImage" class="preview-image" 
                                src="<?= !empty($display_gambar) ? htmlspecialchars('../' . $display_gambar) : '' ?>" 
                                alt="Pratinjau Foto" 
                                style="<?= !empty($display_gambar) ? 'display: block;' : 'display: none;' ?>">
                            
                            <p id="placeholderText" class="placeholder-text mt-3" 
                                style="<?= !empty($display_gambar) ? 'display: none;' : 'display: block;' ?>">
                                Tidak ada foto sampul. Klik untuk mengunggah.
                            </p>
                            
                            <label for="foto_sampul" class="overlay-upload-btn">
                                <i class="fas fa-upload me-2"></i> Mengunggah Foto
                            </label>
                            
                            <input type="file" class="form-control d-none" id="foto_sampul" name="foto_sampul" accept="image/*">
                        </div>
                    </div>

                    <div class="col-12 mt-6">
                        <label for="isi_konten" class="form-label fw-bold mb-3">Isi Konten</label>
                        <div class="mb-4 placeholder-box p-0">
                            <textarea class="form-control" id="isi_konten" name="isi_konten" rows="10"
                                placeholder="Menuliskan isi artikel edukasi di sini..." required
                                style="border: none; box-shadow: none; background-color: transparent;"><?= htmlspecialchars($data['isi']) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-2">
                    <button type="submit" class="btn btn-success-custom">
                        Simpan Konten
                    </button>
                </div>
            </form>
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
        // Mendefinisikan fungsi untuk menampilkan modal notifikasi kustom
        function showStatusModal(isSuccess, title, message) {
            var icon = $('#statusModal #modalIcon');
            var btn = $('#statusModal').find('.btn-primary');
            var iconColor = isSuccess ? '#6D94C5' : '#dc3545';
            var iconClass = isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle';

            $('#statusModal #modalTitle').text(title);
            $('#statusModal #modalBodyText').html(message); 

            icon.removeClass().addClass('fas fa-3x mb-3').addClass(iconClass).css('color', iconColor);
            btn.css('background-color', iconColor).css('border-color', iconColor);

            var myModal = new bootstrap.Modal(document.getElementById('statusModal'));
            myModal.show();
        }

        $(document).ready(function() {
            // Menampilkan modal error jika menemukan error dari PHP setelah submit
            <?php if (!empty($errors)): 
                $error_list = "Membutuhkan informasi yang lengkap.<br><ul>";
                foreach ($errors as $error) {
                    $error_list .= "<li>" . htmlspecialchars($error) . "</li>";
                }
                $error_list .= "</ul>";
            ?>
                showStatusModal(false, 'Input Tidak Valid', '<?= str_replace(["\r", "\n"], '', $error_list) ?>');
            <?php endif; ?>

            // Menerapkan Logika pratinjau gambar dan modal mengunggah sukses
            $('#foto_sampul').on('change', function(event) {
                if (event.target.files && event.target.files[0]) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $('#previewImage').attr('src', e.target.result).show();
                        $('#placeholderText').hide();
                        $('#uploadArea').addClass('has-image');
                        
                        // Menampilkan modal sukses segera setelah gambar dipilih (mensimulasikan unggahan)
                        showStatusModal(true, 'Mengunggah Berhasil!', 'Berhasil mengunggah foto');
                    }
                    reader.readAsDataURL(event.target.files[0]);
                } else {
                    // Mengelola Logika jika input file dibatalkan
                    if ($('#previewImage').attr('src') === '') {
                        $('#previewImage').hide();
                        $('#placeholderText').show();
                        $('#uploadArea').removeClass('has-image');
                    }
                }
            });

            // Menginisialisasi tampilan saat halaman dimuat
            if ($('#previewImage').attr('src')) {
                $('#uploadArea').addClass('has-image');
                $('#placeholderText').hide();
                $('#previewImage').show();
            } else {
                $('#uploadArea').removeClass('has-image');
                $('#placeholderText').show();
                $('#previewImage').hide();
            }
        });
    </script>
</body>

</html>