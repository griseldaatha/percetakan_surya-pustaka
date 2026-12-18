<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);
$title = 'Laporan';
require_once 'includes/header.php';

// Filter dan Query Bersama
require_once 'includes/report_query.php';

// Pagination
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$count_sql = "SELECT COUNT(*) AS total FROM orders o $join $where";
$total = $conn->query($count_sql)->fetch_assoc()['total'];
$total_pages = max(1, (int)ceil($total / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

// Ambil data sesuai page
$sql = "SELECT $select FROM orders o $join $where ORDER BY $tanggal_col ASC, o.order_id ASC LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);

$jumlah_total_produksi = 0;
$jumlah_total_invoice = 0;
?>

<?php if ($jenis === 'produksi'): ?>
<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- Realistic Analytics/Report SVG -->
  <svg class="position-absolute bottom-0" style="right: 5%; opacity: 0.95;" width="180" height="100%" viewBox="-10 -10 130 130" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet">
    <defs>
      <filter id="shadow-lap" x="-20%" y="-20%" width="140%" height="140%">
        <feDropShadow dx="2" dy="5" stdDeviation="4" flood-opacity="0.2" />
      </filter>
    </defs>
    <!-- Folder Back -->
    <path d="M10 20 L40 20 L50 30 L100 30 L100 100 L10 100 Z" fill="#ca8a04" filter="url(#shadow-lap)" />
    
    <!-- Paper Chart -->
    <rect x="20" y="10" width="70" height="80" fill="#f8fafc" filter="url(#shadow-lap)" />
    <!-- Bar Chart -->
    <rect x="30" y="60" width="10" height="20" fill="#3b82f6" />
    <rect x="45" y="40" width="10" height="40" fill="#ef4444" />
    <rect x="60" y="25" width="10" height="55" fill="#22c55e" />
    <rect x="75" y="50" width="10" height="30" fill="#f59e0b" />
    <!-- Grid line -->
    <line x1="25" y1="80" x2="90" y2="80" stroke="#cbd5e1" stroke-width="2" />
    
    <!-- Folder Front -->
    <path d="M5 40 L115 40 L105 100 L15 100 Z" fill="#fef08a" filter="url(#shadow-lap)" />
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 d-flex align-items-center text-white">
    <div class="rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; background: rgba(255,255,255,0.1);">
      <i class="fas fa-industry fs-3"></i>
    </div>
    <div>
      <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Laporan & Analitik</h3>
      <p class="mb-0 fs-6" style="color: rgba(255,255,255,0.8);">Rekap pesanan dan proses produksi</p>
    </div>
  </div>
</div>
<?php else: ?>
<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- SVG Node Network Background -->
  <svg class="position-absolute" style="right: 5%; top: 0; height: 100%; width: 300px; opacity: 0.6; pointer-events: none;" viewBox="0 0 300 150" preserveAspectRatio="xMidYMid meet">
    <!-- Connecting lines -->
    <path d="M 30 40 L 120 90 L 230 40 L 280 100" fill="none" stroke="rgba(255,255,255,0.3)" stroke-width="2" />
    <path d="M 120 90 L 120 130" fill="none" stroke="rgba(255,255,255,0.3)" stroke-width="2" />
    
    <!-- Nodes -->
    <circle cx="30" cy="40" r="5" fill="rgba(255,255,255,0.5)" />
    <circle cx="120" cy="90" r="7" fill="rgba(255,255,255,0.7)" />
    <circle cx="230" cy="40" r="6" fill="rgba(255,255,255,0.5)" />
    <circle cx="280" cy="100" r="5" fill="rgba(255,255,255,0.5)" />
    <circle cx="120" cy="130" r="4" fill="rgba(255,255,255,0.5)" />
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 d-flex align-items-center text-white">
    <div class="rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; background: rgba(255,255,255,0.1);">
      <i class="fas fa-file-invoice fs-3"></i>
    </div>
    <div>
      <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Laporan Invoice</h3>
      <p class="mb-0 fs-6" style="color: rgba(255,255,255,0.8);">Rekap tagihan dan status pembayaran</p>
    </div>
  </div>
</div>
<?php endif; ?>

<style>
.filter-card { border: 1px solid #d4e3e3 !important; border-radius: 12px !important; }
.filter-header { background-color: #2F696C; color: #fff; padding: 15px 20px; border-top-left-radius: 11px; border-top-right-radius: 11px; }
.filter-body { padding: 20px; }
.filter-label { font-size: 13px; font-weight: 700; color: #2F696C; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: flex; align-items: center; gap: 6px; }
.filter-input { border: 1px solid #d4e3e3; border-radius: 6px; font-size: 15px; padding: 8px 12px; }
.filter-input:focus { border-color: #2F696C; box-shadow: 0 0 0 0.2rem rgba(47, 105, 108, 0.25); }
.filter-btn { background-color: #2F696C; border-color: #2F696C; color: white; border-radius: 8px; padding: 12px; font-size: 15px; font-weight: bold; }
.filter-btn:hover { background-color: #245255; border-color: #245255; color: white; }
.radio-item { padding: 8px 10px; border-radius: 6px; margin-bottom: 4px; transition: 0.2s; display: flex; align-items: center; gap: 10px; cursor: pointer; }
.radio-item:hover { background-color: #f1f5f9; }
.radio-item:has(input[type="radio"]:checked) { background-color: #e5eef0; }
.radio-item input[type="radio"]:checked + span { font-weight: 600; color: #1f2937; }
.radio-item input[type="radio"] { accent-color: #2F696C; margin-right: 8px; width: 18px; height: 18px; cursor: pointer; flex-shrink: 0; }
.radio-item span { font-size: 14px; color: #4b5563; line-height: 1.2; }

/* CSS Baru untuk memperbesar Tabel Laporan */
.table-laporan th {
    font-size: 18px;
    font-weight: 700;
    padding: 20px 16px;
    color: #1f2937;
}
.table-laporan td {
    font-size: 18px;
    padding: 18px 16px;
    color: #374151;
}
.table-laporan .badge {
    font-size: 15px;
    padding: 10px 14px;
}
</style>

<div class="row">
  <!-- Kolom Kiri: Filter (Sidebar) -->
  <div class="col-md-3 col-lg-2">
    <div class="card shadow-sm mb-4 filter-card">
      <div class="filter-header">
        <h6 class="mb-0 fw-bold"><i class="fas fa-filter me-2"></i> Filter laporan</h6>
      </div>
      <div class="card-body filter-body">
        <form method="GET">
          
          <div class="mb-4">
            <label class="filter-label"><i class="far fa-file-alt"></i> JENIS LAPORAN</label>
            <select name="jenis" class="form-select filter-input" onchange="this.form.submit()">
              <option value="produksi" <?= $jenis=='produksi'?'selected':'' ?>>Produksi</option>
              <option value="invoice" <?= $jenis=='invoice'?'selected':'' ?>>Invoice / Penjualan</option>
            </select>
          </div>

          <div class="mb-4">
            <label class="filter-label"><i class="far fa-calendar-alt"></i> TANGGAL</label>
            <input type="date" name="dari" class="form-control filter-input mb-2" value="<?= $dari ?>">
            <input type="date" name="sampai" class="form-control filter-input" value="<?= $sampai ?>">
          </div>
          
          <div class="mb-4">
            <label class="filter-label"><i class="far fa-dot-circle"></i> STATUS</label>
            <div>
              <label class="radio-item">
                <input type="radio" name="status" value="" <?= empty($status_ui) ? 'checked' : '' ?> style="margin:0;" onchange="this.form.submit()">
                <span>Semua status</span>
              </label>
              <?php if($jenis == 'produksi'): ?>
              <label class="radio-item">
                <input type="radio" name="status" value="Selesai" <?= $status_ui=='Selesai' ? 'checked' : '' ?> style="margin:0;" onchange="this.form.submit()">
                <span>Selesai</span>
              </label>
              <label class="radio-item">
                <input type="radio" name="status" value="Proses" <?= $status_ui=='Proses' ? 'checked' : '' ?> style="margin:0;" onchange="this.form.submit()">
                <span>Diproses</span>
              </label>
              <?php else: ?>
              <label class="radio-item">
                <input type="radio" name="status" value="Lunas" <?= $status_ui=='Lunas' ? 'checked' : '' ?> style="margin:0;" onchange="this.form.submit()">
                <span>Lunas</span>
              </label>
              <label class="radio-item">
                <input type="radio" name="status" value="Belum lunas" <?= strtolower($status_ui)=='belum lunas' ? 'checked' : '' ?> style="margin:0;" onchange="this.form.submit()">
                <span>Belum lunas</span>
              </label>
              <?php endif; ?>
            </div>
          </div>

          <div class="mb-4">
            <label class="filter-label"><i class="fas fa-users"></i> TIM</label>
            <select name="tim" class="form-select filter-input" onchange="this.form.submit()">
              <option value="">Semua tim</option>
              <?php
              $tim_q = $conn->query("SELECT DISTINCT tim FROM orders WHERE tim != '' ORDER BY tim");
              while($t = $tim_q->fetch_assoc()):
                $selected = ($tim_ui == $t['tim']) ? 'selected' : '';
              ?>
                <option value="<?= $t['tim'] ?>" <?= $selected ?>><?= $t['tim'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="mb-4">
            <label class="filter-label"><i class="fas fa-graduation-cap"></i> SEKOLAH & SALES</label>
            <div class="position-relative mb-2">
              <input type="text" id="sekolah" name="sekolah" class="form-control filter-input" autocomplete="off" placeholder="Nama sekolah..." value="<?= htmlspecialchars($_GET['sekolah'] ?? '') ?>">
              <ul id="sekolah_suggestions" class="list-group position-absolute w-100 shadow" style="display:none; z-index: 1000; max-height: 200px; overflow-y: auto; font-size:12px;"></ul>
            </div>
            <input type="text" name="sales" class="form-control filter-input" placeholder="Nama sales..." value="<?= htmlspecialchars($sales) ?>">
          </div>

          <button type="submit" class="btn filter-btn w-100"><i class="fas fa-filter me-1"></i> Terapkan filter</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Kolom Kanan: Tabel Hasil Laporan -->
  <div class="col-md-9 col-lg-10">
    
    <div class="card shadow-sm border-0" style="border-radius: 10px; min-height: 600px;">
      <div class="card-body p-4">
        
        <!-- Tombol Export + Info Halaman -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
          <div class="d-flex gap-2">
            <a href="export/excel.php?<?= http_build_query($_GET) ?>" class="btn btn-success px-4 py-2 fs-5 shadow-sm rounded-3">
              <i class="fas fa-file-excel me-2"></i> Export Excel
            </a>
            <a href="export_laporan_pdf.php?<?= http_build_query($_GET) ?>" class="btn btn-danger px-4 py-2 fs-5 shadow-sm rounded-3" target="_blank">
              <i class="fas fa-file-pdf me-2"></i> Export PDF
            </a>
          </div>
          <?php if ($total_pages > 1): ?>
            <div>
              <small class="text-muted fw-bold">Halaman <?= $page ?> dari <?= $total_pages ?> (Total: <?= $total ?> data)</small>
            </div>
          <?php endif; ?>
        </div>

        <!-- Tabel Laporan -->
        <div class="table-responsive bg-white rounded">
          
          <?php if ($jenis === 'produksi'): ?>
          <!-- TABEL PRODUKSI -->
          <table class="table table-bordered table-striped table-hover align-middle table-laporan">
            <thead class="table-light">
              <tr>
                <th>No</th>
                <th>Tanggal Order</th>
                <th>Produk</th>
                <th>Sekolah</th>
                <th>Sales</th>
                <th>Tim</th>
                <th class="text-end">Jumlah</th>
                <th class="text-center">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              if ($result->num_rows === 0): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">Hasil laporan tampil di sini</td>
                </tr>
              <?php
              else:
              $no = $offset + 1;
              while($row = $result->fetch_assoc()):
                $jumlah_total_produksi += $row['jumlah'];
              ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                <td><?= htmlspecialchars($row['nama_produk']) ?></td>
                <td><?= htmlspecialchars($row['nama_sekolah']) ?></td>
                <td><?= htmlspecialchars($row['sales_by']) ?></td>
                <td><?= htmlspecialchars($row['tim']) ?></td>
                <td class="text-end"><?= number_format($row['jumlah']) ?></td>
                <td class="text-center">
                  <span class="badge bg-<?= $row['status_order']=='Selesai'?'success':($row['status_order']=='Proses'?'warning':'secondary') ?>">
                    <?= htmlspecialchars($row['status_order']) ?>
                  </span>
                </td>
              </tr>
              <?php endwhile; endif; ?>
            </tbody>
            <?php if ($result->num_rows > 0): ?>
            <tfoot>
              <tr class="table-secondary fw-bold">
                <td colspan="6" class="text-end">Total Item:</td>
                <td class="text-end"><?= number_format($jumlah_total_produksi) ?></td>
                <td></td>
              </tr>
            </tfoot>
            <?php endif; ?>
          </table>

          <?php else: ?>
          <!-- TABEL INVOICE -->
          <table class="table table-bordered table-striped table-hover align-middle table-laporan">
            <thead class="table-light">
              <tr>
                <th>No</th>
                <th>No Invoice</th>
                <th>Tanggal Inv</th>
                <th>Sekolah</th>
                <th class="text-end">Total Invoice</th>
                <th class="text-center">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              if ($result->num_rows === 0): ?>
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted">Hasil laporan tampil di sini</td>
                </tr>
              <?php
              else:
              $no = $offset + 1;
              while($row = $result->fetch_assoc()):
                $jumlah_total_invoice += $row['total_invoice'];
              ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['invoice_id']) ?></td>
                <td><?= date('d/m/Y', strtotime($row['tanggal_invoice'])) ?></td>
                <td><?= htmlspecialchars($row['nama_sekolah']) ?></td>
                <td class="text-end">Rp <?= number_format($row['total_invoice'], 2, ',', '.') ?></td>
                <td class="text-center">
                  <span class="badge bg-<?= $row['status_pembayaran']=='Lunas'?'success':'danger' ?>">
                    <?= htmlspecialchars($row['status_pembayaran']) ?>
                  </span>
                </td>
              </tr>
              <?php endwhile; endif; ?>
            </tbody>
            <?php if ($result->num_rows > 0): ?>
            <tfoot>
              <tr class="table-secondary fw-bold">
                <td colspan="4" class="text-end">Total Penjualan:</td>
                <td class="text-end">Rp <?= number_format($jumlah_total_invoice, 2, ',', '.') ?></td>
                <td></td>
              </tr>
            </tfoot>
            <?php endif; ?>
          </table>
          <div class="mt-2 text-end fw-bold text-primary" style="font-size: 14px;">
              Jumlah Invoice Tercetak: <?= $total ?> invoice
          </div>
          <?php endif; ?>

        </div>
        
        <?= renderPagination($total, $page, $limit) ?>

      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {


    // ==========================================
    // AUTOCOMPLETE SEKOLAH
    // ==========================================
    const inputSekolah = document.getElementById('sekolah');
    const suggestionBoxSekolah = document.getElementById('sekolah_suggestions');
    let debounceTimerSekolah;
    let lastKeywordSekolah = '';
    let currentFocusSekolah = -1;

    function hideSuggestionSekolah() {
        suggestionBoxSekolah.style.display = 'none';
        suggestionBoxSekolah.innerHTML = '';
        currentFocusSekolah = -1;
    }

    inputSekolah.addEventListener('input', function() {
        clearTimeout(debounceTimerSekolah);
        const q = this.value.trim();
        
        if (q.length < 2) {
            hideSuggestionSekolah();
            lastKeywordSekolah = q;
            return;
        }
        
        if (q === lastKeywordSekolah) return;
        lastKeywordSekolah = q;

        debounceTimerSekolah = setTimeout(() => {
            fetch('api/search_sekolah.php?q=' + encodeURIComponent(q))
                .then(response => response.json())
                .then(data => {
                    hideSuggestionSekolah();
                    if (data && data.length > 0) {
                        data.forEach((item, index) => {
                            const li = document.createElement('li');
                            li.className = 'list-group-item list-group-item-action suggestion-item';
                            li.style.cursor = 'pointer';
                            // Gunakan textContent agar aman dari XSS
                            li.textContent = item.nama;
                            li.addEventListener('click', function() {
                                inputSekolah.value = item.nama;
                                hideSuggestionSekolah();
                            });
                            suggestionBoxSekolah.appendChild(li);
                        });
                        suggestionBoxSekolah.style.display = 'block';
                    }
                })
                .catch(err => console.error('Error fetching sekolah:', err));
        }, 300);
    });

    inputSekolah.addEventListener('keydown', function(e) {
        let items = suggestionBoxSekolah.getElementsByTagName('li');
        if (e.key === 'ArrowDown') {
            currentFocusSekolah++;
            addActiveSekolah(items);
        } else if (e.key === 'ArrowUp') {
            currentFocusSekolah--;
            addActiveSekolah(items);
        } else if (e.key === 'Enter') {
            if (currentFocusSekolah > -1 && items.length > 0) {
                e.preventDefault();
                items[currentFocusSekolah].click();
            }
        } else if (e.key === 'Escape') {
            hideSuggestionSekolah();
        }
    });

    function addActiveSekolah(items) {
        if (!items || items.length === 0) return false;
        removeActiveSekolah(items);
        if (currentFocusSekolah >= items.length) currentFocusSekolah = 0;
        if (currentFocusSekolah < 0) currentFocusSekolah = (items.length - 1);
        items[currentFocusSekolah].classList.add('active');
        items[currentFocusSekolah].scrollIntoView({ block: 'nearest' });
    }

    function removeActiveSekolah(items) {
        for (let i = 0; i < items.length; i++) {
            items[i].classList.remove('active');
        }
    }

    document.addEventListener('click', function(e) {
        if (e.target !== inputSekolah && !suggestionBoxSekolah.contains(e.target)) {
            hideSuggestionSekolah();
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>