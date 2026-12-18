<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'owner']);

// Auto-migration: pastikan kolom tim & aktif ada
$check = $conn->query("SHOW COLUMNS FROM master_produk LIKE 'tim'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE master_produk ADD COLUMN tim ENUM('Semua','Selatan','Utara') NOT NULL DEFAULT 'Semua'");
}
$check2 = $conn->query("SHOW COLUMNS FROM master_produk LIKE 'aktif'");
if ($check2->num_rows == 0) {
    $conn->query("ALTER TABLE master_produk ADD COLUMN aktif TINYINT(1) DEFAULT 1 AFTER nama_produk");
}

// Pastikan tabel variasi_produk ada
$check3 = $conn->query("SHOW TABLES LIKE 'variasi_produk'");
if ($check3->num_rows == 0) {
    $conn->query("CREATE TABLE variasi_produk (
        id INT AUTO_INCREMENT PRIMARY KEY,
        produk_id VARCHAR(15) NOT NULL,
        nama_variasi VARCHAR(100) NOT NULL,
        opsi TEXT,
        FOREIGN KEY (produk_id) REFERENCES master_produk(produk_id) ON DELETE CASCADE
    )");
}

$title = 'Master Data Produk';
require_once 'includes/header.php';

// Proses Tambah / Edit Produk
if (isset($_POST['simpan'])) {
    if (in_array($_SESSION['role'], ['operator', 'owner'])) {
        die("Akses ditolak. Role Anda tidak diizinkan mengubah produk.");
    }
    $id_edit = $_POST['produk_id'] ?? '';
    $nama = $_POST['nama'];
    $tim = $_POST['tim'];
    $kategori = $_POST['kategori_produk'] ?? 'Umum';
    $harga_default = isset($_POST['harga_default']) ? (float)str_replace(['Rp', '.', ' '], '', $_POST['harga_default']) : 0;

    if (!empty($id_edit)) {
        $stmt = $conn->prepare("UPDATE master_produk SET nama_produk=?, tim=?, kategori_produk=?, harga_default=? WHERE produk_id=?");
        $stmt->bind_param("sssds", $nama, $tim, $kategori, $harga_default, $id_edit);
        $stmt->execute();
        logAktivitas($conn, $user_id, $role, "Mengubah data produk \"$nama\"");
        $msg = "Produk berhasil diupdate!";
    } else {
        $new_id = generateProdukId($conn);
        $stmt = $conn->prepare("INSERT INTO master_produk (produk_id, nama_produk, tim, kategori_produk, harga_default, aktif) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("ssssd", $new_id, $nama, $tim, $kategori, $harga_default);
        $stmt->execute();
        logAktivitas($conn, $user_id, $role, "Menambahkan produk \"$nama\"");
        $msg = "Produk baru berhasil ditambahkan!";
    }
    echo "<script>alert('$msg'); window.location.href='master_produk.php';</script>";
    exit;
}

// Toggle status aktif/nonaktif
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    if (!in_array($_SESSION['role'], ['administrator'])) {
        http_response_code(403);
        exit('Access Denied: Hanya admin yang dapat menghapus/mengubah status produk.');
    }
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT aktif, nama_produk FROM master_produk WHERE produk_id=?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $new_status = $row['aktif'] ? 0 : 1;
    $nama_produk = $row['nama_produk'];
    $stmt_up = $conn->prepare("UPDATE master_produk SET aktif=? WHERE produk_id=?");
    $stmt_up->bind_param("is", $new_status, $id);
    $stmt_up->execute();
    logAktivitas($conn, $user_id, $role, "Mengubah status produk \"$nama_produk\" menjadi " . ($new_status ? 'Aktif' : 'Nonaktif'));
    header('Location: master_produk.php');
    exit;
}

// Query data produk dengan search
$search = $_GET['search'] ?? '';
$filter_kat = $_GET['kat'] ?? '';
$where = "1";
if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $where .= " AND nama_produk LIKE '%$search%'";
}
if (!empty($filter_kat)) {
    $where .= " AND kategori_produk = '" . $conn->real_escape_string($filter_kat) . "'";
}
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$total = $conn->query("SELECT COUNT(*) AS total FROM master_produk WHERE $where")->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($total / $limit));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

$produk = $conn->query("SELECT * FROM master_produk WHERE $where ORDER BY aktif DESC, nama_produk ASC LIMIT $limit OFFSET $offset");
?>

<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- Realistic Closed Box -->
  <svg class="position-absolute bottom-0" style="right: 5%; opacity: 0.95;" width="180" height="100%" viewBox="-10 -20 120 130" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet">
    <defs>
      <filter id="shadow-box" x="-20%" y="-20%" width="140%" height="140%">
        <feDropShadow dx="2" dy="8" stdDeviation="5" flood-opacity="0.25" />
      </filter>
      <!-- Gradient for Left Face -->
      <linearGradient id="left-face" x1="0%" y1="0%" x2="0%" y2="100%">
        <stop offset="0%" stop-color="#f59e0b" />
        <stop offset="100%" stop-color="#d97706" />
      </linearGradient>
      <!-- Gradient for Right Face -->
      <linearGradient id="right-face" x1="0%" y1="0%" x2="0%" y2="100%">
        <stop offset="0%" stop-color="#d97706" />
        <stop offset="100%" stop-color="#b45309" />
      </linearGradient>
    </defs>
    
    <g filter="url(#shadow-box)">
      <!-- Top Face -->
      <polygon points="50,10 90,30 50,50 10,30" fill="#fcd34d" />
      <!-- Tape on Top -->
      <polygon points="45,12 55,8 55,48 45,52" fill="#fef3c7" opacity="0.6" />
      
      <!-- Left Face -->
      <polygon points="10,30 50,50 50,90 10,70" fill="url(#left-face)" />
      <!-- Right Face -->
      <polygon points="50,50 90,30 90,70 50,90" fill="url(#right-face)" />
      
      <!-- Shipping Label -->
      <polygon points="60,50 80,40 80,60 60,70" fill="#f8fafc" />
      <line x1="65" y1="52" x2="75" y2="47" stroke="#94a3b8" stroke-width="2" />
      <line x1="65" y1="57" x2="75" y2="52" stroke="#94a3b8" stroke-width="1.5" />
      
      <!-- Barcode lines -->
      <line x1="65" y1="63" x2="70" y2="60" stroke="#1e293b" stroke-width="1" />
      <line x1="68" y1="64" x2="73" y2="61" stroke="#1e293b" stroke-width="1.5" />
      
      <!-- Packing Tape on Sides -->
      <polygon points="10,40 10,50 50,70 50,60" fill="#fef3c7" opacity="0.3" />
      <polygon points="50,60 50,70 90,50 90,40" fill="#fef3c7" opacity="0.2" />
    </g>
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 d-flex align-items-center text-white">
    <div class="rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; background: rgba(255,255,255,0.1);">
      <i class="fas fa-cube fs-3"></i>
    </div>
    <div>
      <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Master Produk</h3>
      <p class="mb-0 fs-6" style="color: rgba(255,255,255,0.8);">Kelola produk</p>
    </div>
  </div>
</div>

<?php if (!in_array($_SESSION['role'], ['operator', 'owner'])): ?>
<button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalProduk" onclick="resetForm()">
  <i class="fas fa-plus"></i> Tambah Produk
</button>
<?php endif; ?>

<!-- Search -->
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-5 col-lg-4 position-relative">
    <div class="input-group">
      <input type="text" id="searchProdukInput" autocomplete="off" name="search" class="form-control" placeholder="Cari nama produk..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <ul id="searchSuggestions" class="list-group position-absolute w-100 shadow" style="display: none; z-index: 1050; max-height: 250px; overflow-y: auto; margin-top: 2px;"></ul>
  </div>
  <div class="col-md-3">
    <select name="kat" class="form-select" onchange="this.form.submit()">
      <option value="">Semua Kategori</option>
      <option value="Pembelajaran" <?= $filter_kat=='Pembelajaran'?'selected':'' ?>>Pembelajaran</option>
      <option value="Administrasi" <?= $filter_kat=='Administrasi'?'selected':'' ?>>Administrasi</option>
      <option value="Umum" <?= $filter_kat=='Umum'?'selected':'' ?>>Umum</option>
    </select>
  </div>
  <div class="col-md-2">
    <button class="btn btn-outline-secondary w-100"><i class="fas fa-search"></i> Cari</button>
  </div>
</form>

<div class="table-responsive">
  <table class="table table-bordered table-hover bg-white">
    <thead class="table-light">
      <tr>
        <th style="width:50px">No</th>
        <th>Nama Produk</th>
        <th style="width:130px">Kategori</th>
        <th style="width:150px">Harga Default</th>
        <th style="width:100px">Tim</th>
        <th style="width:100px">Status</th>
        <th style="width:250px">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      $no = $offset + 1;
      if ($produk->num_rows == 0):
      ?>
      <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data yang ditemukan.</td></tr>
      <?php 
      else:
      while($row = $produk->fetch_assoc()):
      ?>
      <tr class="<?= $row['aktif'] ? '' : 'table-secondary' ?>">
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['nama_produk']) ?></td>
        <td>
          <?php
          $kat = $row['kategori_produk'] ?? 'Umum';
          $kat_bg = $kat == 'Pembelajaran' ? 'primary' : ($kat == 'Administrasi' ? 'warning text-dark' : 'secondary');
          echo '<span class="badge bg-'.$kat_bg.'">' . htmlspecialchars($kat) . '</span>';
          ?>
        </td>
        <td>Rp <?= number_format($row['harga_default'], 2, ',', '.') ?></td>
        <td>
          <?php
          $tim = $row['tim'];
          $bg = $tim == 'Semua' ? 'info' : ($tim == 'Selatan' ? 'success' : 'warning');
          echo '<span class="badge bg-'.$bg.'">' . htmlspecialchars($tim) . '</span>';
          ?>
        </td>
        <td>
          <?php if($row['aktif']): ?>
            <span class="badge bg-success">Aktif</span>
          <?php else: ?>
            <span class="badge bg-secondary">Nonaktif</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if (!in_array($_SESSION['role'], ['operator', 'owner'])): ?>
          <button class="btn btn-sm btn-warning" onclick="editProduk('<?= $row['produk_id'] ?>', '<?= htmlspecialchars($row['nama_produk'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['kategori_produk'] ?? 'Umum', ENT_QUOTES) ?>', '<?= $row['harga_default'] ?>', '<?= $row['tim'] ?>')">
            <i class="fas fa-edit"></i> Edit
          </button>
          <?php endif; ?>
          <?php if ($_SESSION['role'] === 'administrator'): ?>
          <a href="?toggle=1&id=<?= $row['produk_id'] ?>" class="btn btn-sm <?= $row['aktif'] ? 'btn-danger' : 'btn-success' ?>" 
             onclick="return confirm('<?= $row['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?> produk ini?')">
            <?= $row['aktif'] ? '<i class="fas fa-ban"></i>' : '<i class="fas fa-check"></i>' ?>
          </a>
          <?php endif; ?>
          <button class="btn btn-sm btn-info" onclick="bukaVariasi('<?= $row['produk_id'] ?>', '<?= htmlspecialchars($row['nama_produk'], ENT_QUOTES) ?>')">
            <i class="fas fa-list"></i> Variasi
          </button>
        </td>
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

<!-- Modal Tambah/Edit Produk -->
<div class="modal fade" id="modalProduk" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle">Tambah Produk</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="produkId">
        <div class="mb-3">
          <label class="form-label">Nama Produk</label>
          <input type="text" name="nama" id="produkNama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Kategori Produk</label>
          <select name="kategori_produk" id="produkKategori" class="form-select" required>
            <option value="">-- Pilih Kategori --</option>
            <option value="Pembelajaran">Pembelajaran</option>
            <option value="Administrasi">Administrasi</option>
            <option value="Umum">Umum</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Harga Default</label>
          <input type="number" name="harga_default" id="produkHarga" class="form-control" value="0" min="0" step="1">
        </div>
        <div class="mb-3">
          <label class="form-label">Lokasi</label>
          <select name="tim" id="produkTim" class="form-select" required>
            <option value="Semua">Semua Tim</option>
            <option value="Selatan">Selatan</option>
            <option value="Utara">Utara</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Kelola Variasi -->
<div class="modal fade" id="modalVariasi" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Kelola Variasi Produk: <span id="namaProdukVariasi"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="variasiProdukId">
        <?php if ($_SESSION['role'] === 'administrator'): ?>
        <button class="btn btn-sm btn-primary mb-3" onclick="tambahVariasiForm()"><i class="fas fa-plus"></i> Tambah Variasi</button>
        <?php endif; ?>
        <div id="daftarVariasi"></div>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Reset modal untuk tambah produk
function resetForm() {
  document.getElementById('modalTitle').innerText = 'Tambah Produk';
  document.getElementById('produkId').value = '';
  document.getElementById('produkNama').value = '';
  document.getElementById('produkKategori').value = '';
  document.getElementById('produkHarga').value = '0';
  document.getElementById('produkTim').value = 'Semua';
}

// Isi modal untuk edit produk
function editProduk(id, nama, kategori, harga, tim) {
  document.getElementById('modalTitle').innerText = 'Edit Produk';
  document.getElementById('produkId').value = id;
  document.getElementById('produkNama').value = nama;
  document.getElementById('produkKategori').value = kategori;
  document.getElementById('produkHarga').value = harga;
  document.getElementById('produkTim').value = tim;
  var modal = new bootstrap.Modal(document.getElementById('modalProduk'));
  modal.show();
}

// ===================== VARIASI =====================
function bukaVariasi(produkId, namaProduk) {
    $('#namaProdukVariasi').text(namaProduk);
    $('#variasiProdukId').val(produkId);
    loadVariasi();
    var modal = new bootstrap.Modal(document.getElementById('modalVariasi'));
    modal.show();
}

function loadVariasi() {
    const produkId = $('#variasiProdukId').val();
    $.get('api/get_variasi.php', { produk_id: produkId }, function(data) {
        $('#daftarVariasi').html(data);
    });
}

function tambahVariasiForm() {
    $('#daftarVariasi').prepend(`
        <div class="card mb-2 variasi-item">
            <div class="card-body row g-2">
                <div class="col-md-5">
                    <input type="text" class="form-control form-control-sm nama-variasi-baru" placeholder="Nama Variasi">
                </div>
                <div class="col-md-5">
                    <input type="text" class="form-control form-control-sm opsi-variasi-baru" placeholder="Opsi (pisahkan ;) kosongkan jika bebas">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-success" onclick="simpanVariasiBaru(this)"><i class="fas fa-save"></i></button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="$(this).closest('.variasi-item').remove()">Batal</button>
                </div>
            </div>
        </div>
    `);
}

function simpanVariasiBaru(btn) {
    const produkId = $('#variasiProdukId').val();
    const card = $(btn).closest('.variasi-item');
    const nama = card.find('.nama-variasi-baru').val();
    const opsi = card.find('.opsi-variasi-baru').val();
    $.post('api/variasi_crud.php', { action: 'add', produk_id: produkId, nama: nama, opsi: opsi }, function(res) {
        if(res.success) loadVariasi();
        else alert(res.message);
    }, 'json');
}

function hapusVariasi(id) {
    if(confirm('Hapus variasi ini?')) {
        $.post('api/variasi_crud.php', { action: 'delete', id: id }, function(res) {
            if(res.success) loadVariasi();
        }, 'json');
    }
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchProdukInput');
    const searchSuggestions = document.getElementById('searchSuggestions');
    let debounceTimeout;

    if(searchInput && searchSuggestions) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimeout);
            const keyword = this.value.trim();
            
            if (keyword.length === 0) {
                searchSuggestions.style.display = 'none';
                return;
            }
            
            debounceTimeout = setTimeout(() => {
                fetch(`api/search_produk.php?q=${encodeURIComponent(keyword)}`)
                    .then(response => response.json())
                    .then(data => {
                        searchSuggestions.innerHTML = '';
                        if (data.length > 0) {
                            data.forEach(item => {
                                const li = document.createElement('li');
                                li.className = 'list-group-item list-group-item-action';
                                li.textContent = item.nama_produk;
                                li.style.cursor = 'pointer';
                                li.onclick = function() {
                                    searchInput.value = item.nama_produk;
                                    searchSuggestions.style.display = 'none';
                                    searchInput.closest('form').submit(); // Langsung eksekusi pencarian
                                };
                                searchSuggestions.appendChild(li);
                            });
                            searchSuggestions.style.display = 'block';
                        } else {
                            searchSuggestions.style.display = 'none';
                        }
                    })
                    .catch(error => console.error('Error fetching suggestions:', error));
            }, 250); // Debounce 250ms
        });

        // Sembunyikan saran jika klik di luar area
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchSuggestions.contains(e.target)) {
                searchSuggestions.style.display = 'none';
            }
        });
    }
});
</script>
