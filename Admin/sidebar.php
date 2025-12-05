<?php
// Mendapatkan nama file saat ini untuk menandai menu aktif
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="navigation">
    <ul>
        <li>
            <a href="#">
                <span class="icon">
                    <ion-icon name="laptop-outline"></ion-icon>
                </span>
                <span class="title">SI-LAMBA</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'admin_page.php') ? 'active' : '' ?>">
            <a href="admin_page.php">
                <span class="icon"><ion-icon name="home-outline"></ion-icon></span>
                <span class="title">Dashboard</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'pendaftaran_layanan.php') ? 'active' : '' ?>">
            <a href="pendaftaran_layanan.php">
                <span class="icon"><ion-icon name="people-outline"></ion-icon></span>
                <span class="title">Pendaftaran Layanan</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'data_penduduk.php') ? 'active' : '' ?>">
            <a href="data_penduduk.php">
                <span class="icon"><ion-icon name="document-text-outline"></ion-icon></span>
                <span class="title">Data Penduduk</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'manajemen_surat.php') ? 'active' : '' ?>">
            <a href="manajemen_surat.php">
                <span class="icon"><ion-icon name="mail-outline"></ion-icon></span>
                <span class="title">Manajemen Surat</span>
            </a>
        </li>

        <li>
            <a href="../Login/logout.php">
                <span class="icon"><ion-icon name="log-out-outline"></ion-icon></span>
                <span class="title">Sign Out</span>
            </a>
        </li>
    </ul>
</div>