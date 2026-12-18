<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);

// Filter dan Query Bersama
require_once '../includes/report_query.php';

$sql = "SELECT $select FROM orders o $join $where ORDER BY $tanggal_col ASC, o.order_id ASC";
$result = $conn->query($sql);

$nama_file = "laporan_{$jenis}_" . date('Y-m-d') . ".xls";

// Catat log
if (isset($_SESSION['user_id'])) {
    logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], 'Export Laporan ' . ucfirst($jenis) . ' (Excel)');
}

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=$nama_file");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Laporan <?= ucfirst($jenis) ?></title>
  <style>
    body { font-family: sans-serif; font-size: 16px; }
    h2 { font-size: 26px; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #000; padding: 10px; font-size: 16px; }
    th { background-color: #007bff; color: #fff; font-size: 18px; }
  </style>
</head>
<body>
  <h2>Laporan <?= ucfirst($jenis) ?> (<?= date('d/m/Y', strtotime($dari)) ?> - <?= date('d/m/Y', strtotime($sampai)) ?>)</h2>
  <table>
    <?php if ($jenis === 'produksi'): ?>
    <thead>
      <tr>
        <th>No</th>
        <th>Tanggal Order</th>
        <th>Produk</th>
        <th>Sekolah</th>
        <th>Sales</th>
        <th>Tim</th>
        <th>Jumlah</th>
        <th>Status Produksi</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      $no = 1; $total_item = 0;
      while($row = $result->fetch_assoc()):
        $total_item += $row['jumlah'];
      ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['tanggal']) ?></td>
        <td><?= htmlspecialchars($row['nama_produk']) ?></td>
        <td><?= htmlspecialchars($row['nama_sekolah']) ?></td>
        <td><?= htmlspecialchars($row['sales_by']) ?></td>
        <td><?= htmlspecialchars($row['tim']) ?></td>
        <td><?= $row['jumlah'] ?></td>
        <td><?= htmlspecialchars($row['status_order']) ?></td>
      </tr>
      <?php endwhile; ?>
      <tr>
        <td colspan="6" style="text-align:right; font-weight:bold;">Total Item:</td>
        <td style="font-weight:bold;"><?= $total_item ?></td>
        <td></td>
      </tr>
    </tbody>
    
    <?php else: ?>
    <thead>
      <tr>
        <th>No</th>
        <th>No Invoice</th>
        <th>Tanggal Invoice</th>
        <th>Sekolah</th>
        <th>Total Invoice</th>
        <th>Status Invoice</th>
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
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['invoice_id']) ?></td>
        <td><?= htmlspecialchars($row['tanggal_invoice']) ?></td>
        <td><?= htmlspecialchars($row['nama_sekolah']) ?></td>
        <td><?= $row['total_invoice'] ?></td>
        <td><?= htmlspecialchars($row['status_pembayaran']) ?></td>
      </tr>
      <?php endwhile; ?>
      <tr>
        <td colspan="4" style="text-align:right; font-weight:bold;">Total Penjualan:</td>
        <td style="font-weight:bold;"><?= $total_penjualan ?></td>
        <td></td>
      </tr>
      <tr>
        <td colspan="7" style="font-weight:bold;">Jumlah Invoice: <?= $jml_invoice ?></td>
      </tr>
    </tbody>
    <?php endif; ?>
  </table>
</body>
</html>