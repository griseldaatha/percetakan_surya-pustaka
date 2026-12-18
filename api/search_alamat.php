<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator', 'sales']);

header('Content-Type: application/json');

$q = $_GET['q'] ?? '';

if (strlen(trim($q)) < 2) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT DISTINCT alamat FROM master_sekolah WHERE alamat LIKE CONCAT('%', ?, '%') AND alamat != '' ORDER BY alamat ASC LIMIT 10";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal menyiapkan query']);
    exit;
}

$stmt->bind_param("s", $q);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row['alamat'];
}

echo json_encode($data);
exit;
