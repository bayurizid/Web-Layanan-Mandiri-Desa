<?php
session_start();
header('Content-Type: application/json');

// Keamanan: Pastikan pengguna sudah login
if (!isset($_SESSION['nik'])) {
    echo json_encode(['status' => 'error', 'message' => 'Akses tidak diizinkan. Anda harus login terlebih dahulu.']);
    exit();
}

require_once '../Login/config.php';
require_once 'surat_config.php'; // Diperlukan untuk fungsi getNamaSuratLengkap

// Fungsi untuk menerjemahkan kode surat
function getNamaSuratLengkap($kode_surat) {
    $all_configs = getSuratConfig();
    return $all_configs[$kode_surat]['nama_lengkap'] ?? $kode_surat;
}

$action = $_POST['action'] ?? '';
$nik_login = $_SESSION['nik']; // Ambil NIK dari session
$response = ['status' => 'error', 'message' => 'Aksi tidak valid.'];

switch ($action) {
    case 'getPengajuanDetail':
        $id_pengajuan = $_POST['id_pengajuan'] ?? 0;

        if (empty($id_pengajuan)) {
            $response['message'] = 'ID Pengajuan tidak valid.';
            break;
        }

        // Query untuk mengambil detail, DITAMBAH validasi kepemilikan
        $stmt = $conn->prepare("SELECT * FROM pengajuan_surat WHERE id_pengajuan = ? AND nik_pemohon = ?");
        $stmt->bind_param("is", $id_pengajuan, $nik_login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $data['nama_surat_lengkap'] = getNamaSuratLengkap($data['jenis_surat']);
            $response = ['status' => 'success', 'data' => $data];
        } else {
            $response['message'] = 'Data pengajuan tidak ditemukan atau Anda tidak memiliki hak akses.';
        }
        $stmt->close();
        break;

    // ==== BLOK KODE BARU UNTUK MEMBATALKAN PENGAJUAN ====
    case 'batalkanPengajuan':
        $id_pengajuan = $_POST['id_pengajuan'] ?? 0;

        if (empty($id_pengajuan)) {
            $response['message'] = 'ID Pengajuan tidak valid.';
            break;
        }

        // Query DELETE yang aman: memeriksa id, kepemilikan (nik), dan status
        $stmt = $conn->prepare("
            DELETE FROM pengajuan_surat 
            WHERE id_pengajuan = ? 
              AND nik_pemohon = ? 
              AND status_pengajuan = 'Diajukan'
        ");
        $stmt->bind_param("is", $id_pengajuan, $nik_login);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                // Jika berhasil menghapus 1 baris
                $response = ['status' => 'success', 'message' => 'Pengajuan surat telah berhasil dibatalkan.'];
            } else {
                // Jika tidak ada baris yang terhapus
                $response = ['status' => 'error', 'message' => 'Gagal membatalkan. Pengajuan mungkin sudah diproses oleh admin atau tidak ditemukan.'];
            }
        } else {
            $response['message'] = 'Terjadi kesalahan pada server saat mencoba membatalkan.';
        }
        $stmt->close();
        break;
}

$conn->close();
echo json_encode($response);
?>