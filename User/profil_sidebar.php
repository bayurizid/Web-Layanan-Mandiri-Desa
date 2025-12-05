<?php
// profil_sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="navigation">
    <ul>
        <li>
            <a href="#">
                <span class="icon">
                    <ion-icon name="person-outline"></ion-icon>
                </span>
                <span class="title">MENU PROFIL</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'user_page.php') ? 'active' : '' ?>">
            <a href="user_page.php">
                <span class="icon">
                    <ion-icon name="home-outline"></ion-icon>
                </span>
                <span class="title">Menu Utama</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'profil.php') ? 'active' : '' ?>">
            <a href="profil.php">
                <span class="icon">
                    <ion-icon name="person-circle-outline"></ion-icon>
                </span>
                <span class="title">Informasi Pribadi</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'password_reset.php') ? 'active' : '' ?>">
            <a href="password_reset.php">
                <span class="icon">
                    <ion-icon name="lock-closed-outline"></ion-icon>
                </span>
                <span class="title">Ubah Password</span>
            </a>
        </li>
        
        <li class="<?= ($current_page == 'riwayat_pengajuan.php') ? 'active' : '' ?>">
            <a href="riwayat_pengajuan.php">
                <span class="icon">
                    <ion-icon name="time-outline"></ion-icon>
                </span>
                <span class="title">Riwayat Pengajuan</span>
            </a>
        </li>

        <li>
            <a href="../Login/logout.php">
                <span class="icon">
                    <ion-icon name="log-out-outline"></ion-icon>
                </span>
                <span class="title">Sign Out</span>
            </a>
        </li>
        
        <div class="indicator"></div>
    </ul>
</div>