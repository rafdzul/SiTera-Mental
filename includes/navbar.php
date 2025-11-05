<?php
$current_page = basename($_SERVER['PHP_SELF']); 
?>

<nav class="navbar navbar-expand-lg bg-white fixed-top shadow-sm border-bottom">
    <div class="container-fluid px-4">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-between" id="navbarNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'konseling.php') ? 'active' : ''; ?>" href="konseling.php">Konseling Online</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'dailyreflection.php') ? 'active' : ''; ?>" href="dailyreflection.php">Daily Reflection</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'assessmenttest.php') ? 'active' : ''; ?>" href="assessmenttest.php">Assessment Test</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'kontenedukasi.php') ? 'active' : ''; ?>" href="kontenedukasi.php">Konten Edukasi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'laporkankasus.php') ? 'active' : ''; ?>" href="laporkankasus.php">Laporkan Kasus</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'moodtracker.php') ? 'active' : ''; ?>" href="moodtracker.php">Mood Tracker</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'wellnessmission.php') ? 'active' : ''; ?>" href="wellnessmission.php">Wellness Mission</a>
                </li>
            </ul>
            <ul class="navbar-nav align-items-center">
                <li class="nav-item">
                    <a class="nav-link text-danger fw-semibold d-flex align-items-center" href="../logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>