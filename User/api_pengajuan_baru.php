<?php
session_start();
require_once '../Login/config.php';
require_once 'surat_config.php'; // WAJIB: Memanggil file konfigurasi pusat

// Keamanan & validasi dasar
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['nik'])) {
    $_SESSION['feedback_message'] = "Akses tidak diizinkan.";
    $_SESSION['message_type'] = "error";
    header("Location: user_page.php");
    exit();
}

$nik_user_login = $_SESSION['nik'];
$jenis_surat = $_POST['jenis_surat'] ?? '';

// Ambil konfigurasi untuk jenis surat yang diajukan
$all_configs = getSuratConfig();
if (!array_key_exists($jenis_surat, $all_configs)) {
    $_SESSION['feedback_message'] = "Jenis surat tidak valid atau tidak ditemukan.";
    $_SESSION['message_type'] = "error";
    header("Location: user_page.php");
    exit();
}
$config = $all_configs[$jenis_surat];

// Gabungkan 'keperluan' dan 'fields' tambahan menjadi satu keterangan
$keperluan = trim($_POST['keperluan'] ?? '');
$detail_tambahan_text = "";
if (isset($_POST['fields']) && is_array($_POST['fields']) && !empty($config['fields'])) {
    $detail_list = [];
    foreach ($_POST['fields'] as $key => $value) {
        if (isset($config['fields'][$key])) { // Pastikan field sesuai konfigurasi
            $label = $config['fields'][$key]['label'];
            $detail_list[] = htmlspecialchars($label) . ": " . htmlspecialchars(trim($value));
        }
    }
    if (!empty($detail_list)) {
        $detail_tambahan_text = "\n\n--- DETAIL TAMBAHAN ---\n" . implode("\n", $detail_list);
    }
}
$keterangan_tambahan_final = "Keperluan: " . $keperluan . $detail_tambahan_text;

// --- PROSES UPLOAD FILE DINAMIS ---
$upload_ok = true;
$file_data_for_db = []; // Akan menyimpan [nama_kolom_db => nama_file.ext]
$target_dir = "uploads/dokumen_surat/";

if (!is_dir($target_dir)) {
    if (!@mkdir($target_dir, 0775, true)) {
        $_SESSION['feedback_message'] = "Gagal membuat direktori upload. Hubungi administrator.";
        $_SESSION['message_type'] = "error";
        header("Location: buat_surat.php?jenis=$jenis_surat");
        exit();
    }
}

// Fungsi handleUpload yang sama (bisa diletakkan di file terpisah jika mau)
function handleUpload($file_input_name, $nik_user, $jenis_dokumen, $target_dir_param) {
    $imageFileType = strtolower(pathinfo($_FILES[$file_input_name]["name"], PATHINFO_EXTENSION));
    $nama_file_unik = $nik_user . "_" . $jenis_dokumen . "_" . time() . '.' . $imageFileType;
    $target_file = $target_dir_param . $nama_file_unik;
    $allowed_types = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($imageFileType, $allowed_types)) { return ['status' => 'error', 'message' => "Format file $jenis_dokumen tidak valid."]; }
    if ($_FILES[$file_input_name]["size"] > 2097152) { return ['status' => 'error', 'message' => "Ukuran file $jenis_dokumen terlalu besar (Maks 2MB)."]; }
    if (move_uploaded_file($_FILES[$file_input_name]["tmp_name"], $target_file)) {
        return ['status' => 'success', 'path' => $nama_file_unik];
    }
    return ['status' => 'error', 'message' => "Gagal mengunggah file $jenis_dokumen."];
}

// Loop melalui dokumen yang didefinisikan di konfigurasi
foreach ($config['dokumen'] as $input_name => $doc_config) {
    if (isset($_FILES[$input_name]) && $_FILES[$input_name]['error'] == UPLOAD_ERR_OK) {
        $result = handleUpload($input_name, $nik_user_login, $input_name, $target_dir);
        if ($result['status'] === 'success') {
            // Gunakan 'db_column' dari config sebagai kunci
            $file_data_for_db[$doc_config['db_column']] = $result['path'];
        } else {
            $_SESSION['feedback_message'] = $result['message'];
            $_SESSION['message_type'] = "error";
            $upload_ok = false;
            break; // Hentikan jika ada error upload
        }
    } elseif ($doc_config['required']) {
        // Jika file tidak ada TAPI wajib diunggah
        $_SESSION['feedback_message'] = "Dokumen '{$doc_config['label']}' wajib diunggah.";
        $_SESSION['message_type'] = "error";
        $upload_ok = false;
        break; // Hentikan jika ada file wajib yang kosong
    }
}

// --- PROSES INSERT DATABASE DINAMIS ---
if ($upload_ok) {
    // Siapkan kolom dasar
    $kolom_sql = ['nik_pemohon', 'jenis_surat', 'tanggal_pengajuan', 'keterangan_tambahan'];
    $placeholders = ['?', '?', '?', '?'];
    $tipe_bind = 'ssss';
    $nilai_bind = [$nik_user_login, $jenis_surat, date("Y-m-d"), $keterangan_tambahan_final];

    // Tambahkan data file yang berhasil diupload ke query
    foreach ($file_data_for_db as $kolom_db => $path_file) {
        $kolom_sql[] = $kolom_db;
        $placeholders[] = '?';
        $tipe_bind .= 's';
        $nilai_bind[] = $path_file;
    }

    $sql_kolom_string = implode(', ', $kolom_sql);
    $sql_placeholder_string = implode(', ', $placeholders);

    $query = "INSERT INTO pengajuan_surat ($sql_kolom_string) VALUES ($sql_placeholder_string)";
    
    $stmt = $conn->prepare($query);
    if ($stmt) {
        // Bind parameter secara dinamis menggunakan splat operator (...)
        $stmt->bind_param($tipe_bind, ...$nilai_bind);

        if ($stmt->execute()) {
            $_SESSION['feedback_message'] = "Pengajuan '{$config['nama_lengkap']}' berhasil dikirim!";
            $_SESSION['message_type'] = "success";
            header("Location: riwayat_pengajuan.php"); // Arahkan ke halaman riwayat pengajuan atau user page
            exit();
        } else {
            $_SESSION['feedback_message'] = "Gagal menyimpan pengajuan: " . $stmt->error;
            $_SESSION['message_type'] = "error";
        }
        $stmt->close();
    } else {
        $_SESSION['feedback_message'] = "Gagal menyiapkan query: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
}

// Jika gagal (baik karena upload atau DB), kembalikan ke halaman form
header("Location: buat_surat.php?jenis=" . urlencode($jenis_surat));
exit();

?>