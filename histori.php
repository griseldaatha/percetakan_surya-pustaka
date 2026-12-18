<?php
require_once 'includes/auth.php';
$title = 'Histori Aktivitas';
require_once 'includes/header.php';

// Filter
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';

// Query dasar
$where = " WHERE a.created_at BETWEEN '$dari 00:00:00' AND '$sampai 23:59:59'";

// Jika bukan admin, hanya lihat aktivitas sendiri
if ($role != 'admin') {
    $where .= " AND a.user_id = '$user_id'";
}

// Pencarian
if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $where .= " AND (a.aktivitas LIKE '%$search%' OR a.order_id LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}

// Pagination setup
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Hitung total data
$sql_count = "SELECT COUNT(*) as tot FROM aktivitas a JOIN users u ON a.user_id = u.user_id $where";
$res_count = $conn->query($sql_count);
$total_data = $res_count->fetch_assoc()['tot'];
$total_pages = ceil($total_data / $limit);

$sql = "SELECT a.*, u.nama_lengkap 
        FROM aktivitas a 
        JOIN users u ON a.user_id = u.user_id 
        $where 
        ORDER BY a.created_at DESC 
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
?>

<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- Realistic Clipboard/History -->
  <svg class="position-absolute bottom-0" style="right: 5%; opacity: 0.95;" width="180" height="100%" viewBox="-10 -10 140 140" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet">
    <defs>
      <filter id="shadow-hist" x="-20%" y="-20%" width="140%" height="140%">
        <feDropShadow dx="2" dy="5" stdDeviation="4" flood-opacity="0.2" />
      </filter>
    </defs>
    <!-- Clipboard Board -->
    <rect x="15" y="10" width="80" height="110" rx="6" fill="#854d0e" filter="url(#shadow-hist)" />
    
    <!-- Paper -->
    <rect x="22" y="20" width="66" height="90" fill="#f8fafc" />
    
    <!-- Clip -->
    <rect x="40" y="5" width="30" height="15" rx="3" fill="#cbd5e1" />
    <rect x="40" y="5" width="30" height="5" rx="3" fill="#e2e8f0" />
    <circle cx="55" cy="10" r="3" fill="#0f172a" />
    
    <!-- Text Lines with Checkmarks -->
    <path d="M28 38 L32 42 L38 34" stroke="#22c55e" stroke-width="2" fill="none" />
    <rect x="45" y="36" width="35" height="4" rx="2" fill="#94a3b8" />
    
    <path d="M28 58 L32 62 L38 54" stroke="#22c55e" stroke-width="2" fill="none" />
    <rect x="45" y="56" width="25" height="4" rx="2" fill="#94a3b8" />
    
    <path d="M28 78 L32 82 L38 74" stroke="#22c55e" stroke-width="2" fill="none" />
    <rect x="45" y="76" width="30" height="4" rx="2" fill="#94a3b8" />
    
    <!-- Floating Stopwatch Icon for 'History' (3D) -->
    <g transform="translate(100, 100)" filter="url(#shadow-hist)">
      <circle cx="0" cy="0" r="22" fill="#1d4ed8" />
      <circle cx="0" cy="0" r="18" fill="#eff6ff" />
      <circle cx="0" cy="0" r="2" fill="#1e3a5f" />
      <!-- Hands -->
      <path d="M0 0 L0 -10" stroke="#ef4444" stroke-width="2" stroke-linecap="round" />
      <path d="M0 0 L7 5" stroke="#3b82f6" stroke-width="3" stroke-linecap="round" />
      <!-- Top Button -->
      <rect x="-4" y="-26" width="8" height="6" rx="2" fill="#94a3b8" />
      <rect x="-6" y="-30" width="12" height="4" rx="1" fill="#cbd5e1" />
      <!-- Side Button -->
      <rect x="18" y="-18" width="6" height="4" rx="1" fill="#cbd5e1" transform="rotate(45 20 -16)" />
    </g>
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 text-white">
    <h3 class="fw-bold mb-2" style="letter-spacing: -0.5px;">Histori Aktivitas</h3>
    <p class="mb-0 fs-6" style="color: rgba(255, 255, 255, 0.9);">Riwayat aktivitas pengguna sistem</p>
  </div>
</div>

<!-- Form Filter -->
<div class="card shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="row g-2">
      <div class="col-md-3">
        <label class="form-label">Dari Tanggal</label>
        <input type="date" name="dari" class="form-control" value="<?= $dari ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Sampai Tanggal</label>
        <input type="date" name="sampai" class="form-control" value="<?= $sampai ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Cari Aktivitas / User</label>
        <input type="text" name="search" class="form-control" placeholder="Kata kunci..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Tampilkan</button>
      </div>
    </form>
  </div>
</div>

<!-- Tabel Histori -->
<div class="table-responsive">
  <table class="table table-bordered table-hover bg-white">
    <thead class="table-dark">
      <tr>
        <th style="width:50px">No</th>
        <th style="width:150px">Tanggal & Jam</th>
        <th>User</th>
        <th>Role</th>
        <th>Aktivitas</th>
        <th>No Order</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr>
          <td colspan="6" class="text-center py-3">Tidak ada data aktivitas.</td>
        </tr>
      <?php else: ?>
        <?php $no = $offset + 1; while($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
            <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
            <td>
              <?php
              $badge = $row['role'] == 'admin' ? 'danger' : ($row['role'] == 'operator' ? 'warning' : 'primary');
              ?>
              <span class="badge bg-<?= $badge ?>"><?= ucfirst($row['role']) ?></span>
            </td>
            <td><?= htmlspecialchars($row['aktivitas']) ?></td>
            <td>
              <?php if (!empty($row['order_id'])): ?>
                <span class="badge bg-info"><?= htmlspecialchars($row['order_id']) ?></span>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if (isset($total_pages) && $total_pages > 1): 
  $qs = $_GET;
  unset($qs['page']); // Hapus page dari query string agar tidak duplikat
  $base_url = '?' . http_build_query($qs) . '&page=';
?>
<nav aria-label="Page navigation" class="mt-4 mb-4">
  <ul class="pagination justify-content-center">
    <!-- Tombol Sebelumnya -->
    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= $base_url . ($page - 1) ?>">Sebelumnya</a>
    </li>
    
    <?php
    // Logic untuk Ellipsis Paginasi
    $range = 2; // Tampilkan 2 halaman di kiri dan kanan halaman aktif
    $start_page = max(1, $page - $range);
    $end_page = min($total_pages, $page + $range);

    // Pastikan halaman 1 selalu tampil
    if ($start_page > 1) {
        echo '<li class="page-item"><a class="page-link" href="' . $base_url . '1">1</a></li>';
        if ($start_page > 2) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    // Loop halaman di sekitar halaman aktif
    for ($i = $start_page; $i <= $end_page; $i++):
    ?>
    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
      <a class="page-link" href="<?= $base_url . $i ?>"><?= $i ?></a>
    </li>
    <?php endfor; ?>

    <?php
    // Pastikan halaman terakhir selalu tampil
    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        echo '<li class="page-item"><a class="page-link" href="' . $base_url . $total_pages . '">' . $total_pages . '</a></li>';
    }
    ?>

    <!-- Tombol Selanjutnya -->
    <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= $base_url . ($page + 1) ?>">Selanjutnya</a>
    </li>
  </ul>
</nav>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>