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

// Query untuk mengambil semua pengajuan surat, DITAMBAHKAN m.nik
$sql_pengajuan = "
    SELECT p.id_pengajuan, p.jenis_surat, p.tanggal_pengajuan, p.status_pengajuan, m.nama_lengkap AS nama_pemohon, m.nik AS nik_pemohon
    FROM pengajuan_surat p
    JOIN penduduk_master m ON p.nik_pemohon = m.nik
    ORDER BY p.tanggal_pengajuan DESC, p.id_pengajuan DESC
";
$result_pengajuan = $conn->query($sql_pengajuan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Surat | SI-LAMBA</title>
    <link rel="stylesheet" href="assets/css/style_admin.css">
    <style>
        .details.manajemen-surat { display: block; }
        .manajemen-surat .recentOrders { display: block; }
        .table-wrapper { width: 100%; overflow-x: auto; }

        /* Aturan untuk membuat kolom Nama Pemohon rata kiri */
        .manajemen-surat table thead td:nth-child(2),
        .manajemen-surat table tbody td:nth-child(2) {
            text-align: left !important;
        }
        
        .filter-container { display: flex; gap: 15px; align-items: center; padding: 10px 0 20px 0; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { font-size: 0.8rem; color: #555; margin-bottom: 5px; }
        .filter-group input,
        .filter-group select { height: 40px; padding: 0 15px; border-radius: 6px; border: 1px solid #ccc; background: #fff; }
        .filter-group input { width: 300px; }
        .filter-group select { min-width: 180px; }

        .action-btns { white-space: nowrap; text-align: center; }
        .action-btns a { padding: 7px; font-size: 1.2rem; text-decoration: none; border-radius: 6px; margin: 0 3px; color: var(--white); line-height: 1; display: inline-block; }
        .btn-detail { background: #007bff; }
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: none; justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background: var(--white); padding: 0; border-radius: 15px; width: 100%; max-width: 700px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .modal-header { padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; }
        .modal-body { padding: 20px 30px; max-height: 70vh; overflow-y: auto; }
        .modal-header h2 { color: var(--blue); margin: 0; font-size: 1.25rem; }
        .close-btn { font-size: 1.8rem; cursor: pointer; background: none; border: none; }
        .modal-footer { padding: 20px 30px; display: flex; justify-content: flex-end; gap: 10px; background-color: #f9f9f9; border-top: 1px solid #eee; border-radius: 0 0 15px 15px; }
        .btn-modal { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
        .btn-batal { background: #6c757d; color: white; }
        .btn-simpan { background: var(--blue); color: white; }
        .detail-grid { display: grid; grid-template-columns: 180px 1fr; gap: 10px 15px; }
        .detail-label { font-weight: 600; color: #555; }
        .detail-value { color: #222; }
        .detail-section-title { grid-column: 1 / -1; margin-top: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; font-weight: 600; color: var(--blue); font-size: 1.1rem;}
        .berkas-list a { display: inline-block; margin-right: 15px; text-decoration: none; color: #007bff; font-weight: 500; }
        .berkas-list a:hover { text-decoration: underline; }
        .btn-modal.proses { background-color: #17a2b8; color: white; }
        .btn-modal.tolak { background-color: #dc3545; color: white; }
        .btn-modal.selesai { background-color: #28a745; color: white; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; }
        
        #notifikasiFooter .btn-modal {
            min-width: 120px;
        }
        #notifikasiJudul.success { color: #28a745; }
        #notifikasiJudul.error { color: #dc3545; }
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
            <div class="details manajemen-surat">
                <div class="recentOrders">
                    <div class="cardHeader">
                        <div><h2>Manajemen Pengajuan Surat</h2><p>Kelola semua permohonan surat dari penduduk</p></div>
                    </div>
                    
                    <div class="filter-container">
                        <div class="filter-group">
                            <label for="searchInput">Cari NIK atau Nama Pemohon</label>
                            <input type="text" id="searchInput" placeholder="Ketik untuk mencari...">
                        </div>
                        <div class="filter-group">
                            <label for="filterStatus">Filter Status Pengajuan</label>
                            <select id="filterStatus">
                                <option value="semua">Semua Status</option>
                                <option value="Diajukan">Diajukan</option>
                                <option value="Diproses">Diproses</option>
                                <option value="Selesai">Selesai</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <td>No</td><td>Nama Pemohon</td><td>Jenis Surat</td><td>Tanggal Pengajuan</td><td>Status</td><td style="text-align: center;">Aksi</td>
                                </tr>
                            </thead>
                            <tbody id="pengajuanTableBody">
                                <?php if ($result_pengajuan && $result_pengajuan->num_rows > 0): ?>
                                    <?php $no = 1; while($pengajuan = $result_pengajuan->fetch_assoc()): ?>
                                    <tr data-id-pengajuan="<?php echo $pengajuan['id_pengajuan']; ?>" data-nik="<?php echo htmlspecialchars($pengajuan['nik_pemohon']); ?>">
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($pengajuan['nama_pemohon']); ?></td>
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
                                            <a href="#" class="btn-detail" title="Lihat Detail Pengajuan" data-id="<?php echo $pengajuan['id_pengajuan']; ?>">
                                                <ion-icon name="eye-outline"></ion-icon>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align: center;">Belum ada pengajuan surat.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal-overlay" id="modalDetailSurat">
        <div class="modal-content">
            <div class="modal-header"><h2 id="detailJudul">Detail Pengajuan Surat</h2><button class="close-btn" data-close>&times;</button></div>
            <div class="modal-body" id="detailSuratContent"></div>
            <div class="modal-footer" id="detailSuratFooter"></div>
        </div>
    </div>

    <div class="modal-overlay" id="modalSelesaikanSurat">
        <div class="modal-content" style="max-width: 550px;">
            <div class="modal-header"><h2>Selesaikan Pengajuan & Unggah Surat</h2><button class="close-btn" data-close>&times;</button></div>
            <form id="formSelesaikanSurat" enctype="multipart/form-data">
                <div class="modal-body">
                    <p>Unggah file surat yang sudah selesai (dicap dan ditandatangani) dalam format PDF.</p>
                    <input type="hidden" name="id_pengajuan" id="selesaikanIdPengajuan">
                    <input type="hidden" name="action" value="selesaikanSurat">
                    <div class="form-group"><label for="file_surat">File Surat Jadi (PDF)</label><input type="file" id="file_surat" name="file_surat" accept=".pdf" required></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-batal" data-close>Batal</button>
                    <button type="submit" class="btn-modal btn-simpan">Unggah & Selesaikan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalTolakSurat">
        <div class="modal-content" style="max-width: 550px;">
            <div class="modal-header"><h2>Tolak Pengajuan Surat</h2><button class="close-btn" data-close>&times;</button></div>
            <form id="formTolakSurat">
                <div class="modal-body">
                    <p>Silakan masukkan alasan penolakan untuk pengajuan ini. Alasan akan dapat dilihat oleh pemohon.</p>
                    <input type="hidden" name="id_pengajuan" id="tolakIdPengajuan">
                    <input type="hidden" name="action" value="updateStatusSurat">
                    <input type="hidden" name="new_status" value="Ditolak">
                    <div class="form-group">
                        <label for="catatan_admin">Alasan Penolakan</label>
                        <textarea name="catatan_admin" id="catatan_admin" rows="4" required placeholder="Contoh: Berkas lampiran KTP tidak terbaca, mohon unggah ulang."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-batal" data-close>Batal</button>
                    <button type="submit" class="btn-modal tolak">Kirim Penolakan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalNotifikasi">
        <div class="modal-content" style="max-width: 480px;">
            <div class="modal-header">
                <h2 id="notifikasiJudul">Konfirmasi</h2>
                <button class="close-btn" data-close>&times;</button>
            </div>
            <div class="modal-body" id="notifikasiBody" style="font-size: 1.1rem; text-align: center; padding: 30px;">
                <p>Apakah Anda yakin?</p>
            </div>
            <div class="modal-footer" id="notifikasiFooter" style="justify-content: center;">
                </div>
        </div>
    </div>
    <script src="assets/js/main.js"></script>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Referensi ke semua modal
        const modalDetailSurat = document.getElementById('modalDetailSurat');
        const detailSuratContent = document.getElementById('detailSuratContent');
        const detailSuratFooter = document.getElementById('detailSuratFooter');
        const modalSelesaikanSurat = document.getElementById('modalSelesaikanSurat');
        const modalTolakSurat = document.getElementById('modalTolakSurat');
        const pengajuanTableBody = document.getElementById('pengajuanTableBody');

        const modalNotifikasi = document.getElementById('modalNotifikasi');
        const notifikasiJudul = document.getElementById('notifikasiJudul');
        const notifikasiBody = document.getElementById('notifikasiBody');
        const notifikasiFooter = document.getElementById('notifikasiFooter');
        
        const searchInput = document.getElementById('searchInput');
        const filterStatus = document.getElementById('filterStatus');

        function filterTable() {
            const searchText = searchInput.value.toUpperCase();
            const statusValue = filterStatus.value;
            let visibleCount = 0;
            const rows = pengajuanTableBody.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                if (cells.length > 0) {
                    const nik = row.dataset.nik.toUpperCase();
                    const nama = cells[1].textContent.toUpperCase();
                    const status = cells[4].querySelector('span').textContent;
                    const searchMatch = nik.includes(searchText) || nama.includes(searchText);
                    const statusMatch = (statusValue === 'semua') || (status === statusValue);

                    if (searchMatch && statusMatch) {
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
        
        function tampilkanNotifikasi(judul, pesan, tipe = 'alert', callback = null) {
            notifikasiJudul.textContent = judul;
            notifikasiBody.innerHTML = `<p>${pesan}</p>`;
            notifikasiFooter.innerHTML = ''; 

            notifikasiJudul.classList.remove('success', 'error');

            if (tipe === 'confirm') {
                const btnBatal = document.createElement('button');
                btnBatal.type = 'button';
                btnBatal.className = 'btn-modal btn-batal';
                btnBatal.textContent = 'Batal';
                btnBatal.onclick = () => modalNotifikasi.style.display = 'none';

                const btnKonfirmasi = document.createElement('button');
                btnKonfirmasi.type = 'button';
                btnKonfirmasi.className = 'btn-modal proses';
                btnKonfirmasi.textContent = 'Ya, Lanjutkan';
                btnKonfirmasi.onclick = () => {
                    modalNotifikasi.style.display = 'none';
                    if (callback) callback();
                };
                notifikasiFooter.appendChild(btnBatal);
                notifikasiFooter.appendChild(btnKonfirmasi);
            } else { 
                if (judul.toLowerCase() === 'berhasil') {
                    notifikasiJudul.classList.add('success');
                } else if (judul.toLowerCase() === 'gagal' || judul.toLowerCase() === 'error') {
                    notifikasiJudul.classList.add('error');
                }
                const btnOk = document.createElement('button');
                btnOk.type = 'button';
                btnOk.className = 'btn-modal btn-simpan';
                btnOk.textContent = 'OK';
                btnOk.onclick = () => {
                    modalNotifikasi.style.display = 'none';
                    if (callback) callback();
                };
                notifikasiFooter.appendChild(btnOk);
            }
            modalNotifikasi.style.display = 'flex';
        }
        
        document.querySelectorAll('[data-close]').forEach(button => {
            button.addEventListener('click', () => {
                button.closest('.modal-overlay').style.display = 'none';
            });
        });
        
        pengajuanTableBody.addEventListener('click', function(e) {
            const target = e.target.closest('a.btn-detail');
            if (!target) return;

            e.preventDefault();
            const id_pengajuan = target.dataset.id;
            
            detailSuratContent.innerHTML = '<p style="text-align:center;">Memuat data...</p>';
            detailSuratFooter.innerHTML = '<button type="button" class="btn-modal btn-batal" data-close>Tutup</button>';
            modalDetailSurat.style.display = 'flex';

            const formData = new FormData();
            formData.append('action', 'getPengajuanDetail');
            formData.append('id_pengajuan', id_pengajuan);

            fetch('api_manajemen_surat.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const p = data.data;
                    const val = (d) => d ? htmlspecialchars(d) : '-';
                    
                    let berkasHTML = '<div class="berkas-list">';
                    const basePath = '../User/uploads/dokumen_surat/';
                    if(p.file_ktp) berkasHTML += `<a href="${basePath}${p.file_ktp}" target="_blank">Lihat KTP</a>`;
                    if(p.file_kk) berkasHTML += `<a href="${basePath}${p.file_kk}" target="_blank">Lihat KK</a>`;
                    if(p.file_pendukung_lain1) berkasHTML += `<a href="${basePath}${p.file_pendukung_lain1}" target="_blank">Lihat Berkas 1</a>`;
                    if(p.file_pendukung_lain2) berkasHTML += `<a href="${basePath}${p.file_pendukung_lain2}" target="_blank">Lihat Berkas 2</a>`;
                    if(p.file_surat_selesai) berkasHTML += `<hr style="margin: 10px 0; border-top: 1px solid #eee;"><a href="../uploads/surat_selesai/${p.file_surat_selesai}" target="_blank" style="color: #28a745; font-weight: bold;">Lihat Surat Jadi (PDF)</a>`;
                    if(berkasHTML === '<div class="berkas-list">') berkasHTML += 'Tidak ada berkas dilampirkan.';
                    berkasHTML += '</div>';

                    detailSuratContent.innerHTML = `
                        <div class="detail-grid">
                            <div class="detail-section-title">Data Pemohon</div>
                            <div class="detail-label">Nama Lengkap</div><div class="detail-value">${val(p.nama_lengkap)}</div>
                            <div class="detail-label">NIK</div><div class="detail-value">${val(p.nik_pemohon)}</div>
                            <div class="detail-section-title">Detail Permohonan</div>
                            <div class="detail-label">Jenis Surat</div><div class="detail-value"><strong>${val(p.nama_surat_lengkap)}</strong></div>
                            <div class="detail-label">Tanggal Pengajuan</div><div class="detail-value">${new Date(p.tanggal_pengajuan).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'})}</div>
                            <div class="detail-label">Keterangan Warga</div><div class="detail-value">${val(p.keterangan_tambahan)}</div>
                            <div class="detail-label">Status Saat Ini</div><div class="detail-value">${val(p.status_pengajuan)}</div>
                            <div class="detail-label">Catatan Admin</div><div class="detail-value" style="color: #dc3545;">${val(p.catatan_admin)}</div>
                            <div class="detail-section-title">Berkas Lampiran</div>
                            <div class="detail-label">Dokumen</div><div class="detail-value">${berkasHTML}</div>
                        </div>`;
                    
                    detailSuratFooter.innerHTML = '';
                    if (p.status_pengajuan === 'Diajukan') {
                        detailSuratFooter.innerHTML += `<button type="button" class="btn-modal tolak" data-action="tolak" data-id="${p.id_pengajuan}">Tolak</button>`;
                        detailSuratFooter.innerHTML += `<button type="button" class="btn-modal proses" data-action="proses" data-id="${p.id_pengajuan}">Proses Surat</button>`;
                    } else if (p.status_pengajuan === 'Diproses') {
                        detailSuratFooter.innerHTML += `<button type="button" class="btn-modal tolak" data-action="tolak" data-id="${p.id_pengajuan}">Tolak</button>`;
                        detailSuratFooter.innerHTML += `<button type="button" class="btn-modal selesai" data-action="selesaikan" data-id="${p.id_pengajuan}">Selesaikan</button>`;
                    }
                    detailSuratFooter.innerHTML += '<button type="button" class="btn-modal btn-batal" data-close>Tutup</button>';
                    
                    detailSuratFooter.querySelector('[data-close]').addEventListener('click', () => modalDetailSurat.style.display = 'none');
                } else {
                    detailSuratContent.innerHTML = `<p style="text-align:center; color:red;">Gagal memuat data: ${data.message}</p>`;
                }
            });
        });

        detailSuratFooter.addEventListener('click', function(e) {
            const target = e.target;
            const action = target.dataset.action;
            const id = target.dataset.id;
            if (!action || !id) return;

            modalDetailSurat.style.display = 'none';

            if (action === 'proses') {
                tampilkanNotifikasi(
                    'Konfirmasi Proses Surat',
                    'Apakah Anda yakin ingin memproses surat ini? Status akan diubah menjadi "Diproses".',
                    'confirm',
                    () => { 
                        const formData = new FormData();
                        formData.append('action', 'updateStatusSurat');
                        formData.append('id_pengajuan', id);
                        formData.append('new_status', 'Diproses');
                        
                        fetch('api_manajemen_surat.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            tampilkanNotifikasi(
                                data.status === 'success' ? 'Berhasil' : 'Gagal',
                                data.message,
                                'alert',
                                () => { 
                                    if (data.status === 'success') {
                                        window.location.reload();
                                    }
                                }
                            );
                        })
                        .catch(err => {
                            tampilkanNotifikasi('Error', 'Terjadi kesalahan pada jaringan. Silakan coba lagi.', 'alert');
                        });
                    }
                );
            } else if (action === 'tolak') {
                document.getElementById('formTolakSurat').reset();
                document.getElementById('tolakIdPengajuan').value = id;
                modalTolakSurat.style.display = 'flex';
            } else if (action === 'selesaikan') {
                document.getElementById('selesaikanIdPengajuan').value = id;
                modalSelesaikanSurat.style.display = 'flex';
            }
        });

        // ==== AWAL BAGIAN YANG DIMODIFIKASI (TOLAK SURAT) ====
        document.getElementById('formTolakSurat').addEventListener('submit', function(e) {
            e.preventDefault();
            modalTolakSurat.style.display = 'none'; // Langsung tutup modal form
            
            fetch('api_manajemen_surat.php', { method: 'POST', body: new FormData(this) })
            .then(res => res.json())
            .then(data => {
                tampilkanNotifikasi(
                    data.status === 'success' ? 'Berhasil' : 'Gagal',
                    data.message,
                    'alert',
                    () => { if(data.status === 'success') window.location.reload(); }
                );
            })
            .catch(error => {
                tampilkanNotifikasi('Error', 'Terjadi kesalahan jaringan. Silakan coba lagi.', 'alert');
            });
        });
        // ==== AKHIR BAGIAN YANG DIMODIFIKASI (TOLAK SURAT) ====


        // ==== AWAL BAGIAN YANG DIMODIFIKASI (SELESAIKAN SURAT) ====
        document.getElementById('formSelesaikanSurat').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = "Mengunggah...";

            modalSelesaikanSurat.style.display = 'none'; // Langsung tutup modal form

            fetch('api_manajemen_surat.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    tampilkanNotifikasi(
                        'Berhasil',
                        data.message,
                        'alert',
                        () => window.location.reload()
                    );
                } else {
                    tampilkanNotifikasi('Gagal', data.message, 'alert');
                    // Kembalikan tombol ke keadaan semula jika gagal
                    submitButton.disabled = false;
                    submitButton.textContent = "Unggah & Selesaikan";
                }
            }).catch(error => {
                tampilkanNotifikasi('Error', 'Terjadi kesalahan jaringan. Silakan coba lagi.', 'alert');
                // Kembalikan tombol ke keadaan semula jika error
                submitButton.disabled = false;
                submitButton.textContent = "Unggah & Selesaikan";
            });
        });
        // ==== AKHIR BAGIAN YANG DIMODIFIKASI (SELESAIKAN SURAT) ====

        function htmlspecialchars(str) {
            if (typeof str !== 'string' || !str) return '';
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return str.replace(/[&<>"']/g, m => map[m]);
        }
    });
    </script>
</body>
</html>