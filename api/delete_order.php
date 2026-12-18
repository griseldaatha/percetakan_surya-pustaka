<?php
require_once '../includes/auth.php';
requireRole(['administrator']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

if (!isset($_POST['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID order tidak ditemukan']);
    exit;
}

$order_id = $conn->real_escape_string($_POST['order_id']);

// Cegah penghapusan jika order sudah memiliki invoice tercetak
$cek_inv = $conn->query("SELECT invoice_id FROM invoices WHERE order_id = '$order_id'");
if ($cek_inv->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Order ini sudah memiliki invoice tercetak dan tidak dapat dihapus lagi.']);
    exit;
}

// Ambil nomor order dan tim produk
$res = $conn->query("SELECT o.order_id, p.tim 
                     FROM orders o 
                     JOIN master_produk p ON o.produk_id = p.produk_id 
                     WHERE o.order_id = '$order_id'");
if ($res->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Order tidak ditemukan']);
    exit;
}
$orderData = $res->fetch_assoc();
$nomor = $orderData['order_id'];
$tim_order = $orderData['tim'];

// Validasi akses berdasarkan tim
$tim_user = $_SESSION['tim'] ?? 'Semua';
if ($tim_user != 'Semua' && $tim_order != 'Semua' && $tim_order != $tim_user) {
    echo json_encode(['success' => false, 'message' => 'Anda tidak berhak menghapus order ini']);
    exit;
}

// Ambil daftar file foto
$fotos = $conn->query("SELECT nama_file FROM order_foto WHERE order_id = '$order_id'");
$files_to_delete = [];
while ($f = $fotos->fetch_assoc()) {
    $files_to_delete[] = "../uploads/" . $f['nama_file'];
}

$conn->begin_transaction();
try {
    $conn->query("DELETE FROM order_foto WHERE order_id = '$order_id'");
    $conn->query("DELETE FROM orders WHERE order_id = '$order_id'");
    logAktivitas($conn, $user_id, $role, "Menghapus order", $nomor);
    $conn->commit();
    
    // Hapus file fisik setelah commit sukses
    foreach ($files_to_delete as $filepath) {
        if (file_exists($filepath)) unlink($filepath);
    }
    
    echo json_encode(['success' => true, 'message' => 'Order berhasil dihapus']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus order: ' . $e->getMessage()]);
}
exit;