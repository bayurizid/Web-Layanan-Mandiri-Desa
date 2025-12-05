<?php

session_start();
if (!isset($_SESSION['nik'])) {
    header("Location: ../Login/index.php");
    exit();
}

$namaUser = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : 'Nama Pengguna';
$inisialUser = !empty($namaUser) && $namaUser !== 'Nama Pengguna' ? strtoupper(substr($namaUser, 0, 1)) : 'P';

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-LAMBA - Layanan Desa Mandiri Banyubiru</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">

    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
</head>

<body>
    <nav class="navbar">
        <div class="website-name">SI-LAMBA</div>
        <div class="profile-dropdown-container">
            <a href="#" class="profil-icon-btn" id="profileBtn">
                <span class="profil-initial"><?php echo $inisialUser; ?></span>
                <div class="hover-tooltip">
                    <div class="tooltip-header">Profil</div>
                    <div class="tooltip-username"><?php echo $namaUser; ?></div>
                </div>
            </a>
            <div class="profile-dropdown-content" id="profileDropdown">
                <div class="dropdown-header-content">
                    <div class="dropdown-profile-icon">
                        <span class="profil-initial-large"><?php echo $inisialUser; ?></span>
                    </div>
                    <div class="dropdown-user-info">
                        Halo, <?php echo $namaUser; ?>.
                    </div>
                </div>
                <a href="profil.php" class="dropdown-item">
                    <ion-icon name="person-outline" class="item-icon-char"></ion-icon> Profil
                </a>
                <a href="../Login/logout.php" class="dropdown-item">
                    <ion-icon name="log-out-outline" class="item-icon-char"></ion-icon> Logout
                </a>
                </div>
        </div>
    </nav>
    
    <main class="main-container">
        <header class="page-header">
            <img src="../IMG/Logo2.png" alt="Logo Desa Banyubiru" class="header-logo">
            <h1 class="header-title">Layanan Desa Mandiri</h1>
            <h2 class="header-subtitle">Desa Banyubiru</h2>
            <p class="header-select-service">Pilih Layanan yang Anda Butuhkan</p>
        </header>
        
        <section class="service-grid">
            <a href="surat-pengantar.html" class="service-card">
                <div class="service-card-icon-container">
                    <span class="service-card-icon">📄</span>
                </div>
                <div class="service-card-content">
                    <h3 class="service-name">Surat Pengantar</h3>
                    <p class="service-description">Buat berbagai jenis surat pengantar keperluan administrasi.</p>
                </div>
            </a>
            
            <a href="surat-keterangan.html" class="service-card">
                 <div class="service-card-icon-container">
                    <span class="service-card-icon">📜</span>
                </div>
                <div class="service-card-content">
                    <h3 class="service-name">Surat Keterangan</h3>
                    <p class="service-description">Ajukan surat keterangan resmi dari desa.</p>
                </div>
            </a>
        </section>
    </main>

    <footer class="page-footer">
        <img src="../IMG/10001.png" alt="Latar Belakang Footer">
    </footer>

<script>
// JavaScript tetap sama dari sebelumnya
document.addEventListener('DOMContentLoaded', function() {
    const profileBtn = document.getElementById('profileBtn');
    const profileDropdown = document.getElementById('profileDropdown');
    const hoverTooltip = profileBtn ? profileBtn.querySelector('.hover-tooltip') : null;

    if (profileBtn && profileDropdown && hoverTooltip) {
        profileBtn.addEventListener('click', function(event) {
            event.preventDefault();
            profileDropdown.classList.toggle('show');
            if (profileDropdown.classList.contains('show')) {
                hoverTooltip.style.visibility = 'hidden';
                hoverTooltip.style.opacity = '0';
            }
        });
        
        profileBtn.addEventListener('mouseenter', function() {
            if (!profileDropdown.classList.contains('show')) {
                hoverTooltip.style.visibility = 'visible';
                hoverTooltip.style.opacity = '1';
            }
        });

        profileBtn.addEventListener('mouseleave', function() {
            hoverTooltip.style.visibility = 'hidden';
            hoverTooltip.style.opacity = '0';
        });

        window.addEventListener('click', function(event) {
            if (!profileBtn.contains(event.target) && !profileDropdown.contains(event.target)) {
                profileDropdown.classList.remove('show');
                if (!profileBtn.contains(event.target)) {
                    hoverTooltip.style.visibility = 'hidden';
                    hoverTooltip.style.opacity = '0';
                }
            }
        });
    }


    const serviceCards = document.querySelectorAll('.service-card');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    serviceCards.forEach(card => {
        observer.observe(card);
    });
});
</script>
</body>
</html>