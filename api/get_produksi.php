<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(['administrator', 'operator', 'owner']);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$tim_filter = getTimFilter();
$mode = $_GET['mode'] ?? 'aktif'; // aktif | semua
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = max(1, (int)($_GET['limit'] ?? 25));
$offset = ($page - 1) * $limit;

// Base query
$from = "FROM orders o
         JOIN master_produk p ON o.produk_id = p.produk_id
         JOIN master_sekolah s ON o.sekolah_id = s.sekolah_id
         LEFT JOIN invoices i ON o.order_id = i.order_id";

$where = "1=1";

$q = $_GET['q'] ?? '';
$status_filter = $_GET['status'] ?? '';

if (!empty($q)) {
    $q = $conn->real_escape_string($q);
    $where .= " AND (o.order_id LIKE '%$q%' OR s.nama LIKE '%$q%')";
}

if (!empty($status_filter) && in_array($status_filter, ['Wait','Proses','Selesai'])) {
    if ($status_filter == 'Wait' || $status_filter == 'Selesai') {
        $where .= " AND o.status_order='$status_filter'";
    } else {
        $where .= " AND (o.status_cover='$status_filter' OR o.status_isi='$status_filter' OR o.status_binding='$status_filter' OR o.status_kirim='$status_filter')";
    }
}

$where .= $tim_filter;

if ($mode === 'aktif') {
    // Hanya yang belum selesai semua dan belum di-invoice
    $where .= " AND o.status_order='Proses' AND i.invoice_id IS NULL";
    
    // Urutkan berdasarkan progress, lalu tanggal terbaru
    $order = "ORDER BY (CASE WHEN o.status_cover='Selesai' THEN 1 ELSE 0 END +
                         CASE WHEN o.status_isi='Selesai' THEN 1 ELSE 0 END +
                         CASE WHEN o.status_binding='Selesai' THEN 1 ELSE 0 END +
                         CASE WHEN o.status_kirim='Selesai' THEN 1 ELSE 0 END) ASC,
                         o.tanggal DESC, o.order_id DESC";
} else {
    $order = "ORDER BY o.tanggal DESC, o.order_id DESC";
}

// Hitung total (untuk info)
$count_sql = "SELECT COUNT(*) AS total $from WHERE $where";
$total = $conn->query($count_sql)->fetch_assoc()['total'];

// Ambil data
$sql = "SELECT o.*, p.nama_produk, s.nama AS nama_sekolah, s.alamat $from WHERE $where $order LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);

ob_start();
while ($row = $result->fetch_assoc()) {
    $progress = getProgress($row['status_cover'], $row['status_isi'], $row['status_binding'], $row['status_kirim']);
    ?>
    <div class="card mb-3 order-card" style="border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
      <div class="card-body p-4">
        
        <!-- Header Section -->
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div class="d-flex align-items-center">
            <input type="checkbox" class="custom-checkbox order-checkbox me-3" value="<?= $row['order_id'] ?>" data-status="<?= $row['status_order'] ?>">
            <h5 class="fw-bold mb-0 me-3 text-dark"><?= htmlspecialchars($row['order_id']) ?></h5>
            
            <?php if($row['status_order']=='Selesai'): ?>
                <span class="badge" style="background-color: #dcfce7; color: #166534; font-weight: 600; padding: 0.4rem 0.8rem; border-radius: 20px;">Produksi selesai</span>
            <?php else: ?>
                <span class="badge" style="background-color: #fef9c3; color: #854d0e; font-weight: 600; padding: 0.4rem 0.8rem; border-radius: 20px;">Produksi berjalan</span>
            <?php endif; ?>
          </div>
          <div>
            <span class="badge" style="background-color: #16a34a; color: white; font-size: 0.9rem; padding: 0.4rem 0.8rem; border-radius: 20px;"><?= $progress ?>%</span>
          </div>
        </div>

        <!-- Info Section -->
        <div style="padding-left: 2.2rem;">
          <p class="mb-1 text-secondary" style="font-size: 0.95rem;">
            <?= htmlspecialchars($row['nama_produk']) ?> — 
            <strong class="text-dark"><?= htmlspecialchars($row['nama_sekolah']) ?></strong>
          </p>
          <p class="text-secondary small mb-3">
            <i class="fas fa-map-marker-alt me-1 text-muted"></i> 
            <?php 
                $lokasi = [];
                if (!empty($row['alamat'])) $lokasi[] = htmlspecialchars($row['alamat']);
                if (!empty($row['tahun_ajaran'])) $lokasi[] = 'TA ' . htmlspecialchars($row['tahun_ajaran']);
                echo implode(' · ', $lokasi);
            ?>
          </p>
          
          <div class="d-flex flex-wrap gap-2 mb-4">
            <span class="badge" style="background-color: #f1f5f9; color: #475569; font-weight: 500; padding: 0.4rem 0.8rem; border-radius: 20px;">Jumlah: <?= $row['jumlah'] ?></span>
            <span class="badge" style="background-color: #f1f5f9; color: #2563eb; font-weight: 500; padding: 0.4rem 0.8rem; border-radius: 20px;">Sales: <?= htmlspecialchars($row['sales_by']) ?></span>
            <?php if (!empty($row['variasi'])): ?>
                <span class="badge" style="background-color: #f1f5f9; color: #475569; font-weight: 500; padding: 0.4rem 0.8rem; border-radius: 20px;">Model: <?= htmlspecialchars($row['variasi']) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Progress Timeline -->
        <div class="timeline-container position-relative mb-4 mt-2" style="padding: 0 4rem;">
            <!-- Background Line -->
            <div style="position: absolute; top: 12px; left: 10%; right: 10%; height: 2px; background-color: #16a34a; z-index: 1;"></div>
            
            <div class="d-flex justify-content-between position-relative" style="z-index: 2;">
              <?php
              $tahapan = [
                'cover'   => ['label' => 'Cetak cover', 'status' => $row['status_cover']],
                'isi'     => ['label' => 'Cetak isi', 'status' => $row['status_isi']],
                'binding' => ['label' => 'Binding & finishing', 'status' => $row['status_binding']],
                'kirim'   => ['label' => 'Pengiriman', 'status' => $row['status_kirim']]
              ];
              
              foreach ($tahapan as $key => $t):
                $isDone = ($t['status'] == 'Selesai');
                $circleColor = $isDone ? '#16a34a' : '#d1d5db';
                $icon = $isDone ? '<i class="fas fa-check text-white" style="font-size: 0.7rem;"></i>' : '';
                $nextStatus = $isDone ? 'Wait' : 'Selesai';
                $titleText = $isDone ? 'Selesai (Klik untuk batal)' : 'Klik untuk Selesai';
              ?>
                <div class="text-center" style="width: 100px;">
                    <!-- Update Action Trigger -->
                    <div class="rounded-circle d-inline-flex justify-content-center align-items-center mb-2 <?= ($role != 'owner') ? 'btn-update' : '' ?>" 
                         <?= ($role != 'owner') ? 'data-order="'.$row['order_id'].'" data-tahap="'.$key.'" data-status="'.$nextStatus.'"' : '' ?>
                         style="width: 26px; height: 26px; background-color: <?= $circleColor ?>; cursor: <?= ($role != 'owner') ? 'pointer' : 'default' ?>; transition: 0.2s;"
                         title="<?= ($role != 'owner') ? $titleText : 'Status: ' . $t['status'] ?>">
                        <?= $icon ?>
                    </div>
                    <div class="text-secondary" style="font-size: 0.85rem; font-weight: 500; white-space: nowrap;"><?= $t['label'] ?></div>
                </div>
              <?php endforeach; ?>
            </div>
        </div>

        <!-- Action Buttons -->
        <?php if (in_array($role, ['administrator', 'operator'])): ?>
            <div class="d-flex gap-2" style="padding-left: 2.2rem;">
                <button class="btn btn-sm btn-upload-foto" data-order="<?= $row['order_id'] ?>" data-bs-toggle="modal" data-bs-target="#modalUploadFoto" style="background-color: #e0e7ff; color: #3730a3; border-radius: 8px; font-weight: 600; padding: 0.4rem 1rem;">
                    <i class="fas fa-upload me-1"></i> Upload
                </button>
                <?php if (in_array($role, ['administrator', 'karyawan'])): ?>
                    <a href="edit_order.php?id=<?= $row['order_id'] ?>" class="btn btn-sm" style="background-color: #fef3c7; color: #b45309; border-radius: 8px; font-weight: 600; padding: 0.4rem 1rem;">
                        <i class="fas fa-edit me-1"></i> Edit
                    </a>
                <?php endif; ?>
                <?php if ($role == 'administrator'): ?>
                    <button class="btn btn-sm btn-delete" data-order="<?= $row['order_id'] ?>" style="background-color: #fee2e2; color: #991b1b; border-radius: 8px; font-weight: 600; padding: 0.4rem 1rem;">
                        <i class="fas fa-trash me-1"></i> Hapus
                    </button>
                <?php endif; ?>
            </div>
            
            <?php
            $fotos = $conn->query("SELECT * FROM order_foto WHERE order_id='{$row['order_id']}'");
            if ($fotos->num_rows > 0):
            ?>
              <div class="mt-3 d-flex flex-wrap gap-2" style="padding-left: 2.2rem;">
                <?php while($f = $fotos->fetch_assoc()): ?>
                  <a href="uploads/<?= $f['nama_file'] ?>" target="_blank" class="d-block shadow-sm" style="width:50px;height:50px;overflow:hidden;border-radius:8px;">
                    <img src="uploads/<?= $f['nama_file'] ?>" alt="Foto" style="width:100%;height:100%;object-fit:cover;">
                  </a>
                <?php endwhile; ?>
              </div>
            <?php endif; ?>
        <?php endif; ?>
        
      </div>
    </div>
    <?php
}
$html = ob_get_clean();

if ($mode === 'semua') {
    $html .= renderPagination($total, $page, $limit);
}

// Output JSON
header('Content-Type: application/json');
echo json_encode([
    'html' => $html,
    'total' => $total,
    'has_more' => ($offset + $limit) < $total,
    'page' => $page
]);