<?php
// Filter parameter
$jenis = $_GET['jenis'] ?? 'produksi';
$dari = $_GET['dari'] ?? date('Y-01-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$sekolah = $_GET['sekolah'] ?? '';
$sales = $_GET['sales'] ?? '';
$tim_ui = $_GET['tim'] ?? '';
$status_ui = $_GET['status'] ?? '';

// Ambil filter tim (otomatis dari auth.php)
$tim_filter = getTimFilter();

// Kolom tanggal yang digunakan
$tanggal_col = ($jenis == 'invoice') ? 'i.tanggal_invoice' : 'o.tanggal';

// Query dasar (where)
$where = " WHERE $tanggal_col BETWEEN '$dari' AND '$sampai'";
if (!empty($sekolah)) $where .= " AND s.nama LIKE '%" . $conn->real_escape_string($sekolah) . "%'";
if (!empty($sales)) $where .= " AND o.sales_by LIKE '%" . $conn->real_escape_string($sales) . "%'";
if (!empty($tim_ui)) $where .= " AND o.tim = '" . $conn->real_escape_string($tim_ui) . "'";

// Terapkan Row Level Security
$where .= $tim_filter;

if (isset($_SESSION['role']) && $_SESSION['role'] === 'sales' && !empty($_SESSION['nama'])) {
    $user_nama_esc = $conn->real_escape_string($_SESSION['nama']);
    $where .= " AND o.sales_by LIKE '%$user_nama_esc%'";
}

$join = "JOIN master_produk p ON o.produk_id = p.produk_id
         JOIN master_sekolah s ON o.sekolah_id = s.sekolah_id";

if ($jenis === 'invoice') {
    $join .= " JOIN invoices i ON o.order_id = i.order_id";
    if (!empty($status_ui)) {
        if (strtolower($status_ui) === 'lunas') {
            $where .= " AND i.status_pembayaran = 'Lunas'";
        } else if (strtolower($status_ui) === 'belum lunas') {
            $where .= " AND (i.status_pembayaran != 'Lunas' OR i.status_pembayaran IS NULL)";
        }
    }
    $select = "o.order_id, s.nama AS nama_sekolah,
               i.invoice_id, i.tanggal_invoice, i.total AS total_invoice, i.status_pembayaran";
} else {
    if (!empty($status_ui)) {
        if ($status_ui === 'Selesai') {
            $where .= " AND o.status_order = 'Selesai'";
        } else if ($status_ui === 'Proses') {
            $where .= " AND (o.status_order != 'Selesai' OR o.status_order IS NULL)";
        } else {
            $where .= " AND o.status_order = '" . $conn->real_escape_string($status_ui) . "'";
        }
    }
    $select = "o.*, p.nama_produk, s.nama AS nama_sekolah, s.alamat,
               CONCAT(o.status_cover,'|',o.status_isi,'|',o.status_binding,'|',o.status_kirim) AS status_all";
}
