<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['foto'])) {
    echo json_encode(['success' => false, 'message' => 'Tidak ada file']);
    exit;
}

$order_id = $conn->real_escape_string($_POST['order_id']);

// Ambil info order: nama sekolah, nama produk
$q = $conn->query("SELECT s.nama AS nama_sekolah, p.nama_produk 
                   FROM orders o 
                   JOIN master_sekolah s ON o.sekolah_id = s.sekolah_id 
                   JOIN master_produk p ON o.produk_id = p.produk_id 
                   WHERE o.order_id = '$order_id'");
if ($q->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Order tidak ditemukan']);
    exit;
}
$data = $q->fetch_assoc();
$nama_sekolah = $data['nama_sekolah'];
$nama_produk = $data['nama_produk'];

// Buat slug untuk folder dan nama file
function slug($text) {
    $text = preg_replace('/[^a-zA-Z0-9\s]/', '', $text);
    $text = str_replace(' ', '_', trim($text));
    return strtolower($text);
}
$sekolah_slug = slug($nama_sekolah);
$produk_slug = slug($nama_produk);

// Tentukan folder
$base_dir = "../uploads/";
$produk_dir = $base_dir . $produk_slug . "/";
if (!is_dir($produk_dir)) {
    mkdir($produk_dir, 0777, true);
}

// Generate nama file
$ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
$timestamp = time();
$nama_file = $sekolah_slug . '_' . $timestamp . '.' . $ext;
$target_path = $produk_dir . $nama_file;

// Path yang disimpan di database (relatif terhadap uploads/)
$db_path = $produk_slug . '/' . $nama_file;

if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_path)) {
    $foto_id = generateFotoId($conn);
    $stmt = $conn->prepare("INSERT INTO order_foto (foto_id, order_id, nama_file) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $foto_id, $order_id, $db_path);
    $stmt->execute();

    // Log
    $nomor = $conn->query("SELECT order_id FROM orders WHERE order_id = '$order_id'")->fetch_assoc()['order_id'];
    logAktivitas($conn, $user_id, $role, "Upload foto", $nomor);

    // Bersihkan buffer dan kirim JSON
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Upload berhasil', 'file' => $db_path]);
    exit;
} else {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Gagal memindahkan file']);
    exit;
}