<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);

$role       = $_SESSION['role'] ?? '';
$user_id    = $_SESSION['user_id'] ?? 0;
$tim_user   = $_SESSION['tim'] ?? 'Semua';

$check_tim = $conn->query("SHOW COLUMNS FROM orders LIKE 'tim'");
if ($check_tim->num_rows == 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN tim ENUM('Semua','Selatan','Utara') NOT NULL DEFAULT 'Semua'");
}
$check = $conn->query("SHOW COLUMNS FROM orders LIKE 'variasi'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN variasi TEXT AFTER keterangan");
}

$title = 'Input Order';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'owner') {
    die("Akses ditolak.");
}

if (in_array($role, ['administrator', 'operator'])) {
    if ($tim_user == 'Semua') {
        $produk_list = $conn->query("SELECT produk_id AS id, nama_produk, kategori_produk, harga_default FROM master_produk WHERE aktif=1 ORDER BY nama_produk ASC");
    } else {
        $produk_list = $conn->query("SELECT produk_id AS id, nama_produk, kategori_produk, harga_default FROM master_produk WHERE aktif=1 AND (tim = 'Semua' OR tim = '$tim_user') ORDER BY nama_produk ASC");
    }
} else {
    $produk_list = $conn->query("SELECT produk_id AS id, nama_produk, kategori_produk, harga_default FROM master_produk WHERE aktif=1 ORDER BY nama_produk ASC");
}

$sekolah_list = $conn->query("SELECT sekolah_id AS id, nama FROM master_sekolah WHERE aktif=1 ORDER BY nama ASC");

$produk_array = [];
$produk_list->data_seek(0);
while ($p = $produk_list->fetch_assoc()) {
    $produk_array[] = $p;
}

$mode = $_GET['mode'] ?? 'satuan';
$error = null;

if (!function_exists('getKategoriRule')) {
    function getKategoriRule($kategori) {
        $kat = strtolower($kategori);
        if ($kat === 'pembelajaran') return ['kelas' => true, 'tahun' => true];
        if ($kat === 'administrasi') return ['kelas' => false, 'tahun' => true];
        return ['kelas' => false, 'tahun' => false];
    }
}

// ==================== PROSES SIMPAN SATUAN ====================
if (isset($_POST['simpan_satuan'])) {
    $tanggal    = $_POST['tanggal'];
    $produk     = $conn->real_escape_string($_POST['produk']);
    $sekolah    = $conn->real_escape_string($_POST['sekolah']);
    $kelas      = trim($_POST['kelas'] ?? '');
    $tahun      = trim($_POST['tahun'] ?? '');
    $sales      = trim($_POST['sales'] ?? '');
    $jumlah     = (int)$_POST['jumlah'];
    $harga      = (float)$_POST['harga_satuan'];
    $keterangan = trim($_POST['keterangan'] ?? '');
    $variasi    = trim($_POST['variasi'] ?? '');

    $res_kat = $conn->query("SELECT tim, kategori_produk FROM master_produk WHERE produk_id = '$produk'");
    $row_kat = $res_kat->fetch_assoc();
    $tim = $row_kat['tim'] ?? 'Semua';
    $kat = $row_kat['kategori_produk'] ?? 'Umum';

    if (in_array($role, ['administrator', 'operator']) && $tim_user != 'Semua') {
        if ($tim != 'Semua' && $tim != $tim_user) {
            $error = "Anda tidak dapat memilih produk dari tim lain.";
        }
    }

    $rule = getKategoriRule($kat);
    if (!$error) {
        if (empty($produk) || empty($sekolah) || empty($jumlah) || empty($sales)) {
            $error = "Data wajib belum lengkap.";
        } elseif ($rule['kelas'] && empty($kelas)) {
            $error = "Kelas dan Tahun Ajaran wajib diisi untuk kategori Pembelajaran.";
        } elseif ($rule['tahun'] && empty($tahun)) {
            $error = "Tahun Ajaran wajib diisi untuk kategori Administrasi.";
        }
    }

    if (!$error) {
        if (!$rule['kelas']) $kelas = '';
        if (!$rule['tahun']) $tahun = '';

        $new_order_id = generateOrderId($conn);
        $stmt = $conn->prepare("INSERT INTO orders (order_id, tanggal, produk_id, sekolah_id, kelas_mapel, tahun_ajaran, sales_by, jumlah, harga_satuan, keterangan, variasi, tim, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssssidsss", $new_order_id, $tanggal, $produk, $sekolah, $kelas, $tahun, $sales, $jumlah, $harga, $keterangan, $variasi, $tim, $user_id);
        if ($stmt->execute()) {
            logAktivitas($conn, $user_id, $role, "Membuat order satuan", $new_order_id);
            echo "<script>alert('Order berhasil disimpan.\\nOrder ID:\\n$new_order_id'); window.location.href='input_order.php?mode=satuan&success=1';</script>";
            exit;
        } else {
            $error = "Gagal menyimpan: " . $conn->error;
        }
    }
}

// ==================== PROSES SIMPAN MASSAL ====================
if (isset($_POST['simpan_massal'])) {
    $tanggal    = $_POST['tanggal'];
    $sales      = $_POST['sales'];
    $sekolah    = $conn->real_escape_string($_POST['sekolah']);
    $produk_arr = $_POST['produk'] ?? [];
    $kelas_arr  = $_POST['kelas'] ?? [];
    $tahun_arr  = $_POST['tahun'] ?? [];
    $jumlah_arr = $_POST['jumlah'] ?? [];
    $harga_arr  = $_POST['harga_satuan'] ?? [];
    $keterangan_arr = $_POST['keterangan'] ?? [];
    $variasi_arr    = $_POST['variasi'] ?? [];

    $conn->begin_transaction();
    $errors = [];
    $success_count = 0;
    
    $generated_orders = [];
    
    for ($i = 0; $i < count($produk_arr); $i++) {
        $produk     = $conn->real_escape_string($produk_arr[$i]);
        $kelas      = trim($kelas_arr[$i] ?? '');
        $tahun      = trim($tahun_arr[$i] ?? '');
        $jumlah     = (int)($jumlah_arr[$i] ?? 0);
        $harga      = (float)($harga_arr[$i] ?? 0);
        $keterangan = trim($keterangan_arr[$i] ?? '');
        $variasi    = trim($variasi_arr[$i] ?? '');

        if (empty($produk) || $jumlah < 1) {
            continue; // Abaikan baris kosong yang mungkin tersubmit
        }

        $res_tim = $conn->query("SELECT tim, kategori_produk FROM master_produk WHERE produk_id = '$produk'");
        $row_prod = $res_tim->fetch_assoc();
        $tim = $row_prod['tim'] ?? 'Semua';
        $kat = $row_prod['kategori_produk'] ?? 'Umum';

        if (in_array($role, ['administrator', 'operator']) && $tim_user != 'Semua') {
            if ($tim != 'Semua' && $tim != $tim_user) {
                $errors[] = "Baris ke-" . ($i + 1) . ": Produk bukan untuk tim Anda.";
                continue;
            }
        }
        
        $rule = getKategoriRule($kat);
        
        if ($rule['kelas'] && empty($kelas)) {
            $errors[] = "Baris ke-" . ($i + 1) . ": Kelas dan Tahun Ajaran wajib diisi.";
            continue;
        } elseif ($rule['tahun'] && empty($tahun)) {
            $errors[] = "Baris ke-" . ($i + 1) . ": Tahun Ajaran wajib diisi.";
            continue;
        }
        
        if (!$rule['kelas']) $kelas = '';
        if (!$rule['tahun']) $tahun = '';

        $new_order_id = generateOrderId($conn);
        $stmt = $conn->prepare("INSERT INTO orders (order_id, tanggal, produk_id, sekolah_id, kelas_mapel, tahun_ajaran, sales_by, jumlah, harga_satuan, keterangan, variasi, tim, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssssidsss", $new_order_id, $tanggal, $produk, $sekolah, $kelas, $tahun, $sales, $jumlah, $harga, $keterangan, $variasi, $tim, $user_id);
        if ($stmt->execute()) {
            $generated_orders[] = $new_order_id;
            $success_count++;
        } else {
            $errors[] = "Baris ke-" . ($i + 1) . " gagal: " . $stmt->error;
        }
    }
    if (empty($errors)) {
        if ($success_count > 0) {
            $ref_no = count($generated_orders) > 1 
                      ? $generated_orders[0] . ' (+' . (count($generated_orders) - 1) . ')' 
                      : ($generated_orders[0] ?? '');
            logAktivitas($conn, $user_id, $role, "Membuat $success_count order baru", $ref_no);
        }
        $conn->commit();
        $first_no = $generated_orders[0] ?? '';
        echo "<script>alert('$success_count order berhasil dibuat.\\nNomor pertama:\\n$first_no'); window.location.href='produksi.php';</script>";
        exit;
    } else {
        $conn->rollback();
        $error = "Gagal menyimpan:\n" . implode("\n", $errors);
        echo "<script>alert('$error');</script>";
    }
}
?>

<style>
.is-invalid { border-color: #dc3545 !important; }
.invalid-feedback { display: block; font-size: 0.875em; color: #dc3545; }
.currency-preview { font-size: 0.9em; color: #198754; font-weight: bold; }

/* CSS Baru untuk Input Order Satuan */
.mode-switch-wrapper {
    display: inline-flex;
    background-color: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 4px;
}
.mode-switch-btn {
    padding: 6px 16px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    color: #4b5563;
}
.mode-switch-btn:hover { color: #2563eb; }
.mode-switch-btn.active {
    background-color: #3b82f6;
    color: white;
}
.btn-import-excel {
    background-color: white;
    color: #10b981;
    border: 1px solid #10b981;
    border-radius: 8px;
    font-weight: 600;
    padding: 6px 16px;
}
.btn-import-excel:hover {
    background-color: #f0fdf4;
    color: #059669;
}
.section-card {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    margin-bottom: 1.25rem;
    padding: 1.25rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.border-left-blue { border-left: 4px solid #3b82f6 !important; }
.border-left-purple { border-left: 4px solid #8b5cf6 !important; }
.border-left-green { border-left: 4px solid #10b981 !important; }
.border-left-orange { border-left: 4px solid #f59e0b !important; }

.section-title {
    font-size: 1rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 1.25rem;
    display: flex;
    align-items: center;
}
.custom-input {
    border-radius: 6px;
    border: 1px solid #d1d5db;
}
.total-harga-box {
    background-color: #dcfce7;
    border-radius: 8px;
    padding: 12px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
/* CSS Baru untuk Input Order Massal */
.bg-banner-blue { background-color: #eff6ff !important; color: #3b82f6 !important; font-weight: 700; font-size: 0.85rem; letter-spacing: 0.5px; }
.bg-banner-green { background-color: #f0fdf4 !important; color: #10b981 !important; font-weight: 700; font-size: 0.85rem; letter-spacing: 0.5px; }
.bg-banner-purple { background-color: #faf5ff !important; color: #8b5cf6 !important; font-weight: 700; font-size: 0.85rem; letter-spacing: 0.5px; }
.table-massal th {
    font-size: 0.85rem;
    color: #6b7280;
    font-weight: 600;
    border-bottom: 2px solid #e5e7eb;
}
.table-massal td {
    border-bottom: none;
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
}
.circle-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    background-color: #3b82f6;
    color: white;
    border-radius: 50%;
    font-size: 0.75rem;
    font-weight: bold;
}
.btn-dashed-add {
    border: 1px dashed #3b82f6;
    color: #3b82f6;
    background: transparent;
    border-radius: 6px;
    padding: 0.4rem 1rem;
    font-weight: 600;
    font-size: 0.9rem;
}
.btn-dashed-add:hover {
    background: #eff6ff;
}
.dark-summary-box {
    background-color: #1f2937;
    border-radius: 12px;
    padding: 1rem 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
</style>

<?php if (isset($error) && $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="mode-switch-wrapper shadow-sm">
    <a href="?mode=satuan" class="mode-switch-btn <?= $mode=='satuan' ? 'active' : '' ?>">Satuan</a>
    <a href="?mode=massal" class="mode-switch-btn <?= $mode=='massal' ? 'active' : '' ?>">Massal</a>
  </div>
  <?php if (in_array($role, ['administrator', 'sales'])): ?>
    <a href="import_order.php" class="btn-import-excel text-decoration-none shadow-sm"><i class="fas fa-file-excel me-1"></i> Import Excel</a>
  <?php endif; ?>
</div>

<!-- ==================== MODE SATUAN ==================== -->
<?php if ($mode == 'satuan'): ?>
<form method="POST" id="formSatuan">
  <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
    <div class="card-body p-4 p-md-5">
      <div class="row g-5">
        
        <!-- KOLOM KIRI: Informasi Order & Keterangan -->
        <div class="col-lg-6">
          <div class="fw-bold text-primary mb-3 text-uppercase d-flex align-items-center" style="font-size: 0.85rem; letter-spacing: 0.5px;">
            <i class="far fa-file-alt me-2"></i> Informasi Order
          </div>
          
          <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">Nomor order</label>
            <input type="text" class="form-control custom-input bg-light" value="<?= generateOrderId($conn) ?>" readonly tabindex="-1" style="cursor: not-allowed;">
          </div>
          
          <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
              <label class="form-label text-secondary small fw-bold">Tanggal</label>
              <input type="date" name="tanggal" class="form-control custom-input" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label text-secondary small fw-bold">Sales by *</label>
              <input type="text" name="sales" class="form-control custom-input" placeholder="Nama sales" required>
            </div>
          </div>
          
          <div class="fw-bold text-warning mb-3 mt-5 text-uppercase d-flex align-items-center" style="font-size: 0.85rem; letter-spacing: 0.5px; color: #b45309 !important;">
            <i class="far fa-sticky-note me-2"></i> Keterangan
          </div>
          
          <div>
            <textarea name="keterangan" id="inputKeterangan" class="form-control custom-input" placeholder="Tambahkan catatan (opsional)" rows="4"></textarea>
          </div>
        </div>

        <!-- KOLOM KANAN: Produk & Sekolah & Harga -->
        <div class="col-lg-6">
          <div class="fw-bold mb-3 text-uppercase d-flex align-items-center" style="font-size: 0.85rem; letter-spacing: 0.5px; color: #7c3aed;">
            <i class="fas fa-box me-2"></i> Produk & Sekolah
          </div>
          
          <div class="mb-3" style="position: relative; z-index: 1050;">
            <label class="form-label text-secondary small fw-bold">Produk *</label>
            <input type="text" id="produk_nama" class="form-control custom-input req-field" autocomplete="off" placeholder="Cari produk..." required>
            <input type="hidden" name="produk" id="produkSelect" required>
            <ul id="produk_suggestions" class="list-group position-absolute w-100 shadow" style="display:none; z-index: 1060; max-height: 250px; overflow-y: auto; top: 100%; left: 0;"></ul>
            <div class="err-msg"></div>
          </div>
          
          <div class="mb-3 position-relative">
            <label class="form-label text-secondary small fw-bold">Sekolah *</label>
            <input type="text" id="sekolah_nama" class="form-control custom-input req-field" autocomplete="off" placeholder="Cari sekolah..." required>
            <input type="hidden" name="sekolah" id="sekolah_id" required>
            <ul id="sekolah_suggestions" class="list-group position-absolute w-100 shadow" style="display:none; z-index: 1000; max-height: 200px; overflow-y: auto;"></ul>
            <div class="err-msg"></div>
          </div>
          
          <div id="variasiContainer" class="row mb-2"></div>
          
          <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0" id="wrapSatuanKelas">
              <label class="form-label text-secondary small fw-bold">Kelas/mapel *</label>
              <input type="text" name="kelas" id="inputKelas" class="form-control custom-input req-field" placeholder="Contoh: VII A" required>
            </div>
            <div class="col-md-6" id="wrapSatuanTahun">
              <label class="form-label text-secondary small fw-bold">Tahun ajaran *</label>
              <input type="text" name="tahun" id="inputTahun" class="form-control custom-input req-field" placeholder="2024/2025" required>
            </div>
          </div>
          
          <div class="fw-bold text-success mb-3 mt-4 text-uppercase d-flex align-items-center" style="font-size: 0.85rem; letter-spacing: 0.5px; color: #059669 !important;">
            <i class="fas fa-money-bill-wave me-2"></i> Harga
          </div>
          
          <div class="row mb-3">
            <div class="col-md-6 mb-3 mb-md-0 position-relative">
              <label class="form-label text-secondary small fw-bold">Jumlah *</label>
              <input type="number" name="jumlah" id="inputJumlah" class="form-control custom-input req-field" placeholder="0" min="1" required>
              <div class="err-msg"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label text-secondary small fw-bold">Harga satuan</label>
              <input type="number" name="harga_satuan" id="inputHarga" class="form-control custom-input bg-light" min="0" placeholder="Otomatis" required readonly tabindex="-1" style="cursor: not-allowed;">
            </div>
          </div>
          
          <div class="total-harga-box mt-2">
            <span class="fw-bold" style="color: #065f46;">Total harga</span>
            <input type="text" id="inputTotal" class="fw-bold fs-5 text-success text-end p-0 m-0" style="background: transparent; border: none; outline: none; width: 60%; cursor: not-allowed;" readonly tabindex="-1" value="Rp0">
          </div>
          
        </div>
      </div>
    </div>
    
    <div class="card-footer bg-white border-top p-4 d-flex align-items-center" style="border-bottom-left-radius: 1rem; border-bottom-right-radius: 1rem;">
      <?php if ($role !== 'owner'): ?>
      <button type="submit" name="simpan_satuan" id="btnSimpan" class="btn btn-primary fw-bold px-4 py-2 me-3" style="border-radius: 8px;">Simpan order</button>
      <?php endif; ?>
      <a href="<?= ($role == 'sales') ? 'laporan.php' : 'dashboard.php' ?>" class="btn btn-outline-secondary fw-bold px-4 py-2" style="border-radius: 8px;">Batal</a>
    </div>
  </div>

  <input type="hidden" name="variasi" id="variasiHidden">
</form>

<?php else: ?>
<!-- ==================== MODE MASSAL ==================== -->
<form method="POST" id="formMassal">
  
  <!-- Card 1: Berlaku Untuk Semua Baris -->
  <div class="section-card border-left-blue">
    <div class="row">
      <div class="col-md-3 mb-2">
        <label class="form-label text-secondary small fw-bold">Tanggal</label>
        <input type="date" name="tanggal" id="m_tanggal" class="form-control custom-input" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="col-md-4 mb-2">
        <label class="form-label text-secondary small fw-bold">Sales by *</label>
        <input type="text" name="sales" id="m_sales" class="form-control custom-input" placeholder="Nama sales" required>
      </div>
      <div class="col-md-5 mb-2">
        <label class="form-label text-secondary small fw-bold">Sekolah *</label>
        <div class="position-relative">
          <input type="text" id="sekolah_nama" class="form-control custom-input req-field" autocomplete="off" placeholder="Cari sekolah..." required>
          <input type="hidden" name="sekolah" id="sekolah_id" required>
          <ul id="sekolah_suggestions" class="list-group position-absolute w-100 shadow" style="display:none; z-index: 1000; max-height: 200px; overflow-y: auto;"></ul>
          <div class="err-msg"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Card 2: Daftar Produk -->
  <div class="section-card">
    <div class="section-title text-uppercase text-secondary mb-3" style="font-size: 0.9rem;">
      Daftar Produk
    </div>
    <div class="mb-2" style="overflow: visible;">
      <table class="table table-borderless table-massal align-middle mb-0" id="tabelMassal">
        <thead>
          <!-- Top Banner Row -->
          <tr>
            <th style="width: 5%; border-bottom: none;"></th>
            <th colspan="2" class="bg-banner-blue text-center rounded-start" style="width: 45%; border-bottom: none; padding: 6px;">PRODUK</th>
            <th colspan="2" class="bg-banner-green text-center" style="width: 20%; border-bottom: none; padding: 6px;">JUMLAH & HARGA</th>
            <th colspan="2" class="bg-banner-purple text-center rounded-end" style="width: 25%; border-bottom: none; padding: 6px;">KELAS & TAHUN</th>
            <th style="width: 5%; border-bottom: none;"></th>
          </tr>
          <!-- Actual Columns -->
          <tr>
            <th class="text-center pt-3">No</th>
            <th class="pt-3">Produk</th>
            <th class="pt-3">Variasi</th>
            <th class="pt-3 text-center">Jml</th>
            <th class="pt-3">Total</th>
            <th class="pt-3">Kelas</th>
            <th class="pt-3">Thn</th>
            <th class="pt-3"></th>
          </tr>
        </thead>
        <tbody id="bodyMassal"></tbody>
      </table>
    </div>
    
    <button type="button" id="btnTambahBaris" class="btn-dashed-add mt-2"><i class="fas fa-plus"></i> Tambah baris</button>
  </div>

  <!-- Ringkasan Total Box -->
  <div id="ringkasanMassalContainer" class="dark-summary-box mb-4" style="display:none;">
    <div class="text-light fw-semibold" id="textRingkasanMassalKiri">Total keseluruhan &middot; 0 produk</div>
    <div class="fs-3 fw-bold" style="color: #4ade80;" id="textRingkasanMassalKanan">Rp0</div>
  </div>

  <div class="mb-5">
    <?php if ($role !== 'owner'): ?>
    <button type="submit" name="simpan_massal" id="btnSimpanMassal" class="btn btn-primary fw-bold px-4 py-2 me-2" style="border-radius: 8px;"><i class="fas fa-save me-1"></i> Simpan semua</button>
    <?php endif; ?>
    <a href="<?= ($role == 'sales') ? 'laporan.php' : 'dashboard.php' ?>" class="btn btn-outline-secondary fw-bold px-4 py-2" style="border-radius: 8px;">Batal</a>
  </div>
</form>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

<!-- Select2 Dependencies -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- UX Scripts -->
<script>
const formatRupiah = (angka) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(angka);
};

const getKategoriRule = (kategori) => {
    kategori = (kategori || '').trim().toLowerCase();
    if (kategori === 'administrasi') return { kelas: false, tahun: true };
    if (kategori === 'umum') return { kelas: false, tahun: false };
    return { kelas: true, tahun: true };
};

// ==========================================
// VALIDASI REALTIME & KEYBOARD NAVIGATION (SATUAN)
// ==========================================
<?php if ($mode == 'satuan'): ?>
$(document).ready(function() {


    const calcTotal = () => {
        let valJml = $('#inputJumlah').val();
        if (valJml && (isNaN(valJml) || valJml < 1)) {
            $('#inputJumlah').val(1);
        }
        let hrg = parseFloat($('#inputHarga').val()) || 0;
        let jml = parseInt($('#inputJumlah').val()) || 0;
        let tot = hrg * jml;
        $('#inputTotal').val(formatRupiah(tot));
    };

    $('#produkSelect').on('change', function() {
        let produkId = $(this).val();
        let harga = this.getAttribute('data-harga') || 0;
        let kategoriRaw = this.getAttribute('data-kategori') || '';
        console.log("Debug Satuan - Kategori Produk:", { id: produkId, kategori: kategoriRaw });
        let kategori = kategoriRaw;
        
        // Handle hide/show Kelas and Tahun based on Kategori
        let inputKelas = $('#inputKelas');
        let inputTahun = $('#inputTahun');
        let rule = getKategoriRule(kategori);

        if (!rule.kelas) {
            inputKelas.val('').prop('disabled', true).prop('required', false).removeClass('req-field is-invalid').attr('placeholder', '-').addClass('bg-light');
        } else {
            inputKelas.prop('disabled', false).prop('required', true).addClass('req-field').attr('placeholder', 'Contoh: VII A').removeClass('bg-light');
        }
        
        if (!rule.tahun) {
            inputTahun.val('').prop('disabled', true).prop('required', false).removeClass('req-field is-invalid').attr('placeholder', '-').addClass('bg-light');
        } else {
            inputTahun.prop('disabled', false).prop('required', true).addClass('req-field').attr('placeholder', '2024/2025').removeClass('bg-light');
        }

        $('#inputHarga').val(harga);
        calcTotal();
        $(this).removeClass('is-invalid').siblings('.err-msg').text('');
        
        // Load Variasi
        const container = $('#variasiContainer');
        if (!produkId) {
            container.html('');
            $('#variasiHidden').val('');
            return;
        }
        
        $.get('api/get_variasi_json.php', { produk_id: produkId }, function(data) {
            let html = '';
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(v => {
                    html += `<div class="col-md-3 mb-2"><small class="fw-bold">${v.nama_variasi}</small><br>`;
                    if (v.opsi) {
                        const opts = v.opsi.split(';');
                        html += `<select class="form-select form-select-sm variasi-item js-enter" data-nama="${v.nama_variasi}">`;
                        html += `<option value="">-- Pilih --</option>`;
                        opts.forEach(o => { const t = o.trim(); if(t) html += `<option value="${t}">${t}</option>`; });
                        html += `</select>`;
                    } else {
                        html += `<input type="text" class="form-control form-control-sm variasi-item js-enter" data-nama="${v.nama_variasi}" placeholder="${v.nama_variasi}">`;
                    }
                    html += `</div>`;
                });
            } else {
                html = `<div class="col-12"><span class="text-muted small fst-italic">Tidak ada variasi</span></div>`;
            }
            container.html(html);
        });
    });

    $('#inputHarga, #inputJumlah').on('input change', calcTotal);

    $('.req-field').on('blur input', function() {
        if (!$(this).val()) {
            $(this).addClass('is-invalid').siblings('.err-msg').text('Field ini wajib diisi').addClass('invalid-feedback');
        } else {
            $(this).removeClass('is-invalid').siblings('.err-msg').text('');
        }
    });

    $('#sekolah_nama').on('input', updateRingkasan);

    $('#formSatuan').on('submit', function(e) {
        let valid = true;
        $('.req-field').each(function() {
            if(!$(this).val()) {
                $(this).addClass('is-invalid').siblings('.err-msg').text('Field ini wajib diisi').addClass('invalid-feedback');
                valid = false;
            }
        });
        if (!$('#sekolah_id').val()) {
            $('#sekolah_nama').addClass('is-invalid').siblings('.err-msg').text('Pilih sekolah dari dropdown').addClass('invalid-feedback');
            valid = false;
        }
        if (!$('#produkSelect').val()) {
            $('#produk_nama').addClass('is-invalid').siblings('.err-msg').text('Pilih produk dari dropdown').addClass('invalid-feedback');
            valid = false;
        }
        if(!valid) { e.preventDefault(); return; }
        
        // Gabung variasi
        let hasil = [];
        $('.variasi-item').each(function() {
            const val = $(this).val();
            if(val) hasil.push($(this).data('nama') + ':' + val);
        });
        $('#variasiHidden').val(hasil.join('; '));
    });

    // Keyboard navigation (Enter)
    $(document).on('keydown', function(e) {
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            $('#formSatuan').submit();
        }
    });

    $(document).on('keydown', '.variasi-item, #inputJumlah, #inputKelas, #inputTahun, #inputKeterangan', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const inputs = $('#formSatuan').find('select, input:not([type="hidden"]):not([readonly]), textarea, button[type="submit"]');
            const index = inputs.index(this);
            if (index > -1 && index < inputs.length - 1) {
                inputs.eq(index + 1).focus();
            }
        }
    });
});
<?php endif; ?>

// ==========================================
// MODE MASSAL SCRIPT
// ==========================================
<?php if ($mode == 'massal'): ?>
let barisCount = 0;

function updateRingkasanMassal() {
    let countBaris = 0;
    let grandTotal = 0;
    
    $('#bodyMassal tr.massal-row').each(function(index) {
        countBaris++;
        // Update nomor urut
        $(this).find('.m-nomor').text(countBaris);
        
        let jml = parseInt($(this).find('.m-jumlah').val()) || 0;
        let hrg = parseFloat($(this).find('.m-harga').val()) || 0;
        grandTotal += (hrg * jml);
        
        // Highlight baris belum lengkap (produk belum dipilih)
        let isProdEmpty = !$(this).find('.m-produk').val();
        if(isProdEmpty) {
            $(this).css('background-color', '#fff1f2'); // soft red
        } else {
            $(this).css('background-color', 'transparent');
        }
    });
    
    if (countBaris > 0) {
        $('#textRingkasanMassalKiri').html(`Total keseluruhan &middot; ${countBaris} produk`);
        $('#textRingkasanMassalKanan').html(formatRupiah(grandTotal));
        $('#ringkasanMassalContainer').show();
    } else {
        $('#ringkasanMassalContainer').hide();
    }
}

function tambahBarisMassal() {
    barisCount++;
    let prevKelas = '';
    let prevTahun = '';
    if (barisCount > 1) {
        let lastRow = $('#bodyMassal tr').last();
        if(lastRow.length > 0) {
            prevKelas = lastRow.find('.m-kelas').val() || '';
            prevTahun = lastRow.find('.m-tahun').val() || '';
        }
    }
    
    let tr = `<tr id="baris_${barisCount}" class="massal-row">
        <td class="text-center align-middle">
            <div class="circle-badge m-nomor">${barisCount}</div>
        </td>
        <td>
            <div class="position-relative">
                <input type="text" class="form-control custom-input m-produk-nama req-field" placeholder="Cari produk..." autocomplete="off" required>
                <input type="hidden" name="produk[]" class="m-produk" required>
                <ul class="list-group position-absolute w-100 shadow m-produk-sug" style="display:none; z-index:1060; max-height:250px; overflow-y:auto; font-size:0.875rem; top: 100%; left: 0;"></ul>
            </div>
        </td>
        <td class="m-variasi-container align-middle"></td>
        <td>
            <input type="number" name="jumlah[]" class="form-control custom-input m-jumlah req-field text-center" placeholder="0" min="1" required style="max-width: 80px; margin: 0 auto;">
        </td>
        <td class="align-middle">
            <div class="fw-bold text-success m-total">Rp0</div>
            <input type="hidden" name="harga_satuan[]" class="m-harga" value="0">
        </td>
        <td>
            <input type="text" name="kelas[]" class="form-control custom-input m-kelas js-enter" placeholder="Contoh: VII A" value="${prevKelas}" required>
            <div class="err-msg"></div>
        </td>
        <td>
            <input type="text" name="tahun[]" class="form-control custom-input m-tahun js-enter" placeholder="24/25" value="${prevTahun}" required style="max-width: 90px;">
            <div class="err-msg"></div>
        </td>
        <!-- Hidden input untuk keterangan agar POST tidak error jika diperlukan struktur DB lama -->
        <td style="display:none;"><input type="hidden" name="keterangan[]" class="m-ket" value=""></td>
        <td class="text-center align-middle">
            <button type="button" class="btn btn-sm btn-hapus-baris text-danger bg-transparent border-0" title="Hapus" style="font-size: 1.1rem;"><i class="fas fa-trash-alt"></i></button>
        </td>
    </tr>`;
    $('#bodyMassal').append(tr);
    updateRingkasanMassal();
    
    const newRow = $(`#baris_${barisCount}`);
    setupProdukAutocomplete(newRow.find('.m-produk-nama')[0], newRow.find('.m-produk')[0], newRow.find('.m-produk-sug')[0], function() {
        setTimeout(() => newRow.find('.m-jumlah').focus(), 100);
    });
    
    if (barisCount === 1) {
        setTimeout(() => newRow.find('.m-produk-nama').focus(), 100);
    } else {
        newRow.find('.m-produk-nama').focus();
    }
}

$(document).ready(function() {
    
    $('#bodyMassal').on('click', '.btn-hapus-baris', function() {
        $(this).closest('tr').remove();
        updateRingkasanMassal();
    });

    $('#btnTambahBaris').click(tambahBarisMassal);

    $('#bodyMassal').on('input change', '.m-jumlah', function() {
        let valJml = $(this).val();
        if (valJml && (isNaN(valJml) || valJml < 1)) {
            $(this).val(1);
        }
        let row = $(this).closest('tr');
        let jml = parseInt($(this).val()) || 0;
        let hrg = parseFloat(row.find('.m-harga').val()) || 0;
        row.find('.m-total').text(formatRupiah(jml * hrg));
        updateRingkasanMassal();
    });

    $('#bodyMassal').on('change', '.m-produk', function() {
        const row = $(this).closest('tr');
        const produkId = $(this).val();
        let harga = this.getAttribute('data-harga') || 0;
        let kategoriRaw = this.getAttribute('data-kategori') || '';
        let kategori = kategoriRaw;
        
        let inputKelas = row.find('.m-kelas');
        let inputTahun = row.find('.m-tahun');
        let rule = getKategoriRule(kategori);
        
        if (!rule.kelas) {
            inputKelas.val('').prop('readonly', true).prop('required', false).removeClass('req-field is-invalid').attr('placeholder', '-').addClass('bg-light');
        } else {
            inputKelas.prop('readonly', false).prop('required', true).addClass('req-field').attr('placeholder', 'Contoh: VII A').removeClass('bg-light');
        }
        
        if (!rule.tahun) {
            inputTahun.val('').prop('readonly', true).prop('required', false).removeClass('req-field is-invalid').attr('placeholder', '-').addClass('bg-light');
        } else {
            inputTahun.prop('readonly', false).prop('required', true).addClass('req-field').attr('placeholder', '24/25').removeClass('bg-light');
        }
        
        row.find('.m-harga').val(harga);
        row.find('.m-jumlah').trigger('change');
        $(this).removeClass('is-invalid').siblings('.err-msg').text('');

        const cell = row.find('.m-variasi-container');
        if (!produkId) {
            cell.html('');
            return;
        }

        $.get('api/get_variasi_json.php', { produk_id: produkId }, function(data) {
            let html = '';
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(v => {
                    html += `<div class="mb-1">`;
                    if (v.opsi) {
                        const opts = v.opsi.split(';');
                        html += `<select class="form-select form-select-sm variasi-item js-enter" data-nama="${v.nama_variasi}"><option value="">-- ${v.nama_variasi} --</option>`;
                        opts.forEach(o => { const t = o.trim(); if(t) html += `<option value="${t}">${t}</option>`; });
                        html += `</select>`;
                    } else {
                        html += `<input type="text" class="form-control form-control-sm variasi-item js-enter" data-nama="${v.nama_variasi}" placeholder="${v.nama_variasi}">`;
                    }
                    html += `</div>`;
                });
            } else {
                html = `<span class="text-muted small fst-italic">Tidak ada variasi</span>`;
            }
            cell.html(html);
        });
    });

    // Keyboard navigation (Enter)
    $('#bodyMassal').on('keydown', '.js-enter', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const row = $(this).closest('tr');
            const inputs = row.find('.js-enter');
            const index = inputs.index(this);
            
            if (index > -1 && index < inputs.length - 1) {
                inputs.eq(index + 1).focus();
            } else {
                const isLastRow = row.is(':last-child');
                if (isLastRow) {
                    tambahBarisMassal();
                } else {
                    row.next().find('.m-produk').focus();
                }
            }
        }
    });

    $('#formMassal').on('submit', function(e) {
        let valid = true;
        if (!$('#sekolah_id').val()) {
            $('#sekolah_nama').addClass('is-invalid').siblings('.err-msg').text('Pilih sekolah dari dropdown').addClass('invalid-feedback');
            valid = false;
        }
        if(!valid) {
            e.preventDefault();
            alert('Ada baris yang belum diisi dengan benar. Mohon periksa kembali form Anda.');
            return;
        }

        // Kumpulkan variasi per baris
        $('#bodyMassal tr').each(function() {
            let vContainer = $(this).find('.m-variasi-container');
            let hasil = [];
            vContainer.find('select, input').each(function() {
                let v = $(this).val();
                if(v) hasil.push($(this).data('nama') + ':' + v);
            });
            let hiddenInput = vContainer.find('.variasi-hidden');
            if(hiddenInput.length === 0) {
                hiddenInput = $('<input type="hidden" name="variasi[]" class="variasi-hidden">');
                vContainer.append(hiddenInput);
            }
            hiddenInput.val(hasil.join('; '));
        });
    });
    
    $(document).on('keydown', function(e) {
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            $('#formMassal').submit();
        }
    });

    tambahBarisMassal();
});
<?php endif; ?>

// ==========================================
// AUTOCOMPLETE PRODUK (Shared)
// ==========================================
function setupProdukAutocomplete(inputElement, hiddenElement, suggestionBox, onSelectCallback) {
    let currentFocus = -1;
    let debounceTimer;
    let lastKeyword = '';
    
    function hideSuggestion() {
        suggestionBox.style.display = 'none';
        suggestionBox.innerHTML = '';
        currentFocus = -1;
    }
    
    inputElement.addEventListener('input', function() {
        hiddenElement.value = '';
        clearTimeout(debounceTimer);
        const q = this.value.trim();
        
        if (q.length < 2) {
            hideSuggestion();
            lastKeyword = q;
            return;
        }
        
        if (q === lastKeyword) return;
        lastKeyword = q;
        
        debounceTimer = setTimeout(() => {
            // Tampilkan state loading
            hideSuggestion();
            const loadingLi = document.createElement('li');
            loadingLi.className = 'list-group-item text-muted fst-italic';
            loadingLi.textContent = 'Mencari...';
            suggestionBox.appendChild(loadingLi);
            suggestionBox.style.display = 'block';

            fetch('api/search_produk.php?q=' + encodeURIComponent(q))
                .then(response => {
                    if(!response.ok) throw new Error("HTTP " + response.status);
                    return response.json();
                })
                .then(data => {
                    hideSuggestion();
                    if (data && data.length > 0) {
                        data.forEach(item => {
                            const li = document.createElement('li');
                            li.className = 'list-group-item list-group-item-action suggestion-item';
                            li.style.cursor = 'pointer';
                            li.style.fontWeight = '500';
                            li.textContent = item.nama_produk;
                            li.addEventListener('click', function() {
                                inputElement.value = item.nama_produk;
                                hiddenElement.value = item.id;
                                hiddenElement.setAttribute('data-harga', item.harga_default);
                                hiddenElement.setAttribute('data-kategori', item.kategori_produk);
                                hideSuggestion();
                                inputElement.classList.remove('is-invalid');
                                const errMsg = inputElement.parentNode.querySelector('.err-msg');
                                if(errMsg) errMsg.textContent = '';
                                
                                $(hiddenElement).trigger('change');
                                if (typeof onSelectCallback === 'function') onSelectCallback();
                            });
                            suggestionBox.appendChild(li);
                        });
                        suggestionBox.style.display = 'block';
                    } else {
                        const li = document.createElement('li');
                        li.className = 'list-group-item text-muted fst-italic';
                        li.textContent = 'Produk tidak ditemukan';
                        suggestionBox.appendChild(li);
                        suggestionBox.style.display = 'block';
                    }
                })
                .catch(err => console.error('Error fetching produk:', err));
        }, 200);
    });

    inputElement.addEventListener('keydown', function(e) {
        let items = suggestionBox.getElementsByTagName('li');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            currentFocus++;
            addActive(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            currentFocus--;
            addActive(items);
        } else if (e.key === 'Enter') {
            if (suggestionBox.style.display === 'block') {
                e.preventDefault();
                if (currentFocus > -1 && items.length > 0) {
                    items[currentFocus].click();
                }
            }
        } else if (e.key === 'Escape') {
            hideSuggestion();
        }
    });

    function addActive(items) {
        if (!items || items.length === 0) return false;
        for (let i = 0; i < items.length; i++) items[i].classList.remove('active');
        if (currentFocus >= items.length) currentFocus = 0;
        if (currentFocus < 0) currentFocus = (items.length - 1);
        items[currentFocus].classList.add('active');
        items[currentFocus].scrollIntoView({ block: 'nearest' });
    }
    
    document.addEventListener('click', function(e) {
        if (e.target !== inputElement && e.target !== suggestionBox) {
            hideSuggestion();
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const inputProdSatuan = document.getElementById('produk_nama');
    const hiddenProdSatuan = document.getElementById('produkSelect');
    const sugProdSatuan = document.getElementById('produk_suggestions');
    if (inputProdSatuan) {
        setupProdukAutocomplete(inputProdSatuan, hiddenProdSatuan, sugProdSatuan, function() {
            setTimeout(() => document.getElementById('sekolah_nama').focus(), 100);
        });
    }
});

// ==========================================
// AUTOCOMPLETE SEKOLAH (Shared)
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    const inputSekolah = document.getElementById('sekolah_nama');
    const hiddenSekolahId = document.getElementById('sekolah_id');
    const suggestionBox = document.getElementById('sekolah_suggestions');
    if (!inputSekolah) return;

    let debounceTimer;
    let lastKeyword = '';
    let currentFocus = -1;

    function hideSuggestion() {
        suggestionBox.style.display = 'none';
        suggestionBox.innerHTML = '';
        currentFocus = -1;
    }

    inputSekolah.addEventListener('input', function() {
        hiddenSekolahId.value = ''; 
        clearTimeout(debounceTimer);
        const q = this.value.trim();
        
        if (q.length < 2) {
            hideSuggestion();
            lastKeyword = q;
            return;
        }
        
        if (q === lastKeyword) return;
        lastKeyword = q;

        debounceTimer = setTimeout(() => {
            fetch('api/search_sekolah.php?q=' + encodeURIComponent(q))
                .then(response => response.json())
                .then(data => {
                    hideSuggestion();
                    if (data && data.length > 0) {
                        data.forEach((item, index) => {
                            const li = document.createElement('li');
                            li.className = 'list-group-item list-group-item-action suggestion-item';
                            li.style.cursor = 'pointer';
                            li.textContent = item.nama;
                            li.addEventListener('click', function() {
                                inputSekolah.value = item.nama;
                                hiddenSekolahId.value = item.id;
                                hideSuggestion();
                                inputSekolah.classList.remove('is-invalid');
                                const errMsg = inputSekolah.parentNode.querySelector('.err-msg');
                                if(errMsg) errMsg.textContent = '';
                            });
                            suggestionBox.appendChild(li);
                        });
                        suggestionBox.style.display = 'block';
                    }
                })
                .catch(err => console.error('Error fetching sekolah:', err));
        }, 300);
    });

    inputSekolah.addEventListener('keydown', function(e) {
        let items = suggestionBox.getElementsByTagName('li');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            currentFocus++;
            addActive(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            currentFocus--;
            addActive(items);
        } else if (e.key === 'Enter') {
            if (suggestionBox.style.display === 'block') {
                e.preventDefault();
                if (currentFocus > -1 && items.length > 0) {
                    items[currentFocus].click();
                }
            } else {
                // If suggestions are closed, let the form's general Enter logic flow
            }
        } else if (e.key === 'Escape') {
            hideSuggestion();
        }
    });

    function addActive(items) {
        if (!items || items.length === 0) return false;
        removeActive(items);
        if (currentFocus >= items.length) currentFocus = 0;
        if (currentFocus < 0) currentFocus = (items.length - 1);
        items[currentFocus].classList.add('active');
        items[currentFocus].scrollIntoView({ block: 'nearest' });
    }
    function removeActive(items) {
        for (let i = 0; i < items.length; i++) {
            items[i].classList.remove('active');
        }
    }
    document.addEventListener('click', function(e) {
        if (e.target !== inputSekolah && !suggestionBox.contains(e.target)) {
            hideSuggestion();
        }
    });
});
</script>
