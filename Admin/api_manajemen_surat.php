<?php
session_start();
header('Content-Type: application/json');

// Keamanan dasar
if (!isset($_SESSION['nik']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Akses tidak diizinkan.']);
    exit();
}

require_once '../Login/config.php';

// Fungsi untuk menerjemahkan kode surat
function getNamaSuratLengkap($kode_surat) {
    $daftar_surat = [
        'SP_NPWP' => 'Surat Pengantar NPWP',
        'SKU' => 'Surat Keterangan Usaha',
        'SKBM' => 'Surat Keterangan Belum Menikah',
        'SKD' => 'Surat Keterangan Domisili',
        'SKTM' => 'Surat Keterangan Tidak Mampu',
    ];
    return $daftar_surat[$kode_surat] ?? $kode_surat;
}

$action = $_POST['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Aksi tidak valid.'];

switch ($action) {
    // KASUS: MENGAMBIL DETAIL PENGAJUAN SURAT
    case 'getPengajuanDetail':
        $id_pengajuan = $_POST['id_pengajuan'] ?? 0;
        if (empty($id_pengajuan)) {
            $response['message'] = 'ID Pengajuan tidak valid.';
            break;
        }

        $stmt = $conn->prepare("
            SELECT 
                p.*, 
                m.nama_lengkap, m.tempat_lahir, m.tanggal_lahir, m.jenis_kelamin, m.alamat
            FROM 
                pengajuan_surat p
            JOIN 
                penduduk_master m ON p.nik_pemohon = m.nik
            WHERE 
                p.id_pengajuan = ?
        ");
        $stmt->bind_param("i", $id_pengajuan);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            $data['nama_surat_lengkap'] = getNamaSuratLengkap($data['jenis_surat']);
            $response = ['status' => 'success', 'data' => $data];
        } else {
            $response['message'] = 'Data pengajuan tidak ditemukan.';
        }
        $stmt->close();
        break;

    // KASUS: MEMPERBARUI STATUS PENGAJUAN SURAT
    case 'updateStatusSurat':
        $id_pengajuan = $_POST['id_pengajuan'] ?? 0;
        $new_status = $_POST['new_status'] ?? '';
        $catatan_admin = $_POST['catatan_admin'] ?? '';

        if (empty($id_pengajuan) || empty($new_status)) {
            $response['message'] = 'Data tidak lengkap.';
            break;
        }

        if ($new_status == 'Ditolak') {
            $stmt = $conn->prepare("UPDATE pengajuan_surat SET status_pengajuan = ?, catatan_admin = ? WHERE id_pengajuan = ?");
            $stmt->bind_param("ssi", $new_status, $catatan_admin, $id_pengajuan);
        } else {
            $stmt = $conn->prepare("UPDATE pengajuan_surat SET status_pengajuan = ? WHERE id_pengajuan = ?");
            $stmt->bind_param("si", $new_status, $id_pengajuan);
        }
        
        if ($stmt->execute()) {
            $response = ['status' => 'success', 'message' => 'Status pengajuan berhasil diperbarui.'];
        } else {
            $response['message'] = 'Gagal memperbarui status: ' . $stmt->error;
        }
        $stmt->close();
        break;

    // KASUS: MENYELESAIKAN SURAT DENGAN UPLOAD FILE
    case 'selesaikanSurat':
        $id_pengajuan = $_POST['id_pengajuan'] ?? 0;

        if (empty($id_pengajuan)) {
            $response['message'] = 'ID Pengajuan tidak valid.';
            break;
        }
        
        if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "../uploads/surat_selesai/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0775, true);
            }

            $file_extension = strtolower(pathinfo($_FILES["file_surat"]["name"], PATHINFO_EXTENSION));
            if ($file_extension != 'pdf') {
                 $response['message'] = 'Hanya file PDF yang diizinkan.';
                 break;
            }

            $nama_file_unik = "surat_selesai_" . $id_pengajuan . "_" . time() . ".pdf";
            $target_file = $target_dir . $nama_file_unik;

            if (move_uploaded_file($_FILES["file_surat"]["tmp_name"], $target_file)) {
                $new_status = 'Selesai';
                $stmt = $conn->prepare("UPDATE pengajuan_surat SET status_pengajuan = ?, file_surat_selesai = ? WHERE id_pengajuan = ?");
                $stmt->bind_param("ssi", $new_status, $nama_file_unik, $id_pengajuan);

                if ($stmt->execute()) {
                    $response = ['status' => 'success', 'message' => 'Surat berhasil diselesaikan dan file telah diunggah.'];
                } else {
                    $response['message'] = 'Gagal memperbarui database: ' . $stmt->error;
                    unlink($target_file);
                }
                $stmt->close();
            } else {
                $response['message'] = 'Gagal mengunggah file.';
            }
        } else {
            $response['message'] = 'File surat jadi wajib diunggah.';
        }
        break;
}

$conn->close();
echo json_encode($response);
?>