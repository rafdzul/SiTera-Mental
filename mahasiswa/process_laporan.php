<?php
// 1. Setup Keamanan dan Koneksi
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
    $jenis_kasus = $_POST['jenis_kasus'] ?? '';
    $lokasi = trim($_POST['lokasi'] ?? '');
    $waktu_kejadian = $_POST['waktu_kejadian'] ?? '';
    $deskripsi_kasus = trim($_POST['deskripsi_kasus'] ?? '');
    
    // Konversi checkbox 'anonim'. Sesuai Modul DD_40 (Boolean)
    // 1 = true (anonim), 0 = false (normal)
    $anonim = isset($_POST['anonim']) ? 1 : 0; 

    // Validasi dasar (Sesuai PSPEC Modul 2 - Deskripsi wajib diisi)
    if (empty($id_pengguna) || empty($jenis_kasus) || empty($lokasi) || empty($waktu_kejadian) || empty($deskripsi_kasus)) {
        // Redirect kembali ke form dengan pesan error validasi
        header('Location: laporkankasus.php?error=validation');
        exit;
    }
    
    // Status default saat laporan dibuat (Sesuai Modul DD_41)
    $status_laporan = 'dikirim';

    // 4. Lakukan INSERT (Sesuai permintaan)
    try {
        $sql = "INSERT INTO Pelaporan_Kasus 
                  (id_pengguna, jenis_kasus, lokasi, waktu_kejadian, deskripsi_kasus, anonim, status_laporan) 
                VALUES 
                  (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        
        // Eksekusi query dengan data yang sudah divalidasi
        if ($stmt->execute([$id_pengguna, $jenis_kasus, $lokasi, $waktu_kejadian, $deskripsi_kasus, $anonim, $status_laporan])) {
            // Sukses: Redirect kembali dengan pesan sukses
            header('Location: laporkankasus.php?status=success');
            exit;
        } else {
            // Gagal insert (error DB)
            header('Location: laporkankasus.php?error=dberror');
            exit;
        }

    } catch (PDOException $e) {
        // Tangani error database
        // error_log("Error Laporan: " . $e->getMessage()); // (Opsional: untuk debugging)
        header('Location: laporkankasus.php?error=dberror');
        exit;
    }

} else {
    // Jika diakses langsung (bukan POST), kembalikan
    header('Location: laporkankasus.php');
    exit;
}
?>