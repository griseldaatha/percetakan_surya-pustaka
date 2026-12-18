<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'owner']);
require_once 'includes/db.php';
require_once 'includes/functions.php';

ignore_user_abort(true);
set_time_limit(120);

const ACTION_DOWNLOAD = 'download';
const ACTION_PRINT = 'print';
const MAX_PRINT_ITEMS = 300;
const TOTAL_COLUMN_WIDTH = 16;
const DISCOUNT_COLUMN_WIDTH = 14;

$action = $_GET['action'] ?? ACTION_DOWNLOAD;
if (!in_array($action, [ACTION_DOWNLOAD, ACTION_PRINT], true)) {
    $action = ACTION_DOWNLOAD;
}

$isPrint = ($action === ACTION_PRINT);

$ids = [];
if (isset($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map(function($id) use ($conn) { return $conn->real_escape_string($id); }, $_POST['ids']);
} elseif (isset($_GET['id'])) {
    $ids = [$conn->real_escape_string($_GET['id'])];
}

$ids = array_unique(array_filter($ids));

if (empty($ids)) {
    die("Silakan pilih minimal satu invoice.");
}

$tempFile = null;
$excel = null;
$workbook = null;
$sheet = null;

try {
    $conn->begin_transaction();

    $in_placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql_header = "SELECT i.*, o.order_id, o.sekolah_id, s.nama AS nama_sekolah, s.alamat AS alamat_sekolah 
                   FROM invoices i
                   JOIN orders o ON i.order_id = o.order_id
                   JOIN master_sekolah s ON o.sekolah_id = s.sekolah_id
                   WHERE i.invoice_id IN ($in_placeholders)
                   ORDER BY i.tanggal_invoice ASC, i.invoice_id ASC";
    
    $stmt_h = $conn->prepare($sql_header);
    $stmt_h->execute($ids);
    $res_h = $stmt_h->get_result();
    
    $invoices = [];
    $sekolah_id_check = null;
    $nama_sekolah = '';
    $alamat_sekolah = '';
    
    $tot_subtotal = 0;
    $tot_diskon = 0;
    $tot_pajak = 0;
    $grand_total = 0;
    
    $invoice_ids = [];
    $order_ids = [];

    while ($inv = $res_h->fetch_assoc()) {
        if ($sekolah_id_check === null) {
            $sekolah_id_check = $inv['sekolah_id'];
            $nama_sekolah = $inv['nama_sekolah'];
            $alamat_sekolah = $inv['alamat_sekolah'];
        } elseif ($sekolah_id_check !== $inv['sekolah_id']) {
            throw new Exception("Invoice yang dipilih harus berasal dari sekolah yang sama.");
        }
        
        $invoices[] = $inv;
        $tot_subtotal += $inv['subtotal'];
        $tot_diskon += $inv['diskon'];
        $tot_pajak += $inv['pajak'];
        $grand_total += $inv['total'];
        
        $invoice_ids[] = $inv['invoice_id'];
        $order_ids[] = $inv['order_id'];
    }
    
    if (count($invoices) !== count($ids)) {
        throw new Exception("Sebagian invoice yang dipilih sudah tidak dapat diproses. Silakan muat ulang halaman dan pilih kembali invoice yang valid.");
    }
    
    $in_orders = implode(',', array_fill(0, count($order_ids), '?'));
    $sql_detail = "SELECT o.order_id_real, o.jumlah, o.harga_satuan, o.kelas_mapel, o.produk_id,
                   p.nama_produk
                   FROM (
                       SELECT order_id AS order_id_real, jumlah, harga_satuan, kelas_mapel, produk_id 
                       FROM orders 
                       WHERE order_id IN ($in_orders)
                   ) o
                   JOIN master_produk p ON o.produk_id = p.produk_id";
    
    $stmt_d = $conn->prepare($sql_detail);
    $stmt_d->execute($order_ids);
    $res_d = $stmt_d->get_result();
    
    $order_details = [];
    while ($row = $res_d->fetch_assoc()) {
        $order_details[$row['order_id_real']] = $row;
    }
    
    $items = [];
    foreach ($invoices as $inv) {
        if (isset($order_details[$inv['order_id']])) {
            $item = $order_details[$inv['order_id']];
            $item['snapshot_harga'] = $inv['harga_satuan'];
            $item['snapshot_subtotal'] = $inv['subtotal'];
            $item['snapshot_diskon'] = $inv['diskon'];
            $items[] = $item;
        }
    }
    
    if (empty($items)) {
        throw new Exception("Detail produk untuk invoice ini tidak ditemukan.");
    }
    
    if (count($items) > MAX_PRINT_ITEMS) {
        throw new Exception("Kapasitas maksimal ekspor gabungan (" . MAX_PRINT_ITEMS . " item) terlampaui. Silakan pecah tagihan dalam beberapa tahapan cetak untuk menghindari beban berat pada memori Excel.");
    }

    $bank_info = 'Pembayaran dapat dilakukan melalui Bank BCA, Mandiri, BNI';
    $res_set = $conn->query("SELECT `value` FROM pengaturan WHERE `key` = 'bank_info'");
    if ($r = $res_set->fetch_assoc()) {
        $bank_info = $r['value'];
    }

    if (count($invoices) > 1) {
        $log_msg = "Mencetak Nota Gabungan\n\nSekolah:\n$nama_sekolah\n\nJumlah Invoice:\n" . count($invoices) . "\n\nInvoice ID:\n" . implode(", ", $invoice_ids) . "\n\nGrand Total:\nRp " . number_format($grand_total, 2, ',', '.');
    } else {
        $log_msg = "Mencetak Invoice " . $invoice_ids[0];
    }

    $math_diff = abs(($tot_subtotal - $tot_diskon + $tot_pajak) - $grand_total);
    if ($math_diff > 1) {
        $log_msg .= "\n\n[WARNING] Terdapat inkonsistensi perhitungan pada snapshot invoice (Selisih: Rp " . number_format($math_diff, 2, ',', '.') . ").";
    }

    logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], $log_msg);

    $conn->commit();

} catch (Exception $e) {
    if (isset($conn) && $conn->ping()) {
        $conn->rollback();
    }
    die($e->getMessage());
}

try {
    if (!class_exists('COM')) {
        throw new Exception("Ekstensi COM belum aktif (com_dotnet di php.ini).");
    }

    $templatePath = __DIR__ . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'Template Nota Surya Pustaka.xlsx';
    if (!file_exists($templatePath)) {
        throw new Exception("Template Excel tidak ditemukan di path: " . $templatePath);
    }

    $tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('invoice_', true) . '.xlsx';
    if (!copy($templatePath, $tempFile)) {
        throw new Exception("Gagal menyalin template ke direktori sementara.");
    }

    try {
        $excel = new COM("Excel.Application");
    } catch (Throwable $e) {
        throw new Exception("Gagal menjalankan MS Excel. Apakah MS Excel Desktop sudah terinstall? (" . $e->getMessage() . ")");
    }

    $excel->Visible = false;
    $excel->DisplayAlerts = false;
    $excel->ScreenUpdating = false;
    try { $excel->AutomationSecurity = 3; } catch (Throwable $t) {}

    $workbook = $excel->Workbooks->Open($tempFile, 0);
    $sheet = $workbook->Worksheets(1);

    // Header Nota
    $sheet->Range("C6")->Value = $nama_sekolah;
    $sheet->Range("C7")->Value = $alamat_sekolah ?? '-';
    
    // Generate ID Nota Gabungan unik berdasarkan tanggal asli invoice
    $tanggal_transaksi = date('d/m/Y', strtotime($invoices[0]['tanggal_invoice']));
    $nota_gabungan = "INV" . $tanggal_transaksi . rand(100, 999);
    
    // Taruh daftar nomor invoice di No. Order (G7)
    if (count($invoices) > 1) {
        $inv_text = $nota_gabungan;
    } else {
        $inv_text = $invoice_ids[0];
    }
    $sheet->Range("G7")->Value = $inv_text;

    // Perbaikan 2: Gunakan tanggal realtime saat proses cetak
    $excelDateRealtime = (time() / 86400) + 25569;
    $sheet->Range("G9")->Value2 = $excelDateRealtime;

    // Hitung pergeseran baris
    $N = count($items);
    $K = max(0, $N - 9);

    if ($K > 0) {
        for ($i = 0; $i < $K; $i++) {
            $sheet->Range("21:21")->EntireRow->Insert();
        }
    }

    $startRow = 13;
    foreach ($items as $index => $item) {
        $rowNum = $startRow + $index;
        
        $kode_produk = $item['produk_id'];
        $satuan = 'Eks';

        $sheet->Range("B" . $rowNum)->Value = $kode_produk;
        $sheet->Range("C" . $rowNum)->Value = $item['nama_produk'];
        $sheet->Range("D" . $rowNum)->Value = $satuan;
        $sheet->Range("E" . $rowNum)->Value = (float)$item['snapshot_harga'];
        $sheet->Range("F" . $rowNum)->Value = (float)$item['jumlah'];
        $sheet->Range("G" . $rowNum)->Value = (float)$item['snapshot_subtotal'];
        $sheet->Range("H" . $rowNum)->Value = (float)$item['snapshot_diskon']; 
    }

    // Number Formatting Excel (Bulk)
    $lastRow = 21 + $K;
    $formatRupiah = '"Rp" #.##0,00'; 
    $sheet->Range("E13:E" . $lastRow)->NumberFormatLocal = $formatRupiah;
    $sheet->Range("G13:H" . $lastRow)->NumberFormatLocal = $formatRupiah;
    $sheet->Range("G" . (22 + $K))->NumberFormatLocal = $formatRupiah;
    $sheet->Range("G" . (24 + $K))->NumberFormatLocal = $formatRupiah;
    $sheet->Range("C" . (53 + $K))->NumberFormatLocal = $formatRupiah;

    // Perbaikan 1: Perlebar manual kolom Harga (E), Total (G), dan Diskon (H) agar tidak ########
    try {
        if ($sheet->Columns("E:E")->ColumnWidth < 14) {
            $sheet->Columns("E:E")->ColumnWidth = 14;
        }
        if ($sheet->Columns("G:G")->ColumnWidth < TOTAL_COLUMN_WIDTH) {
            $sheet->Columns("G:G")->ColumnWidth = TOTAL_COLUMN_WIDTH;
        }
        if ($sheet->Columns("H:H")->ColumnWidth < DISCOUNT_COLUMN_WIDTH) {
            $sheet->Columns("H:H")->ColumnWidth = DISCOUNT_COLUMN_WIDTH;
        }
    } catch (Throwable $e) {
        error_log("COM Warning (Column Width): " . $e->getMessage());
    }

    // AutoFit Row Height untuk baris produk (melindungi merge cells)
    try {
        $sheet->Range("13:" . $lastRow)->Rows->AutoFit();
    } catch (Throwable $e) {
        error_log("COM Warning (Row Height AutoFit): " . $e->getMessage());
    }

    // Otomatis Page Break Excel (Biar item banyak tidak memotong)
    try {
        $sheet->PageSetup->Zoom = false;
        $sheet->PageSetup->FitToPagesWide = 1;
        $sheet->PageSetup->FitToPagesTall = false;
    } catch (Throwable $e) {
        error_log("COM Warning (Page Setup): " . $e->getMessage());
    }

    $sheet->Range("G" . (22 + $K))->Value = (float)$tot_subtotal;
    $sheet->Range("B" . (23 + $K))->Value = $bank_info;
    $sheet->Range("G" . (24 + $K))->Value = (float)$tot_diskon;

    // KWITANSI
    $sheet->Range("C" . (36 + $K))->Value = ': ';
    
    // Perbaikan 3: Dinamis list nama produk untuk Pembayaran
    $unique_products = array_unique(array_column($items, 'nama_produk'));
    $unique_products = array_values($unique_products);
    $nama_produk_str = implode(', ', $unique_products);
    
    if (count($invoices) > 1) {
        $sheet->Range("C" . (37 + $K))->Value = ': NOT' . $nota_gabungan;
        $sheet->Range("C" . (42 + $K))->Value = ': ' . $nama_produk_str;
    } else {
        $sheet->Range("C" . (37 + $K))->Value = ': NOTA ( ' . $invoice_ids[0] . ' )';
        $sheet->Range("C" . (42 + $K))->Value = ': ' . $nama_produk_str;
    }

    $sheet->Range("C" . (38 + $K))->Value = ': ' . $nama_sekolah;
    $sheet->Range("C" . (39 + $K))->Value = ': ';
    $sheet->Range("C" . (40 + $K))->Value = strtoupper(terbilang($grand_total)) . ' RUPIAH';
    $sheet->Range("C" . (53 + $K))->Value = (float)$grand_total;

    $workbook->Save();

    $workbook->Close(false);
    $excel->Quit();
    $workbook = null;
    $excel = null;
    gc_collect_cycles();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $prefix = $isPrint ? "Cetak_" : "Invoice_";
    if (count($invoices) > 1) {
        $nama_file = ($isPrint ? "Cetak_" : "") . "Nota_Gabungan_" . str_replace(['/', '\\'], '_', $nama_sekolah);
    } else {
        $nama_file = $prefix . $invoice_ids[0];
    }
    header('Content-Disposition: attachment; filename="' . $nama_file . '.xlsx"');
    header('Content-Length: ' . filesize($tempFile));
    header('Cache-Control: max-age=0');
    readfile($tempFile);
    exit;

} catch (Throwable $e) {
    if (isset($workbook)) {
        try { $workbook->Close(false); } catch (Throwable $t) {}
    }
    if (isset($excel)) {
        try { $excel->Quit(); } catch (Throwable $t) {}
    }
    $workbook = null;
    $excel = null;
    gc_collect_cycles();

    die("Terjadi kesalahan saat mengekspor Excel: " . $e->getMessage());
} finally {
    if ($tempFile && file_exists($tempFile)) {
        unlink($tempFile);
    }
}
