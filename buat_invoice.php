<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator']);

// Jika tidak ada ID dikirim, tolak
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['ids']) || !is_array($_POST['ids'])) {
    $_SESSION['error'] = "Silakan pilih minimal satu order.";
    header("Location: produksi.php");
    exit;
}

$ids = array_map(function($id) use ($conn) { return $conn->real_escape_string($id); }, $_POST['ids']);
$ids = array_filter(array_unique($ids));

if (empty($ids)) {
    $_SESSION['error'] = "Tidak ada order yang valid.";
    header("Location: produksi.php");
    exit;
}

$invoice_numbers = [];
$errors = [];

$conn->begin_transaction();
try {
    foreach ($ids as $order_id) {
        // Cek invoice sudah ada atau belum
        $cek = $conn->query("SELECT invoice_id FROM invoices WHERE order_id='$order_id'");
        if ($cek->num_rows > 0) {
            continue;
        }

        // Ambil data order
        $sql = "
        SELECT
        o.*,
        p.nama_produk, p.harga_default,
        s.nama AS nama_sekolah
        FROM orders o
        JOIN master_produk p ON o.produk_id=p.produk_id
        JOIN master_sekolah s ON o.sekolah_id=s.sekolah_id
        WHERE o.order_id='$order_id'
        ";
        
        $order = $conn->query($sql)->fetch_assoc();
        
        if (!$order) {
            $errors[] = "Order #$order_id tidak ditemukan.";
            continue;
        }
        
        // Aturan: Order harus sudah selesai
        if ($order['status_order'] !== 'Selesai') {
            $errors[] = "Order {$order['order_id']} belum selesai.";
            continue;
        }

        $tanggal = date('Y-m-d');
        $harga_satuan = (float)$order['harga_default'];
        $subtotal = $order['jumlah'] * $harga_satuan;
        $pajak = 0;
        $total = $subtotal + $pajak;

        if ($harga_satuan <= 0) {
            $errors[] = "Harga satuan untuk {$order['order_id']} nol, dilewati.";
            continue;
        }

        $invoice_id = generateInvoiceId($conn);
        $stmt = $conn->prepare("
            INSERT INTO invoices
            (
                invoice_id,
                order_id,
                tanggal_invoice,
                harga_satuan,
                subtotal,
                pajak,
                total
            )
            VALUES(?,?,?,?,?,?,?)
        ");

        $stmt->bind_param(
            "sssdddd",
            $invoice_id,
            $order_id,
            $tanggal,
            $harga_satuan,
            $subtotal,
            $pajak,
            $total
        );

        if (!$stmt->execute()) {
            throw new Exception($conn->error);
        }
        
        logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], "Membuat Invoice $invoice_id sejumlah Rp " . number_format($total,0,',','.'), $order['order_id']);
        $invoice_numbers[] = $invoice_id;
    }

    $conn->commit();

    if (!empty($invoice_numbers)) {
        $_SESSION['success'] = "Berhasil membuat " . count($invoice_numbers) . " invoice baru.";
    } else {
        if (!empty($errors)) {
            $_SESSION['error'] = "Gagal membuat invoice: " . implode(" ", $errors);
        } else {
            $_SESSION['error'] = "Tidak ada invoice baru yang dibuat (mungkin semua sudah ada).";
        }
    }
    
    header("Location: invoice.php");
    exit;

} catch(Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Gagal membuat invoice batch: " . $e->getMessage();
    header("Location: produksi.php");
    exit;
}