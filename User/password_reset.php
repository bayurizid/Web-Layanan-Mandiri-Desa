<?php
// password_reset.php

session_start();
require_once '../Login/config.php'; // Sesuaikan path ke file koneksi database

// Pastikan pengguna sudah login, jika tidak, arahkan ke halaman login
if (!isset($_SESSION['nik'])) {
    header("Location: ../Login/index.php");
    exit();
}

$nik_user_login = $_SESSION['nik'];
$feedback_message = '';
$message_type = '';

// Ambil nama pengguna dari session untuk header
$nama_pengguna_header = htmlspecialchars($_SESSION['name'] ?? 'Pengguna');

// Proses form jika ada data yang dikirim (method POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password_baru'];

    // Validasi dasar
    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
        $feedback_message = "Semua field wajib diisi.";
        $message_type = "error";
    } elseif (strlen($password_baru) < 8) {
        $feedback_message = "Password baru harus memiliki minimal 8 karakter.";
        $message_type = "error";
    } elseif ($password_baru !== $konfirmasi_password) {
        $feedback_message = "Konfirmasi password baru tidak cocok.";
        $message_type = "error";
    } else {
        // Lanjutkan ke verifikasi password lama dari database
        $stmt = $conn->prepare("SELECT password FROM users WHERE nik = ?");
        if ($stmt) {
            $stmt->bind_param("s", $nik_user_login);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                if (password_verify($password_lama, $user['password'])) {
                    $hashed_password_baru = password_hash($password_baru, PASSWORD_DEFAULT);
                    
                    $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE nik = ?");
                    if ($update_stmt) {
                        $update_stmt->bind_param("ss", $hashed_password_baru, $nik_user_login);
                        if ($update_stmt->execute()) {
                            $feedback_message = "Password berhasil diubah.";
                            $message_type = "success";
                        } else {
                            $feedback_message = "Gagal memperbarui password. Silakan coba lagi.";
                            $message_type = "error";
                        }
                        $update_stmt->close();
                    }
                } else {
                    $feedback_message = "Password lama yang Anda masukkan salah.";
                    $message_type = "error";
                }
            }
            $stmt->close();
        } else {
            $feedback_message = "Terjadi kesalahan pada server. Silakan coba lagi nanti.";
            $message_type = "error";
        }
    }
}

// Ambil path foto profil untuk ditampilkan di topbar
$foto_profil_path = '';
$stmt_foto = $conn->prepare("SELECT foto_profil FROM penduduk_profil WHERE nik_penduduk = ?");
if($stmt_foto) {
    $stmt_foto->bind_param("s", $nik_user_login);
    $stmt_foto->execute();
    $result_foto = $stmt_foto->get_result();
    if($foto_data = $result_foto->fetch_assoc()){
        if (!empty($foto_data['foto_profil']) && file_exists("../uploads/profil/" . $foto_data['foto_profil'])) {
            $foto_profil_path = "../uploads/profil/" . htmlspecialchars($foto_data['foto_profil']);
        } else {
            $inisial = !empty($nama_pengguna_header) ? strtoupper(substr($nama_pengguna_header, 0, 1)) : 'U';
            $foto_profil_path = "https://via.placeholder.com/40?text=" . $inisial;
        }
    } else {
        $inisial = !empty($nama_pengguna_header) ? strtoupper(substr($nama_pengguna_header, 0, 1)) : 'U';
        $foto_profil_path = "https://via.placeholder.com/40?text=" . $inisial;
    }
    $stmt_foto->close();
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - <?php echo $nama_pengguna_header; ?></title>
    
    <link rel="stylesheet" href="../Admin/assets/css/style_admin.css">
    <link rel="stylesheet" href="../Admin/assets/css/sidebar_animation.css">

    <style>
        /* Beberapa style spesifik halaman tetap dipertahankan */
        .details.profile-view { padding: 20px; display: block; }
        .profile-details-card { background: var(--white); padding: 20px; border-radius: 20px; box-shadow: 0 7px 25px rgba(0, 0, 0, 0.08); }
        .cardHeader { border-bottom: 1px solid var(--gray); padding-bottom: 15px; margin-bottom: 20px; }
        .cardHeader h2 { color: var(--blue); }
        .cardHeader p { color: var(--black2); margin-top: 5px; }
        .info-card { background-color: #ffffff; border-radius: 12px; margin-top: 25px; padding: 25px; border: 1px solid #e0e6f0; }
        .info-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #f0f3f7; }
        .info-card-header h3 { font-size: 1.2rem; color: var(--blue); font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .form-grid { display: grid; grid-template-columns: 1fr; max-width: 500px; margin: auto; gap: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #495057; }
        .form-group input { width: 100%; height: 45px; border-radius: 6px; padding: 5px 15px; font-size: 1rem; outline: none; border: 1px solid var(--black2); }
        .form-actions { margin-top: 30px; display: flex; justify-content: center; }
        .form-actions .btn { padding: 10px 30px; background: var(--blue); text-decoration: none; color: var(--white); border-radius: 6px; cursor: pointer; border: none; font-weight: 500; }
        .feedback-message { padding: 15px 20px; margin: 20px 0; border-radius: 8px; text-align: center; }
        .feedback-message.success { background-color: #d1e7dd; color: #0a3622; }
        .feedback-message.error { background-color: #f8d7da; color: #58151c; }

        .password-wrapper {
            position: relative;
            width: 100%;
        }
        .password-wrapper .toggle-password {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--black2);
            font-size: 1.2rem;
            line-height: 1;
        }
        .topbar .user {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .topbar .user .user-name {
            font-weight: 500;
            color: var(--black1, #222);
            white-space: nowrap;
        }
        .topbar .user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'profil_sidebar.php'; ?>

        <div class="main">
            <div class="topbar">
                <div class="toggle">
                    <ion-icon name="menu-outline"></ion-icon>
                </div>
                <div class="user">
                    <span class="user-name"><?php echo $nama_pengguna_header; ?></span>
                    <img src="<?php echo $foto_profil_path; ?>" alt="Foto Pengguna">
                </div>
            </div>

            <div class="details profile-view">
                <div class="profile-details-card">
                    <div class="cardHeader">
                        <h2>Ubah Password</h2>
                        <p>Untuk keamanan, jangan bagikan password Anda kepada siapa pun.</p>
                    </div>

                    <?php if ($feedback_message): ?>
                        <div class="feedback-message <?php echo $message_type; ?>">
                            <?php echo htmlspecialchars($feedback_message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="password_reset.php" method="post" id="formResetPassword">
                        <div class="info-card">
                            <div class="info-card-header">
                                <h3><ion-icon name="key-outline"></ion-icon> Form Ganti Password</h3>
                            </div>
                            <div class="info-card-body">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label for="password_lama">Password Lama</label>
                                        <div class="password-wrapper">
                                            <input type="password" id="password_lama" name="password_lama" required>
                                            <span class="toggle-password"><ion-icon name="eye-outline"></ion-icon></span>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="password_baru">Password Baru (Min. 8 Karakter)</label>
                                        <div class="password-wrapper">
                                            <input type="password" id="password_baru" name="password_baru" required>
                                            <span class="toggle-password"><ion-icon name="eye-outline"></ion-icon></span>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="konfirmasi_password_baru">Konfirmasi Password Baru</label>
                                        <div class="password-wrapper">
                                            <input type="password" id="konfirmasi_password_baru" name="konfirmasi_password_baru" required>
                                            <span class="toggle-password"><ion-icon name="eye-outline"></ion-icon></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn">Ubah Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Script untuk sidebar
    let list = document.querySelectorAll(".navigation li");
    function activeLink() {
        list.forEach((item) => {
            item.classList.remove("hovered");
        });
        this.classList.add("hovered");
    }
    list.forEach((item) => item.addEventListener("mouseover", activeLink));

    let toggle = document.querySelector(".toggle");
    let navigation = document.querySelector(".navigation");
    let main = document.querySelector(".main");
    toggle.onclick = function () {
        navigation.classList.toggle("active");
        main.classList.toggle("active");
    };

    // Script untuk fitur Tampilkan/Sembunyikan Password
    document.addEventListener('DOMContentLoaded', function() {
        const togglePasswordIcons = document.querySelectorAll('.toggle-password');
        togglePasswordIcons.forEach(icon => {
            icon.addEventListener('click', function () {
                const passwordInput = this.previousElementSibling;
                const iconElement = this.querySelector('ion-icon');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    iconElement.setAttribute('name', 'eye-off-outline');
                } else {
                    passwordInput.type = 'password';
                    iconElement.setAttribute('name', 'eye-outline');
                }
            });
        });
    });
    </script>
    
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
</body>
</html>