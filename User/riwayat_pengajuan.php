<?php
session_start();
// Keamanan: Pastikan pengguna sudah login
if (!isset($_SESSION['nik'])) {
    header("Location: ../Login/index.php");
    exit();
}
require_once '../Login/config.php';

// Ambil NIK dan Nama dari session
$nik_pemohon = $_SESSION['nik'];
$nama_pengguna_header = htmlspecialchars($_SESSION['name'] ?? 'Pengguna');

// Fungsi untuk menerjemahkan kode surat (Sertakan semua jenis surat)
function getNamaSuratLengkap($kode_surat) {
    // Ambil konfigurasi dari file terpusat
    require_once 'surat_config.php';
    $all_configs = getSuratConfig();
    return $all_configs[$kode_surat]['nama_lengkap'] ?? $kode_surat;
}

// Query untuk mengambil riwayat pengajuan HANYA untuk pengguna yang sedang login
$sql_riwayat = "
    SELECT id_pengajuan, jenis_surat, tanggal_pengajuan, status_pengajuan
    FROM pengajuan_surat
    WHERE nik_pemohon = ?
    ORDER BY tanggal_pengajuan DESC, id_pengajuan DESC
";
$stmt = $conn->prepare($sql_riwayat);
$stmt->bind_param("s", $nik_pemohon);
$stmt->execute();
$result_riwayat = $stmt->get_result();

// Logika untuk mengambil foto profil untuk topbar
$foto_profil = 'default.png'; 
$stmt_foto = $conn->prepare("SELECT foto_profil FROM penduduk_profil WHERE nik_penduduk = ?");
if ($stmt_foto) {
    $stmt_foto->bind_param("s", $nik_pemohon);
    $stmt_foto->execute();
    $result_foto = $stmt_foto->get_result();
    if ($result_foto->num_rows > 0) {
        $data_foto = $result_foto->fetch_assoc();
        if(!empty($data_foto['foto_profil'])) {
            $foto_profil = $data_foto['foto_profil'];
        }
    }
    $stmt_foto->close();
}
$conn->close();

$foto_path = "../uploads/profil/" . $foto_profil;
$foto_display_path = file_exists($foto_path) && !empty($foto_profil) && $foto_profil != 'default.png' ? $foto_path : false;
if (!$foto_display_path) {
    $inisial = !empty($nama_pengguna_header) ? strtoupper(substr($nama_pengguna_header, 0, 1)) : 'U';
    $foto_display_path_placeholder = "https://via.placeholder.com/45?text=" . $inisial;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pengajuan - <?php echo $nama_pengguna_header; ?></title>
    
    <link rel="stylesheet" href="../Admin/assets/css/style_admin.css">
    <link rel="stylesheet" href="../Admin/assets/css/sidebar_animation.css">
    
    <style>
        .details.riwayat-view { padding: 20px; display: block; }
        .riwayat-card { background: var(--white); padding: 20px; border-radius: 20px; box-shadow: 0 7px 25px rgba(0, 0, 0, 0.08); }
        .cardHeader { border-bottom: 1px solid var(--gray); padding-bottom: 15px; margin-bottom: 20px; }
        .cardHeader h2 { color: var(--blue); }
        .cardHeader p { color: var(--black2); margin-top: 5px;}
        .table-wrapper { width: 100%; overflow-x: auto; }
        
        /* Tata letak tombol aksi dikembalikan seperti semula */
        .action-btns { text-align: center; }
        .action-btns a {
            padding: 7px;
            font-size: 1.2rem;
            text-decoration: none;
            border-radius: 6px;
            margin: 5px 3px 0 3px;
            color: var(--white);
            line-height: 1;
            display: inline-block;
        }
        .btn-detail { background: #007bff; }
        .btn-batal-pengajuan { background: #dc3545; }

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: none; justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background: var(--white); padding: 0; border-radius: 15px; width: 100%; max-width: 700px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); animation: zoomIn 0.3s ease-out; }
        .modal-header { padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; }
        .modal-body { padding: 20px 30px; max-height: 70vh; overflow-y: auto; }
        .modal-header h2 { color: var(--blue); margin: 0; font-size: 1.25rem; }
        .close-btn { font-size: 1.8rem; cursor: pointer; background: none; border: none; }
        .modal-footer { padding: 20px 30px; display: flex; justify-content: flex-end; gap: 10px; background-color: #f9f9f9; border-top: 1px solid #eee; border-radius: 0 0 15px 15px; }
        .btn-modal { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
        .btn-batal { background: #6c757d; color: white; }
        .detail-grid { display: grid; grid-template-columns: 180px 1fr; gap: 10px 15px; }
        .detail-label { font-weight: 600; color: #555; }
        .detail-value { color: #222; }
        .detail-section-title { grid-column: 1 / -1; margin-top: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; font-weight: 600; color: var(--blue); font-size: 1.1rem;}
        .berkas-list a { display: inline-block; margin-right: 15px; text-decoration: none; color: #007bff; font-weight: 500; }
        .berkas-list a:hover { text-decoration: underline; }
        .btn-download-surat { background: #28a745; color: white; text-decoration: none; padding: 12px 25px; border-radius: 8px; font-weight: 600; }
        
        #modalKonfirmasiBatal .modal-content { max-width: 450px; }
        #modalKonfirmasiBatal .modal-body { text-align: center; padding-top: 30px; }
        #modalKonfirmasiBatal .confirm-icon { font-size: 4rem; color: #dc3545; margin-bottom: 15px; }
        #modalKonfirmasiBatal .confirm-text { font-size: 1.1rem; color: #333; margin-bottom: 5px; font-weight: 600; }
        #modalKonfirmasiBatal .confirm-subtext { font-size: 0.9rem; color: #666; margin-bottom: 25px; }
        #modalKonfirmasiBatal .modal-footer { justify-content: center; }
        .btn-konfirmasi-ya { background: #dc3545; color: white; }
        .btn-konfirmasi-tidak { background: #6c757d; color: white; }

        /* ==== CSS TAMBAHAN HANYA UNTUK NAMA DI TOPBAR ==== */
        .topbar .user {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .topbar .user .user-name {
            font-weight: 500;
            color: var(--black1, #222); /* Fallback color jika variabel tidak ditemukan */
            white-space: nowrap;
        }
        .topbar .user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        @keyframes zoomIn {
            from { transform: scale(0.7); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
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
                    <img src="<?php echo $foto_display_path ? htmlspecialchars($foto_display_path) : htmlspecialchars($foto_display_path_placeholder); ?>" alt="Foto Pengguna">
                </div>
            </div>

            <div class="details riwayat-view">
                <div class="riwayat-card">
                    <div class="cardHeader">
                        <h2>Riwayat Pengajuan Surat Saya</h2>
                        <p>Lacak status semua permohonan surat yang pernah Anda ajukan.</p>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr><th>No</th><th>Jenis Surat</th><th>Tanggal Pengajuan</th><th>Status</th><th>Aksi</th></tr>
                            </thead>
                            <tbody id="riwayatTableBody">
                                <?php if ($result_riwayat && $result_riwayat->num_rows > 0): ?>
                                    <?php $no = 1; while($pengajuan = $result_riwayat->fetch_assoc()): ?>
                                    <tr data-id="<?php echo $pengajuan['id_pengajuan']; ?>">
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars(getNamaSuratLengkap($pengajuan['jenis_surat'])); ?></td>
                                        <td><?php echo date('d F Y', strtotime($pengajuan['tanggal_pengajuan'])); ?></td>
                                        <td>
                                            <?php
                                            $status = $pengajuan['status_pengajuan']; $status_class = '';
                                            switch ($status) { case 'Diproses': $status_class = 'inProgress'; break; case 'Selesai': $status_class = 'delivered'; break; case 'Ditolak': $status_class = 'return'; break; default: $status_class = 'pending'; break; }
                                            echo "<span class='status {$status_class}'>" . htmlspecialchars($status) . "</span>";
                                            ?>
                                        </td>
                                        <td class="action-btns">
                                            <a href="#" class="btn-detail" title="Lihat Detail Pengajuan" data-id="<?php echo $pengajuan['id_pengajuan']; ?>"><ion-icon name="eye-outline"></ion-icon></a>
                                            <?php if ($pengajuan['status_pengajuan'] == 'Diajukan'): ?>
                                                <a href="#" class="btn-batal-pengajuan" title="Batalkan Pengajuan" data-id="<?php echo $pengajuan['id_pengajuan']; ?>"><ion-icon name="trash-outline"></ion-icon></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" style="text-align: center;">Anda belum pernah mengajukan surat.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal-overlay" id="modalDetailRiwayat">
        <div class="modal-content">
            <div class="modal-header"><h2>Rincian Pengajuan Surat</h2><button class="close-btn" data-close>&times;</button></div>
            <div class="modal-body" id="detailRiwayatContent"></div>
            <div class="modal-footer"><button type="button" class="btn-modal btn-batal" data-close>Tutup</button></div>
        </div>
    </div>
    
    <div class="modal-overlay" id="modalKonfirmasiBatal">
        <div class="modal-content">
            <div class="modal-body">
                <div class="confirm-icon"><ion-icon name="alert-circle-outline"></ion-icon></div>
                <h3 class="confirm-text">Konfirmasi Pembatalan</h3>
                <p class="confirm-subtext">Apakah Anda yakin ingin membatalkan pengajuan surat ini? Tindakan ini tidak dapat diurungkan.</p>
            </div>
            <div class="modal-footer" style="justify-content: center;"><button type="button" class="btn-modal btn-konfirmasi-tidak" data-close>Tidak, Kembali</button><button type="button" class="btn-modal btn-konfirmasi-ya" id="btnKonfirmasiYa">Ya, Batalkan</button></div>
        </div>
    </div>

    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>

    <script>
        // Seluruh kode JavaScript Anda yang sudah ada tetap di sini, tidak ada perubahan
        document.addEventListener('DOMContentLoaded', function() {
            const navigation = document.querySelector(".navigation");
            const main = document.querySelector(".main");
            const toggle = document.querySelector(".toggle");
            const modalDetailRiwayat = document.getElementById('modalDetailRiwayat');
            const detailRiwayatContent = document.getElementById('detailRiwayatContent');
            const tableBody = document.getElementById('riwayatTableBody');
            const modalKonfirmasiBatal = document.getElementById('modalKonfirmasiBatal');
            const btnKonfirmasiYa = document.getElementById('btnKonfirmasiYa');

            if (toggle && navigation && main) {
                toggle.onclick = function () {
                    navigation.classList.toggle("active");
                    main.classList.toggle("active");
                };
            }

            document.querySelectorAll('[data-close]').forEach(button => {
                button.addEventListener('click', () => {
                    button.closest('.modal-overlay').style.display = 'none';
                });
            });

            if (tableBody) {
                tableBody.addEventListener('click', function(e) {
                    const detailButton = e.target.closest('a.btn-detail');
                    const batalButton = e.target.closest('a.btn-batal-pengajuan');

                    if (detailButton) {
                        e.preventDefault();
                        const id_pengajuan = detailButton.dataset.id;
                        detailRiwayatContent.innerHTML = '<p style="text-align:center;">Memuat data...</p>';
                        modalDetailRiwayat.style.display = 'flex';
                        const formData = new FormData();
                        formData.append('action', 'getPengajuanDetail');
                        formData.append('id_pengajuan', id_pengajuan);
                        fetch('api_riwayat_surat.php', { method: 'POST', body: formData }).then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                const p = data.data;
                                const val = (d) => d ? htmlspecialchars(d) : '-';
                                let catatanAdminHTML = p.status_pengajuan === 'Ditolak' && p.catatan_admin ? `<div class="detail-section-title" style="color: #dc3545;">Alasan Penolakan</div><div class="detail-label">Catatan dari Admin</div><div class="detail-value" style="color: #dc3545;">${val(p.catatan_admin)}</div>` : '';
                                let unduhSuratHTML = p.status_pengajuan === 'Selesai' && p.file_surat_selesai ? `<div class="detail-section-title" style="color: #28a745;">Surat Anda Telah Selesai</div><div style="grid-column: 1 / -1; text-align:center; padding: 20px 0;"><a href="../uploads/surat_selesai/${p.file_surat_selesai}" class="btn-download-surat" target="_blank"><ion-icon name="download-outline"></ion-icon> Unduh Surat Jadi (PDF)</a></div>` : '';
                                detailRiwayatContent.innerHTML = `<div class="detail-grid"><div class="detail-section-title">Detail Permohonan Anda</div><div class="detail-label">Jenis Surat</div><div class="detail-value"><strong>${val(p.nama_surat_lengkap)}</strong></div><div class="detail-label">Tanggal Pengajuan</div><div class="detail-value">${new Date(p.tanggal_pengajuan).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'})}</div><div class="detail-label">Keterangan Anda</div><div class="detail-value" style="white-space: pre-wrap;">${val(p.keterangan_tambahan)}</div><div class="detail-label">Status Saat Ini</div><div class="detail-value">${val(p.status_pengajuan)}</div>${catatanAdminHTML}${unduhSuratHTML}</div>`;
                            } else {
                                detailRiwayatContent.innerHTML = `<p style="text-align:center; color:red;">Gagal memuat data: ${data.message}</p>`;
                            }
                        }).catch(err => { detailRiwayatContent.innerHTML = `<p style="text-align:center; color:red;">Terjadi kesalahan jaringan.</p>`; });

                    } else if (batalButton) {
                        e.preventDefault();
                        const id_pengajuan = batalButton.dataset.id;
                        btnKonfirmasiYa.dataset.id = id_pengajuan;
                        modalKonfirmasiBatal.style.display = 'flex';
                    }
                });
            }
            
            btnKonfirmasiYa.addEventListener('click', function() {
                const id_pengajuan = this.dataset.id;
                modalKonfirmasiBatal.style.display = 'none';
                
                const formData = new FormData();
                formData.append('action', 'batalkanPengajuan');
                formData.append('id_pengajuan', id_pengajuan);

                fetch('api_riwayat_surat.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.status === 'success') {
                        const rowToRemove = document.querySelector(`tr[data-id='${id_pengajuan}']`);
                        if (rowToRemove) {
                            rowToRemove.remove();
                        }
                    }
                })
                .catch(err => {
                    alert('Terjadi kesalahan jaringan. Gagal membatalkan pengajuan.');
                    console.error(err);
                });
            });

            function htmlspecialchars(str) {
                if (typeof str !== 'string' || !str) return '';
                const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
                return str.replace(/[&<>"']/g, m => map[m]);
            }
        });
    </script>
</body>
</html>