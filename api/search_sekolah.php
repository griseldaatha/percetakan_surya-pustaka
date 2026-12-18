<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator', 'sales']);

header('Content-Type: application/json');

$q = $_GET['q'] ?? '';

if (strlen(trim($q)) < 2) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT sekolah_id AS id, nama FROM master_sekolah WHERE nama LIKE CONCAT('%', ?, '%') AND aktif=1 ORDER BY nama ASC LIMIT 10";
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
    $data[] = [
        'id' => $row['id'],
        'nama' => $row['nama']
    ];
}

echo json_encode($data);
exit;
