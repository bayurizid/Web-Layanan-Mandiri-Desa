<?php
session_start();
// Keamanan: Pastikan hanya admin yang bisa mengakses halaman ini
if (!isset($_SESSION['nik']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Login/index.php");
    exit();
}
require_once '../Login/config.php';

// Ambil nama admin dari session untuk ditampilkan di top bar
$nama_admin = htmlspecialchars($_SESSION['name'] ?? 'Admin');

// Query untuk mengambil semua data penduduk, termasuk data untuk form edit
$sql_penduduk = "
    SELECT 
        m.nik, m.nama_lengkap, m.alamat, m.jenis_kelamin, m.tempat_lahir, m.tanggal_lahir,
        u.nik AS registered_nik
    FROM 
        penduduk_master m
    LEFT JOIN 
        users u ON m.nik = u.nik
    ORDER BY 
        m.nama_lengkap ASC
";
$result_penduduk = $conn->query($sql_penduduk);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penduduk | SI-LAMBA</title>
    <link rel="stylesheet" href="assets/css/style_admin.css">

    <style>
        .details.data-penduduk { display: block; }
        .action-btns { white-space: nowrap; }
        .action-btns a { padding: 7px; font-size: 1.2rem; text-decoration: none; border-radius: 6px; margin: 0 3px; color: var(--white); line-height: 1; display: inline-block; }
        .btn-detail { background: #007bff; }
        .btn-edit { background: #ffc107; }
        .btn-hapus { background: #dc3545; }
        .btn-tambah { background: var(--blue); color: var(--white); padding: 10px 15px; border-radius: 6px; text-decoration: none; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
        
        .status { padding: 4px 8px; border-radius: 6px; color: var(--white); font-size: 0.85rem; font-weight: 500; white-space: nowrap; }
        .status.registered { background: #28a745; }
        .status.not-registered { background: #6c757d; }
        
        .data-penduduk table th,
        .data-penduduk table td { padding: 12px 15px; vertical-align: middle; }
        .data-penduduk table th { font-weight: 600; }
        .data-penduduk table th:nth-child(1), .data-penduduk table td:nth-child(1),
        .data-penduduk table th:nth-child(5), .data-penduduk table td:nth-child(5),
        .data-penduduk table th:nth-child(6), .data-penduduk table td:nth-child(6),
        .data-penduduk table th:nth-child(7), .data-penduduk table td:nth-child(7) { text-align: center; }
        .details.data-penduduk .recentOrders table th:nth-child(2),
        .details.data-penduduk .recentOrders table td:nth-child(2),
        .details.data-penduduk .recentOrders table th:nth-child(3),
        .details.data-penduduk .recentOrders table td:nth-child(3) { text-align: left !important; }
        
        .filter-container { display: flex; gap: 15px; align-items: center; padding: 10px 0 20px 0; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { font-size: 0.8rem; color: #555; margin-bottom: 5px; }
        .filter-group input,
        .filter-group select { height: 40px; padding: 0 15px; border-radius: 6px; border: 1px solid #ccc; background: #fff; }
        .filter-group input { width: 300px; }
        .filter-group select { min-width: 180px; }

        .table-wrapper { width: 100%; overflow-x: auto; }
        .details.data-penduduk .recentOrders { display: block; }
        .main-actions { display: flex; gap: 10px; }

        /* Style untuk Modal */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: none; justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background: var(--white); padding: 0; border-radius: 15px; width: 100%; max-width: 600px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); position: relative; }
        .modal-header { padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; }
        .modal-body { padding: 20px 30px; max-height: 70vh; overflow-y: auto; }
        .modal-header h2 { color: var(--blue); margin: 0; font-size: 1.25rem; }
        .close-btn { font-size: 1.8rem; cursor: pointer; background: none; border: none; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; font-family: "Ubuntu", sans-serif; }
        .modal-footer { padding: 20px 30px; display: flex; justify-content: flex-end; gap: 10px; background-color: #f9f9f9; border-top: 1px solid #eee; border-radius: 0 0 15px 15px; }
        .btn-modal { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
        .btn-batal { background: #6c757d; color: white; }
        .btn-simpan { background: var(--blue); color: white; }

        .confirm-header { padding: 15px 20px; display: flex; align-items: center; gap: 10px; font-size: 1.1rem; font-weight: 600; border-bottom: 1px solid #eee; border-radius: 15px 15px 0 0; }
        .confirm-header.delete { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        .confirm-body { padding: 25px 20px; text-align: center; font-size: 1.1rem; }
        .confirm-footer { padding: 15px 20px; background-color: #f9f9f9; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px; border-radius: 0 0 15px 15px; }
        .btn-confirm-hapus { background-color: #dc3545; color: white; }
        
        .detail-content { display: grid; grid-template-columns: 150px 1fr; gap: 15px 20px; align-items: center; }
        .detail-photo { grid-column: 1 / -1; text-align: center; margin-bottom: 10px; }
        .detail-photo img { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid #eee; }
        .detail-label { font-weight: 600; color: #555; }
        .detail-value { color: #222; }
        .detail-section-title { grid-column: 1 / -1; margin-top: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; font-weight: 600; color: var(--blue); }

        #addNama, #editNama {
        text-transform: uppercase;
        }

        /* === AWAL CSS NOTIFIKASI KUSTOM === */
        #notifikasiHeader.success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        #notifikasiHeader.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }
        /* === AKHIR CSS NOTIFIKASI KUSTOM === */
    </style>
</head>
<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>
        <div class="main">
            <div class="topbar">
                <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
                <div class="user">
                    <span class="admin-name"><?php echo $nama_admin; ?></span>
                    <img src="../IMG/admin_datang.png" alt="Foto Admin">
                </div>
            </div>

            <div class="details data-penduduk">
                <div class="recentOrders">
                    <div class="cardHeader">
                        <h2>Data Induk Penduduk</h2>
                        <div class="main-actions">
                            <a href="#" class="btn-tambah" id="btnTambahPenduduk"><ion-icon name="add-outline"></ion-icon> Tambah Baru</a>
                            <a href="#" class="btn-tambah" id="btnImporData" style="background-color: #17a2b8;"><ion-icon name="cloud-upload-outline"></ion-icon> Impor Data</a>
                            <a href="export_handler.php" class="btn-tambah" style="background-color: #28a745;"><ion-icon name="download-outline"></ion-icon> Ekspor Data</a>
                        </div>
                    </div>
                    
                    <div class="filter-container">
                        <div class="filter-group">
                            <label for="searchInput">Cari NIK atau Nama</label>
                            <input type="text" id="searchInput" placeholder="Ketik untuk mencari...">
                        </div>
                        <div class="filter-group">
                            <label for="filterStatus">Filter Status Akun</label>
                            <select id="filterStatus">
                                <option value="semua">Semua Status</option>
                                <option value="Terdaftar">Terdaftar</option>
                                <option value="Belum Terdaftar">Belum Terdaftar</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="filterGender">Filter Jenis Kelamin</label>
                            <select id="filterGender">
                                <option value="semua">Semua Gender</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NIK</th>
                                    <th>Nama Lengkap</th>
                                    <th>Alamat</th>
                                    <th>L/P</th>
                                    <th>Status Akun</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="pendudukTableBody">
                                <?php if ($result_penduduk && $result_penduduk->num_rows > 0): ?>
                                    <?php $no = 1; while($penduduk = $result_penduduk->fetch_assoc()): ?>
                                    <tr data-nik="<?php echo htmlspecialchars($penduduk['nik']); ?>"
                                        data-nama="<?php echo htmlspecialchars($penduduk['nama_lengkap']); ?>"
                                        data-alamat="<?php echo htmlspecialchars($penduduk['alamat']); ?>"
                                        data-gender="<?php echo htmlspecialchars($penduduk['jenis_kelamin']); ?>"
                                        data-tempat-lahir="<?php echo htmlspecialchars($penduduk['tempat_lahir']); ?>"
                                        data-tanggal-lahir="<?php echo htmlspecialchars($penduduk['tanggal_lahir']); ?>">
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($penduduk['nik']); ?></td>
                                        <td><?php echo htmlspecialchars($penduduk['nama_lengkap']); ?></td>
                                        <td><?php echo htmlspecialchars($penduduk['alamat']); ?></td>
                                        <td><?php echo ($penduduk['jenis_kelamin'] == 'Laki-laki') ? 'L' : 'P'; ?></td>
                                        <td>
                                            <?php if (!is_null($penduduk['registered_nik'])) { echo '<span class="status registered">Terdaftar</span>'; } else { echo '<span class="status not-registered">Belum Terdaftar</span>'; } ?>
                                        </td>
                                        <td class="action-btns">
                                            <a href="#" class="btn-detail" title="Lihat Detail"><ion-icon name="eye-outline"></ion-icon></a>
                                            <a href="#" class="btn-edit" title="Ubah Data"><ion-icon name="pencil-outline"></ion-icon></a>
                                            <a href="#" class="btn-hapus" title="Hapus Data"><ion-icon name="trash-outline"></ion-icon></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" style="text-align: center;">Data penduduk tidak ditemukan.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal-overlay" id="modalTambahPenduduk">
        <div class="modal-content">
            <div class="modal-header"><h2>Tambah Data Penduduk Baru</h2><button class="close-btn" data-close>&times;</button></div>
            <form id="formTambahPenduduk">
                <div class="modal-body">
                    <div class="form-group"><label for="addNik">NIK</label><input type="text" id="addNik" name="nik" required maxlength="16" pattern="\d{16}" title="NIK harus 16 digit angka"></div>
                    <div class="form-group"><label for="addNama">Nama Lengkap</label><input type="text" id="addNama" name="nama_lengkap" required></div>
                    <div class="form-group"><label for="addTempatLahir">Tempat Lahir</label><input type="text" id="addTempatLahir" name="tempat_lahir"></div>
                    <div class="form-group"><label for="addTanggalLahir">Tanggal Lahir</label><input type="date" id="addTanggalLahir" name="tanggal_lahir"></div>
                    <div class="form-group"><label for="addAlamat">Alamat</label><textarea id="addAlamat" name="alamat" rows="3" required></textarea></div>
                    <div class="form-group"><label for="addGender">Jenis Kelamin</label><select id="addGender" name="jenis_kelamin" required><option value="">-- Pilih --</option><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-batal" data-close>Batal</button>
                    <button type="submit" class="btn-modal btn-simpan">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalImporData">
        <div class="modal-content">
            <div class="modal-header"><h2>Impor Data Penduduk dari CSV</h2><button class="close-btn" data-close>&times;</button></div>
            <form id="formImporData" enctype="multipart/form-data">
                <div class="modal-body">
                    <p>Unggah file CSV untuk menambahkan atau memperbarui data penduduk secara massal.</p>
                    <strong>Format CSV Wajib (dengan header):</strong>
                    <ol style="font-size: 0.9rem; margin: 10px 0 20px 20px;">
                        <li>Kolom 1: NIK (16 digit, wajib)</li>
                        <li>Kolom 2: Nama Lengkap (wajib)</li>
                        <li>Kolom 3: Tempat Lahir</li>
                        <li>Kolom 4: Tanggal Lahir (format: YYYY-MM-DD)</li>
                        <li>Kolom 5: Jenis Kelamin (teks: 'Laki-laki' atau 'Perempuan', wajib)</li>
                        <li>Kolom 6: Alamat (wajib)</li>
                    </ol>
                    <div class="form-group">
                        <label for="file_impor">Pilih File CSV</label>
                        <input type="file" id="file_impor" name="file_impor" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-batal" data-close>Batal</button>
                    <button type="submit" class="btn-modal btn-simpan">Unggah & Proses</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalUbahPenduduk">
        <div class="modal-content">
            <div class="modal-header"><h2>Ubah Data Penduduk</h2><button class="close-btn" data-close>&times;</button></div>
            <form id="formUbahPenduduk">
                <div class="modal-body">
                    <div class="form-group"><label for="editNik">NIK</label><input type="text" id="editNik" name="nik" readonly style="background-color: #e9ecef; cursor: not-allowed;"></div>
                    <div class="form-group"><label for="editNama">Nama Lengkap</label><input type="text" id="editNama" name="nama_lengkap" required></div>
                    <div class="form-group"><label for="editTempatLahir">Tempat Lahir</label><input type="text" id="editTempatLahir" name="tempat_lahir"></div>
                    <div class="form-group"><label for="editTanggalLahir">Tanggal Lahir</label><input type="date" id="editTanggalLahir" name="tanggal_lahir"></div>
                    <div class="form-group"><label for="editAlamat">Alamat</label><textarea id="editAlamat" name="alamat" rows="3" required></textarea></div>
                    <div class="form-group"><label for="editGender">Jenis Kelamin</label><select id="editGender" name="jenis_kelamin" required><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-batal" data-close>Batal</button>
                    <button type="submit" class="btn-modal btn-simpan">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalKonfirmasiHapus">
       <div class="modal-content" style="max-width: 500px;">
            <div class="confirm-header delete"><ion-icon name="warning-outline"></ion-icon>Konfirmasi Hapus</div>
            <div class="confirm-body">
                <p>Apakah Anda yakin ingin menghapus data penduduk: <br><strong id="hapusNamaPenduduk"></strong>?</p>
                <small style="color: #dc3545;">Tindakan ini akan menghapus semua data terkait dan tidak dapat dibatalkan.</small>
            </div>
            <div class="confirm-footer">
                <button type="button" class="btn-modal btn-batal" data-close>Tutup</button>
                <button type="button" class="btn-modal btn-confirm-hapus" id="btnKonfirmasiHapus">Ya, Hapus</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalDetailPenduduk">
        <div class="modal-content">
            <div class="modal-header"><h2>Detail Data Penduduk</h2><button class="close-btn" data-close>&times;</button></div>
            <div class="modal-body" id="detailBodyContent"><p style="text-align:center;">Memuat data...</p></div>
            <div class="modal-footer"><button type="button" class="btn-modal btn-batal" data-close>Tutup</button></div>
        </div>
    </div>

    <div class="modal-overlay" id="modalNotifikasi">
        <div class="modal-content" style="max-width: 480px;">
            <div class="modal-header" id="notifikasiHeader">
                <h2 id="notifikasiJudul">Notifikasi</h2>
            </div>
            <div class="modal-body" style="text-align: center; padding: 25px 20px; font-size: 1.1rem;">
                <p id="notifikasiPesan"></p>
            </div>
            <div class="modal-footer" style="justify-content: center;">
                <button type="button" class="btn-modal btn-simpan" id="notifikasiBtnOk">OK</button>
            </div>
        </div>
    </div>
    <script src="assets/js/main.js"></script>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const API_URL = 'api_data_penduduk.php';
        
        // --- Referensi Elemen ---
        const pendudukTableBody = document.getElementById('pendudukTableBody');
        const searchInput = document.getElementById('searchInput');
        const filterStatus = document.getElementById('filterStatus');
        const filterGender = document.getElementById('filterGender');

        // --- Referensi Modal ---
        const modalTambahPenduduk = document.getElementById('modalTambahPenduduk');
        const modalImporData = document.getElementById('modalImporData');
        const modalUbahPenduduk = document.getElementById('modalUbahPenduduk');
        const modalKonfirmasiHapus = document.getElementById('modalKonfirmasiHapus');
        const modalDetailPenduduk = document.getElementById('modalDetailPenduduk');
        
        // === AWAL REFERENSI MODAL NOTIFIKASI BARU ===
        const modalNotifikasi = document.getElementById('modalNotifikasi');
        const notifikasiHeader = document.getElementById('notifikasiHeader');
        const notifikasiJudul = document.getElementById('notifikasiJudul');
        const notifikasiPesan = document.getElementById('notifikasiPesan');
        const notifikasiBtnOk = document.getElementById('notifikasiBtnOk');
        // === AKHIR REFERENSI MODAL NOTIFIKASI BARU ===

        // --- Logika Filter Tabel ---
        function filterTable() {
            const searchText = searchInput.value.toUpperCase();
            const statusValue = filterStatus.value;
            const genderValue = filterGender.value;
            let visibleCount = 0;
            const rows = pendudukTableBody.getElementsByTagName('tr');
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                if (cells.length > 0) {
                    const nik = cells[1].textContent.toUpperCase();
                    const nama = cells[2].textContent.toUpperCase();
                    const gender = cells[4].textContent;
                    const status = cells[5].querySelector('span').textContent;
                    const searchMatch = nik.includes(searchText) || nama.includes(searchText);
                    const statusMatch = (statusValue === 'semua') || (status === statusValue);
                    const genderMatch = (genderValue === 'semua') || (gender.startsWith(genderValue));
                    if (searchMatch && statusMatch && genderMatch) {
                        row.style.display = "";
                        visibleCount++;
                        cells[0].textContent = visibleCount;
                    } else {
                        row.style.display = "none";
                    }
                }
            }
        }
        searchInput.addEventListener('keyup', filterTable);
        filterStatus.addEventListener('change', filterTable);
        filterGender.addEventListener('change', filterTable);
        
        // --- Logika Buka/Tutup Modal ---
        document.querySelectorAll('[data-close]').forEach(button => {
            button.addEventListener('click', () => button.closest('.modal-overlay').style.display = 'none');
        });
        document.getElementById('btnTambahPenduduk').addEventListener('click', e => {
            e.preventDefault();
            document.getElementById('formTambahPenduduk').reset();
            modalTambahPenduduk.style.display = 'flex';
        });
        document.getElementById('btnImporData').addEventListener('click', e => {
            e.preventDefault();
            document.getElementById('formImporData').reset();
            modalImporData.style.display = 'flex';
        });

        // --- Event Listener Utama untuk Aksi Tabel (Detail, Ubah, Hapus) ---
        pendudukTableBody.addEventListener('click', function(e) {
            const target = e.target.closest('a');
            if (!target) return;
            e.preventDefault();
            const tr = target.closest('tr');
            const nik = tr.dataset.nik;

            if (target.classList.contains('btn-detail')) {
                const detailBody = document.getElementById('detailBodyContent');
                detailBody.innerHTML = '<p style="text-align:center;">Memuat data...</p>';
                modalDetailPenduduk.style.display = 'flex';
                fetchAPIData({ action: 'getDetailPenduduk', nik: nik }, 'detail');
            } else if (target.classList.contains('btn-edit')) {
                document.getElementById('editNik').value = nik;
                document.getElementById('editNama').value = tr.dataset.nama;
                document.getElementById('editAlamat').value = tr.dataset.alamat;
                document.getElementById('editGender').value = tr.dataset.gender;
                document.getElementById('editTempatLahir').value = tr.dataset.tempatLahir;
                document.getElementById('editTanggalLahir').value = tr.dataset.tanggalLahir;
                modalUbahPenduduk.style.display = 'flex';
            } else if (target.classList.contains('btn-hapus')) {
                document.getElementById('hapusNamaPenduduk').textContent = tr.dataset.nama;
                document.getElementById('btnKonfirmasiHapus').dataset.nik = nik;
                modalKonfirmasiHapus.style.display = 'flex';
            }
        });

        // --- Event Listener untuk Form dan Tombol Konfirmasi ---
        document.getElementById('formTambahPenduduk').addEventListener('submit', function(e) {
            e.preventDefault();
            fetchAPIData(new FormData(this), 'add');
        });
        document.getElementById('formImporData').addEventListener('submit', function(e) {
            e.preventDefault();
            const submitButton = this.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = "Memproses...";
            fetch('import_handler.php', { method: 'POST', body: new FormData(this) })
                .then(response => response.json())
                .then(data => {
                    tampilkanNotifikasi(data.status === 'success' ? 'Berhasil' : 'Gagal', data.message, () => {
                         if (data.status === 'success') window.location.reload();
                    });
                })
                .catch(error => tampilkanNotifikasi('Error', 'Terjadi kesalahan jaringan.'))
                .finally(() => {
                    submitButton.disabled = false;
                    submitButton.textContent = "Unggah & Proses";
                    modalImporData.style.display = 'none';
                });
        });
        document.getElementById('formUbahPenduduk').addEventListener('submit', function(e) {
            e.preventDefault();
            fetchAPIData(new FormData(this), 'update');
        });
        document.getElementById('btnKonfirmasiHapus').addEventListener('click', function() {
            fetchAPIData({ action: 'deletePenduduk', nik: this.dataset.nik }, 'delete');
        });

        // --- Fungsi Helper ---

        // === AWAL FUNGSI NOTIFIKASI KUSTOM BARU ===
        function tampilkanNotifikasi(judul, pesan, callback = null) {
            notifikasiJudul.textContent = judul;
            notifikasiPesan.textContent = pesan;
            notifikasiHeader.classList.remove('success', 'error');

            if (judul.toLowerCase() === 'berhasil') {
                notifikasiHeader.classList.add('success');
            } else if (judul.toLowerCase() === 'gagal' || judul.toLowerCase() === 'error') {
                notifikasiHeader.classList.add('error');
            }

            modalNotifikasi.style.display = 'flex';

            notifikasiBtnOk.onclick = () => {
                modalNotifikasi.style.display = 'none';
                if (callback) {
                    callback();
                }
            };
        }
        // === AKHIR FUNGSI NOTIFIKASI KUSTOM BARU ===

        function fetchAPIData(formData, type) {
            let body;
            let action = type + 'Penduduk';
            if (formData instanceof FormData) {
                if (!formData.has('action')) formData.append('action', action);
                body = formData;
            } else {
                body = new URLSearchParams(formData).toString();
            }
            fetch(API_URL, {
                method: 'POST',
                headers: formData instanceof FormData ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body
            }).then(response => response.json()).then(data => {
                if (data.status === 'success') {
                    handleSuccess(data, type);
                } else {
                    // MODIFIKASI: Gunakan notifikasi kustom untuk pesan gagal
                    tampilkanNotifikasi('Gagal', data.message);
                }
            }).catch(error => {
                // MODIFIKASI: Gunakan notifikasi kustom untuk pesan error jaringan
                tampilkanNotifikasi('Error', 'Terjadi kesalahan jaringan: ' + error)
            });
        }

        function handleSuccess(data, type) {
            switch(type) {
                case 'add':
                    // MODIFIKASI: Ganti alert dengan notifikasi kustom
                    modalTambahPenduduk.style.display = 'none';
                    tampilkanNotifikasi('Berhasil', data.message, () => {
                        window.location.reload();
                    });
                    break;
                case 'update':
                    modalUbahPenduduk.style.display = 'none';
                    const updated = data.updatedData;
                    const row = document.querySelector(`tr[data-nik='${updated.nik}']`);
                    if (row) {
                        row.querySelector('td:nth-child(3)').textContent = updated.nama_lengkap;
                        row.querySelector('td:nth-child(4)').textContent = updated.alamat;
                        row.querySelector('td:nth-child(5)').textContent = (updated.jenis_kelamin === 'Laki-laki') ? 'L' : 'P';
                        row.dataset.nama = updated.nama_lengkap;
                        row.dataset.alamat = updated.alamat;
                        row.dataset.gender = updated.jenis_kelamin;
                        row.dataset.tempatLahir = updated.tempat_lahir;
                        row.dataset.tanggalLahir = updated.tanggal_lahir;
                    }
                    // MODIFIKASI: Ganti alert dengan notifikasi kustom (opsional, tapi lebih konsisten)
                    tampilkanNotifikasi('Berhasil', data.message);
                    break;
                case 'delete':
                    modalKonfirmasiHapus.style.display = 'none';
                    document.querySelector(`tr[data-nik='${document.getElementById('btnKonfirmasiHapus').dataset.nik}']`).remove();
                    filterTable();
                     // MODIFIKASI: Ganti alert dengan notifikasi kustom
                    tampilkanNotifikasi('Berhasil', data.message);
                    break;
                case 'detail':
                    const p = data.data;
                    const detailBody = document.getElementById('detailBodyContent');
                    const defaultPhoto = 'https://via.placeholder.com/120?text=' + p.nama_lengkap.charAt(0);
                    const photoSrc = p.foto_profil && p.foto_profil !== 'default.png' ? `../uploads/profil/${p.foto_profil}` : defaultPhoto;
                    const val = (d) => d ? htmlspecialchars(d) : '-';
                    detailBody.innerHTML = `
                        <div class="detail-photo"><img src="${photoSrc}" alt="Foto Profil" onerror="this.onerror=null;this.src='${defaultPhoto}';"></div>
                        <div class="detail-content">
                            <div class="detail-label">Status Akun</div><div class="detail-value">${p.registered_nik ? '<span class="status registered">Terdaftar</span>' : '<span class="status not-registered">Belum Terdaftar</span>'}</div>
                            <div class="detail-section-title">Data Diri</div>
                            <div class="detail-label">NIK</div><div class="detail-value">${val(p.nik)}</div>
                            <div class="detail-label">Nama Lengkap</div><div class="detail-value">${val(p.nama_lengkap)}</div>
                            <div class="detail-label">Tempat, Tgl Lahir</div><div class="detail-value">${val(p.tempat_lahir)}, ${p.tanggal_lahir ? new Date(p.tanggal_lahir).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'}) : '-'}</div>
                            <div class="detail-label">Jenis Kelamin</div><div class="detail-value">${val(p.jenis_kelamin)}</div><div class="detail-label">Gol. Darah</div><div class="detail-value">${val(p.golongan_darah)}</div>
                            <div class="detail-label">Agama</div><div class="detail-value">${val(p.agama)}</div>
                            <div class="detail-section-title">Informasi Kontak & Alamat</div>
                            <div class="detail-label">Alamat</div><div class="detail-value">${val(p.alamat)}</div>
                            <div class="detail-label">No. Telepon</div><div class="detail-value">${val(p.nomor_telepon)}</div>
                            <div class="detail-label">Email</div><div class="detail-value">${val(p.email)}</div>
                            <div class="detail-section-title">Informasi Tambahan</div>
                            <div class="detail-label">Status Perkawinan</div><div class="detail-value">${val(p.status_perkawinan)}</div>
                            <div class="detail-label">Pekerjaan</div><div class="detail-value">${val(p.pekerjaan)}</div>
                            <div class="detail-label">Pendidikan Terakhir</div><div class="detail-value">${val(p.pendidikan_terakhir)}</div>
                            <div class="detail-label">Kewarganegaraan</div><div class="detail-value">${val(p.kewarganegaraan)}</div>
                            <div class="detail-label">Nama Ayah</div><div class="detail-value">${val(p.nama_ayah)}</div>
                            <div class="detail-label">Nama Ibu</div><div class="detail-value">${val(p.nama_ibu)}</div>
                        </div>`;
                    break;
            }
        }
        function htmlspecialchars(str) {
            if (typeof str !== 'string' || !str) return '';
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return str.replace(/[&<>"']/g, m => map[m]);
        }
    });
    </script>
</body>
</html>