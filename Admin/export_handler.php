<?php
session_start();
// Keamanan: Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['nik']) || $_SESSION['role'] !== 'admin') {
    die("Akses tidak diizinkan.");
}

// 1. Panggil semua library yang dibutuhkan dari Composer
// Sesuaikan path jika direktori vendor Anda berada di lokasi yang berbeda.
require_once __DIR__ . '/../vendor/autoload.php';
require_once '../Login/config.php';

// Menggunakan class-class dari library PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

// 2. Buat objek spreadsheet baru
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Penduduk'); // Memberi nama pada sheet

// 3. Atur Judul dan Header Laporan
// Judul Utama
$sheet->mergeCells('A1:F1');
$sheet->setCellValue('A1', 'DATA INDUK PENDUDUK');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Sub-judul (Tanggal Ekspor)
$sheet->mergeCells('A2:F2');
$sheet->setCellValue('A2', 'Diekspor pada: ' . date('d F Y, H:i:s'));
$sheet->getStyle('A2')->getFont()->setItalic(true);
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Header Tabel di baris ke-4
$headers = ['NIK', 'Nama Lengkap', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Alamat'];
$sheet->fromArray($headers, NULL, 'A4');

// Memberi style pada header (background, font tebal, border)
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2A2185']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]]
];
$sheet->getStyle('A4:F4')->applyFromArray($headerStyle);

// 4. Ambil data dari database
$sql = "SELECT nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat FROM penduduk_master ORDER BY nama_lengkap ASC";
$result = $conn->query($sql);

// 5. Tulis data ke dalam spreadsheet, dimulai dari baris ke-5
if ($result && $result->num_rows > 0) {
    $rowNumber = 5;
    while ($row = $result->fetch_assoc()) {
        $rowData = [
            // Menambahkan ' sebelum NIK agar tidak dianggap angka scientific oleh Excel
            "'" . $row['nik'], 
            $row['nama_lengkap'],
            $row['tempat_lahir'],
            $row['tanggal_lahir'],
            $row['jenis_kelamin'],
            $row['alamat']
        ];
        $sheet->fromArray($rowData, NULL, 'A' . $rowNumber);
        $rowNumber++;
    }
    // Menambahkan border ke semua sel data
    $sheet->getStyle('A5:F' . ($rowNumber - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
}
$conn->close();

// 6. Atur lebar kolom otomatis agar data terlihat rapi
foreach (range('A', 'F') as $columnID) {
    $sheet->getColumnDimension($columnID)->setAutoSize(true);
}

// 7. Kirim file Excel ke browser untuk diunduh
$filename = "data_penduduk_" . date('Y-m-d') . ".xlsx";
// Header HTTP untuk memberitahu browser bahwa ini adalah file Excel
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Membuat writer dan menyimpan file ke output stream PHP
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>