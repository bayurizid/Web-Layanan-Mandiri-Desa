<?php
session_start();
require_once 'config.php';

// Hanya ada proses Login
if (isset($_POST['login'])) {
    $nik = $_POST['nik'];
    $password = $_POST['password'];

    // 1. Cek ke tabel admin menggunakan prepared statement
    $stmt = $conn->prepare("SELECT * FROM admin WHERE nik = ?");
    $stmt->bind_param("s", $nik);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            $_SESSION['name'] = $admin['name'];
            $_SESSION['nik'] = $admin['nik'];
            $_SESSION['role'] = 'admin';
            header("Location: ../Admin/admin_page.php");
            exit();
        }
    }
    $stmt->close();

    // 2. Jika tidak ditemukan di admin, cek di users
    $stmt = $conn->prepare("SELECT * FROM users WHERE nik = ?");
    $stmt->bind_param("s", $nik);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['name'] = $user['name'];
            $_SESSION['nik'] = $user['nik'];
            $_SESSION['role'] = 'user';

            // Update waktu login terakhir
            $update_stmt = $conn->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE nik = ?");
            $update_stmt->bind_param("s", $nik);
            $update_stmt->execute();
            $update_stmt->close();

            header("Location: ../User/user_page.php");
            exit();
        }
    }
    $stmt->close();
    
    // 3. Jika gagal login di kedua tabel
    $_SESSION['login_error'] = 'NIK atau password yang Anda masukkan salah.';
    header("Location: index.php");
    exit();
}

// Redirect jika ada yang mencoba akses langsung
header("Location: index.php");
exit();
?>