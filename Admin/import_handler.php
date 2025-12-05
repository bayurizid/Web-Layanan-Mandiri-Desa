<?php
session_start();
require_once '../Login/config.php';

// Keamanan dasar
if (!isset($_SESSION['nik']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Akses tidak diizinkan.");
}

$response = ['status' => 'error', 'message' => 'Tidak ada file yang diunggah.'];

if (isset($_FILES['file_impor']) && $_FILES['file_impor']['error'] == UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['file_impor']['tmp_name'];
    
    // Buka file CSV yang diunggah
    $file = fopen($fileTmpPath, 'r');
    
    // Lewati baris header
    fgetcsv($file);

    $conn->begin_transaction(); // Mulai transaksi untuk keamanan data
    $success = true;
    $added_count = 0;
    $updated_count = 0;

    try {
        // Siapkan statement SQL untuk UPSERT
        $stmt = $conn->prepare("
            INSERT INTO penduduk_master (nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            nama_lengkap = VALUES(nama_lengkap),
            tempat_lahir = VALUES(tempat_lahir),
            tanggal_lahir = VALUES(tanggal_lahir),
            jenis_kelamin = VALUES(jenis_kelamin),
            alamat = VALUES(alamat)
        ");

        while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
            // Asumsi urutan kolom: NIK, Nama, Tempat Lahir, Tgl Lahir, Gender, Alamat
            $nik = $data[0] ?? null;
            $nama = $data[1] ?? null;
            $tempat = $data[2] ?? null;
            $tgl = !empty($data[3]) ? date('Y-m-d', strtotime($data[3])) : null;
            $gender = $data[4] ?? null;
            $alamat = $data[5] ?? null;

            if ($nik && $nama && $gender && $alamat) {
                $stmt->bind_param("ssssss", $nik, $nama, $tempat, $tgl, $gender, $alamat);
                $stmt->execute();
                
                // Cek apakah data di-insert atau di-update
                if ($stmt->affected_rows === 1) {
                    $added_count++;
                } elseif ($stmt->affected_rows === 2) {
                    $updated_count++;
                }
            }
        }
        $stmt->close();
        $conn->commit(); // Simpan semua perubahan jika berhasil
        $response = [
            'status' => 'success',
            'message' => "Proses impor selesai. Data ditambahkan: $added_count, Data diperbarui: $updated_count."
        ];
    } catch (Exception $e) {
        $conn->rollback(); // Batalkan semua perubahan jika terjadi error
        $success = false;
        $response = ['status' => 'error', 'message' => 'Terjadi error saat impor: ' . $e->getMessage()];
    }

    fclose($file);
}

echo json_encode($response);
exit();
?>