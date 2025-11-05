<?php
// Pengaturan Awal
header('Content-Type: application/json'); // Mengatur header respons menjadi JSON
session_start(); // Memulai sesi untuk mengakses data sesi pengguna

// Mencegah akses selain menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Mengatur status kode HTTP 405 (Method Not Allowed)
    exit(json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']));
}

include '../includes/db_connect.php'; // Menyertakan file koneksi database (PDO)

// Validasi Sesi Pengguna
if (!isset($_SESSION['id_akun'])) {
    http_response_code(401); // Mengatur status kode HTTP 401 (Unauthorized)
    exit(json_encode(['status' => 'error', 'message' => 'Sesi tidak valid. Harap login.']));
}

$id_akun = $_SESSION['id_akun']; // Mengambil ID akun dari sesi
$id_artikel = filter_input(INPUT_POST, 'id_artikel', FILTER_VALIDATE_INT); // Membersihkan dan memvalidasi ID artikel
$action = $_POST['action'] ?? null; // Mengambil aksi (add/remove)

// Validasi Data Input
// Memastikan ID artikel ada dan aksi yang diminta valid (hanya 'add' atau 'remove')
if (!$id_artikel || !in_array($action, ['add', 'remove'])) {
    http_response_code(400); // Mengatur status kode HTTP 400 (Bad Request)
    exit(json_encode(['status' => 'error', 'message' => 'Data tidak valid.']));
}

// Proses Database (Tambah atau Hapus)
try {
    if ($action === 'add') {
        // Query untuk MENAMBAH artikel ke favorit
        // 'INSERT IGNORE' mencegah error jika data sudah ada (duplikat)
        $sql = "INSERT IGNORE INTO Artikel_Favorit (id_akun, id_artikel) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_akun, $id_artikel]);
        $new_status = 1; // Status baru: menjadi favorit (1)
        $message = 'Artikel berhasil ditambahkan ke favorit.';
    } else {
        // Query untuk MENGHAPUS artikel dari favorit
        $sql = "DELETE FROM Artikel_Favorit WHERE id_akun = ? AND id_artikel = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_akun, $id_artikel]);
        $new_status = 0; // Status baru: bukan favorit (0)
        $message = 'Artikel berhasil dihapus dari favorit.';
    }

    // Mengirim respons sukses
    echo json_encode([
        'status' => 'success',
        'message' => $message,
        'new_status' => $new_status, // Mengirim status favorit yang baru (1 atau 0)
        'id_artikel' => $id_artikel
    ]);

} catch (PDOException $e) {
    // Penanganan Error Database
    http_response_code(500); // Mengatur status kode HTTP 500 (Internal Server Error)
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memproses database.',
        'new_status' => 0 // Mengembalikan status 0 untuk memastikan ikon tidak berubah
    ]);
}