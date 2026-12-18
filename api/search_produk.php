<?php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$q = $_GET['q'] ?? '';
if (strlen(trim($q)) === 0) {
    echo json_encode([]);
    exit;
}

$keyword = "%" . $conn->real_escape_string(trim($q)) . "%";

$stmt = $conn->prepare("SELECT produk_id AS id, nama_produk, harga_default, kategori_produk FROM master_produk WHERE aktif = 1 AND nama_produk LIKE ? ORDER BY nama_produk LIMIT 15");
$stmt->bind_param("s", $keyword);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}
echo json_encode($data);
