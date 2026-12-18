<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Filter dan Query Bersama
require_once 'includes/report_query.php';

$sql = "SELECT $select FROM orders o $join $where ORDER BY $tanggal_col ASC, o.order_id ASC";
$result = $conn->query($sql);

// Catat log
if (isset($_SESSION['user_id'])) {
    logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], 'Export Laporan ' . ucfirst($jenis) . ' (PDF)');
}

$judul = "Laporan " . ucfirst($jenis);
$periode = date('d/m/Y', strtotime($dari)) . " - " . date('d/m/Y', strtotime($sampai));

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title><?= $judul ?></title>
  <style>
    body { font-family: sans-serif; font-size: 12px; }
    h2 { text-align: center; margin-bottom: 5px; font-size: 20px; }
    p.periode { text-align: center; margin-top: 0; margin-bottom: 20px; font-weight: bold; font-size: 14px; }
    table { border-collapse: collapse; width: 100%; margin-bottom: 20px; table-layout: auto; }
    th, td { border: 1px solid #333; padding: 6px 4px; font-size: 12px; word-wrap: break-word; }
    th { background-color: #f2f2f2; text-align: center; font-size: 13px; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .text-nowrap { white-space: nowrap; }
    .bold { font-weight: bold; }
  </style>
</head>
<body>
  <h2><?= $judul ?></h2>
  <p class="periode">Periode: <?= $periode ?></p>

  <table>
    <?php if ($jenis === 'produksi'): ?>
    <thead>
      <tr>
        <th>No</th>
        <th class="text-nowrap">Tanggal</th>
        <th>Produk</th>
        <th>Sekolah</th>
        <th>Sales</th>
        <th>Tim</th>
        <th>Jumlah</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      $no = 1; $total_item = 0;
      while($row = $result->fetch_assoc()):
        $total_item += $row['jumlah'];
      ?>
      <tr>
        <td class="text-center"><?= $no++ ?></td>
        <td class="text-center text-nowrap"><?= htmlspecialchars($row['tanggal']) ?></td>
        <td><?= htmlspecialchars($row['nama_produk']) ?></td>
        <td><?= htmlspecialchars($row['nama_sekolah']) ?></td>
        <td><?= htmlspecialchars($row['sales_by']) ?></td>
        <td class="text-center"><?= htmlspecialchars($row['tim']) ?></td>
        <td class="text-right"><?= number_format($row['jumlah']) ?></td>
        <td class="text-center"><?= htmlspecialchars($row['status_order']) ?></td>
      </tr>
      <?php endwhile; ?>
      <tr>
        <td colspan="6" class="text-right bold">Total Item:</td>
        <td class="text-right bold"><?= number_format($total_item) ?></td>
        <td></td>
      </tr>
    </tbody>
    
    <?php else: ?>
    <thead>
      <tr>
        <th>No</th>
        <th>No Invoice</th>
        <th class="text-nowrap">Tanggal Inv</th>
        <th>Sekolah</th>
        <th>Total Invoice</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      $no = 1; $total_penjualan = 0; $jml_invoice = 0;
      while($row = $result->fetch_assoc()):
        $total_penjualan += $row['total_invoice'];
        $jml_invoice++;
      ?>
      <tr>
        <td class="text-center"><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['invoice_id']) ?></td>
        <td class="text-center text-nowrap"><?= htmlspecialchars($row['tanggal_invoice']) ?></td>
        <td><?= htmlspecialchars($row['nama_sekolah']) ?></td>
        <td class="text-right">Rp <?= number_format($row['total_invoice'], 2, ',', '.') ?></td>
        <td class="text-center"><?= htmlspecialchars($row['status_pembayaran']) ?></td>
      </tr>
      <?php endwhile; ?>
      <tr>
        <td colspan="4" class="text-right bold">Total Penjualan:</td>
        <td class="text-right bold">Rp <?= number_format($total_penjualan, 2, ',', '.') ?></td>
        <td></td>
      </tr>
    </tbody>
    <?php endif; ?>
  </table>

  <?php if ($jenis === 'invoice'): ?>
  <p class="bold">Jumlah Invoice Tercetak: <?= $jml_invoice ?> invoice</p>
  <?php endif; ?>
  
  <p style="font-size: 10px; text-align: right; margin-top: 30px;">
    Dicetak pada: <?= date('d/m/Y H:i:s') ?><br>
    Oleh: <?= htmlspecialchars($_SESSION['nama']) ?>
  </p>
</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
// Gunakan A4 Portrait untuk semua laporan
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$nama_file = "laporan_{$jenis}_" . date('Ymd_His') . ".pdf";
$dompdf->stream($nama_file, ["Attachment" => true]);
