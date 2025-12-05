<?php
session_start();
require_once '../Login/config.php';
require_once 'surat_config.php'; // Panggil file konfigurasi

// Keamanan dasar
if (!isset($_SESSION['nik'])) {
    header("Location: ../Login/index.php");
    exit();
}
$jenis_surat = $_GET['jenis'] ?? '';
$all_configs = getSuratConfig();

if (empty($jenis_surat) || !array_key_exists($jenis_surat, $all_configs)) {
    header("Location: user_page.php");
    exit();
}

$config = $all_configs[$jenis_surat];
$nik_user_login = $_SESSION['nik'];

// Ambil data profil pengguna
$stmt_profil = $conn->prepare("SELECT * FROM penduduk_profil WHERE nik_penduduk = ?");
$stmt_profil->bind_param("s", $nik_user_login);
$stmt_profil->execute();
$result_profil = $stmt_profil->get_result();
$profil_data = $result_profil->fetch_assoc();
$stmt_profil->close();
$conn->close();

if (!$profil_data) {
    $_SESSION['feedback_message'] = "Data profil Anda belum lengkap. Harap lengkapi profil Anda terlebih dahulu sebelum mengajukan surat.";
    $_SESSION['message_type'] = "error";
    header("Location: profil.php");
    exit();
}

// Logika dinamis untuk tombol kembali
$halaman_kembali = 'surat-keterangan.html'; // Default ke surat keterangan
if (strpos($jenis_surat, 'SP_') === 0) {
    // Jika jenis surat diawali dengan 'SP_', arahkan ke surat pengantar
    $halaman_kembali = 'surat-pengantar.html';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form <?php echo htmlspecialchars($config['nama_lengkap']); ?> - SI-LAMBA</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="style_form.css">
</head>
<body>
    <nav class="navbar subpage-navbar">
        <a href="<?php echo $halaman_kembali; ?>" class="back-btn-nav"><span class="arrow">&laquo;</span> Kembali</a>
        <div class="website-name">SI-LAMBA</div>
    </nav>
    <main class="main-container subpage-main-container">
        <header class="page-header subpage-header">
            <h1 class="subpage-title">Form Pengajuan: <?php echo htmlspecialchars($config['nama_lengkap']); ?></h1>
            <p class="subpage-description"><?php echo htmlspecialchars($config['deskripsi']); ?></p>
        </header>

        <div class="form-wizard-container">
            <aside class="wizard-sidebar">
                <div class="step active" data-step="1">
                    <div class="step-content"><span class="step-number">1</span><div class="step-text"><h4>Data Pemohon</h4><p>Verifikasi data diri Anda</p></div></div>
                </div>
                <?php $step_count = 1; if (!empty($config['fields'])): $step_count++; ?>
                <div class="step" data-step="<?php echo $step_count; ?>">
                    <div class="step-content"><span class="step-number"><?php echo $step_count; ?></span><div class="step-text"><h4>Detail Surat</h4><p>Isi data tambahan</p></div></div>
                </div>
                <?php endif; $step_count++; ?>
                <div class="step" data-step="<?php echo $step_count; ?>">
                    <div class="step-content"><span class="step-number"><?php echo $step_count; ?></span><div class="step-text"><h4>Unggah Dokumen</h4><p>Lengkapi berkas Anda</p></div></div>
                </div>
                <?php $step_count++; ?>
                <div class="step" data-step="<?php echo $step_count; ?>">
                    <div class="step-content"><span class="step-number"><?php echo $step_count; ?></span><div class="step-text"><h4>Kirim Pengajuan</h4><p>Selesaikan permohonan</p></div></div>
                </div>
            </aside>
            <div class="wizard-form">
                <form action="api_pengajuan_baru.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="jenis_surat" value="<?php echo htmlspecialchars($jenis_surat); ?>">
                    
                    <div class="form-panel active" data-panel="1">
                        <section class="form-section">
                            <h3>Langkah 1: Verifikasi Data Diri Anda</h3>
                            <p>Data ini diambil dari profil Anda. Jika ada kesalahan, harap perbarui melalui halaman profil.</p>
                            <div class="form-group"><label>NIK</label><input type="text" value="<?php echo htmlspecialchars($profil_data['nik_penduduk']); ?>" readonly></div>
                            <div class="form-group"><label>Nama Lengkap</label><input type="text" value="<?php echo htmlspecialchars($profil_data['nama_lengkap']); ?>" readonly></div>
                            <div class="form-group"><label>Alamat</label><textarea rows="3" readonly><?php echo htmlspecialchars($profil_data['alamat_lengkap']); ?></textarea></div>
                        </section>
                    </div>

                    <?php $panel_offset = 1; if (!empty($config['fields'])): $panel_offset = 2; ?>
                    <div class="form-panel" data-panel="2">
                        <section class="form-section">
                            <h3>Langkah 2: Lengkapi Detail Surat</h3>
                            <?php foreach ($config['fields'] as $key => $field): ?>
                            <div class="form-group">
                                <label for="<?php echo $key; ?>"><?php echo htmlspecialchars($field['label']); ?></label>
                                <?php if ($field['tipe'] == 'textarea'): ?>
                                <textarea id="<?php echo $key; ?>" name="fields[<?php echo $key; ?>]" rows="3" placeholder="<?php echo htmlspecialchars($field['placeholder']); ?>" <?php echo $field['required'] ? 'required' : ''; ?>></textarea>
                                <?php else: ?>
                                <input type="<?php echo $field['tipe']; ?>" id="<?php echo $key; ?>" name="fields[<?php echo $key; ?>]" placeholder="<?php echo htmlspecialchars($field['placeholder']); ?>" <?php echo $field['required'] ? 'required' : ''; ?>>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </section>
                    </div>
                    <?php endif; ?>

                    <div class="form-panel" data-panel="<?php echo $panel_offset + 1; ?>">
                        <section class="form-section">
                            <h3>Langkah <?php echo $panel_offset + 1; ?>: Unggah Dokumen Pendukung</h3>
                            <p>Unggah scan dalam format JPG, PNG, atau PDF (Maks 2MB per file).</p>
                            <?php foreach ($config['dokumen'] as $key => $doc): ?>
                            <div class="form-group">
                                <label for="<?php echo $key; ?>"><?php echo htmlspecialchars($doc['label']); ?></label>
                                <input type="file" id="<?php echo $key; ?>" name="<?php echo $key; ?>" accept=".jpg, .jpeg, .png, .pdf" <?php echo $doc['required'] ? 'required' : ''; ?>>
                            </div>
                            <?php endforeach; ?>
                        </section>
                    </div>

                    <div class="form-panel" data-panel="<?php echo $panel_offset + 2; ?>">
                        <section class="form-section">
                             <h3>Langkah Terakhir: Keperluan & Kirim</h3>
                             <div class="form-group">
                                <label for="keperluan"><?php echo htmlspecialchars($config['keperluan_label']); ?></label>
                                <textarea id="keperluan" name="keperluan" rows="4" placeholder="Jelaskan secara singkat keperluan Anda mengajukan surat ini..." required></textarea>
                            </div>
                            <p>Pastikan semua data dan dokumen yang Anda masukkan sudah benar sebelum mengirim pengajuan.</p>
                        </section>
                    </div>

                    <div class="wizard-form-footer">
                        <button type="button" class="wizard-button prev" id="prevBtn">Kembali</button>
                        <button type="button" class="wizard-button next" id="nextBtn">Lanjut</button>
                        <button type="submit" class="wizard-button submit" id="submitBtn" style="display: none;">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <div id="customAlert" class="custom-alert-overlay">
        <div class="custom-alert-box">
            <h4 id="alertTitle">Peringatan</h4>
            <p id="alertMessage"></p>
            <button id="alertOkButton">Mengerti</button>
        </div>
    </div>
    <style>
        .custom-alert-overlay {
            display: none; position: fixed; top: 0; left: 0;
            width: 100%; height: 100%; background: rgba(0, 0, 0, 0.4);
            z-index: 999; justify-content: center; align-items: center;
        }
        .custom-alert-overlay.show { display: flex; }
        .custom-alert-box {
            background: white; padding: 25px; border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2); width: 90%;
            max-width: 400px; text-align: center; animation: fadeIn 0.3s ease-out;
        }
        .custom-alert-box h4 {
            margin-top: 0; margin-bottom: 10px; color: #d9534f; font-size: 1.25rem;
        }
        .custom-alert-box p {
            margin-bottom: 20px; color: #333; font-size: 1rem; line-height: 1.5;
        }
        .custom-alert-box button {
            background-color: #005A9C; color: white; border: none; padding: 10px 25px;
            border-radius: 8px; cursor: pointer; font-size: 1rem;
            font-weight: 500; transition: background-color 0.2s;
        }
        .custom-alert-box button:hover { background-color: #004A7C; }
    </style>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const steps = document.querySelectorAll('.wizard-sidebar .step');
        const panels = document.querySelectorAll('.wizard-form .form-panel');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const submitBtn = document.getElementById('submitBtn');
        let currentStep = 1;
        const totalSteps = panels.length;
        
        const customAlert = document.getElementById('customAlert');
        const alertMessage = document.getElementById('alertMessage');
        const alertOkButton = document.getElementById('alertOkButton');

        function showCustomAlert(message) {
            alertMessage.textContent = message;
            customAlert.classList.add('show');
        }

        alertOkButton.addEventListener('click', () => customAlert.classList.remove('show'));

        function updateWizard() {
            panels.forEach(panel => {
                panel.classList.toggle('active', parseInt(panel.dataset.panel) === currentStep);
            });
            steps.forEach(step => {
                const stepNum = parseInt(step.dataset.step);
                step.classList.toggle('active', stepNum === currentStep);
                step.classList.toggle('completed', stepNum < currentStep);
            });
            prevBtn.disabled = (currentStep === 1);
            nextBtn.style.display = (currentStep === totalSteps) ? 'none' : 'inline-flex';
            submitBtn.style.display = (currentStep === totalSteps) ? 'inline-flex' : 'none';
        }

        nextBtn.addEventListener('click', () => {
            let isValid = true; 
            const activePanel = document.querySelector(`.form-panel.active`);
            const panelNumber = parseInt(activePanel.dataset.panel);
            const uploadPanelNumber = <?php echo (!empty($config['fields'])) ? 3 : 2; ?>;

            if (panelNumber === uploadPanelNumber) {
                const requiredFiles = activePanel.querySelectorAll('input[type="file"][required]');
                for (const fileInput of requiredFiles) {
                    if (fileInput.files.length === 0) {
                        const label = document.querySelector(`label[for="${fileInput.id}"]`).textContent;
                        showCustomAlert(`Dokumen "${label}" wajib diunggah.`);
                        isValid = false; 
                        break; 
                    }
                }
            }

            if (isValid && currentStep < totalSteps) {
                currentStep++;
                updateWizard();
            }
        });

        prevBtn.addEventListener('click', () => {
            if (currentStep > 1) {
                currentStep--;
                updateWizard();
            }
        });
        
        updateWizard();
    });
    </script>
</body>
</html>