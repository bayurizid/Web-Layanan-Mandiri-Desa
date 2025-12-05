<?php
session_start();
header('Content-Type: application/json');

// Keamanan dasar
if (!isset($_SESSION['nik']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Akses tidak diizinkan.']);
    exit();
}

require_once '../Login/config.php';

$action = $_POST['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Aksi tidak valid.'];

switch ($action) {
    // KASUS: MENAMBAH PENGGUNA BARU
    case 'addUser':
        $nik = $_POST['nik'] ?? '';
        $pin = $_POST['pin'] ?? '';

        if (empty($nik)) {
            $response['message'] = 'NIK penduduk wajib dipilih.';
            break;
        }

        // Buat PIN acak jika kosong
        if (empty($pin)) {
            $pin = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        }

        // Validasi PIN
        if (!is_numeric($pin) || strlen($pin) != 6) {
            $response['message'] = 'PIN harus terdiri dari 6 digit angka.';
            break;
        }

        // Ambil nama dari penduduk_master
        $stmt_name = $conn->prepare("SELECT nama_lengkap FROM penduduk_master WHERE nik = ?");
        $stmt_name->bind_param("s", $nik);
        $stmt_name->execute();
        $result_name = $stmt_name->get_result();
        if ($result_name->num_rows === 0) {
            $response['message'] = 'Data penduduk tidak ditemukan.';
            break;
        }
        $penduduk = $result_name->fetch_assoc();
        $nama_lengkap = $penduduk['nama_lengkap'];
        
        // Hash password/pin
        $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);

        // Masukkan ke tabel users
        $stmt = $conn->prepare("INSERT INTO users (name, nik, password, role) VALUES (?, ?, ?, 'user')");
        $stmt->bind_param("sss", $nama_lengkap, $nik, $hashed_pin);

        if ($stmt->execute()) {
            // ======================= PERUBAHAN DI SINI =======================
            // Kirim kembali data pengguna baru (nama dan PIN asli) agar bisa ditampilkan
            $response = [
                'status' => 'success', 
                'message' => 'Pengguna berhasil ditambahkan.',
                'newUserData' => [
                    'name' => $nama_lengkap,
                    'pin' => $pin // Kirim PIN yang belum di-hash
                ]
            ];
            // ===================== AKHIR DARI PERUBAHAN ======================
        } else {
            if ($conn->errno == 1062) {
                $response['message'] = 'Pengguna dengan NIK ini sudah terdaftar.';
            } else {
                $response['message'] = 'Gagal menambahkan pengguna: ' . $conn->error;
            }
        }
        $stmt->close();
        break;

    // KASUS: MENGHAPUS PENGGUNA (tetap sama)
    case 'deleteUser':
        $id = $_POST['id'] ?? 0;
        if (empty($id)) {
            $response['message'] = 'ID pengguna tidak valid.';
            break;
        }
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $response = ['status' => 'success'];
        } else {
            $response['message'] = 'Gagal menghapus akun.';
        }
        $stmt->close();
        break;

    // KASUS: MERESET PASSWORD (tetap sama)
    case 'resetPassword':
        $nik = $_POST['nik'] ?? '';
        if (empty($nik)) {
            $response['message'] = 'NIK pengguna tidak valid.';
            break;
        }
        $newPin = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $hashed_newPin = password_hash($newPin, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE nik = ?");
        $stmt->bind_param("ss", $hashed_newPin, $nik);
        if ($stmt->execute()) {
            $response = ['status' => 'success', 'newPin' => $newPin];
        } else {
            $response['message'] = 'Gagal mereset password.';
        }
        $stmt->close();
        break;
}

$conn->close();
echo json_encode($response);
?>