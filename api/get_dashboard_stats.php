<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);
$today = date('Y-m-d');
$bulan_ini = date('Y-m');
$tim_filter = getTimFilter();

$total_order = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE 1 $tim_filter")->fetch_assoc()['jml'];
$wait = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE o.status_cover='Wait' AND o.status_isi='Wait' AND o.status_binding='Wait' AND o.status_kirim='Wait' $tim_filter")->fetch_assoc()['jml'];
$proses = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE (o.status_cover='Proses' OR o.status_isi='Proses' OR o.status_binding='Proses' OR o.status_kirim='Proses' OR o.status_cover='Selesai' OR o.status_isi='Selesai' OR o.status_binding='Selesai' OR o.status_kirim='Selesai') AND NOT (o.status_cover='Selesai' AND o.status_isi='Selesai' AND o.status_binding='Selesai' AND o.status_kirim='Selesai') $tim_filter")->fetch_assoc()['jml'];
$kirim = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE o.status_kirim='Proses' $tim_filter")->fetch_assoc()['jml'];
$selesai_hari_ini = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE o.status_cover='Selesai' AND o.status_isi='Selesai' AND o.status_binding='Selesai' AND o.status_kirim='Selesai' AND DATE(o.created_at)='$today' $tim_filter")->fetch_assoc()['jml'];
$total_bulan = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE DATE_FORMAT(o.created_at,'%Y-%m')='$bulan_ini' $tim_filter")->fetch_assoc()['jml'];

echo json_encode([
    'total_order' => $total_order,
    'wait' => $wait,
    'proses' => $proses,
    'kirim' => $kirim,
    'selesai_hari_ini' => $selesai_hari_ini,
    'total_bulan' => $total_bulan
]);