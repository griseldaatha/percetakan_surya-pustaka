<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator', 'sales']);

// Bersihkan output buffer untuk menghindari output tak terduga
ob_clean();

$produk_id = $conn->real_escape_string($_GET['produk_id']);
$data = [];

$stmt = $conn->prepare("SELECT variasi_id AS id, nama_variasi, opsi FROM variasi_produk WHERE produk_id = ? ORDER BY variasi_id ASC");
$stmt->bind_param("s", $produk_id);
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $data[] = [
        'id' => $row['id'],
        'nama_variasi' => $row['nama_variasi'],
        'opsi' => $row['opsi']   // null jika tidak ada
    ];
}

header('Content-Type: application/json');
echo json_encode($data);
exit;