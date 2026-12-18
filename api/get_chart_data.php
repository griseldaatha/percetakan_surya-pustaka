<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);

$tim_filter = getTimFilter();
$filter = isset($_GET['filter']) ? $_GET['filter'] : '7';

$labels = [];
$data = [];
$en = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$id = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];

if ($filter == '30' || $filter == 'bulan') {
    // Bulanan (6 Bulan Terakhir)
    $start_date = date('Y-m-d', strtotime("-6 months"));
    $sql = "SELECT DATE_FORMAT(o.tanggal, '%Y-%m') as tgl, COUNT(*) as total 
            FROM orders o 
            JOIN master_produk p ON o.produk_id = p.produk_id 
            WHERE DATE(o.tanggal) >= '$start_date' $tim_filter 
            GROUP BY tgl";
    $result = $conn->query($sql);
    
    $data_map = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data_map[$row['tgl']] = (int)$row['total'];
        }
    }
    
    for ($i = 5; $i >= 0; $i--) {
        $ym = date('Y-m', strtotime("-$i months"));
        $label_date = str_replace($en, $id, date('M Y', strtotime("-$i months")));
        
        $labels[] = $label_date;
        $data[] = isset($data_map[$ym]) ? $data_map[$ym] : 0;
    }
} else {
    // Harian (7 Hari Terakhir)
    $start_date = date('Y-m-d', strtotime("-7 days"));
    $sql = "SELECT DATE(o.tanggal) as tgl, COUNT(*) as total 
            FROM orders o 
            JOIN master_produk p ON o.produk_id = p.produk_id 
            WHERE DATE(o.tanggal) >= '$start_date' $tim_filter 
            GROUP BY DATE(o.tanggal)";
    $result = $conn->query($sql);
    
    $data_map = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data_map[$row['tgl']] = (int)$row['total'];
        }
    }
    
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $label_date = str_replace($en, $id, date('d M', strtotime($date)));
        
        $labels[] = $label_date;
        $data[] = isset($data_map[$date]) ? $data_map[$date] : 0;
    }
}

header('Content-Type: application/json');
echo json_encode([
    'labels' => $labels,
    'data' => $data
]);