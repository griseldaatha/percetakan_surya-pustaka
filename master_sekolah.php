<?php
require_once 'includes/auth.php';
// Hanya admin yang bisa mengelola master data (opsional: sales juga boleh lihat, tapi hanya admin bisa edit)
requireRole(['administrator', 'operator', 'owner']);

$title = 'Master Data Sekolah';
require_once 'includes/header.php';

// Proses Tambah / Edit
if (isset($_POST['simpan'])) {
    if ($role === 'owner') die("Akses ditolak.");
    $id_edit = $_POST['sekolah_id'] ?? '';
    $nama_sekolah = trim($_POST['nama'] ?? '');
    $alamat = $_POST['alamat'] ?? '';
    $pic = $_POST['pic'] ?? '';
    $telepon = $_POST['telepon'] ?? '';
    $keterangan = $_POST['keterangan'] ?? '';

    if (!empty($id_edit)) {
        // Update
        $stmt = $conn->prepare("UPDATE master_sekolah SET nama=?, alamat=?, pic=?, telepon=?, keterangan=? WHERE sekolah_id=?");
        $stmt->bind_param("ssssss", $nama_sekolah, $alamat, $pic, $telepon, $keterangan, $id_edit);
        $stmt->execute();
        logAktivitas($conn, $user_id, $role, "Mengedit sekolah ID $id_edit");
        $msg = "Data sekolah berhasil diupdate!";
    } else {
        // Insert
        $new_id = generateSekolahId($conn);
        $stmt = $conn->prepare("INSERT INTO master_sekolah (sekolah_id, nama, alamat, pic, telepon, keterangan) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssss", $new_id, $nama_sekolah, $alamat, $pic, $telepon, $keterangan);
        $stmt->execute();
        logAktivitas($conn, $user_id, $role, "Menambah sekolah baru: $nama_sekolah");
        $msg = "Sekolah baru berhasil ditambahkan!";
    }
    echo "<script>alert('$msg'); window.location.href='master_sekolah.php';</script>";
    exit;
}

// Toggle status aktif/nonaktif
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    // ambil status saat ini
    $stmt = $conn->prepare("SELECT aktif FROM master_sekolah WHERE sekolah_id=?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $new_status = $row['aktif'] ? 0 : 1;
    $stmt_up = $conn->prepare("UPDATE master_sekolah SET aktif=? WHERE sekolah_id=?");
    $stmt_up->bind_param("is", $new_status, $id);
    $stmt_up->execute();
    logAktivitas($conn, $user_id, $role, "Mengubah status sekolah ID $id menjadi " . ($new_status ? 'Aktif' : 'Nonaktif'));
    header('Location: master_sekolah.php');
    exit;
}

// Query untuk data tabel
$where = "1";
if (!empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $where .= " AND (nama LIKE '%$search%' OR alamat LIKE '%$search%' OR pic LIKE '%$search%')";
}
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$total = $conn->query("SELECT COUNT(*) AS total FROM master_sekolah WHERE $where")->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($total / $limit));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

$sekolah = $conn->query("SELECT * FROM master_sekolah WHERE $where ORDER BY aktif DESC, nama ASC LIMIT $limit OFFSET $offset");
?>

<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- Realistic School SVG -->
  <svg class="position-absolute bottom-0" style="right: 5%; opacity: 0.95;" width="180" height="100%" viewBox="-10 -10 170 130" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet">
    <defs>
      <filter id="shadow-school" x="-10%" y="-10%" width="120%" height="120%">
        <feDropShadow dx="3" dy="5" stdDeviation="4" flood-opacity="0.2" />
      </filter>
    </defs>
    
    <g filter="url(#shadow-school)">
      <!-- Building Base Shadows (Depth) -->
      <path d="M10 50 L40 30 L40 100 L10 100 Z" fill="#b91c1c" />
      <path d="M140 50 L110 30 L110 100 L140 100 Z" fill="#b91c1c" />
      
      <!-- Building Base -->
      <path d="M10 50 L40 30 L70 50 L70 100 L10 100 Z" fill="#ef4444" /> <!-- Left Wing -->
      <path d="M80 50 L110 30 L140 50 L140 100 L80 100 Z" fill="#ef4444" /> <!-- Right Wing -->
      <path d="M40 40 L75 10 L110 40 L110 100 L40 100 Z" fill="#fca5a5" /> <!-- Center Main -->
      
      <!-- Roofs -->
      <polygon points="5,50 40,25 75,50 40,40" fill="#7f1d1d" />
      <polygon points="75,50 110,25 145,50 110,40" fill="#7f1d1d" />
      <polygon points="35,40 75,5 115,40 75,30" fill="#991b1b" />
      
      <!-- Windows & Doors -->
      <rect x="25" y="60" width="10" height="15" rx="2" fill="#bae6fd" />
      <rect x="45" y="60" width="10" height="15" rx="2" fill="#bae6fd" />
      <rect x="115" y="60" width="10" height="15" rx="2" fill="#bae6fd" />
      <rect x="95" y="60" width="10" height="15" rx="2" fill="#bae6fd" />
      
      <!-- Main Door -->
      <rect x="65" y="70" width="20" height="30" rx="3" fill="#854d0e" />
      <line x1="75" y1="70" x2="75" y2="100" stroke="#713f12" stroke-width="2" /> <!-- Door split -->
      <circle cx="72" cy="85" r="1.5" fill="#fcd34d" />
      <circle cx="78" cy="85" r="1.5" fill="#fcd34d" />
      
      <!-- Clock on center -->
      <circle cx="75" cy="35" r="10" fill="#f8fafc" />
      <circle cx="75" cy="35" r="8" fill="#e2e8f0" />
      <path d="M75 30 L75 35 L78 35" stroke="#334155" stroke-width="2" />
    </g>
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 d-flex align-items-center text-white">
    <div class="rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; background: rgba(255,255,255,0.1);">
      <i class="fas fa-landmark fs-3"></i>
    </div>
    <div>
      <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Master Data Sekolah</h3>
      <p class="mb-0 fs-6" style="color: rgba(255,255,255,0.8);">Kelola data sekolah pelanggan</p>
    </div>
  </div>
</div>

<?php if(in_array($role, ['administrator', 'operator'])): ?>
<button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalSekolah" onclick="resetForm()">
  <i class="fas fa-plus"></i> Tambah Sekolah
</button>
<?php endif; ?>

<!-- Search -->
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-8 col-lg-6">
    <div class="input-group">
      <input type="text" name="search" class="form-control" placeholder="Cari nama, alamat, PIC..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
      <button class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
    </div>
  </div>
</form>

<div class="table-responsive">
  <table class="table table-bordered table-hover bg-white">
    <thead class="table-light">
      <tr>
        <th>No</th>
        <th>Nama Sekolah</th>
        <th>Alamat</th>
        <th>PIC</th>
        <th>Status</th>
        <?php if(in_array($role, ['administrator', 'operator'])): ?>
        <th style="width:150px">Aksi</th>
        <?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php 
      $no = $offset + 1;
      if ($sekolah->num_rows == 0):
      ?>
      <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data yang ditemukan.</td></tr>
      <?php 
      else:
      while($row = $sekolah->fetch_assoc()):
      ?>
      <tr class="<?= $row['aktif'] ? '' : 'table-secondary' ?>">
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['nama']) ?></td>
        <td><?= htmlspecialchars((string)($row['alamat'] ?? '')) ?></td>
        <td><?= htmlspecialchars((string)($row['pic'] ?? '')) ?></td>
        <td>
          <?php if($row['aktif']): ?>
            <span class="badge bg-success">Aktif</span>
          <?php else: ?>
            <span class="badge bg-secondary">Nonaktif</span>
          <?php endif; ?>
        </td>
        <?php if(in_array($role, ['administrator', 'operator'])): ?>
        <td>
          <button class="btn btn-sm btn-warning" onclick="editSekolah('<?= $row['sekolah_id'] ?>', '<?= htmlspecialchars((string)($row['nama'] ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($row['alamat'] ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($row['pic'] ?? ''), ENT_QUOTES) ?>')">
            <i class="fas fa-edit"></i> Edit
          </button>
          <a href="?toggle=1&id=<?= $row['sekolah_id'] ?>" class="btn btn-sm <?= $row['aktif'] ? 'btn-danger' : 'btn-success' ?>" onclick="return confirm('<?= $row['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?> sekolah ini?')">
            <?= $row['aktif'] ? '<i class="fas fa-ban"></i>' : '<i class="fas fa-check"></i>' ?>
          </a>
        </td>
        <?php endif; ?>
      </tr>
      <?php endwhile; endif; ?>
    </tbody>
  </table>
</div>

<?php if (isset($totalPages) && $totalPages > 1): 
  $qs = $_GET;
  unset($qs['page']);
  $base_url = '?' . http_build_query($qs) . '&page=';
?>
<nav aria-label="Page navigation" class="mt-4 mb-4">
  <ul class="pagination justify-content-center">
    
    <!-- Tombol Sebelumnya -->
    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= $base_url . ($page - 1) ?>">&laquo; Prev</a>
    </li>
    
    <?php
    $range = 2; // Tampilkan 2 halaman di kiri dan kanan halaman aktif
    $start_page = max(1, $page - $range);
    $end_page = min($totalPages, $page + $range);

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
    if ($end_page < $totalPages) {
        if ($end_page < $totalPages - 1) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        echo '<li class="page-item"><a class="page-link" href="' . $base_url . $totalPages . '">' . $totalPages . '</a></li>';
    }
    ?>

    <!-- Tombol Selanjutnya -->
    <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= $base_url . ($page + 1) ?>">Next &raquo;</a>
    </li>
  </ul>
</nav>
<?php endif; ?>

<!-- Modal Tambah/Edit -->
<div class="modal fade" id="modalSekolah" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle">Tambah Sekolah</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="sekolahId">
        <div class="mb-3">
          <label class="form-label">Nama Sekolah</label>
          <input type="text" name="nama" id="sekolahNama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" id="sekolahAlamat" class="form-control" rows="2"></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Nama PIC</label>
          <input type="text" name="pic" id="sekolahPIC" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Reset modal saat tambah baru
function resetForm() {
  document.getElementById('modalTitle').innerText = 'Tambah Sekolah';
  document.getElementById('sekolahId').value = '';
  document.getElementById('sekolahNama').value = '';
  document.getElementById('sekolahAlamat').value = '';
  document.getElementById('sekolahPIC').value = '';
}

// Isi modal saat edit
function editSekolah(id, nama, alamat, pic) {
  document.getElementById('modalTitle').innerText = 'Edit Sekolah';
  document.getElementById('sekolahId').value = id;
  document.getElementById('sekolahNama').value = nama;
  document.getElementById('sekolahAlamat').value = alamat;
  document.getElementById('sekolahPIC').value = pic;
  var modal = new bootstrap.Modal(document.getElementById('modalSekolah'));
  modal.show();
}
</script>