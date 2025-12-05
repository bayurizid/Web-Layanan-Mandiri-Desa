<?php
session_start();
require_once '../Login/config.php'; 

// Keamanan: Pastikan pengguna sudah login
if (!isset($_SESSION['nik'])) {
    header("Location: ../Login/index.php");
    exit();
}

$nik_user_login = $_SESSION['nik'];
$profil_data = null;
$feedback_message = '';
$message_type = '';

// Ambil nama pengguna dari session
$nama_pengguna_header = htmlspecialchars($_SESSION['name'] ?? 'Pengguna');

// Ambil pesan feedback dari session jika ada
if (isset($_SESSION['feedback_message'])) {
    $feedback_message = $_SESSION['feedback_message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['feedback_message'], $_SESSION['message_type']);
}

// --- Proses UPDATE data jika form disubmit ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profil'])) {
    $nama_lengkap = strtoupper(trim($_POST['nama_lengkap']));
    $tempat_lahir = trim($_POST['tempat_lahir']);
    $tanggal_lahir = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? null;
    $golongan_darah = trim($_POST['golongan_darah']);
    $alamat_lengkap = trim($_POST['alamat_lengkap']);
    $agama = trim($_POST['agama']);
    $status_perkawinan = $_POST['status_perkawinan'] ?? null;
    $pekerjaan = trim($_POST['pekerjaan']);
    $kewarganegaraan = trim($_POST['kewarganegaraan']);
    $nomor_telepon = trim($_POST['nomor_telepon']);
    $email_profil = trim($_POST['email']);
    $pendidikan_terakhir = trim($_POST['pendidikan_terakhir']);
    $nama_ayah = trim($_POST['nama_ayah']);
    $nama_ibu = trim($_POST['nama_ibu']);
    $nama_file_foto_baru = null;

    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "../uploads/profil/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0775, true);
        }
        $imageFileType = strtolower(pathinfo($_FILES["foto_profil"]["name"], PATHINFO_EXTENSION));
        $nama_file_unik = $nik_user_login . '_' . time() . '.' . $imageFileType;
        $target_file = $target_dir . $nama_file_unik;
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($imageFileType, $allowed_types)) {
            $_SESSION['feedback_message'] = "Format file foto tidak valid. Hanya JPG, JPEG, PNG, GIF yang diizinkan.";
            $_SESSION['message_type'] = "error";
        } elseif ($_FILES["foto_profil"]["size"] > 2097152) {
            $_SESSION['feedback_message'] = "Ukuran file foto terlalu besar (Maks 2MB).";
            $_SESSION['message_type'] = "error";
        } else {
            $stmt_old_pic = $conn->prepare("SELECT foto_profil FROM penduduk_profil WHERE nik_penduduk = ?");
            if($stmt_old_pic){
                $stmt_old_pic->bind_param("s", $nik_user_login);
                $stmt_old_pic->execute();
                $result_old_pic = $stmt_old_pic->get_result();
                if($old_pic_data = $result_old_pic->fetch_assoc()){
                    if (!empty($old_pic_data['foto_profil']) && $old_pic_data['foto_profil'] != 'default.png' && file_exists($target_dir . $old_pic_data['foto_profil'])) {
                        unlink($target_dir . $old_pic_data['foto_profil']);
                    }
                }
                $stmt_old_pic->close();
            }
            if (move_uploaded_file($_FILES["foto_profil"]["tmp_name"], $target_file)) {
                $nama_file_foto_baru = $nama_file_unik;
            } else {
                $_SESSION['feedback_message'] = "Gagal mengunggah foto profil baru.";
                $_SESSION['message_type'] = "error";
            }
        }
    }

    if (!isset($_SESSION['feedback_message'])) {
        // Query 1: Update tabel detail profil (penduduk_profil)
        $sql_update_profil = "UPDATE penduduk_profil SET nama_lengkap = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, golongan_darah = ?, alamat_lengkap = ?, agama = ?, status_perkawinan = ?, pekerjaan = ?, kewarganegaraan = ?, nomor_telepon = ?, email = ?, pendidikan_terakhir = ?, nama_ayah = ?, nama_ibu = ?" . ($nama_file_foto_baru ? ", foto_profil = ?" : "") . " WHERE nik_penduduk = ?";
        $stmt_update = $conn->prepare($sql_update_profil);
        if ($stmt_update) {
            $types = "sssssssssssssss" . ($nama_file_foto_baru ? "s" : "") . "s";
            $params = [
                $nama_lengkap, $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $golongan_darah, $alamat_lengkap, 
                $agama, $status_perkawinan, $pekerjaan, $kewarganegaraan, $nomor_telepon, $email_profil, 
                $pendidikan_terakhir, $nama_ayah, $nama_ibu
            ];
            if ($nama_file_foto_baru) {
                $params[] = $nama_file_foto_baru;
            }
            $params[] = $nik_user_login;

            $stmt_update->bind_param($types, ...$params);
            
            if ($stmt_update->execute()) {
                $_SESSION['feedback_message'] = "Profil berhasil diperbarui!";
                $_SESSION['message_type'] = "success";

                // --- AWAL BAGIAN YANG DISEMPURNAKAN ---
                // Query 2: Sinkronisasi data inti ke tabel master (penduduk_master)
                $sql_update_master = "UPDATE penduduk_master SET nama_lengkap = ?, alamat = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ? WHERE nik = ?";
                $stmt_master = $conn->prepare($sql_update_master);
                if ($stmt_master) {
                    // Gunakan variabel yang sama dari form
                    $stmt_master->bind_param("ssssss", $nama_lengkap, $alamat_lengkap, $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $nik_user_login);
                    $stmt_master->execute();
                    $stmt_master->close();
                }
                // --- AKHIR BAGIAN YANG DISEMPURNAKAN ---

                if (isset($_SESSION['name']) && $_SESSION['name'] != $nama_lengkap) {
                    $_SESSION['name'] = $nama_lengkap;
                }
            } else {
                $_SESSION['feedback_message'] = "Gagal memperbarui profil: " . $stmt_update->error;
                $_SESSION['message_type'] = "error";
            }
            $stmt_update->close();
        }
    }
    header("Location: profil.php");
    exit();
}

// --- Ambil data profil saat ini ---
$stmt_profil = $conn->prepare("SELECT m.*, p.* FROM penduduk_master m LEFT JOIN penduduk_profil p ON m.nik = p.nik_penduduk WHERE m.nik = ?");
$stmt_profil->bind_param("s", $nik_user_login);
$stmt_profil->execute();
$result_profil = $stmt_profil->get_result();
$profil_data = $result_profil->fetch_assoc();
$stmt_profil->close();

// Perbaikan: Jika data profil tidak ada, buat baris baru di penduduk_profil
if ($profil_data && is_null($profil_data['nik_penduduk'])) {
    $stmt_create = $conn->prepare("INSERT INTO penduduk_profil (nik_penduduk, nama_lengkap, alamat_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt_create) {
        $stmt_create->bind_param("ssssss", 
            $profil_data['nik'], 
            $profil_data['nama_lengkap'],
            $profil_data['alamat'],
            $profil_data['tempat_lahir'],
            $profil_data['tanggal_lahir'],
            $profil_data['jenis_kelamin']
        );
        if ($stmt_create->execute()) {
            // Ambil ulang data yang sudah digabung
            $stmt_refetch = $conn->prepare("SELECT m.*, p.* FROM penduduk_master m LEFT JOIN penduduk_profil p ON m.nik = p.nik_penduduk WHERE m.nik = ?");
            $stmt_refetch->bind_param("s", $nik_user_login);
            $stmt_refetch->execute();
            $profil_data = $stmt_refetch->get_result()->fetch_assoc();
            $stmt_refetch->close();
        }
        $stmt_create->close();
    }
}

$foto_profil_path = "../uploads/profil/" . ($profil_data['foto_profil'] ?? 'default.png');
if (!file_exists($foto_profil_path) || empty($profil_data['foto_profil'])) {
    $inisial = !empty($nama_pengguna_header) ? strtoupper(substr($nama_pengguna_header, 0, 1)) : 'U';
    $foto_profil_path = "https://via.placeholder.com/45?text=" . $inisial;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - <?php echo $nama_pengguna_header; ?></title>
    
    <link rel="stylesheet" href="../Admin/assets/css/style_admin.css">
    <link rel="stylesheet" href="../Admin/assets/css/sidebar_animation.css">
    
    <style>
        .details.profile-view { padding: 20px; display: block; }
        .profile-details-card { background: var(--white); padding: 20px; border-radius: 20px; box-shadow: 0 7px 25px rgba(0, 0, 0, 0.08); }
        .cardHeader { border-bottom: 1px solid var(--gray); padding-bottom: 15px; margin-bottom: 20px; }
        .cardHeader h2 { color: var(--blue); }
        .cardHeader p { color: var(--black2); margin-top: 5px; }
        .info-card { background-color: #ffffff; border-radius: 12px; margin-top: 25px; padding: 25px; border: 1px solid #e0e6f0; }
        .info-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #f0f3f7; }
        .info-card-header h3 { font-size: 1.2rem; color: var(--blue); font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .btn-edit { background: transparent; border: 1px solid var(--blue); color: var(--blue); padding: 5px 15px; border-radius: 6px; cursor: pointer; font-size: 0.9rem; font-weight: 500; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px; }
        .btn-edit:hover { background: var(--blue); color: var(--white); }
        .profile-photo-card .info-card-body { display: flex; flex-direction: column; align-items: center; gap: 15px; }
        .current-profile-pic { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid #f0f3f7; }
        .file-input-wrapper { display: none; text-align: center; }
        .file-input-wrapper input[type="file"] { width: 100%; padding: 8px; border: 1px dashed var(--black2); border-radius: 6px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #495057; font-size: 0.9rem; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; height: 40px; border-radius: 6px; padding: 5px 15px; font-size: 1rem; outline: none; border: 1px solid var(--black2); }
        .form-group textarea { height: auto; padding-top: 10px; }
        .form-group input:read-only, .form-group select:disabled { background: var(--gray); cursor: not-allowed; color: var(--black2); }
        .form-actions { margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--gray); display: none; justify-content: flex-end; gap: 15px; }
        .form-actions .btn { position: relative; padding: 8px 25px; background: var(--blue); text-decoration: none; color: var(--white); border-radius: 6px; cursor: pointer; border: none; }
        .form-actions .btn.btn-secondary { background-color: #6c757d; }
        .form-actions .btn:hover { opacity: 0.9; }
        .feedback-message { padding: 15px 20px; margin: 20px 0; border-radius: 8px; font-size: 0.95rem; text-align: center; border-width: 1px; border-style: solid; }
        .feedback-message.success { background-color: #d1e7dd; color: #0a3622; border-color: #a3cfbb; }
        .feedback-message.error { background-color: #f8d7da; color: #58151c; border-color: #f1aeb5; }
        #editNama { text-transform: uppercase; }
        .topbar .user { display: flex; align-items: center; gap: 10px; }
        .topbar .user .user-name { font-weight: 500; color: var(--black1); white-space: nowrap; }
        .topbar .user img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'profil_sidebar.php'; ?>
        <div class="main">
            <div class="topbar">
                <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
                <div class="user">
                    <span class="user-name"><?php echo $nama_pengguna_header; ?></span>
                    <img src="<?php echo htmlspecialchars($foto_profil_path); ?>" alt="Foto Pengguna">
                </div>
            </div>

            <div class="details profile-view">
                <div class="profile-details-card">
                    <div class="cardHeader">
                        <h2>Profil Saya</h2>
                        <p>Kelola informasi akun dan data diri Anda di sini.</p>
                    </div>

                    <?php if ($feedback_message): ?>
                        <div class="feedback-message <?php echo $message_type; ?>"><?php echo htmlspecialchars($feedback_message); ?></div>
                    <?php endif; ?>

                    <?php if ($profil_data): ?>
                    <form action="profil.php" method="post" enctype="multipart/form-data" id="formProfil">
                        <div class="info-card profile-photo-card">
                            <div class="info-card-header">
                                <h3><ion-icon name="camera-outline"></ion-icon> Foto Profil</h3>
                                <button type="button" class="btn-edit" data-group="photo"><ion-icon name="pencil-outline"></ion-icon> Edit Foto</button>
                            </div>
                            <div class="info-card-body">
                                <img src="<?php echo htmlspecialchars($foto_profil_path); ?>" alt="Foto Profil" class="current-profile-pic">
                                <div class="file-input-wrapper">
                                    <label for="foto_profil">Ganti Foto (Max 2MB, JPG/PNG)</label>
                                    <input type="file" id="foto_profil" name="foto_profil" accept="image/jpeg, image/png, image/gif" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="info-card">
                            <div class="info-card-header">
                                <h3><ion-icon name="person-circle-outline"></ion-icon> Informasi Pribadi</h3>
                                <button type="button" class="btn-edit" data-group="personal"><ion-icon name="pencil-outline"></ion-icon> Edit</button>
                            </div>
                            <div class="info-card-body">
                                <div class="form-grid">
                                    <div class="form-group"><label for="nik_penduduk">NIK</label><input type="text" id="nik_penduduk" value="<?php echo htmlspecialchars($profil_data['nik'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="nama_lengkap">Nama Lengkap</label><input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($profil_data['nama_lengkap'] ?? ''); ?>" readonly required></div>
                                    <div class="form-group"><label for="tempat_lahir">Tempat Lahir</label><input type="text" id="tempat_lahir" name="tempat_lahir" value="<?php echo htmlspecialchars($profil_data['tempat_lahir'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="tanggal_lahir">Tanggal Lahir</label><input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo htmlspecialchars($profil_data['tanggal_lahir'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="jenis_kelamin">Jenis Kelamin</label><select id="jenis_kelamin" name="jenis_kelamin" disabled required><option value="Laki-laki" <?= ($profil_data['jenis_kelamin'] ?? '') == 'Laki-laki' ? 'selected' : ''; ?>>Laki-laki</option><option value="Perempuan" <?= ($profil_data['jenis_kelamin'] ?? '') == 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option></select></div>
                                    <div class="form-group"><label for="golongan_darah">Golongan Darah</label><input type="text" id="golongan_darah" name="golongan_darah" value="<?php echo htmlspecialchars($profil_data['golongan_darah'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="agama">Agama</label><input type="text" id="agama" name="agama" value="<?php echo htmlspecialchars($profil_data['agama'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="status_perkawinan">Status Perkawinan</label><select id="status_perkawinan" name="status_perkawinan" disabled><option value="Belum Kawin" <?= ($profil_data['status_perkawinan'] ?? '') == 'Belum Kawin' ? 'selected' : ''; ?>>Belum Kawin</option><option value="Kawin" <?= ($profil_data['status_perkawinan'] ?? '') == 'Kawin' ? 'selected' : ''; ?>>Kawin</option><option value="Cerai Hidup" <?= ($profil_data['status_perkawinan'] ?? '') == 'Cerai Hidup' ? 'selected' : ''; ?>>Cerai Hidup</option><option value="Cerai Mati" <?= ($profil_data['status_perkawinan'] ?? '') == 'Cerai Mati' ? 'selected' : ''; ?>>Cerai Mati</option></select></div>
                                    <div class="form-group"><label for="pekerjaan">Pekerjaan</label><input type="text" id="pekerjaan" name="pekerjaan" value="<?php echo htmlspecialchars($profil_data['pekerjaan'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="kewarganegaraan">Kewarganegaraan</label><input type="text" id="kewarganegaraan" name="kewarganegaraan" value="<?php echo htmlspecialchars($profil_data['kewarganegaraan'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="pendidikan_terakhir">Pendidikan Terakhir</label><input type="text" id="pendidikan_terakhir" name="pendidikan_terakhir" value="<?php echo htmlspecialchars($profil_data['pendidikan_terakhir'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="nama_ayah">Nama Ayah</label><input type="text" id="nama_ayah" name="nama_ayah" value="<?php echo htmlspecialchars($profil_data['nama_ayah'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="nama_ibu">Nama Ibu</label><input type="text" id="nama_ibu" name="nama_ibu" value="<?php echo htmlspecialchars($profil_data['nama_ibu'] ?? ''); ?>" readonly></div>
                                </div>
                            </div>
                        </div>

                        <div class="info-card">
                            <div class="info-card-header"><h3><ion-icon name="call-outline"></ion-icon> Informasi Kontak</h3><button type="button" class="btn-edit" data-group="contact"><ion-icon name="pencil-outline"></ion-icon> Edit</button></div>
                            <div class="info-card-body">
                                <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                                    <div class="form-group"><label for="nomor_telepon">Nomor Telepon</label><input type="tel" id="nomor_telepon" name="nomor_telepon" value="<?php echo htmlspecialchars($profil_data['nomor_telepon'] ?? ''); ?>" readonly></div>
                                    <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" value="<?php echo htmlspecialchars($profil_data['email'] ?? ''); ?>" readonly></div>
                                </div>
                            </div>
                        </div>

                        <div class="info-card">
                            <div class="info-card-header"><h3><ion-icon name="home-outline"></ion-icon> Alamat</h3><button type="button" class="btn-edit" data-group="address"><ion-icon name="pencil-outline"></ion-icon> Edit</button></div>
                            <div class="info-card-body">
                                <div class="form-group"><label for="alamat_lengkap">Alamat Lengkap</label><textarea id="alamat_lengkap" name="alamat_lengkap" rows="4" readonly><?php echo htmlspecialchars($profil_data['alamat'] ?? ''); ?></textarea></div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_profil" class="btn">Simpan Perubahan</button>
                            <button type="button" id="batalEditBtn" class="btn btn-secondary">Batal</button>
                        </div>
                    </form>
                    <?php else: ?>
                        <div class="feedback-message error">Gagal memuat data profil. Silakan coba lagi atau hubungi administrator.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const formProfil = document.getElementById('formProfil');
        if (!formProfil) return;

        const formActions = formProfil.querySelector('.form-actions');
        const editButtons = formProfil.querySelectorAll('.btn-edit');
        const allFields = formProfil.querySelectorAll('input, select, textarea');

        const editableGroups = {
            'photo': ['foto_profil'],
            'personal': [
                'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'golongan_darah', 
                'agama', 'status_perkawinan', 'pekerjaan', 'kewarganegaraan', 'pendidikan_terakhir',
                'nama_ayah', 'nama_ibu'
            ],
            'contact': ['nomor_telepon', 'email'],
            'address': ['alamat_lengkap']
        };

        function setFieldsState(fields, isEditing) {
            fields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field) {
                    if (field.tagName.toLowerCase() === 'select' || field.type === 'file') {
                        field.disabled = !isEditing;
                    } else {
                        field.readOnly = !isEditing;
                    }
                }
            });
        }

        editButtons.forEach(button => {
            button.addEventListener('click', () => {
                const group = button.dataset.group;
                setFieldsState(editableGroups[group], true);
                
                if (group === 'photo') {
                    const fileInputWrapper = formProfil.querySelector('.file-input-wrapper');
                    if (fileInputWrapper) fileInputWrapper.style.display = 'block';
                }
                
                formActions.style.display = 'flex';
                button.style.display = 'none'; // Sembunyikan tombol edit yang diklik
            });
        });

        document.getElementById('batalEditBtn').addEventListener('click', () => {
            window.location.reload(); // Cara paling mudah untuk membatalkan
        });
    });

    // --- Script Sidebar ---
    const list = document.querySelectorAll(".navigation li");
    function activeLink() {
        list.forEach((item) => item.classList.remove("hovered"));
        this.classList.add("hovered");
    }
    list.forEach((item) => item.addEventListener("mouseover", activeLink));

    const toggle = document.querySelector(".toggle");
    const navigation = document.querySelector(".navigation");
    const main = document.querySelector(".main");
    if (toggle) {
        toggle.onclick = function () {
            navigation.classList.toggle("active");
            main.classList.toggle("active");
        };
    }
    </script>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
</body>
</html>