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

// 1. Ambil data pengguna, di-JOIN dengan penduduk_master untuk mendapatkan nama terbaru
$sql_users = "
    SELECT u.id, u.nik, m.nama_lengkap AS name, u.created_at, u.last_login 
    FROM users u
    JOIN penduduk_master m ON u.nik = m.nik
    ORDER BY COALESCE(u.last_login, u.created_at) DESC
";
$result_users = $conn->query($sql_users);

// 2. Ambil HANYA data penduduk yang BELUM punya akun, diurutkan A-Z
$sql_unregistered = "
    SELECT m.nik, m.nama_lengkap
    FROM penduduk_master m
    LEFT JOIN users u ON m.nik = u.nik
    WHERE u.nik IS NULL
    ORDER BY m.nama_lengkap ASC
";
$result_unregistered = $conn->query($sql_unregistered);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Layanan Mandiri | SI-LAMBA</title>
    <link rel="stylesheet" href="assets/css/style_admin.css">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css"/>

    <style>
        .details.layanan-mandiri { display: block; }
        .cardHeader { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .cardHeader .search-box { position: relative; width: 300px; }
        .cardHeader .search-box input { width: 100%; height: 40px; border-radius: 40px; padding: 5px 20px 5px 45px; font-size: 1rem; outline: none; border: 1px solid var(--black2); }
        .cardHeader .search-box ion-icon { position: absolute; top: 50%; left: 15px; transform: translateY(-50%); font-size: 1.2rem; }
        .btn-tambah { background: var(--blue); color: var(--white); padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
        .action-btns a { padding: 7px; font-size: 1.2rem; text-decoration: none; border-radius: 6px; margin: 0 5px; color: var(--white); line-height: 1; display: inline-block; }
        .btn-reset { background: #1795ce; }
        .btn-hapus { background: #f00; }
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: none; justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background: var(--white); padding: 0; border-radius: 15px; width: 100%; max-width: 600px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); position: relative; overflow: visible; }
        .modal-header { padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; }
        .modal-body { padding: 20px 30px; }
        .modal-header h2 { color: var(--blue); margin: 0; font-size: 1.25rem; }
        .close-btn { font-size: 1.8rem; cursor: pointer; background: none; border: none; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; }
        .modal-footer { padding: 20px 30px; display: flex; justify-content: flex-end; gap: 10px; background-color: #f9f9f9; border-top: 1px solid #eee; border-bottom-left-radius: 15px; border-bottom-right-radius: 15px; }
        .btn-modal { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
        .btn-batal { background: #6c757d; color: white; }
        .btn-simpan { background: var(--blue); color: white; }
        .choices__list--dropdown { z-index: 10001; }
        .pin-notif-header { background-color: #1795ce; color: white; padding: 15px 30px; border-radius: 15px 15px 0 0; }
        .pin-notif-body { padding: 25px 30px; line-height: 1.6; }
        .pin-notif-body strong { font-size: 1.5rem; color: var(--blue); }
        .pin-notif-footer { padding: 15px 30px; text-align: right; background-color: #f9f9f9; border-top: 1px solid #eee; border-radius: 0 0 15px 15px; }
        .btn-tutup { background: #ffc107; color: #212529; }
        .confirm-header { padding: 15px 20px; display: flex; align-items: center; gap: 10px; font-size: 1.1rem; font-weight: 600; border-bottom: 1px solid #eee; border-radius: 15px 15px 0 0; }
        .confirm-header.delete { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        .confirm-header.reset { background-color: #cce5ff; color: #004085; border-color: #b8daff; }
        .confirm-body { padding: 25px 20px; text-align: center; font-size: 1.1rem; }
        .confirm-footer { padding: 15px 20px; background-color: #f9f9f9; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px; border-radius: 0 0 15px 15px; }
        .btn-confirm-hapus { background-color: #dc3545; color: white; }
        .btn-confirm-reset { background-color: #007bff; color: white; }
        .reset-body ul { text-align: left; margin: 15px; padding-left: 20px; font-size: 0.95rem; color: #555;}
        .reset-body ul li { margin-bottom: 10px; }
        .details.layanan-mandiri .recentOrders table th,
        .details.layanan-mandiri .recentOrders table td { padding: 12px 15px; vertical-align: middle; }
        .details.layanan-mandiri .recentOrders table th { font-weight: 600; }
        .details.layanan-mandiri .recentOrders table th:nth-child(1), .details.layanan-mandiri .recentOrders table td:nth-child(1),
        .details.layanan-mandiri .recentOrders table th:nth-child(4), .details.layanan-mandiri .recentOrders table td:nth-child(4),
        .details.layanan-mandiri .recentOrders table th:nth-child(5), .details.layanan-mandiri .recentOrders table td:nth-child(5),
        .details.layanan-mandiri .recentOrders table th:nth-child(6), .details.layanan-mandiri .recentOrders table td:nth-child(6) { text-align: center; }
        .details.layanan-mandiri .recentOrders table th:nth-child(2), .details.layanan-mandiri .recentOrders table td:nth-child(2),
        .details.layanan-mandiri .recentOrders table th:nth-child(3), .details.layanan-mandiri .recentOrders table td:nth-child(3) { text-align: left !important; }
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

            <div class="details layanan-mandiri">
                <div class="recentOrders">
                    <div class="cardHeader">
                        <div>
                            <h2>Pendaftar Layanan Mandiri</h2>
                            <p>Kelola akun pengguna layanan mandiri</p>
                        </div>
                        <div class="search-box">
                            <input type="text" id="searchInput" placeholder="Cari NIK atau Nama...">
                            <ion-icon name="search-outline"></ion-icon>
                        </div>
                        <a href="#" class="btn-tambah" id="btnTambahPengguna">
                            <ion-icon name="add-outline"></ion-icon> Tambah Pengguna
                        </a>
                    </div>
                    
                    <div id="alert-container"></div>

                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIK</th>
                                <th>Nama Penduduk</th>
                                <th>Tanggal Dibuat</th>
                                <th>Login Terakhir</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="userTableBody">
                            <?php if ($result_users && $result_users->num_rows > 0): ?>
                                <?php $no = 1; while($user = $result_users->fetch_assoc()): ?>
                                <tr data-id="<?php echo $user['id']; ?>">
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($user['nik']); ?></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo date('d M Y, H:i', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php 
                                        if (!empty($user['last_login'])) {
                                            echo date('d M Y, H:i', strtotime($user['last_login']));
                                        } else {
                                            echo '<span style="color: #999;">Belum pernah login</span>';
                                        }
                                        ?>
                                    </td>
                                    <td class="action-btns">
                                        <a href="#" class="btn-reset" title="Reset Password" data-nik="<?php echo htmlspecialchars($user['nik']); ?>"><ion-icon name="key-outline"></ion-icon></a>
                                        <a href="#" class="btn-hapus" title="Hapus Akun" data-id="<?php echo $user['id']; ?>" data-nik="<?php echo htmlspecialchars($user['nik']); ?>" data-name="<?php echo htmlspecialchars($user['name']); ?>"><ion-icon name="trash-outline"></ion-icon></a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">Belum ada pengguna terdaftar.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalTambahPengguna">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Buat Akun & PIN Warga</h2>
                <button class="close-btn" data-close>&times;</button>
            </div>
            <div class="modal-body">
                <form id="formTambahPengguna">
                    <div class="form-group">
                        <label for="nikPenduduk">Cari NIK / Nama Penduduk</label>
                        <select id="nikPenduduk" name="nik" required></select>
                    </div>
                    <div class="form-group">
                        <label for="pin">PIN</label>
                        <input type="text" id="pin" name="pin" placeholder="Kosongkan untuk PIN acak" maxlength="6" pattern="\d*">
                        <p style="font-size: 0.8rem; color: #f00; margin-top: 5px;">Hanya 6 digit Angka.</p>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-batal" data-close>Batal</button>
                <button type="submit" form="formTambahPengguna" class="btn-modal btn-simpan">Simpan</button>
            </div>
        </div>
    </div>
    
    <div class="modal-overlay" id="modalPinNotif">
        <div class="modal-content">
            <div class="pin-notif-header">
                <h2>PIN Warga (<span id="notifNamaWarga"></span>)</h2>
                <button class="close-btn" data-close>&times;</button>
            </div>
            <div class="pin-notif-body">
                <p>Berikut adalah kode pin yang baru saja di hasilkan, silakan dicatat atau diingat dengan baik, kode pin ini sangat rahasia, dan hanya bisa dilihat sekali ini lalu setelah itu hanya bisa di reset saja.</p>
                <p>Kode PIN : <strong id="notifPinWarga"></strong></p>
            </div>
            <div class="pin-notif-footer">
                <button type="button" class="btn-modal btn-tutup" id="tutupPinNotifBtn">
                    <ion-icon name="checkmark-circle-outline"></ion-icon> Tutup
                </button>
            </div>
        </div>
    </div>
    
    <div class="modal-overlay" id="modalKonfirmasiHapus">
        <div class="modal-content" style="max-width: 500px;">
            <div class="confirm-header delete">
                <ion-icon name="warning-outline"></ion-icon> Konfirmasi Hapus
            </div>
            <div class="confirm-body">
                <p>Apakah Anda yakin ingin menghapus akun <br><strong id="hapusNamaWarga"></strong>?</p>
                <small>Tindakan ini tidak dapat dibatalkan.</small>
            </div>
            <div class="confirm-footer">
                <button type="button" class="btn-modal btn-batal" data-close>Tutup</button>
                <button type="button" class="btn-modal btn-confirm-hapus" id="btnKonfirmasiHapus">Hapus</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalResetPin">
        <div class="modal-content" style="max-width: 550px;">
            <div class="modal-header">
                <h2>Reset PIN Warga (<span id="resetNamaWarga"></span>)</h2>
                <button class="close-btn" data-close>&times;</button>
            </div>
            <div class="modal-body reset-body">
                <p>Sistem akan membuat PIN acak 6 digit untuk warga ini.</p>
                <ul>
                    <li>PIN baru akan ditampilkan di layar setelah proses ini selesai.</li>
                    <li>Harap catat dan berikan PIN baru kepada warga yang bersangkutan.</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-batal" data-close>Batal</button>
                <button type="button" class="btn-modal btn-confirm-reset" id="btnKonfirmasiReset">
                    <ion-icon name="key-outline"></ion-icon> Reset PIN
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const API_URL = 'api_layanan_handler.php';
        const nikPendudukChoices = new Choices('#nikPenduduk', {
            searchEnabled: true,
            itemSelectText: 'Pilih',
            searchPlaceholderValue: 'Ketik NIK atau nama untuk mencari...',
            noResultsText: 'Tidak ada hasil ditemukan',
            noChoicesText: 'Tidak ada pilihan lagi',
            fuseOptions: { threshold: 0.2 },
        });
        
        function populateChoices() {
            const choices_data = [
                { value: '', label: '-- Ketik untuk mencari --', placeholder: true }
                <?php if ($result_unregistered && $result_unregistered->num_rows > 0): ?>
                    <?php mysqli_data_seek($result_unregistered, 0); ?>
                    <?php while($row = $result_unregistered->fetch_assoc()): ?>
                        , {
                            value: '<?php echo htmlspecialchars($row['nik'], ENT_QUOTES); ?>',
                            label: '<?php echo htmlspecialchars($row['nik'] . ' - ' . $row['nama_lengkap'], ENT_QUOTES); ?>'
                        }
                    <?php endwhile; ?>
                <?php endif; ?>
            ];
            nikPendudukChoices.setChoices(choices_data, 'value', 'label', true);
        }
        populateChoices();

        const allModals = document.querySelectorAll('.modal-overlay');
        const modalTambah = document.getElementById('modalTambahPengguna');
        const modalPinNotif = document.getElementById('modalPinNotif');
        const modalKonfirmasiHapus = document.getElementById('modalKonfirmasiHapus');
        const modalResetPin = document.getElementById('modalResetPin');
        
        document.querySelectorAll('[data-close]').forEach(button => {
            button.addEventListener('click', () => {
                button.closest('.modal-overlay').style.display = 'none';
            });
        });
        
        document.getElementById('btnTambahPengguna').addEventListener('click', (e) => { e.preventDefault(); modalTambah.style.display = 'flex'; });
        document.getElementById('tutupPinNotifBtn').addEventListener('click', () => { window.location.reload(); });
        
        document.getElementById('formTambahPengguna').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'addUser');
            fetch(API_URL, { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                modalTambah.style.display = 'none';
                if (data.status === 'success') {
                    document.getElementById('notifNamaWarga').textContent = data.newUserData.name.split(' ')[0];
                    document.getElementById('notifPinWarga').textContent = data.newUserData.pin;
                    modalPinNotif.style.display = 'flex';
                } else {
                    alert('Gagal: ' + data.message);
                }
            }).catch(error => alert('Terjadi kesalahan Jaringan: ' + error));
        });

        document.getElementById('userTableBody').addEventListener('click', function(e) {
            const target = e.target.closest('a');
            if (!target) return;

            if (target.classList.contains('btn-hapus')) {
                e.preventDefault();
                document.getElementById('hapusNamaWarga').textContent = target.dataset.name;
                const btnHapus = document.getElementById('btnKonfirmasiHapus');
                btnHapus.dataset.id = target.dataset.id;
                btnHapus.dataset.nik = target.dataset.nik;
                btnHapus.dataset.name = target.dataset.name;
                modalKonfirmasiHapus.style.display = 'flex';
            }
            
            if (target.classList.contains('btn-reset')) {
                e.preventDefault();
                const userName = target.closest('tr').querySelector('td:nth-child(3)').textContent;
                document.getElementById('resetNamaWarga').textContent = userName.split(' ')[0];
                document.getElementById('btnKonfirmasiReset').dataset.nik = target.dataset.nik;
                modalResetPin.style.display = 'flex';
            }
        });

        document.getElementById('btnKonfirmasiHapus').addEventListener('click', function() {
            const formData = new FormData();
            formData.append('action', 'deleteUser');
            formData.append('id', this.dataset.id);
            fetch(API_URL, { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    modalKonfirmasiHapus.style.display = 'none';
                    if (data.status === 'success') {
                        document.querySelector(`tr[data-id='${this.dataset.id}']`).remove();
                        nikPendudukChoices.setChoices([{ value: this.dataset.nik, label: `${this.dataset.nik} - ${this.dataset.name}` }], 'value', 'label', false);
                        alert('Akun berhasil dihapus.');
                    } else {
                        alert('Gagal menghapus: ' + data.message);
                    }
                });
        });

        document.getElementById('btnKonfirmasiReset').addEventListener('click', function() {
            const formData = new FormData();
            formData.append('action', 'resetPassword');
            formData.append('nik', this.dataset.nik);
            fetch(API_URL, { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    modalResetPin.style.display = 'none';
                    if (data.status === 'success') {
                        document.getElementById('notifNamaWarga').textContent = document.getElementById('resetNamaWarga').textContent;
                        document.getElementById('notifPinWarga').textContent = data.newPin;
                        modalPinNotif.style.display = 'flex';
                    } else {
                        alert('Gagal mereset: ' + data.message);
                    }
                });
        });

        document.getElementById('searchInput').addEventListener('keyup', function() {
            const filter = this.value.toUpperCase();
            const rows = document.getElementById('userTableBody').getElementsByTagName('tr');
            let visibleCount = 0;
            for (let i = 0; i < rows.length; i++) {
                let cells = rows[i].getElementsByTagName('td');
                if (cells.length > 2) {
                    let nikCell = cells[1].textContent || cells[1].innerText;
                    let nameCell = cells[2].textContent || cells[2].innerText;
                    if (nikCell.toUpperCase().indexOf(filter) > -1 || nameCell.toUpperCase().indexOf(filter) > -1) {
                        rows[i].style.display = "";
                        visibleCount++;
                        cells[0].textContent = visibleCount;
                    } else {
                        rows[i].style.display = "none";
                    }
                }
            }
        });
    });
    </script>
</body>
</html>