<?php
// 1. Setup Keamanan dan Koneksi
// Mulai sesi jika belum (penting untuk check_auth)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$required_role = 'mahasiswa';
include '../includes/db_connect.php'; // Koneksi PDO
include '../includes/check_auth.php'; // Pastikan hanya mahasiswa yang login

// 2. Hanya proses jika method-nya POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 3. Ambil dan Validasi Data (Server-side)
    $id_pengguna = $_POST['id_pengguna'] ?? 0;
    $tanggal_emosi = $_POST['tanggal_emosi'] ?? '';
    $jenis_emosi = $_POST['jenis_emosi'] ?? '';
    $catatan_emosi = trim($_POST['catatan_emosi'] ?? '');

    // Validasi dasar: Semua wajib diisi (Sesuai permintaan)
    if (empty($id_pengguna) || empty($tanggal_emosi) || empty($jenis_emosi) || empty($catatan_emosi)) {
        header('Location: moodtracker.php?error=validation');
        exit;
    }

    // Validasi panjang catatan (Sesuai permintaan)
    if (strlen($catatan_emosi) > 200) {
        header('Location: moodtracker.php?error=validation');
        exit;
    }

    // 4. Validasi Sesuai Modul (PSPEC): "Setiap pengguna hanya dapat menginput satu data emosi per hari."
    try {
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM Input_Emosi WHERE id_pengguna = ? AND tanggal_emosi = ?");
        $stmt_check->execute([$id_pengguna, $tanggal_emosi]);
        
        if ($stmt_check->fetchColumn() > 0) {
            // Jika sudah ada data di tanggal itu, kirim error 'exists'
            header('Location: moodtracker.php?error=exists');
            exit;
        }

        // 5. Jika lolos validasi, Lakukan INSERT (Sesuai permintaan)
        // Nama kolom sesuai DB Anda: id_pengguna, tanggal_emosi, jenis_emosi, catatan_emosi
        $sql = "INSERT INTO Input_Emosi (id_pengguna, tanggal_emosi, jenis_emosi, catatan_emosi) 
                VALUES (?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$id_pengguna, $tanggal_emosi, $jenis_emosi, $catatan_emosi])) {
            // Sukses
            header('Location: moodtracker.php?status=success');
            exit;
        } else {
            // Gagal insert (error DB)
            header('Location: moodtracker.php?error=dberror');
            exit;
        }

    } catch (PDOException $e) {
        // Tangani error database
        // error_log("Error: " . $e->getMessage()); // (Opsional: untuk debugging)
        header('Location: moodtracker.php?error=dberror');
        exit;
    }

} else {
    // Jika diakses langsung (bukan POST), kembalikan ke halaman moodtracker
    header('Location: moodtracker.php');
    exit;
}
?>