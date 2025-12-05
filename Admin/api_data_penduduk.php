<?php
session_start();
header('Content-Type: application/json');

// Keamanan dasar: Pastikan admin sudah login dan request adalah POST
if (!isset($_SESSION['nik']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Akses tidak diizinkan.']);
    exit();
}

require_once '../Login/config.php';

$action = $_POST['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Aksi tidak valid.'];

switch ($action) {
    // KASUS: MENAMBAH PENDUDUK BARU
    case 'addPenduduk':
        $nik = $_POST['nik'] ?? '';
        $nama_lengkap = strtoupper($_POST['nama_lengkap'] ?? ''); // Diubah menjadi kapital
        $alamat = $_POST['alamat'] ?? '';
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
        $tempat_lahir = $_POST['tempat_lahir'] ?? '';
        $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';

        if (empty($nik) || empty($nama_lengkap) || empty($alamat) || empty($jenis_kelamin)) {
            $response['message'] = 'NIK, Nama, Alamat, dan Jenis Kelamin wajib diisi.';
            break;
        }
        
        if (!is_numeric($nik) || strlen($nik) != 16) {
             $response['message'] = 'NIK harus terdiri dari 16 digit angka.';
             break;
        }

        // Cek apakah NIK sudah ada di database
        $check_stmt = $conn->prepare("SELECT nik FROM penduduk_master WHERE nik = ?");
        $check_stmt->bind_param("s", $nik);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        if ($result->num_rows > 0) {
            $response['message'] = 'NIK ini sudah terdaftar di data master.';
            $check_stmt->close();
            break;
        }
        $check_stmt->close();

        $tanggal_lahir_db = !empty($tanggal_lahir) ? $tanggal_lahir : NULL;

        $stmt = $conn->prepare("INSERT INTO penduduk_master (nik, nama_lengkap, alamat, jenis_kelamin, tempat_lahir, tanggal_lahir) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $nik, $nama_lengkap, $alamat, $jenis_kelamin, $tempat_lahir, $tanggal_lahir_db);
        
        if ($stmt->execute()) {
            $response = [
                'status' => 'success', 
                'message' => 'Data penduduk baru berhasil ditambahkan.'
            ];
        } else {
            $response['message'] = 'Gagal menyimpan data: ' . $stmt->error;
        }
        $stmt->close();
        break;

    // KASUS: MENGUBAH DATA PENDUDUK
    case 'updatePenduduk':
        $nik = $_POST['nik'] ?? '';
        $nama_lengkap = strtoupper($_POST['nama_lengkap'] ?? ''); // Diubah menjadi kapital
        $alamat = $_POST['alamat'] ?? '';
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
        $tempat_lahir = $_POST['tempat_lahir'] ?? '';
        $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';

        if (empty($nik) || empty($nama_lengkap) || empty($alamat) || empty($jenis_kelamin)) {
            $response['message'] = 'Nama, Alamat, dan Jenis Kelamin wajib diisi.';
            break;
        }

        $tanggal_lahir_db = !empty($tanggal_lahir) ? $tanggal_lahir : NULL;

        $stmt = $conn->prepare("UPDATE penduduk_master SET nama_lengkap = ?, alamat = ?, jenis_kelamin = ?, tempat_lahir = ?, tanggal_lahir = ? WHERE nik = ?");
        $stmt->bind_param("ssssss", $nama_lengkap, $alamat, $jenis_kelamin, $tempat_lahir, $tanggal_lahir_db, $nik);
        
        if ($stmt->execute()) {
            $response = [
                'status' => 'success', 
                'message' => 'Data penduduk berhasil diperbarui.',
                'updatedData' => [
                    'nik' => $nik,
                    'nama_lengkap' => $nama_lengkap,
                    'alamat' => $alamat,
                    'jenis_kelamin' => $jenis_kelamin,
                    'tempat_lahir' => $tempat_lahir,
                    'tanggal_lahir' => $tanggal_lahir_db
                ]
            ];
        } else {
            $response['message'] = 'Gagal memperbarui data: ' . $stmt->error;
        }
        $stmt->close();
        break;

    // KASUS: MENGHAPUS DATA PENDUDUK
    case 'deletePenduduk':
        $nik = $_POST['nik'] ?? '';
        if (empty($nik)) {
            $response['message'] = 'NIK penduduk tidak valid.';
            break;
        }
        
        $stmt = $conn->prepare("DELETE FROM penduduk_master WHERE nik = ?");
        $stmt->bind_param("s", $nik);
        
        if ($stmt->execute()) {
            $response = ['status' => 'success', 'message' => 'Data penduduk berhasil dihapus.'];
        } else {
            $response['message'] = 'Gagal menghapus data penduduk: ' . $stmt->error;
        }
        $stmt->close();
        break;

    // KASUS: MENGAMBIL DETAIL DATA PENDUDUK
    case 'getDetailPenduduk':
        $nik = $_POST['nik'] ?? '';
        if (empty($nik)) {
            $response['message'] = 'NIK penduduk tidak valid.';
            break;
        }

        $stmt = $conn->prepare("
            SELECT 
                m.nik, m.nama_lengkap, m.alamat, m.jenis_kelamin, m.tempat_lahir, m.tanggal_lahir,
                p.golongan_darah, p.agama, p.status_perkawinan, p.pekerjaan, p.kewarganegaraan,
                p.nomor_telepon, p.email, p.pendidikan_terakhir, p.nama_ayah, p.nama_ibu, p.foto_profil,
                u.nik as registered_nik
            FROM penduduk_master m
            LEFT JOIN penduduk_profil p ON m.nik = p.nik_penduduk
            LEFT JOIN users u ON m.nik = u.nik
            WHERE m.nik = ?
        ");
        $stmt->bind_param("s", $nik);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $response = ['status' => 'success', 'data' => $data];
        } else {
            $response['message'] = 'Data penduduk tidak ditemukan.';
        }
        $stmt->close();
        break;
}

$conn->close();
echo json_encode($response);
?>