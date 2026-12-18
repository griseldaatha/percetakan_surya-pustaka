<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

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

$in_placeholders = implode(',', array_fill(0, count($ids), '?'));
$sql_header = "SELECT i.*, o.order_id, o.sekolah_id, s.nama AS nama_sekolah, s.alamat AS alamat_sekolah, o.sales_by 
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
$sales_name = '';

$tot_subtotal = 0;
$tot_diskon = 0;
$tot_pajak = 0;
$grand_total = 0;

$invoice_ids = [];
$order_ids = [];
$tanggal_awal = '';

while ($inv = $res_h->fetch_assoc()) {
    if ($sekolah_id_check === null) {
        $sekolah_id_check = $inv['sekolah_id'];
        $nama_sekolah = $inv['nama_sekolah'];
        $alamat_sekolah = $inv['alamat_sekolah'];
        $tanggal_awal = date('d/m/Y', strtotime($inv['tanggal_invoice']));
        $sales_name = $inv['sales_by'];
    } elseif ($sekolah_id_check !== $inv['sekolah_id']) {
        die("Invoice yang dipilih harus berasal dari sekolah yang sama.");
    }
    
    $invoices[] = $inv;
    $tot_subtotal += $inv['subtotal'];
    $tot_diskon += $inv['diskon'];
    $tot_pajak += $inv['pajak'];
    $grand_total += $inv['total'];
    
    $invoice_ids[] = $inv['invoice_id'];
    $order_ids[] = $inv['order_id'];
}

if (empty($invoices)) {
    die("Invoice tidak ditemukan.");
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

$nota_no = (count($invoices) > 1) ? "INV" . str_replace('/', '', $tanggal_awal) . rand(100, 999) : $invoice_ids[0];

$bank_info = 'Pembayaran dapat dilakukan melalui Bank BCA, Mandiri, BNI';
$res_set = $conn->query("SELECT `value` FROM pengaturan WHERE `key` = 'bank_info'");
if ($r = $res_set->fetch_assoc()) {
    $bank_info = $r['value'];
}

if (isset($_SESSION['user_id'])) {
    $log_msg = "Mencetak Nota PDF: " . $nota_no . " (Sekolah: " . $nama_sekolah . ")";
    logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], $log_msg);
}

// Logo base64
$logo_path = $_SERVER['DOCUMENT_ROOT'] . '/percetakan/assets/img/image_533e58.png';
$logo_base64 = '';
if(file_exists($logo_path)) {
    $logo_data = file_get_contents($logo_path);
    $logo_base64 = 'data:image/png;base64,' . base64_encode($logo_data);
}

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Nota - <?= htmlspecialchars($nota_no) ?></title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; color: #000; margin: 0; padding: 0; line-height: 1.2; }
        
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 3px; vertical-align: middle; }
        
        .bg-green { background-color: #3e7e6e; color: #fff; font-weight: bold; padding: 3px 6px; }
        .bg-light-green { background-color: #e5f5f0; }
        .bg-very-light-green { background-color: #f1f9f6; }
        
        .header-section { margin-bottom: 5px; border-bottom: 3px solid #000; padding-bottom: 5px; }
        .header-logo { width: 90px; text-align: center; }
        .header-logo img { max-width: 80px; }
        .header-info h1 { margin: 0 0 2px 0; font-size: 18px; color: #0070c0; font-weight: normal; font-family: 'Broadway', 'Impact', sans-serif; letter-spacing: 1px; }
        .header-info p { margin: 0; font-size: 9px; font-weight: bold; line-height: 1.2; }
        .header-title { font-size: 20px; font-weight: bold; color: #3e7e6e; text-align: right; vertical-align: bottom; padding-bottom: 3px; }
        
        .kepada-box { width: 55%; float: left; }
        .nota-box { width: 40%; float: right; }
        .info-table td { padding: 3px 6px; }
        
        .table-items { width: 100%; margin-top: 10px; margin-bottom: 10px; }
        .table-items th { background-color: #3e7e6e; color: #fff; font-weight: bold; text-align: left; padding: 4px 6px; }
        .table-items td { padding: 4px 6px; font-size: 10px; }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        
        .notes-box { width: 45%; float: left; }
        .totals-box { width: 40%; float: right; }
        .totals-table td { padding: 3px 6px; }
        
        .signature-table { width: 100%; text-align: center; margin-top: 10px; }
        
        .divider { border-top: 1px dashed #ccc; margin: 15px 0; }
        
        .kwitansi-box { border: 2px solid #000; padding: 10px; border-radius: 4px; margin-top: 10px; page-break-inside: avoid; break-inside: avoid; }
        .kw-details { margin-top: 10px; margin-bottom: 10px; }
        .kw-details td { padding: 3px; font-size: 11px; }
        
        .terbilang-box { 
            border: 1px solid #000; 
            padding: 8px 15px; 
            font-style: italic; 
            font-weight: bold; 
            font-size: 12px;
            display: block;
            width: 88%;
            text-align: center;
            background-color: #f6f6f6;
            margin-top: 5px;
            margin-bottom: 5px;
            text-transform: uppercase;
            /* Bentuk Jajar Genjang Miring Kanan */
            transform: skewX(-20deg);
            margin-left: 25px;
        }
        
        .terbilang-box > div {
            /* Tegakkan kembali teksnya agar tidak ikut miring */
            transform: skewX(20deg);
        }
        
        .kw-signature td { text-align: center; }
        
        .clearfix { clear: both; }
        
        .gray-total { background-color: #e2e2e2; padding: 6px 10px; font-weight: bold; display: block; text-align: center; font-size: 13px; }
        
        /* Auto-compress Mode for Many Items */
        .compact-mode .table-items td { padding: 2px 4px; font-size: 9px; }
        .compact-mode .kwitansi-box { margin-top: 5px; padding: 5px; }
        .compact-mode .info-table td { padding: 2px 4px; font-size: 10px; }
        .compact-mode .notes-box td { padding: 2px 4px; }
        .compact-mode .header-section { margin-bottom: 2px; }
        .compact-mode .terbilang-box { padding: 4px 10px; font-size: 10px; width: 88%; margin-left: 25px; margin-top: 2px; margin-bottom: 2px; }
        .compact-mode .kw-details td { padding: 2px; font-size: 10px; }
        
        /* Pengaturan Cetak Browser Native */
        @media print {
            body { 
                -webkit-print-color-adjust: exact !important; 
                print-color-adjust: exact !important; 
            }
        }
    </style>
</head>
<body class="<?= count($items) > 6 ? 'compact-mode' : '' ?>">

    <!-- ================= NOTA ================= -->
    <table class="header-section">
        <tr>
            <td class="header-logo">
                <?php if($logo_base64): ?>
                    <img src="<?= $logo_base64 ?>" alt="Logo">
                <?php endif; ?>
            </td>
            <td class="header-info">
                <h1>CV SURYA PUSTAKA</h1>
                <p>Perdagangan Umum & Cetak Digital & Offset<br>
                Jln Raung Gg. Kanthil No. 44 Banjarmlati Kec Mojoroto Kediri<br>
                SK Menkumham AHU-0022108-AHU 01.15 Tahun 2019<br>
                email : suryapustaka_en@yahoo.co.id<br>
                Telp. 081235804999, 08563642449</p>
            </td>
            <td class="header-title">NOTA</td>
        </tr>
    </table>

    <div>
        <div class="kepada-box">
            <table class="info-table" style="border: 1px solid #3e7e6e;">
                <tr><td colspan="2" class="bg-green">Kepada :</td></tr>
                <tr>
                    <td width="25%" style="font-weight: bold;">Nama Sekolah</td>
                    <td class="bg-light-green" style="font-weight: bold;"><?= htmlspecialchars($nama_sekolah) ?></td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Alamat</td>
                    <td class="bg-light-green" style="font-weight: bold;"><?= htmlspecialchars($alamat_sekolah ?: '-') ?></td>
                </tr>
            </table>
        </div>
        <div class="nota-box">
            <table class="info-table" style="border: 1px solid #3e7e6e;">
                <tr><td colspan="2" class="bg-green">Nota Nomor</td></tr>
                <tr>
                    <td width="35%" style="font-weight: bold;">Nomor</td>
                    <td class="bg-light-green" style="font-weight: bold;"><?= htmlspecialchars($nota_no) ?></td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Tanggal Nota</td>
                    <td class="bg-light-green" style="font-weight: bold;"><?= date('d/m/Y') ?></td>
                </tr>
            </table>
        </div>
        <div class="clearfix"></div>
    </div>

    <table class="table-items">
        <thead>
            <tr>
                <th width="12%">Id Barang</th>
                <th width="33%">Barang</th>
                <th width="8%">Unit</th>
                <th width="15%" class="text-right">Harga</th>
                <th width="7%" class="text-center">Qty</th>
                <th width="15%" class="text-right">Total</th>
                <th width="10%" class="text-right">Discount</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Minimal 5 baris agar layout seperti screenshot
            $total_rows = max(5, count($items));
            for ($i = 0; $i < $total_rows; $i++): 
                $bg_class = ($i % 2 == 0) ? 'bg-very-light-green' : 'bg-light-green';
            ?>
            <tr class="<?= $bg_class ?>">
                <?php if (isset($items[$i])): $item = $items[$i]; ?>
                    <td><?= htmlspecialchars($item['produk_id']) ?></td>
                    <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                    <td>Eks</td>
                    <td class="text-right">Rp <?= number_format($item['snapshot_harga'], 2, '.', ',') ?></td>
                    <td class="text-center"><?= $item['jumlah'] ?></td>
                    <td class="text-right">Rp <?= number_format($item['snapshot_subtotal'], 2, '.', ',') ?></td>
                    <td class="text-right">Rp <?= number_format($item['snapshot_diskon'], 2, '.', ',') ?></td>
                <?php else: ?>
                    <td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td>
                <?php endif; ?>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <div>
        <div class="notes-box">
            <table class="info-table" style="border: 1px solid #3e7e6e; border-top: none;">
                <tr><td class="bg-green">Notes</td></tr>
                <tr><td style="font-size: 9px; padding: 4px 6px;"><?= nl2br(htmlspecialchars($bank_info)) ?></td></tr>
            </table>
        </div>
        
        <div class="totals-box">
            <table class="totals-table">
                <tr>
                    <td width="40%" class="text-right" style="font-weight: bold;">Sub Total</td>
                    <td class="bg-light-green text-center" style="font-weight: bold; border-bottom: 2px solid #fff;">Rp <?= number_format($tot_subtotal, 2, '.', ',') ?></td>
                </tr>
                <tr>
                    <td class="text-right" style="font-weight: bold;">Discount Total</td>
                    <td class="bg-very-light-green text-center" style="font-weight: bold;">Rp <?= number_format($tot_diskon, 2, '.', ',') ?></td>
                </tr>
            </table>
        </div>
        <div class="clearfix"></div>
    </div>

    <table class="signature-table" style="width: 100%; margin-top: 15px;">
        <tr>
            <td width="50%" class="text-center">Petugas</td>
            <td width="50%" class="text-center">Penerima</td>
        </tr>
        <tr><td colspan="2" height="40"></td></tr>
        <tr>
            <td class="text-center">
                <div style="display: inline-block; width: 160px; border-bottom: 1px solid #000;"></div>
                <div style="margin-top: 4px;"><?= htmlspecialchars($sales_name ?: 'Moh. Edy Santoso') ?></div>
            </td>
            <td class="text-center">
                <div style="display: inline-block; width: 160px; border-bottom: 1px solid #000;"></div>
            </td>
        </tr>
    </table>


    <div style="clear: both; margin-top: 15px;">
        <!-- ================= KWITANSI ================= -->
        <div class="kwitansi-box">
            <table class="header-section" style="margin-bottom: 0;">
                <tr>
                    <td class="header-logo" style="width: 80px;">
                        <?php if($logo_base64): ?>
                            <img src="<?= $logo_base64 ?>" alt="Logo" style="max-width: 70px;">
                        <?php endif; ?>
                    </td>
                    <td class="header-info">
                        <h1>CV SURYA PUSTAKA</h1>
                        <p>Perdagangan Umum & Cetak Digital & Offset<br>
                        Jln Raung Gg. Kanthil No. 44 Banjarmlati Kec Mojoroto Kediri<br>
                        SK Menkumham AHU-0022108-AHU 01.15 Tahun 2019<br>
                        email : suryapustaka_en@yahoo.co.id<br>
                        Telp. 081235804999, 08563642449</p>
                    </td>
                </tr>
            </table>
            
            <?php 
            $unique_products = array_unique(array_column($items, 'nama_produk'));
            $unique_products = array_values($unique_products);
            $nama_produk_str = implode(', ', $unique_products);
            
            $bulan = array(
                1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            );
            $tanggal_indo = date('d') . ' ' . $bulan[(int)date('m')] . ' ' . date('Y');
            ?>

            <table class="kw-details" cellpadding="0" cellspacing="0" style="width: 100%;">
                <tr>
                    <td width="18%" style="padding: 3px 0;">Kode Rek.</td>
                    <td width="2%">:</td>
                    <td width="80%"></td>
                </tr>
                <tr>
                    <td style="padding: 3px 0;">Kwitansi No.</td>
                    <td>:</td>
                    <td style="font-weight: bold;">NOTA ( <?= htmlspecialchars($nota_no) ?> )</td>
                </tr>
                <tr>
                    <td style="padding: 3px 0;">Sudah terima dari</td>
                    <td>:</td>
                    <td style="font-weight: bold;"><?= htmlspecialchars($nama_sekolah) ?></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; vertical-align: middle;">Jumlah Uang</td>
                    <td style="padding: 10px 0; vertical-align: middle;">:</td>
                    <td style="padding: 10px 0;">
                        <div class="terbilang-box">
                            <div><?= strtoupper(terbilang($grand_total)) ?> RUPIAH</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 3px 0;">Buat Pembayaran</td>
                    <td>:</td>
                    <td style="font-weight: bold;"><?= htmlspecialchars($nama_produk_str) ?></td>
                </tr>
            </table>

            <table style="width: 100%; margin-top: 20px;">
                <tr>
                    <td width="33%"></td>
                    <td width="34%"></td>
                    <td width="33%" class="text-right" style="padding-bottom: 20px;"><?= $tanggal_indo ?></td>
                </tr>
                <tr>
                    <td class="text-center">Kepala Sekolah<br>Sebagai Penanggung Jawab</td>
                    <td class="text-center">Bendahara BOS Sekolah<br>Sebagai Penanggung Jawab</td>
                    <td class="text-center">Penerima</td>
                </tr>
                <tr><td colspan="3" height="40"></td></tr>
                <tr>
                    <td class="text-center">
                        _________________________________<br>
                        <div style="text-align: left; padding-left: 10%;">NIP .</div>
                    </td>
                    <td class="text-center">
                        _________________________________<br>
                        <div style="text-align: left; padding-left: 10%;">NIP .</div>
                    </td>
                    <td class="text-center">
                        _________________________________<br>
                        <?= htmlspecialchars($sales_name ?: 'Moh. Edy Santoso') ?>
                    </td>
                </tr>
            </table>
            
            <table style="margin-top: 20px; width: 100%;">
                <tr>
                    <td width="15%" style="font-weight: bold; font-size: 14px;">Terbilang</td>
                    <td width="40%">
                        <div class="gray-total">
                            Rp <?= number_format($grand_total, 2, '.', ',') ?>
                        </div>
                    </td>
                    <td width="45%"></td>
                </tr>
            </table>
        </div>
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>
