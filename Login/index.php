<?php
session_start();
$login_error = '';
if (isset($_SESSION['login_error'])) {
    $login_error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

// ================== PENGATURAN KONTAK ADMIN ==================
// GANTI DENGAN NOMOR TELEPON/WHATSAPP ADMIN DESA YANG SEBENARNYA
$nomor_wa_admin = "6285607876112"; // Ganti dengan nomor asli, diawali 62

// Template pesan untuk WhatsApp dengan instruksi huruf kapital
$pesan_wa = "Halo Admin SI-LAMBA, saya warga Desa Banyubiru, ingin mengajukan permohonan akun untuk Layanan Mandiri.\n\nBerikut data saya:\n*Nama Lengkap (HURUF KAPITAL):*\n*NIK:*\n\nTerima kasih.";
$link_wa = "https://wa.me/" . $nomor_wa_admin . "?text=" . urlencode($pesan_wa);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SI-LAMBA</title>
    <link rel="stylesheet" href="style_login.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
</head>
<body>

    <div class="login-container">
        <div class="info-panel">
            <img src="../IMG/logo2.png" alt="Logo SI-LAMBA" class="logo">
            <h1>
                <span>SI-LAMBA</span>
            </h1>
            <p>Sistem Informasi Layanan Mandiri Banyubiru. Silakan masuk untuk mengakses layanan.</p>
        </div>

        <div class="form-panel">
            <h2>Selamat Datang</h2>
            <p>Silakan masukkan NIK dan password Anda.</p>

            <form action="login_register.php" method="post">
                <?php if (!empty($login_error)): ?>
                    <p class="error-message"><?php echo htmlspecialchars($login_error); ?></p>
                <?php endif; ?>

                <div class="input-group">
                    <span class="icon"><ion-icon name="person-circle-outline"></ion-icon></span>
                    <input type="text" name="nik" placeholder="NIK (Nomor Induk Kependudukan)" required autocomplete="off">
                </div>
                
                <div class="input-group">
                     <span class="icon"><ion-icon name="lock-closed-outline"></ion-icon></span>
                    <input type="password" name="password" placeholder="Password" required>
                </div>

                <button type="submit" name="login" class="login-button">Login</button>
            </form>
            
            <div class="contact-admin">
                <p class="contact-title">Belum memiliki akun?</p>
                <p class="contact-subtitle">Silakan hubungi Admin Desa untuk mendapatkan PIN login Anda melalui:</p>
                <div class="contact-links">
                    <a href="<?php echo $link_wa; ?>" target="_blank" class="contact-link whatsapp">
                        <ion-icon name="logo-whatsapp"></ion-icon>
                        <span>WhatsApp</span>
                    </a>
                    <a href="tel:+<?php echo $nomor_wa_admin; ?>" class="contact-link phone">
                        <ion-icon name="call-outline"></ion-icon>
                        <span>Telepon</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
</body>
</html>