<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'sales']);

// Cek PhpSpreadsheet
if (!file_exists('vendor/autoload.php')) {
    die('Library PhpSpreadsheet tidak ditemukan. Jalankan "composer require phpoffice/phpspreadsheet".');
}

use PhpOffice\PhpSpreadsheet\IOFactory;

$title = 'Import Data';
require_once 'includes/header.php';

$error_order = '';
$success_order = '';
$results_order = [];
$error_sekolah = '';
$success_sekolah = '';
$results_sekolah = [];

// ==================== PROSES IMPORT ORDER ====================
if (isset($_POST['import_order']) && isset($_FILES['file_excel_order']) && $_FILES['file_excel_order']['error'] == 0) {
    $file = $_FILES['file_excel_order']['tmp_name'];
    try {
        $spreadsheet = IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        $header = array_map('strtolower', array_map('trim', $rows[0]));
        $expected = ['produk', 'sekolah', 'kelas/mapel', 'tahun ajaran', 'sales', 'jumlah', 'keterangan', 'variasi'];
        if (array_diff($expected, $header)) {
            throw new Exception('Format kolom salah. Harus: ' . implode(', ', $expected));
        }
        
        $conn->begin_transaction();
        $success_count = 0;
        $fail_count = 0;
        $row_errors = [];
        $total = count($rows) - 1;
        
        for ($i = 1; $i <= $total; $i++) {
            $row = $rows[$i];
            if (empty($row[0]) && empty($row[1]) && empty($row[2])) continue;
            
            $produk_nama = trim($row[0]);
            $sekolah_nama = trim($row[1]);
            $kelas = trim($row[2]);
            $tahun_ajaran = trim($row[3]);
            $sales = trim($row[4]);
            $jumlah = (int) trim($row[5]);
            $keterangan = isset($row[6]) ? trim($row[6]) : '';
            $variasi = isset($row[7]) ? trim($row[7]) : '';
            
            if (empty($produk_nama) || empty($sekolah_nama) || empty($kelas) || empty($tahun_ajaran) || empty($sales) || $jumlah < 1) {
                $row_errors[] = "Baris $i: Data wajib tidak lengkap.";
                $fail_count++;
                continue;
            }
            
            // Cari produk ID
            $stmt = $conn->prepare("SELECT produk_id FROM master_produk WHERE nama_produk = ? AND aktif=1");
            $stmt->bind_param("s", $produk_nama);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows == 0) {
                $row_errors[] = "Baris $i: Produk '$produk_nama' tidak ditemukan.";
                $fail_count++;
                continue;
            }
            $produk_id = $res->fetch_assoc()['produk_id'];
            
            // Cari sekolah ID
            $stmt = $conn->prepare("SELECT sekolah_id FROM master_sekolah WHERE nama = ? AND aktif=1");
            $stmt->bind_param("s", $sekolah_nama);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows == 0) {
                $row_errors[] = "Baris $i: Sekolah '$sekolah_nama' tidak ditemukan.";
                $fail_count++;
                continue;
            }
            $sekolah_id = $res->fetch_assoc()['sekolah_id'];
            
            $tanggal = date('Y-m-d');
            $new_order_id = generateOrderId($conn);
            $stmt_insert = $conn->prepare("INSERT INTO orders 
                (order_id, tanggal, produk_id, sekolah_id, kelas_mapel, tahun_ajaran, sales_by, jumlah, keterangan, variasi, created_by) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt_insert->bind_param("sssssssisss", $new_order_id, $tanggal, $produk_id, $sekolah_id, $kelas, $tahun_ajaran, $sales, $jumlah, $keterangan, $variasi, $user_id);
            if ($stmt_insert->execute()) {
                logAktivitas($conn, $user_id, $role, "Import order via Excel", $new_order_id);
                $success_count++;
            } else {
                $row_errors[] = "Baris $i: Gagal disimpan.";
                $fail_count++;
            }
        }
        
        if ($fail_count > 0) {
            $conn->rollback();
            $error_order = "Import order dibatalkan karena ada $fail_count baris error.";
            $results_order = $row_errors;
        } else {
            $conn->commit();
            $success_order = "Berhasil mengimport $success_count order.";
        }
    } catch (Exception $e) {
        $conn->rollback();
        $error_order = "Error: " . $e->getMessage();
    }
}

// ==================== PROSES IMPORT SEKOLAH ====================
if (isset($_POST['import_sekolah']) && isset($_FILES['file_excel_sekolah']) && $_FILES['file_excel_sekolah']['error'] == 0) {
    $file = $_FILES['file_excel_sekolah']['tmp_name'];
    try {
        $spreadsheet = IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        $header = array_map('strtolower', array_map('trim', $rows[0]));
        $expected = ['nama sekolah', 'alamat', 'pic', 'telepon', 'keterangan'];
        if (array_diff($expected, $header)) {
            throw new Exception('Format kolom salah. Harus: ' . implode(', ', $expected));
        }
        
        $success_count = 0;
        $fail_count = 0;
        $row_errors = [];
        $total = count($rows) - 1;
        
        for ($i = 1; $i <= $total; $i++) {
            $row = $rows[$i];
            $nama = trim($row[0]);
            $alamat = isset($row[1]) ? trim($row[1]) : '';
            $pic = isset($row[2]) ? trim($row[2]) : '';
            $telepon = isset($row[3]) ? trim($row[3]) : '';
            $keterangan = isset($row[4]) ? trim($row[4]) : '';
            
            if (empty($nama)) {
                $row_errors[] = "Baris $i: Nama sekolah wajib diisi.";
                $fail_count++;
                continue;
            }
            
            // Cek apakah sudah ada
            $check = $conn->query("SELECT id FROM master_sekolah WHERE nama = '" . $conn->real_escape_string($nama) . "'");
            if ($check->num_rows > 0) {
                // Update
                $id = $check->fetch_assoc()['id'];
                $stmt = $conn->prepare("UPDATE master_sekolah SET alamat=?, pic=?, telepon=?, keterangan=?, aktif=1 WHERE id=?");
                $stmt->bind_param("ssssi", $alamat, $pic, $telepon, $keterangan, $id);
                $stmt->execute();
                logAktivitas($conn, $user_id, $role, "Update sekolah via import: $nama");
            } else {
                // Insert
                $stmt = $conn->prepare("INSERT INTO master_sekolah (nama, alamat, pic, telepon, keterangan, aktif) VALUES (?,?,?,?,?,1)");
                $stmt->bind_param("sssss", $nama, $alamat, $pic, $telepon, $keterangan);
                $stmt->execute();
                logAktivitas($conn, $user_id, $role, "Import sekolah baru: $nama");
            }
            $success_count++;
        }
        
        $success_sekolah = "Berhasil mengimport/update $success_count sekolah.";
        if (!empty($row_errors)) {
            $error_sekolah = "Ada $fail_count baris error.";
            $results_sekolah = $row_errors;
        }
    } catch (Exception $e) {
        $error_sekolah = "Error: " . $e->getMessage();
    }
}

// ==================== DOWNLOAD TEMPLATE ORDER ====================
if (isset($_GET['download_template_order'])) {
    require_once 'vendor/autoload.php';
    ob_clean();
    
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setCellValue('A1', 'Produk');
    $sheet->setCellValue('B1', 'Sekolah');
    $sheet->setCellValue('C1', 'Kelas/Mapel');
    $sheet->setCellValue('D1', 'Tahun Ajaran');
    $sheet->setCellValue('E1', 'Sales');
    $sheet->setCellValue('F1', 'Jumlah');
    $sheet->setCellValue('G1', 'Keterangan');
    $sheet->setCellValue('H1', 'Variasi');
    $sheet->setCellValue('A2', 'Buku LKS');
    $sheet->setCellValue('B2', 'SDN 1 Contoh');
    $sheet->setCellValue('C2', 'VII / MTK');
    $sheet->setCellValue('D2', '2024/2025');
    $sheet->setCellValue('E2', 'Budi');
    $sheet->setCellValue('F2', 100);
    $sheet->setCellValue('G2', 'Catatan');
    $sheet->setCellValue('H2', 'Cover:Softcover; Warna:Merah');
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="template_import_order.xlsx"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// ==================== DOWNLOAD TEMPLATE SEKOLAH ====================
if (isset($_GET['download_template_sekolah'])) {
    require_once 'vendor/autoload.php';
    
    // Bersihkan output buffer
    ob_clean();
    
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setCellValue('A1', 'Nama Sekolah');
    $sheet->setCellValue('B1', 'Alamat');
    $sheet->setCellValue('C1', 'PIC');
    $sheet->setCellValue('D1', 'Telepon');
    $sheet->setCellValue('E1', 'Keterangan');
    $sheet->setCellValue('A2', 'SDN 1 Contoh');
    $sheet->setCellValue('B2', 'Jl. Merdeka No. 1');
    $sheet->setCellValue('C2', 'Bapak Joko');
    $sheet->setCellValue('D2', '08123456789');
    $sheet->setCellValue('E2', 'Dekat lapangan');
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="template_import_sekolah.xlsx"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

?>

<h4 class="mb-4"><i class="fas fa-file-import me-2"></i>Import Data</h4>

<!-- ======================= IMPORT ORDER ======================= -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-primary text-white fw-bold">
    <i class="fas fa-shopping-cart me-2"></i>Import Order dari Excel
  </div>
  <div class="card-body">
    <?php if ($error_order): ?>
      <div class="alert alert-danger"><?= $error_order ?></div>
    <?php endif; ?>
    <?php if ($success_order): ?>
      <div class="alert alert-success"><?= $success_order ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <div class="mb-3">
        <label class="form-label">Pilih File Excel (.xlsx)</label>
        <input type="file" name="file_excel_order" class="form-control" accept=".xlsx" required>
      </div>
      <button type="submit" name="import_order" class="btn btn-primary"><i class="fas fa-upload me-1"></i> Import Order</button>
      <a href="?download_template_order=1" class="btn btn-success"><i class="fas fa-download me-1"></i> Download Template Order</a>
    </form>
    <small class="text-muted mt-2 d-block">
      Kolom: <strong>Produk, Sekolah, Kelas/Mapel, Tahun Ajaran, Sales, Jumlah, Keterangan, Variasi</strong>
    </small>
    <?php if (!empty($results_order)): ?>
      <ul class="list-group mt-3">
        <?php foreach ($results_order as $msg): ?>
          <li class="list-group-item list-group-item-danger"><?= $msg ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<!-- ======================= IMPORT SEKOLAH ======================= -->
<div class="card shadow-sm">
  <div class="card-header bg-info text-white fw-bold">
    <i class="fas fa-school me-2"></i>Import Master Sekolah
  </div>
  <div class="card-body">
    <?php if ($error_sekolah): ?>
      <div class="alert alert-danger"><?= $error_sekolah ?></div>
    <?php endif; ?>
    <?php if ($success_sekolah): ?>
      <div class="alert alert-success"><?= $success_sekolah ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <div class="mb-3">
        <label class="form-label">Pilih File Excel (.xlsx)</label>
        <input type="file" name="file_excel_sekolah" class="form-control" accept=".xlsx" required>
      </div>
      <button type="submit" name="import_sekolah" class="btn btn-info"><i class="fas fa-upload me-1"></i> Import Sekolah</button>
      <a href="?download_template_sekolah=1" class="btn btn-success"><i class="fas fa-download me-1"></i> Download Template Sekolah</a>
    </form>
    <small class="text-muted mt-2 d-block">
      Kolom: <strong>Nama Sekolah, Alamat, PIC, Telepon, Keterangan</strong><br>
      Jika nama sekolah sudah ada, data akan diperbarui (update alamat, PIC, dll).
    </small>
    <?php if (!empty($results_sekolah)): ?>
      <ul class="list-group mt-3">
        <?php foreach ($results_sekolah as $msg): ?>
          <li class="list-group-item list-group-item-warning"><?= $msg ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>