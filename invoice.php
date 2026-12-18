<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'owner']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'owner') {
    die("Akses ditolak.");
}

// ==================== UPDATE SUBTOTAL ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_subtotal') {
    if (!in_array($_SESSION['role'], ['administrator', 'operator'])) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    
    $inv_id = $conn->real_escape_string($_POST['invoice_id']);
    $subtotal_baru = (float)$_POST['subtotal'];
    $diskon_persen = (float)$_POST['diskon_persen'];
    $pajak_persen = (float)$_POST['pajak_persen'];
    
    if ($subtotal_baru <= 0) {
        echo "<script>alert('Subtotal harus lebih besar dari 0.'); history.back();</script>";
        exit;
    }
    if ($diskon_persen < 0 || $diskon_persen > 100) {
        echo "<script>alert('Diskon (%) harus antara 0 dan 100.'); history.back();</script>";
        exit;
    }
    if ($pajak_persen < 0) {
        echo "<script>alert('Pajak (%) tidak boleh negatif.'); history.back();</script>";
        exit;
    }

    $diskon_baru = $subtotal_baru * $diskon_persen / 100;
    $sisa_baru = $subtotal_baru - $diskon_baru;
    $pajak_baru = $sisa_baru * $pajak_persen / 100;
    $total_baru = $subtotal_baru - $diskon_baru + $pajak_baru;

    if ($total_baru < 0) {
        echo "<script>alert('Total tidak boleh negatif.'); history.back();</script>";
        exit;
    }
    
    $res = $conn->query("SELECT i.invoice_id, i.subtotal, i.diskon_persen, i.diskon, i.pajak_persen, i.pajak, i.total, o.order_id FROM invoices i JOIN orders o ON i.order_id=o.order_id WHERE i.invoice_id='$inv_id'");
    if ($res && $res->num_rows > 0) {
        $inv_data = $res->fetch_assoc();
        
        $stmt = $conn->prepare("UPDATE invoices SET subtotal=?, diskon_persen=?, diskon=?, pajak_persen=?, pajak=?, total=? WHERE invoice_id=?");
        $stmt->bind_param("dddddds", $subtotal_baru, $diskon_persen, $diskon_baru, $pajak_persen, $pajak_baru, $total_baru, $inv_id);
        if ($stmt->execute()) {
             $old_sub = 'Rp ' . number_format($inv_data['subtotal'], 2, ',', '.');
             $new_sub = 'Rp ' . number_format($subtotal_baru, 2, ',', '.');
             $old_dp = (float)$inv_data['diskon_persen'];
             $new_dp = $diskon_persen;
             
             // Diskon (optional)
             $old_diskon = 'Rp ' . number_format($inv_data['diskon'], 2, ',', '.');
             $new_diskon = 'Rp ' . number_format($diskon_baru, 2, ',', '.');
             
             // Pajak (optional)
             $old_pp = (float)$inv_data['pajak_persen'];
             $new_pp = $pajak_persen;
             $old_pajak = 'Rp ' . number_format($inv_data['pajak'], 2, ',', '.');
             $new_pajak = 'Rp ' . number_format($pajak_baru, 2, ',', '.');

             $old_total = 'Rp ' . number_format($inv_data['total'], 2, ',', '.');
             $new_total = 'Rp ' . number_format($total_baru, 2, ',', '.');
             
             logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], "Mengubah nominal Invoice {$inv_data['invoice_id']}\n\nSubtotal\n$old_sub -> $new_sub\n\nDiskon\n$old_dp% -> $new_dp%\n\nNominal Diskon\n$old_diskon -> $new_diskon\n\nPajak\n$old_pp% -> $new_pp%\n\nNominal Pajak\n$old_pajak -> $new_pajak\n\nTotal\n$old_total -> $new_total", $inv_data['order_id']);
             header("Location: " . $_SERVER['REQUEST_URI']);
             exit;
        }
    }
}

// ==================== UPDATE STATUS PEMBAYARAN ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (!in_array($_SESSION['role'], ['administrator', 'operator'])) {
        http_response_code(403);
        exit('Akses ditolak. Hanya Admin dan Operator yang dapat mengubah status pembayaran.');
    }
    
    $inv_id = $conn->real_escape_string($_POST['invoice_id']);
    $new_status = $_POST['new_status'];
    
    if ($inv_id > 0 && in_array($new_status, ['Lunas', 'Belum Lunas'])) {
        $res = $conn->query("SELECT i.invoice_id, i.status_pembayaran, o.order_id FROM invoices i JOIN orders o ON i.order_id=o.order_id WHERE i.invoice_id='$inv_id'");
        if ($res && $res->num_rows > 0) {
            $inv_data = $res->fetch_assoc();
            $old_status = $inv_data['status_pembayaran'] ?? 'Belum Lunas';
            
            if ($old_status !== $new_status) {
                $tanggal_lunas = ($new_status === 'Lunas') ? 'CURDATE()' : 'NULL';
                $stmt = $conn->prepare("UPDATE invoices SET status_pembayaran=?, tanggal_lunas=$tanggal_lunas WHERE invoice_id=?");
                $stmt->bind_param("ss", $new_status, $inv_id);
                if ($stmt->execute()) {
                    logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], "Merubah status invoice {$inv_data['invoice_id']} dari $old_status menjadi $new_status", $inv_data['order_id']);
                    // Redirect back to avoid resubmission
                    header("Location: " . $_SERVER['REQUEST_URI']);
                    exit;
                }
            }
        }
    }
}

$title = 'Daftar Invoice';
require_once 'includes/header.php';

$dari = isset($_GET['dari']) ? $conn->real_escape_string($_GET['dari']) : date('Y-01-01');
$sampai = isset($_GET['sampai']) ? $conn->real_escape_string($_GET['sampai']) : date('Y-m-d');

// Pagination
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

// Query
$where = " WHERE i.tanggal_invoice BETWEEN '$dari' AND '$sampai'";

$sekolah_id = isset($_GET['sekolah_id']) ? $conn->real_escape_string($_GET['sekolah_id']) : '';
$sekolah_nama = isset($_GET['sekolah_nama']) ? $conn->real_escape_string($_GET['sekolah_nama']) : '';
if (!empty($sekolah_id)) {
    $where .= " AND o.sekolah_id = '$sekolah_id'";
    $sn_q = $conn->query("SELECT nama FROM master_sekolah WHERE sekolah_id='$sekolah_id'");
    if ($sn_q && $sn_q->num_rows > 0) {
        $sekolah_nama = $sn_q->fetch_assoc()['nama'];
    }
}
$status_ui = isset($_GET['status']) ? $_GET['status'] : '';
if (!empty($status_ui)) {
    if ($status_ui === 'Lunas') {
        $where .= " AND i.status_pembayaran = 'Lunas'";
    } else if (strtolower($status_ui) === 'belum lunas') {
        $where .= " AND (i.status_pembayaran != 'Lunas' OR i.status_pembayaran IS NULL)";
    }
}

$count_sql = "SELECT COUNT(*) AS total FROM invoices i
              JOIN orders o ON i.order_id = o.order_id
              JOIN master_produk p ON o.produk_id = p.produk_id
              JOIN master_sekolah s ON o.sekolah_id = s.sekolah_id
              $where";
$total = $conn->query($count_sql)->fetch_assoc()['total'];
$total_pages = max(1, (int)ceil($total / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

$sql = "SELECT i.*, o.order_id AS order_id_alias, o.jumlah, o.harga_satuan, o.sekolah_id,
        p.nama_produk, s.nama AS nama_sekolah
        FROM invoices i
        JOIN orders o ON i.order_id = o.order_id
        JOIN master_produk p ON o.produk_id = p.produk_id
        JOIN master_sekolah s ON o.sekolah_id = s.sekolah_id
        $where
        ORDER BY i.tanggal_invoice DESC, i.invoice_id DESC
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
$total_nominal = 0;
?>

<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- Realistic Invoice SVG -->
  <svg class="position-absolute bottom-0" style="right: 5%; opacity: 0.95;" width="180" height="100%" viewBox="-10 -10 130 140" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet">
    <defs>
      <filter id="shadow-inv" x="-20%" y="-20%" width="140%" height="140%">
        <feDropShadow dx="2" dy="5" stdDeviation="4" flood-opacity="0.15" />
      </filter>
    </defs>
    <!-- Paper -->
    <path d="M10 0 L70 0 L100 30 L100 115 Q100 120 95 120 L15 120 Q10 120 10 115 Z" fill="#f8fafc" filter="url(#shadow-inv)" />
    <path d="M70 0 L70 25 Q70 30 75 30 L100 30 Z" fill="#e2e8f0" />
    <polygon points="70,0 75,30 100,30" fill="#cbd5e1" opacity="0.3" /> <!-- Fold shadow -->
    
    <!-- Text Lines -->
    <rect x="25" y="40" width="45" height="6" rx="3" fill="#cbd5e1" />
    <rect x="25" y="55" width="55" height="4" rx="2" fill="#94a3b8" />
    <rect x="25" y="65" width="40" height="4" rx="2" fill="#94a3b8" />
    
    <rect x="25" y="80" width="55" height="2" fill="#e2e8f0" />
    <rect x="25" y="85" width="30" height="4" rx="2" fill="#cbd5e1" />
    <rect x="65" y="85" width="15" height="4" rx="2" fill="#64748b" />
    
    <!-- Green 'PAID' Stamp with Shadow -->
    <g transform="rotate(-15 65 95)" filter="url(#shadow-inv)">
      <circle cx="65" cy="95" r="20" fill="none" stroke="#22c55e" stroke-width="3" stroke-dasharray="4 2" />
      <text x="65" y="100" font-family="'Inter', Arial, sans-serif" font-weight="900" font-size="12" fill="#22c55e" text-anchor="middle">LUNAS</text>
    </g>
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 text-white">
    <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Invoice</h3>
    <p class="mb-0 fs-6" style="color: rgba(255, 255, 255, 0.9);">Lihat rincian dan status setiap invoice</p>
  </div>
</div>

<style>
.filter-card {
    border-radius: 12px;
    border: none;
    overflow: hidden;
}
.filter-header {
    background-color: #387478;
    color: white;
    padding: 15px 20px;
}
.filter-body {
    background-color: #ffffff;
    padding: 20px;
}
.filter-label {
    font-size: 12px;
    font-weight: 700;
    color: #387478;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: block;
}
.filter-input {
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    padding: 10px 15px;
    font-size: 14px;
}
.filter-input:focus {
    border-color: #387478;
    box-shadow: 0 0 0 0.2rem rgba(56, 116, 120, 0.25);
}
.radio-item {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
    padding: 8px 12px;
    border-radius: 6px;
    transition: all 0.2s;
    cursor: pointer;
}
.radio-item:hover {
    background-color: #f3f4f6;
}
.radio-item input[type="radio"] {
    accent-color: #387478;
    margin-right: 10px;
    width: 18px;
    height: 18px;
    cursor: pointer;
}
.radio-item input[type="radio"]:checked + span {
    font-weight: 600;
    color: #1f2937;
}
.radio-item:has(input[type="radio"]:checked) {
    background-color: #e5eef0;
}
.radio-item span {
    font-size: 14px;
    color: #4b5563;
}
.filter-btn {
    background-color: #387478;
    color: white;
    border-radius: 8px;
    padding: 10px;
    font-weight: 600;
}
.filter-btn:hover {
    background-color: #2c5a5d;
    color: white;
}
</style>

<div class="row">
  <!-- Kolom Kiri: Filter (Sidebar) -->
  <div class="col-md-3 col-lg-2 mb-4">
    <div class="card shadow-sm filter-card">
      <div class="filter-header">
        <h6 class="mb-0 fw-bold"><i class="fas fa-filter me-2"></i> Filter invoice</h6>
      </div>
      <div class="card-body filter-body">
        <form method="GET">
          
          <div class="mb-4">
            <label class="filter-label"><i class="far fa-calendar-alt"></i> TANGGAL</label>
            <input type="date" name="dari" class="form-control filter-input mb-2" value="<?= $dari ?>">
            <input type="date" name="sampai" class="form-control filter-input" value="<?= $sampai ?>">
          </div>
          
          <div class="mb-4">
            <label class="filter-label"><i class="far fa-dot-circle"></i> STATUS</label>
            <div>
              <label class="radio-item">
                <input type="radio" name="status" value="" <?= empty($status_ui) ? 'checked' : '' ?> style="margin:0 10px 0 0;" onchange="this.form.submit()">
                <span>Semua status</span>
              </label>
              <label class="radio-item">
                <input type="radio" name="status" value="Lunas" <?= $status_ui=='Lunas' ? 'checked' : '' ?> style="margin:0 10px 0 0;" onchange="this.form.submit()">
                <span>Lunas</span>
              </label>
              <label class="radio-item">
                <input type="radio" name="status" value="Belum lunas" <?= strtolower($status_ui)=='belum lunas' ? 'checked' : '' ?> style="margin:0 10px 0 0;" onchange="this.form.submit()">
                <span>Belum lunas</span>
              </label>
            </div>
          </div>

          <div class="mb-4">
            <label class="filter-label"><i class="fas fa-graduation-cap"></i> SEKOLAH</label>
            <div class="position-relative">
              <input type="hidden" name="sekolah_id" id="sekolah_id" value="<?= htmlspecialchars($sekolah_id) ?>">
              <input type="text" id="sekolah_nama" name="sekolah_nama" class="form-control filter-input" autocomplete="off" placeholder="Nama sekolah..." value="<?= htmlspecialchars($sekolah_nama) ?>">
              <ul id="sekolah_suggestions" class="list-group position-absolute w-100 shadow" style="display:none; z-index: 1000; max-height: 200px; overflow-y: auto; font-size:12px;"></ul>
            </div>
          </div>

          <button type="submit" class="btn filter-btn w-100"><i class="fas fa-filter me-2"></i> Tampilkan</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Kolom Kanan: Tabel Invoice -->
  <div class="col-md-9 col-lg-10">

<?php if ($total_pages > 1): ?>
  <div class="mb-3">
    <small class="text-muted">Halaman <?= $page ?> dari <?= $total_pages ?> (Total: <?= $total ?> invoice)</small>
  </div>
<?php endif; ?>



<!-- Form Multi Print -->
<form id="bulkPrintForm" action="export_invoice_pdf.php" method="POST" target="_blank" onsubmit="return validateBulkPrint(event)">

<div class="mb-3">
  <button type="submit" class="btn btn-danger">
    <i class="fas fa-print me-1"></i> Cetak Gabungan
  </button>
</div>

<!-- Tabel Invoice -->
<div class="table-responsive">
  <table class="table table-bordered table-striped bg-white">
    <thead class="table-dark">
      <tr>
        <th class="text-center" style="width: 40px;">
            <input class="form-check-input" type="checkbox" id="checkAll">
        </th>
        <th>No</th>
        <th>Invoice ID</th>
        <th>Tanggal</th>
        <th>Sekolah</th>
        <th>Produk</th>
        <th class="text-end">Subtotal</th>
        <th class="text-end">Diskon</th>
        <th class="text-end">Pajak</th>
        <th class="text-end">Total</th>
        <th class="text-center">Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows === 0): ?>
        <tr>
          <td colspan="12" class="text-center py-3">Tidak ada data invoice.</td>
        </tr>
      <?php else: ?>
        <?php $no = $offset + 1; while($row = $result->fetch_assoc()):
          $total_nominal += $row['total'];
          $badge_color = ($row['status_pembayaran'] ?? 'Belum Lunas') == 'Lunas' ? 'success' : 'danger';
        ?>
        <tr>
          <td class="text-center">
            <input class="form-check-input inv-checkbox" type="checkbox" name="ids[]" value="<?= $row['invoice_id'] ?>" data-sekolah="<?= $row['sekolah_id'] ?>">
          </td>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($row['invoice_id']) ?></td>
          <td><?= date('d/m/Y', strtotime($row['tanggal_invoice'])) ?></td>
          <td><?= htmlspecialchars($row['nama_sekolah']) ?></td>
          <td><?= htmlspecialchars($row['nama_produk']) ?></td>
          <td class="text-end">Rp <?= number_format($row['subtotal'], 2, ',', '.') ?></td>
          <td class="text-end">Rp <?= number_format($row['diskon'] ?? 0, 2, ',', '.') ?></td>
          <td class="text-end">Rp <?= number_format($row['pajak'], 2, ',', '.') ?></td>
          <td class="text-end">Rp <?= number_format($row['total'], 2, ',', '.') ?></td>
          <td class="text-center">
            <span class="badge bg-<?= $badge_color ?>"><?= htmlspecialchars($row['status_pembayaran'] ?? 'Belum Lunas') ?></span>
          </td>
          <td class="d-flex gap-1">
            <?php if ($_SESSION['role'] !== 'owner'): ?>
            <button type="button" class="btn btn-sm btn-warning" title="Edit Nominal" onclick="editInvoice('<?= $row['invoice_id'] ?>', '<?= htmlspecialchars($row['invoice_id']) ?>', '<?= htmlspecialchars(addslashes($row['nama_sekolah'])) ?>', '<?= htmlspecialchars(addslashes($row['nama_produk'])) ?>', <?= (float)$row['subtotal'] ?>, <?= (float)($row['diskon_persen'] ?? 0) ?>, <?= (float)($row['pajak_persen'] ?? 0) ?>)">
              <i class="fas fa-edit"></i>
            </button>
            <?php endif; ?>
            <a href="export_invoice_excel.php?id=<?= $row['invoice_id'] ?>&action=download" class="btn btn-sm btn-outline-success" title="Export Excel" target="_blank">
              <i class="fas fa-file-excel"></i>
            </a>
            <a href="export_invoice_pdf.php?id=<?= $row['invoice_id'] ?>" class="btn btn-sm btn-outline-primary" title="Print Nota" target="_blank">
              <i class="fas fa-print"></i>
            </a>
            <?php if (in_array($_SESSION['role'], ['administrator', 'operator'])): 
                $btn_action = (($row['status_pembayaran'] ?? 'Belum Lunas') == 'Lunas') ? 'Belum Lunas' : 'Lunas';
                $btn_class = ($btn_action == 'Belum Lunas') ? 'btn-outline-danger' : 'btn-outline-success';
                $btn_icon = ($btn_action == 'Belum Lunas') ? 'fas fa-times' : 'fas fa-check';
            ?>
            <button type="button" class="btn btn-sm <?= $btn_class ?>" title="Tandai <?= $btn_action ?>" onclick="updateStatus(event, '<?= $row['invoice_id'] ?>', '<?= $btn_action ?>')">
                <i class="<?= $btn_icon ?>"></i>
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      <?php endif; ?>
    </tbody>
    <?php if ($total_nominal > 0): ?>
    <tfoot>
      <tr class="table-secondary fw-bold">
        <td colspan="9" class="text-end">Total</td>
        <td class="text-end"><strong>Rp <?= number_format($total_nominal, 2, ',', '.') ?></strong></td>
        <td colspan="2"></td>
      </tr>
    </tfoot>
    <?php endif; ?>
  </table>
</div>
</form>

<?= renderPagination($total, $page, $limit) ?>

<div class="mt-3 mb-5">
  <strong>Total Keseluruhan (Halaman Ini): Rp <?= number_format($total_nominal, 0, ',', '.') ?></strong>
</div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const checkAll = document.getElementById('checkAll');
    const checkboxes = document.querySelectorAll('.inv-checkbox');

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            if (!this.checked && checkAll) checkAll.checked = false;
        });
    });

    const inputSekolah = document.getElementById('sekolah_nama');
    const hiddenSekolahId = document.getElementById('sekolah_id');
    const suggestionBox = document.getElementById('sekolah_suggestions');
    let debounceTimer;
    let lastKeyword = '';
    let currentFocus = -1;

    function hideSuggestion() {
        suggestionBox.style.display = 'none';
        suggestionBox.innerHTML = '';
        currentFocus = -1;
    }

    inputSekolah.addEventListener('input', function() {
        hiddenSekolahId.value = ''; // Reset ID if user types manually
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
            currentFocus++;
            addActive(items);
        } else if (e.key === 'ArrowUp') {
            currentFocus--;
            addActive(items);
        } else if (e.key === 'Enter') {
            if (currentFocus > -1 && items.length > 0) {
                e.preventDefault();
                items[currentFocus].click();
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

<!-- Modal Edit Invoice -->
<div class="modal fade" id="modalEditInvoice" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Subtotal Invoice</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="update_subtotal">
        <input type="hidden" name="invoice_id" id="edit_invoice_id">
        
        <div class="mb-2">
          <label class="form-label text-muted">Invoice ID</label>
          <input type="text" class="form-control bg-light" id="edit_no_invoice" readonly>
        </div>
        <div class="mb-2">
          <label class="form-label text-muted">Nama Sekolah</label>
          <input type="text" class="form-control bg-light" id="edit_nama_sekolah" readonly>
        </div>
        <div class="mb-3">
          <label class="form-label text-muted">Produk</label>
          <input type="text" class="form-control bg-light" id="edit_nama_produk" readonly>
        </div>
        
        <div class="mb-2">
          <label class="form-label fw-bold">Subtotal</label>
          <input type="number" step="0.01" name="subtotal" id="edit_subtotal" class="form-control" required oninput="hitungTotalInvoice()">
        </div>
        <div class="row mb-2">
          <div class="col-6">
            <label class="form-label fw-bold">Diskon (%)</label>
            <input type="number" step="0.01" name="diskon_persen" id="edit_diskon_persen" class="form-control" required oninput="hitungTotalInvoice()">
          </div>
          <div class="col-6">
            <label class="form-label fw-bold">Pajak (%)</label>
            <input type="number" step="0.01" name="pajak_persen" id="edit_pajak_persen" class="form-control" required oninput="hitungTotalInvoice()">
          </div>
        </div>
        <hr>
        <div class="row mb-2">
          <div class="col-6">
            <label class="form-label text-muted">Diskon (Rp)</label>
            <input type="text" id="edit_diskon_rp" class="form-control bg-light" readonly>
          </div>
          <div class="col-6">
            <label class="form-label text-muted">Pajak (Rp)</label>
            <input type="text" id="edit_pajak_rp" class="form-control bg-light" readonly>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label fw-bold text-primary">Total (Rp)</label>
          <input type="text" id="edit_total" class="form-control bg-light fw-bold text-primary" readonly>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<script>
function editInvoice(id, invoice_id, nama_sekolah, nama_produk, subtotal, diskon_persen, pajak_persen) {
    document.getElementById('edit_invoice_id').value = id;
    document.getElementById('edit_no_invoice').value = invoice_id;
    document.getElementById('edit_nama_sekolah').value = nama_sekolah;
    document.getElementById('edit_nama_produk').value = nama_produk;
    document.getElementById('edit_subtotal').value = subtotal;
    document.getElementById('edit_diskon_persen').value = diskon_persen;
    document.getElementById('edit_pajak_persen').value = pajak_persen;
    
    hitungTotalInvoice();
    var modal = new bootstrap.Modal(document.getElementById('modalEditInvoice'));
    modal.show();
}

function hitungTotalInvoice() {
    let subtotal = parseFloat(document.getElementById('edit_subtotal').value) || 0;
    let diskon_persen = parseFloat(document.getElementById('edit_diskon_persen').value) || 0;
    let pajak_persen = parseFloat(document.getElementById('edit_pajak_persen').value) || 0;
    
    let diskon_rp = subtotal * diskon_persen / 100;
    let sisa = subtotal - diskon_rp;
    let pajak_rp = sisa * pajak_persen / 100;
    let total = subtotal - diskon_rp + pajak_rp;
    
    document.getElementById('edit_diskon_rp').value = Math.round(diskon_rp).toLocaleString('id-ID');
    document.getElementById('edit_pajak_rp').value = Math.round(pajak_rp).toLocaleString('id-ID');
    document.getElementById('edit_total').value = Math.round(total).toLocaleString('id-ID');
}

function validateBulkPrint(e) {
    const checkboxes = document.querySelectorAll('.inv-checkbox:checked');
    if (checkboxes.length === 0) {
        alert("Silakan pilih minimal satu invoice.");
        e.preventDefault();
        return false;
    }
    
    let sekolahId = null;
    for (let i = 0; i < checkboxes.length; i++) {
        let currentSekolah = checkboxes[i].getAttribute('data-sekolah');
        if (sekolahId === null) {
            sekolahId = currentSekolah;
        } else if (sekolahId !== currentSekolah) {
            alert("Invoice yang dipilih harus berasal dari sekolah yang sama.");
            e.preventDefault();
            return false;
        }
    }
    return true;
}
</script>

<!-- Hidden Form untuk Update Status Pembayaran -->
<form id="hiddenStatusForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="update_status">
    <input type="hidden" name="invoice_id" id="hidden_invoice_id">
    <input type="hidden" name="new_status" id="hidden_new_status">
</form>

<script>
function updateStatus(event, id, newStatus) {
    event.preventDefault();
    event.stopPropagation();
    if (confirm('Ubah status menjadi ' + newStatus + '?')) {
        document.getElementById('hidden_invoice_id').value = id;
        document.getElementById('hidden_new_status').value = newStatus;
        document.getElementById('hiddenStatusForm').submit();
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
