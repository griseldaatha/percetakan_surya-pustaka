<?php
require_once '../includes/auth.php';
requireRole(['administrator']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$action = $_POST['action'] ?? '';

if($action == 'add') {
    $produk_id = $conn->real_escape_string($_POST['produk_id']);
    $nama = $_POST['nama'];
    $opsi = $_POST['opsi'];
    $variasi_id = generateVariasiId($conn);
    $stmt = $conn->prepare("INSERT INTO variasi_produk (variasi_id, produk_id, nama_variasi, opsi) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $variasi_id, $produk_id, $nama, $opsi);
    $stmt->execute();
    $res = $conn->query("SELECT nama_produk FROM master_produk WHERE produk_id='$produk_id'");
    $nama_produk = ($res && $res->num_rows > 0) ? $res->fetch_assoc()['nama_produk'] : "ID $produk_id";
    logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], "Menambahkan variasi \"$nama\" pada produk \"$nama_produk\"");
    echo json_encode(['success'=>true]);
    exit;
}
if($action == 'delete') {
    if (!in_array($_SESSION['role'], ['administrator', 'karyawan'])) {
        echo json_encode(['success'=>false, 'message'=>'Access Denied']);
        exit;
    }
    $id = $conn->real_escape_string($_POST['id']);
    $res = $conn->query("SELECT v.nama_variasi, p.nama_produk FROM variasi_produk v JOIN master_produk p ON v.produk_id = p.produk_id WHERE v.variasi_id='$id'");
    $nama_variasi = '';
    $nama_produk = '';
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $nama_variasi = $row['nama_variasi'];
        $nama_produk = $row['nama_produk'];
    }
    $conn->query("DELETE FROM variasi_produk WHERE variasi_id='$id'");
    if ($nama_variasi) {
        logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], "Menghapus variasi \"$nama_variasi\" dari produk \"$nama_produk\"");
    } else {
        logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], "Menghapus variasi ID $id");
    }
    echo json_encode(['success'=>true]);
    exit;
}