<?php

$required_role = 'mahasiswa';
include '../includes/db_connect.php'; 
include '../includes/check_auth.php'; 

$stmt = $pdo->prepare("SELECT nama_pengguna FROM Pengguna WHERE id_akun = ?");
$stmt->execute([$_SESSION['id_akun']]);
$user = $stmt->fetch();
$nama_user = $user['nama_pengguna'] ?? 'Pengguna';

$step = $_GET['step'] ?? 'pilih_perasaan';

$feeling = $_SESSION['assessment_feeling'] ?? '';
// Variabel $nama, $nohp, $email sudah dihapus dan tidak digunakan
$score = 0;
$result = '';
$error_message = '';


// Langkah 1: Menerima Pilihan Perasaan
if ($step === 'process_feeling' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feeling'])) {
    $feeling = htmlspecialchars($_POST['feeling']);
    $_SESSION['assessment_feeling'] = $feeling;
    
    // REDIRECT LANGSUNG KE SOAL TES
    header('Location: assessmenttest.php?step=mulai_test'); 
    exit;
}

if ($step === 'hasil' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['q1'])) {
    // Pastikan semua 5 pertanyaan dijawab
    if (isset($_POST['q1'], $_POST['q2'], $_POST['q3'], $_POST['q4'], $_POST['q5'])) {
        $score = (int)$_POST['q1'] + (int)$_POST['q2'] + (int)$_POST['q3'] + (int)$_POST['q4'] + (int)$_POST['q5'];

        // Logika Penentuan Hasil (dari hasil.php)
        if ($score <= 6) {
            $result = "Kondisimu tergolong 'ringan', tetap jaga kesehatan ya 😊";
        } elseif ($score <= 10) {
            $result = "Kamu sedang dalam kondisi 'cukup tertekan'. Coba mulai cerita ke teman atau *journaling* ya 🌿";
        } else {
            $result = "Kamu berada dalam kondisi 'berat'. Sebaiknya kamu melakukan konsultasi ke psikolog 💛";
        }
        // Simpan hasil dan skor
        $_SESSION['assessment_result'] = ['score' => $score, 'result' => $result];
        
        // Hapus data sesi setelah tes selesai (opsional)
        unset($_SESSION['assessment_feeling']);
        unset($_SESSION['assessment_user_data']); 
    } else {
        $error_message = "Harap jawab semua pertanyaan sebelum melanjutkan.";
        $step = 'mulai_test'; // Kembali ke halaman tes jika ada yang kosong
    }
} elseif ($step === 'hasil') {
    // Jika langsung akses hasil.php tanpa POST, coba ambil dari sesi
    $session_data = $_SESSION['assessment_result'] ?? null;
    if ($session_data) {
        $score = $session_data['score'];
        $result = $session_data['result'];
    } else {
        $step = 'pilih_perasaan'; // Kembali ke awal jika tidak ada data
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Test - Mahasiswa</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css"> 
    
    <style>
        .feeling-options {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .feeling-box {
            width: 100px;
            height: 100px;
            border: 2px solid #ddd;
            border-radius: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 50px;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .feeling-box:has(input:checked) {
            background-color: #e8f2ff;
            border: 3px solid #4a90e2;
        }

        .feeling-box input {
            display: none;
        }
        
        /* Modifikasi untuk layout Bootstrap */
        .big-box {
            background: #d9d9d9;
            max-width: 70%; 
            margin: 20px auto 0 auto; 
            height: 200px;
            border-radius: 12px;
            padding: 20px;
            text-align: center; 
        }
        
        .big-box .button {
            margin-top: 100px; 
        }
        
        .button {
            background: #5a8be2;
            padding: 10px 35px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            color: white;
            font-weight: 600;
            transition: 0.3s;
        }

        .button:hover {
            background: #3f6cbc;
        }
        
        .intro-text {
            max-width: 800px;
            margin: 20px auto 25px auto;
            font-size: 15px;
            color: #555;
            text-align: center;
        }

        .test-box {
            max-width: 900px;
            margin: auto;
            background: #f1f3f7;
            padding: 30px;
            border-radius: 12px;
            border: 2px solid #4a8bff;
        }
        
        .question-block {
            background: #e4e7ec;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .question-title {
            font-weight: 600;
            margin-bottom: 10px;
        }

        .question-block label {
            display: block; 
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        input[type="radio"] {
            accent-color: #4a8bff;
            transform: scale(1.2);
            cursor: pointer;
            margin-right: 5px;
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
                    <li class="nav-item"><a class="nav-link" href="konseling.php">Konseling Online</a></li>
                    <li class="nav-item"><a class="nav-link" href="dailyreflection.php">Daily Reflection</a></li>
                    <li class="nav-item"><a class="nav-link active" href="assessmenttest.php">Assessment Test</a></li>
                    <li class="nav-item"><a class="nav-link" href="kontenedukasi.php">Konten Edukasi</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporkankasus.php">Laporkan Kasus</a></li>
                    <li class="nav-item"><a class="nav-link" href="moodtracker.php">Mood Tracker</a></li>
                    <li class="nav-item"><a class="nav-link" href="wellnessmission.php">Wellness Mission</a></li>
                </ul>
                <ul class="navbar-nav align-items-center">
                    <a class="nav-link text-danger fw-semibold d-flex align-items-center" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container-fluid py-5" style="margin-top: 40px;">
        <div class="p-5 bg-white rounded shadow-sm">
            <?php if ($error_message) : ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <?php

            if ($step === 'pilih_perasaan') :
            ?>
                <h1 class="fw-bold text-center">Apa yang sedang kamu rasakan?</h1>
                <p class="text-center text-muted">Yuk, pilih perasaan yang sedang kamu hadapi dan temukan bantuan yang kamu butuhkan sekarang!</p>

                <form method="POST" action="assessmenttest.php?step=process_feeling">
                    <div class="feeling-options">
                        <label class="feeling-box">
                            <input type="radio" name="feeling" value="senang" required>
                            <span>😊</span>
                        </label>
                        <label class="feeling-box">
                            <input type="radio" name="feeling" value="sedih">
                            <span>😢</span>
                        </label>
                        <label class="feeling-box">
                            <input type="radio" name="feeling" value="cemas">
                            <span>😟</span>
                        </label>
                        <label class="feeling-box">
                            <input type="radio" name="feeling" value="marah">
                            <span>😡</span>
                        </label>
                    </div>

                    <div class="big-box">
                        <button class="button">Mulai Test</button>
                    </div>
                </form>

            <?php
            elseif ($step === 'mulai_test') :
                // Data tes sederhana yang mereplikasi fungsi test.php
                $test_title = 'Tes Cemas Sederhana';
                $intro_text = "Jawablah 5 pertanyaan di bawah ini dengan sejujur-jujurnya sesuai kondisi kamu dalam 1 minggu terakhir, untuk mendapatkan hasil yang akurat. (Skala: 1=Tidak Pernah, 5=Selalu)";
                $questions = [
                    1 => "Saya merasa khawatir tanpa alasan yang jelas.",
                    2 => "Saya kesulitan untuk tidur nyenyak.",
                    3 => "Saya merasa tegang dan gelisah.",
                    4 => "Saya merasa lelah meskipun tidak melakukan banyak aktivitas.",
                    5 => "Saya sulit berkonsentrasi pada pekerjaan atau kuliah.",
                ];
            ?>
                <h1 class="fw-bold text-center"><?= htmlspecialchars($test_title); ?></h1>
                <p class="intro-text"><?= htmlspecialchars($intro_text); ?></p>

                <div class="test-box">
                    <form action="assessmenttest.php?step=hasil" method="POST">
                        <?php foreach ($questions as $q_num => $question_text) : ?>
                            <div class="question-block">
                                <div class="question-title">Q<?= $q_num; ?>. <?= htmlspecialchars($question_text); ?></div>

                                <label>
                                    <input type="radio" name="q<?= $q_num; ?>" value="1" required> 1 (Tidak Pernah)
                                </label>
                                <label>
                                    <input type="radio" name="q<?= $q_num; ?>" value="2"> 2 (Jarang)
                                </label>
                                <label>
                                    <input type="radio" name="q<?= $q_num; ?>" value="3"> 3 (Kadang-kadang)
                                </label>
                                <label>
                                    <input type="radio" name="q<?= $q_num; ?>" value="4"> 4 (Sering)
                                </label>
                                <label>
                                    <input type="radio" name="q<?= $q_num; ?>" value="5"> 5 (Selalu)
                                </label>
                            </div>
                        <?php endforeach; ?>

                        <div class="text-center mt-4">
                            <button class="button-small">Kirim Jawaban</button>
                        </div>
                    </form>
                </div>

            <?php
            elseif ($step === 'hasil') :
            ?>
                <h1 class="fw-bold text-center">Hasil Assessment Anda</h1>

                <div class="card p-4 mx-auto my-5 shadow-lg border-0 rounded-4" style="max-width: 600px;">
                    <h2 class="card-title text-center mb-3">Penilaian Kondisi Emosional</h2>
                    <div class="card-body text-center">
                        <i class="fas fa-chart-line fa-4x mb-3 text-primary"></i>
                        <p class="lead fw-normal">Total Skor Anda: <?= $score; ?></p>
                        <p class="fw-semibold fs-5"><?= $result; ?></p>
                        
                        <a href="assessmenttest.php" class="btn btn-primary mt-3" style="background-color: #5a8be2; border-color: #5a8be2;">
                            <i class="fas fa-redo me-2"></i> Coba Test Lagi
                        </a>
                    </div>
                </div>

            <?php else : ?>
                <div class="alert alert-warning text-center">Halaman tidak ditemukan. Kembali ke <a href="assessmenttest.php">awal</a>.</div>
            <?php endif; ?>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    </body>

</html>