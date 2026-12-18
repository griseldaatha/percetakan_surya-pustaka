<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]));
}

$order_id = $conn->real_escape_string($_POST['order_id']);
$tahap = $_POST['tahap'] ?? '';
$status_baru = $_POST['status'] ?? '';

$allowed_tahap = ['cover','isi','binding','kirim'];
$allowed_status = ['Wait','Proses','Selesai'];

if (!in_array($tahap,$allowed_tahap)) {
    exit(json_encode([
        'success'=>false,
        'message'=>'Tahap tidak valid'
    ]));
}

if (!in_array($status_baru,$allowed_status)) {
    exit(json_encode([
        'success'=>false,
        'message'=>'Status tidak valid'
    ]));
}

$kolom = "status_$tahap";

$stmt = $conn->prepare("UPDATE orders SET $kolom=? WHERE order_id=?");
$stmt->bind_param("ss",$status_baru,$order_id);

if(!$stmt->execute()){
    exit(json_encode([
        'success'=>false,
        'message'=>'Gagal update'
    ]));
}

/* ===============================
   Sinkronkan status_order
================================= */

$q = $conn->query("
SELECT
status_cover,
status_isi,
status_binding,
status_kirim
FROM orders
WHERE order_id='$order_id'
");

$data = $q->fetch_assoc();

$statusOrder = (
    $data['status_cover']=="Selesai" &&
    $data['status_isi']=="Selesai" &&
    $data['status_binding']=="Selesai" &&
    $data['status_kirim']=="Selesai"
)
? "Selesai"
: "Proses";

$stmt2 = $conn->prepare("
UPDATE orders
SET status_order=?
WHERE order_id=?
");

$stmt2->bind_param("ss",$statusOrder,$order_id);
$stmt2->execute();

/* ===============================
   Log Aktivitas
================================= */

$nomor = $conn->query("
SELECT order_id
FROM orders
WHERE order_id='$order_id'
")->fetch_assoc()['order_id'];

logAktivitas(
    $conn,
    $user_id,
    $role,
    "Mengubah $tahap menjadi $status_baru",
    $nomor
);

echo json_encode([
    'success'=>true,
    'status_order'=>$statusOrder
]);