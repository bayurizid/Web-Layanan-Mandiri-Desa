<?php
session_start();
if (!isset($_SESSION['nik']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Login/index.php");
    exit();
}

require_once '../Login/config.php';

// Ambil nama admin dari session untuk ditampilkan di top bar
$nama_admin = htmlspecialchars($_SESSION['name'] ?? 'Admin');

// Data untuk Card Box
$total_penduduk = $conn->query("SELECT COUNT(*) as total FROM penduduk_master")->fetch_assoc()['total'];
$total_akun = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$pengajuan_baru = $conn->query("SELECT COUNT(*) as total FROM pengajuan_surat WHERE status_pengajuan = 'Diajukan'")->fetch_assoc()['total'];
$surat_selesai = $conn->query("SELECT COUNT(*) as total FROM pengajuan_surat WHERE status_pengajuan = 'Selesai'")->fetch_assoc()['total'];

// Data untuk Grafik Tren
$chart_labels = [];
$chart_data_values = [];
$data_per_tanggal = [];
for ($i = 6; $i >= 0; $i--) {
    $tanggal = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('d M', strtotime($tanggal));
    $data_per_tanggal[$tanggal] = 0;
}
$sql_chart = "SELECT DATE(tanggal_pengajuan) as tanggal, COUNT(*) as jumlah FROM pengajuan_surat WHERE tanggal_pengajuan >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(tanggal_pengajuan)";
$result_chart = $conn->query($sql_chart);
if($result_chart) {
    while($row = $result_chart->fetch_assoc()) {
        $data_per_tanggal[$row['tanggal']] = $row['jumlah'];
    }
}
$chart_data_values = array_values($data_per_tanggal);

// Data untuk Tabel Pengajuan Terbaru
$sql_pengajuan_terbaru = "SELECT p.jenis_surat, p.status_pengajuan, m.nama_lengkap FROM pengajuan_surat p JOIN penduduk_master m ON p.nik_pemohon = m.nik WHERE p.status_pengajuan = 'Diajukan' ORDER BY p.tanggal_pengajuan DESC LIMIT 8";
$result_pengajuan_terbaru = $conn->query($sql_pengajuan_terbaru);

// Fungsi helper
function getNamaSuratLengkap($kode_surat) {
    require_once '../User/surat_config.php';
    $all_configs = getSuratConfig();
    return $all_configs[$kode_surat]['nama_lengkap'] ?? $kode_surat;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | SI-LAMBA</title>
    <link rel="stylesheet" href="assets/css/style_admin.css">
    <style>
        .charts-container { padding: 20px; }
        .chartBox { background: var(--white); padding: 20px; border-radius: 20px; box-shadow: 0 7px 25px rgba(0, 0, 0, 0.08); }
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

            <div class="cardBox">
                <a href="data_penduduk.php" class="dashboard-card-link">
                    <div class="card">
                        <div><div class="numbers"><?php echo $total_penduduk; ?></div><div class="cardName">Total Penduduk</div></div>
                        <div class="iconBx"><ion-icon name="people-circle-outline"></ion-icon></div>
                    </div>
                </a>
                <a href="data_penduduk.php" class="dashboard-card-link">
                    <div class="card">
                        <div><div class="numbers"><?php echo $total_akun; ?></div><div class="cardName">Akun Terdaftar</div></div>
                        <div class="iconBx"><ion-icon name="person-add-outline"></ion-icon></div>
                    </div>
                </a>
                <a href="manajemen_surat.php" class="dashboard-card-link">
                    <div class="card">
                        <div><div class="numbers"><?php echo $pengajuan_baru; ?></div><div class="cardName">Pengajuan Baru</div></div>
                        <div class="iconBx"><ion-icon name="mail-unread-outline"></ion-icon></div>
                    </div>
                </a>
                <a href="manajemen_surat.php" class="dashboard-card-link">
                    <div class="card">
                        <div><div class="numbers"><?php echo $surat_selesai; ?></div><div class="cardName">Total Surat Selesai</div></div>
                        <div class="iconBx"><ion-icon name="checkmark-done-outline"></ion-icon></div>
                    </div>
                </a>
            </div>

            <div class="charts-container">
                <div class="chartBox">
                    <h2 style="color: var(--blue); margin-bottom: 15px;">Tren Pengajuan Surat (7 Hari Terakhir)</h2>
                    <canvas id="suratTrendChart"></canvas>
                </div>
            </div>

            <div class="details">
                <div class="recentOrders" style="grid-column: 1 / -1;">
                    <div class="cardHeader">
                        <h2>Pengajuan Surat Terbaru (Perlu Diproses)</h2>
                        <a href="manajemen_surat.php" class="btn">Lihat Semua</a>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <td>Nama Pemohon</td><td>Jenis Surat</td><td>Status</td>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_pengajuan_terbaru && $result_pengajuan_terbaru->num_rows > 0): ?>
                                <?php while($pengajuan = $result_pengajuan_terbaru->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($pengajuan['nama_lengkap']); ?></td>
                                    <td><?php echo htmlspecialchars(getNamaSuratLengkap($pengajuan['jenis_surat'])); ?></td>
                                    <td><span class="status pending"><?php echo htmlspecialchars($pengajuan['status_pengajuan']); ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="3" style="text-align: center;">Tidak ada pengajuan surat baru.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('suratTrendChart').getContext('2d');
        const labels = <?php echo json_encode($chart_labels); ?>;
        const dataValues = <?php echo json_encode($chart_data_values); ?>;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Pengajuan',
                    data: dataValues,
                    backgroundColor: 'rgba(42, 33, 133, 0.1)',
                    borderColor: 'rgba(42, 33, 133, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true,
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    });
    </script>
</body>
</html>