<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'owner']);
$role = $_SESSION['role'];
$nama = $_SESSION['nama'];
$today = date('Y-m-d');
$bulan_ini = date('Y-m');

// Filter tim
$tim_filter = getTimFilter(); // dari auth.php, string AND (p.tim = ...)

// Statistik dengan filter tim
$total_order = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE 1 $tim_filter")->fetch_assoc()['jml'];

$wait = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id 
    WHERE o.status_cover='Wait' AND o.status_isi='Wait' AND o.status_binding='Wait' AND o.status_kirim='Wait' $tim_filter")->fetch_assoc()['jml'];

$proses = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id 
    WHERE (o.status_cover='Proses' OR o.status_isi='Proses' OR o.status_binding='Proses' OR o.status_kirim='Proses'
           OR o.status_cover='Selesai' OR o.status_isi='Selesai' OR o.status_binding='Selesai' OR o.status_kirim='Selesai')
      AND NOT (o.status_cover='Selesai' AND o.status_isi='Selesai' AND o.status_binding='Selesai' AND o.status_kirim='Selesai') $tim_filter")->fetch_assoc()['jml'];

$kirim = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id 
    WHERE o.status_kirim='Proses' $tim_filter")->fetch_assoc()['jml'];

$selesai_hari_ini = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id 
    WHERE o.status_cover='Selesai' AND o.status_isi='Selesai' AND o.status_binding='Selesai' AND o.status_kirim='Selesai' 
      AND DATE(o.created_at)='$today' $tim_filter")->fetch_assoc()['jml'];

$total_bulan = $conn->query("SELECT COUNT(*) AS jml FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id 
    WHERE DATE_FORMAT(o.created_at,'%Y-%m')='$bulan_ini' $tim_filter")->fetch_assoc()['jml'];

// Data Sparkline (6 bulan terakhir riil dari DB)
$sql_sparkline = "SELECT DATE_FORMAT(o.created_at, '%Y-%m') as ym, COUNT(o.order_id) as total 
                  FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id 
                  WHERE 1 $tim_filter GROUP BY ym ORDER BY ym DESC LIMIT 6";
$res_sparkline = $conn->query($sql_sparkline);
$temp_data = [];
if($res_sparkline) {
    while($row = $res_sparkline->fetch_assoc()) {
        $temp_data[$row['ym']] = $row['total'];
    }
}
$sparkline_labels = [];
$sparkline_data = [];
$en = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$id = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $label = str_replace($en, $id, date('M Y', strtotime("-$i months")));
    $sparkline_labels[] = $label;
    $sparkline_data[] = isset($temp_data[$ym]) ? (int)$temp_data[$ym] : 0;
}

// Tambahan query untuk layout baru
// Tambahan query untuk layout baru
$total_invoice = $conn->query("SELECT COUNT(*) AS jml FROM invoices")->fetch_assoc()['jml'] ?? 0;
$recent_orders = $conn->query("SELECT o.order_id, p.nama_produk, s.nama as nama_sekolah, o.jumlah, o.status_cover, o.status_isi, o.status_binding, o.status_kirim, o.created_at FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id JOIN master_sekolah s ON o.sekolah_id=s.sekolah_id WHERE 1 $tim_filter ORDER BY o.created_at DESC LIMIT 6");
$pending_orders = $conn->query("SELECT o.order_id, p.nama_produk, o.tanggal, o.status_cover, o.status_isi, o.status_binding, o.status_kirim FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE NOT (o.status_cover='Selesai' AND o.status_isi='Selesai' AND o.status_binding='Selesai' AND o.status_kirim='Selesai') $tim_filter ORDER BY o.tanggal ASC LIMIT 4");

$total_status = $wait + $proses + $kirim + $selesai_hari_ini;
$pct_wait = $total_status > 0 ? round(($wait / $total_status) * 100) : 0;
$pct_proses = $total_status > 0 ? round(($proses / $total_status) * 100) : 0;
$pct_kirim = $total_status > 0 ? round(($kirim / $total_status) * 100) : 0;
$pct_selesai = $total_status > 0 ? round(($selesai_hari_ini / $total_status) * 100) : 0;

// Data Grafik Harian (7 Hari Terakhir)
$harian_labels = [];
$harian_data = [];
$en = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$id = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label_date = str_replace($en, $id, date('d M', strtotime($date)));
    $harian_labels[] = $label_date;
    
    // Cek fallback jika query error
    $q = $conn->query("SELECT COUNT(*) AS total FROM orders o JOIN master_produk p ON o.produk_id=p.produk_id WHERE DATE(o.tanggal) = '$date' $tim_filter");
    $harian_data[] = $q ? (int)$q->fetch_assoc()['total'] : 0;
}

$title = 'Dashboard';
require_once 'includes/header.php';
?>

<div class="d-flex justify-content-end align-items-center mb-4">
  <div class="bg-white border border-light-subtle rounded-3 px-3 py-2 text-muted fw-semibold shadow-sm d-flex align-items-center">
    <i class="far fa-calendar-alt me-2 text-primary"></i> <?= date('d M Y') ?>
  </div>
</div>

<!-- ROW 1: KPI Cards -->
<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm rounded-4 h-100 p-4 position-relative overflow-hidden bg-white">
      <div class="d-flex align-items-center mb-2">
        <div class="bg-primary bg-opacity-10 text-primary rounded-4 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
          <i class="fas fa-shopping-cart fs-5"></i>
        </div>
        <div>
          <h6 class="text-muted fw-semibold mb-1" style="font-size: 0.9rem;">Total Order</h6>
          <h2 id="stat-bulan" class="fw-bold mb-0 text-dark lh-1"><?= $total_bulan ?></h2>
        </div>
      </div>
      <div class="ms-5 ps-3">
        <small class="text-muted fw-semibold" style="font-size: 0.75rem;">Sepanjang bulan ini</small>
      </div>
      <svg class="position-absolute bottom-0 start-0 w-100" viewBox="0 0 100 20" preserveAspectRatio="none" style="height: 35px; opacity: 0.15; transform: scaleY(-1);"><path d="M0,0 C30,20 70,0 100,20 L100,0 Z" fill="var(--bs-primary)"/></svg>
    </div>
  </div>
  
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm rounded-4 h-100 p-4 position-relative overflow-hidden bg-white">
      <div class="d-flex align-items-center mb-2">
        <div class="bg-success bg-opacity-10 text-success rounded-4 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
          <i class="far fa-check-square fs-5"></i>
        </div>
        <div>
          <h6 class="text-muted fw-semibold mb-1" style="font-size: 0.9rem;">Order Selesai</h6>
          <h2 id="stat-selesai" class="fw-bold mb-0 text-dark lh-1"><?= $selesai_hari_ini ?></h2>
        </div>
      </div>
      <div class="ms-5 ps-3">
        <small class="text-muted fw-semibold" style="font-size: 0.75rem;">Terselesaikan hari ini</small>
      </div>
      <svg class="position-absolute bottom-0 start-0 w-100" viewBox="0 0 100 20" preserveAspectRatio="none" style="height: 35px; opacity: 0.15; transform: scaleY(-1);"><path d="M0,5 C30,15 70,5 100,15 L100,0 L0,0 Z" fill="var(--bs-success)"/></svg>
    </div>
  </div>
  
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm rounded-4 h-100 p-4 position-relative overflow-hidden bg-white">
      <div class="d-flex align-items-center mb-2">
        <div class="bg-warning bg-opacity-10 text-warning rounded-4 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
          <i class="fas fa-cog fs-5"></i>
        </div>
        <div>
          <h6 class="text-muted fw-semibold mb-1" style="font-size: 0.9rem;">Sedang Diproses</h6>
          <h2 id="stat-proses" class="fw-bold mb-0 text-dark lh-1"><?= $proses ?></h2>
        </div>
      </div>
      <div class="ms-5 ps-3">
        <small class="text-muted fw-semibold" style="font-size: 0.75rem;">Masih dalam antrian</small>
      </div>
      <svg class="position-absolute bottom-0 start-0 w-100" viewBox="0 0 100 20" preserveAspectRatio="none" style="height: 35px; opacity: 0.15; transform: scaleY(-1);"><path d="M0,15 C30,5 70,15 100,5 L100,0 L0,0 Z" fill="var(--bs-warning)"/></svg>
    </div>
  </div>
  
  <div class="col-xl-3 col-md-6">
    <div class="card border-0 shadow-sm rounded-4 h-100 p-4 position-relative overflow-hidden bg-white">
      <div class="d-flex align-items-center mb-2">
        <div class="bg-purple bg-opacity-10 text-purple rounded-4 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
          <i class="fas fa-file-invoice fs-5" style="color: #6f42c1;"></i>
        </div>
        <div>
          <h6 class="text-muted fw-semibold mb-1" style="font-size: 0.9rem;">Total Invoice</h6>
          <h2 class="fw-bold mb-0 text-dark lh-1"><?= $total_invoice ?></h2>
        </div>
      </div>
      <div class="ms-5 ps-3">
        <small class="text-muted fw-semibold" style="font-size: 0.75rem;">Semua status</small>
      </div>
      <svg class="position-absolute bottom-0 start-0 w-100" viewBox="0 0 100 20" preserveAspectRatio="none" style="height: 35px; opacity: 0.15; transform: scaleY(-1);"><path d="M0,10 C30,20 70,0 100,10 L100,0 Z" fill="#6f42c1"/></svg>
    </div>
  </div>
</div>

<!-- ROW 2: Grafik -->
<div class="row g-4 mb-4">
  <div class="col-xl-8">
    <div class="card border-0 shadow-sm rounded-4 h-100 bg-white p-2">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark mb-0 fs-6">Grafik Order <span id="titleChartFilter">(7 Hari Terakhir)</span></h6>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem;" id="btnChartFilter">
              7 Hari Terakhir
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
              <li><a class="dropdown-item dropdown-filter-chart" href="#" data-filter="7">7 Hari Terakhir</a></li>
              <li><a class="dropdown-item dropdown-filter-chart" href="#" data-filter="30">Sebulan</a></li>
            </ul>
        </div>
      </div>
      <div class="card-body px-4 pb-4 pt-2">
        <div style="height: 280px;">
          <canvas id="chartHarian"></canvas>
        </div>
      </div>
    </div>
  </div>
  
  <div class="col-xl-4">
    <div class="card border-0 shadow-sm rounded-4 h-100 bg-white p-2">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold text-dark mb-0 fs-6">Status Order</h6>
      </div>
      <div class="card-body p-4 d-flex align-items-center">
        <div style="width: 150px; height: 150px; position: relative;" class="me-4 flex-shrink-0">
          <canvas id="chartStatus"></canvas>
          <div class="position-absolute top-50 start-50 translate-middle text-center" style="pointer-events: none; margin-top: 1px;">
            <div class="fw-bold text-dark lh-1" style="font-size: 1.35rem;" id="centerTotalCount"><?= $total_status ?></div>
            <div class="text-muted text-uppercase" style="font-size: 0.625rem; font-weight: 700; letter-spacing: 0.5px;">Total</div>
          </div>
        </div>
        <div class="flex-grow-1">
            <div class="d-flex justify-content-between align-items-center mb-2 small">
                <span class="text-muted"><span class="d-inline-block rounded-circle me-2" style="width:8px; height:8px; background-color:#94a3b8;"></span>Menunggu</span>
                <span class="text-dark"><span id="lbl-wait" class="fw-semibold me-1"><?= $wait ?></span> (<?= $pct_wait ?>%)</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2 small">
                <span class="text-muted"><span class="d-inline-block rounded-circle me-2" style="width:8px; height:8px; background-color:#f59e0b;"></span>Diproses</span>
                <span class="text-dark"><span id="lbl-proses" class="fw-semibold me-1"><?= $proses ?></span> (<?= $pct_proses ?>%)</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2 small">
                <span class="text-muted"><span class="d-inline-block rounded-circle me-2" style="width:8px; height:8px; background-color:#3b82f6;"></span>Pengiriman</span>
                <span class="text-dark"><span id="lbl-kirim" class="fw-semibold me-1"><?= $kirim ?></span> (<?= $pct_kirim ?>%)</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3 small">
                <span class="text-muted"><span class="d-inline-block rounded-circle me-2" style="width:8px; height:8px; background-color:#10b981;"></span>Selesai <span style="font-size:0.7rem;">(Hari ini)</span></span>
                <span class="text-dark"><span id="lbl-selesai" class="fw-semibold me-1"><?= $selesai_hari_ini ?></span> (<?= $pct_selesai ?>%)</span>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                <span class="fw-bold text-dark small">Total Status</span>
                <span id="lbl-total" class="fw-bold text-dark small"><?= $total_status ?></span>
            </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ROW 3: Tabel Data -->
<div class="row g-4 mb-4">
  <div class="col-xl-8">
    <div class="card border-0 shadow-sm rounded-4 h-100 bg-white p-2">
      <div class="card-header bg-white border-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark mb-0 fs-5">Order terbaru</h6>
        <a href="produksi.php" class="text-primary text-decoration-none fw-semibold" style="font-size: 0.9rem;">Lihat semua <i class="fas fa-arrow-right ms-1"></i></a>
      </div>
      <div class="card-body p-4 pt-2">
        <div class="list-group list-group-flush">
          <?php if($recent_orders && $recent_orders->num_rows > 0): ?>
            <?php while($row = $recent_orders->fetch_assoc()): 
                // Logika status lengkap
                $is_selesai = ($row['status_cover']=='Selesai' && $row['status_isi']=='Selesai' && $row['status_binding']=='Selesai' && $row['status_kirim']=='Selesai');
                $is_wait = ($row['status_cover']=='Wait' && $row['status_isi']=='Wait' && $row['status_binding']=='Wait' && $row['status_kirim']=='Wait');
                
                if($is_selesai) {
                    $icon = 'fa-check';
                    $bg_color = 'bg-success-subtle';
                    $text_color = 'text-success';
                } elseif($row['status_kirim'] == 'Proses') {
                    $icon = 'fa-truck';
                    $bg_color = 'bg-primary-subtle';
                    $text_color = 'text-primary';
                } elseif($is_wait) {
                    $icon = 'far fa-clock';
                    $bg_color = 'bg-secondary-subtle';
                    $text_color = 'text-secondary';
                } else {
                    $icon = 'fa-spinner';
                    $bg_color = 'bg-warning-subtle';
                    $text_color = 'text-warning-emphasis';
                }
            ?>
              <div class="list-group-item px-0 py-3 border-bottom border-light-subtle bg-transparent">
                <div class="d-flex align-items-center">
                  
                  <div class="flex-shrink-0 <?= $bg_color ?> <?= $text_color ?> rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px;">
                    <i class="<?= strpos($icon, 'far') !== false ? $icon : 'fas '.$icon ?> fs-5"></i>
                  </div>
                  
                  <div class="flex-grow-1 min-w-0">
                    <h6 class="mb-1 fw-bold text-dark text-truncate" style="font-size: 1rem;">
                      <?= htmlspecialchars($row['order_id']) ?> 
                      <span class="text-muted fw-normal mx-1">&middot;</span> 
                      <span class="text-muted fw-normal" style="color: #6c757d !important;"><?= htmlspecialchars($row['nama_sekolah']) ?></span>
                    </h6>
                    <p class="mb-0 text-muted text-truncate" style="font-size: 0.9rem;">
                      <?= htmlspecialchars($row['nama_produk']) ?> 
                      <span class="mx-1">&middot;</span> 
                      <?= number_format($row['jumlah'], 0, ',', '.') ?> pcs
                    </p>
                  </div>
                  
                  <div class="flex-shrink-0 text-end ms-3">
                    <span class="text-muted" style="font-size: 0.9rem;">
                      <?php 
                        $bln_indo = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                        $m = (int)date('n', strtotime($row['created_at'])) - 1;
                        $d = date('j', strtotime($row['created_at']));
                        echo $d . ' ' . $bln_indo[$m];
                      ?>
                    </span>
                  </div>
                  
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <div class="text-center text-muted py-4">Belum ada order terbaru.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  
  <div class="col-xl-4">
    <div class="card border-0 shadow-sm rounded-4 h-100 bg-white p-2">
      <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <h6 class="fw-bold text-danger mb-0 fs-6"><i class="fas fa-tasks text-danger me-2"></i>Pesanan Belum Selesai</h6>
      </div>
      <div class="card-body p-4">
        <div class="list-group list-group-flush">
          <?php if($pending_orders && $pending_orders->num_rows > 0): ?>
            <?php while($row = $pending_orders->fetch_assoc()): 
                // Menentukan status saat ini yang sedang diproses
                $tahap = 'Menunggu Produksi';
                if ($row['status_kirim'] == 'Proses') $tahap = 'Sedang Pengiriman';
                elseif ($row['status_binding'] == 'Proses') $tahap = 'Proses Binding';
                elseif ($row['status_isi'] == 'Proses') $tahap = 'Proses Cetak Isi';
                elseif ($row['status_cover'] == 'Proses') $tahap = 'Proses Cetak Cover';
                
                // Jika tidak ada yang 'Proses', berarti nyangkut di 'Wait' sebelum ke tahap selanjutnya
                if ($tahap == 'Menunggu Produksi') {
                    if ($row['status_kirim'] == 'Wait' && $row['status_binding'] == 'Selesai') $tahap = 'Menunggu Kirim';
                    elseif ($row['status_binding'] == 'Wait' && $row['status_isi'] == 'Selesai') $tahap = 'Menunggu Binding';
                    elseif ($row['status_isi'] == 'Wait' && $row['status_cover'] == 'Selesai') $tahap = 'Menunggu Cetak Isi';
                }
            ?>
              <div class="list-group-item px-0 py-3 border-bottom border-light-subtle bg-transparent">
                <div class="d-flex w-100 justify-content-between align-items-start mb-1">
                  <div>
                    <h6 class="mb-1 fw-bold text-dark fs-6"><?= htmlspecialchars($row['order_id']) ?></h6>
                    <p class="mb-2 text-muted" style="font-size: 0.85rem;"><?= htmlspecialchars($row['nama_produk']) ?></p>
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1" style="font-size: 0.7rem; font-weight: 500;"><?= $tahap ?></span>
                  </div>
                  <div class="text-end">
                    <div class="text-muted fw-bold" style="font-size: 0.85rem;"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                  </div>
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <div class="text-center text-muted p-4">
                <i class="fas fa-check-circle fs-3 text-success mb-2 opacity-25"></i><br>
                Tidak ada pesanan yang belum selesai.
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Grafik Doughnut Status Order
const ctxStatus = document.getElementById('chartStatus').getContext('2d');
let initialStatusData = [<?= $wait ?>, <?= $proses ?>, <?= $kirim ?>, <?= $selesai_hari_ini ?>];
let initialTotal = initialStatusData.reduce((a, b) => a + b, 0);

const chartStatusObj = new Chart(ctxStatus, {
  type: 'doughnut',
  data: {
    labels: initialTotal === 0 ? ['Belum ada order'] : ['Menunggu', 'Diproses', 'Pengiriman', 'Selesai'],
    datasets: [{
      data: initialTotal === 0 ? [1] : initialStatusData,
      backgroundColor: initialTotal === 0 ? ['#e2e8f0'] : ['#94a3b8', '#f59e0b', '#3b82f6', '#10b981'],
      borderWidth: initialTotal === 0 ? 0 : 2,
      borderColor: '#ffffff',
      hoverOffset: initialTotal === 0 ? 0 : 4
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: { 
          enabled: true,
          backgroundColor: '#1e293b',
          titleFont: { family: "'Inter', sans-serif", size: 12, weight: 'bold' },
          bodyFont: { family: "'Inter', sans-serif", size: 12 },
          padding: 10,
          cornerRadius: 8,
          callbacks: {
              label: function(context) {
                  let dataset = context.dataset;
                  if (dataset.backgroundColor[0] === '#e2e8f0') return 'Belum ada data';
                  return ' ' + context.label + ': ' + context.raw;
              }
          }
      }
    },
    cutout: '72%'
  }
});


// Grafik Line Harian
const chartHarianLabels = <?= json_encode($harian_labels) ?>;
const chartHarianData = <?= json_encode($harian_data) ?>;

const ctx1 = document.getElementById('chartHarian').getContext('2d');

const lineChartGradient = ctx1.createLinearGradient(0, 0, 0, 260);
lineChartGradient.addColorStop(0, 'rgba(59, 130, 246, 0.25)');
lineChartGradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)');

let chartHarianObj = new Chart(ctx1, {
  type: 'line',
  data: {
    labels: chartHarianLabels,
    datasets: [{ 
      label: 'Order Masuk', 
      data: chartHarianData,
      borderColor: '#3b82f6',
      backgroundColor: lineChartGradient,
      borderWidth: 3,
      tension: 0.4,
      fill: true,
      pointBackgroundColor: '#ffffff',
      pointBorderColor: '#3b82f6',
      pointBorderWidth: 2,
      pointRadius: 4,
      pointHoverRadius: 7,
      pointHoverBackgroundColor: '#3b82f6',
      pointHoverBorderColor: '#ffffff',
      pointHoverBorderWidth: 2
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
      y: {
        beginAtZero: true,
        ticks: { stepSize: 1, precision: 0, font: { family: "'Inter', sans-serif", size: 11 }, color: '#64748b' },
        grid: { color: 'rgba(241, 245, 249, 0.8)' },
        border: { display: false }
      },
      x: {
        ticks: { font: { family: "'Inter', sans-serif", size: 11 }, color: '#64748b' },
        grid: { display: false },
        border: { display: false }
      }
    },
    plugins: {
      legend: { display: false },
      tooltip: { 
        enabled: true,
        backgroundColor: '#1e293b',
        titleFont: { family: "'Inter', sans-serif", size: 12, weight: 'bold' },
        bodyFont: { family: "'Inter', sans-serif", size: 12 },
        padding: 10,
        cornerRadius: 8,
        displayColors: false
      }
    }
  }
});

// Event Handler Dropdown Filter Chart
$('.dropdown-filter-chart').on('click', function(e) {
    e.preventDefault();
    let filterVal = $(this).data('filter');
    let textVal = $(this).text();
    
    // Update Button dan Judul
    $('#btnChartFilter').text(textVal);
    $('#titleChartFilter').text('(' + textVal + ')');
    
    // Ambil data AJAX
    $.get('api/get_chart_data.php', { filter: filterVal }, function(res) {
        if(res && res.labels) {
            chartHarianObj.data.labels = res.labels;
            chartHarianObj.data.datasets[0].data = res.data;
            chartHarianObj.update();
        }
    }, 'json');
});

// Polling statistik setiap 30 detik
setInterval(function() {
  $.get('api/get_dashboard_stats.php', function(data) {
    $('#stat-wait').text(data.wait);
    $('#stat-proses').text(data.proses);
    $('#stat-kirim').text(data.kirim);
    $('#stat-selesai').text(data.selesai_hari_ini);
    $('#stat-bulan').text(data.total_bulan);
    
    $('#lbl-wait').text(data.wait);
    $('#lbl-proses').text(data.proses);
    $('#lbl-kirim').text(data.kirim);
    $('#lbl-selesai').text(data.selesai_hari_ini);
    
    let tStat = data.wait + data.proses + data.kirim + data.selesai_hari_ini;
    $('#lbl-total').text(tStat);
    $('#centerTotalCount').text(tStat);
    
    // Update Doughnut Chart
    let newStatusData = [data.wait, data.proses, data.kirim, data.selesai_hari_ini];
    let newTotal = newStatusData.reduce((a, b) => a + b, 0);
    
    if (newTotal === 0) {
        chartStatusObj.data.labels = ['Belum ada order'];
        chartStatusObj.data.datasets[0].data = [1];
        chartStatusObj.data.datasets[0].backgroundColor = ['#e2e8f0'];
        chartStatusObj.data.datasets[0].borderWidth = 0;
        chartStatusObj.data.datasets[0].hoverOffset = 0;
    } else {
        chartStatusObj.data.labels = ['Menunggu', 'Diproses', 'Pengiriman', 'Selesai'];
        chartStatusObj.data.datasets[0].data = newStatusData;
        chartStatusObj.data.datasets[0].backgroundColor = ['#94a3b8', '#f59e0b', '#3b82f6', '#10b981'];
        chartStatusObj.data.datasets[0].borderWidth = 2;
        chartStatusObj.data.datasets[0].hoverOffset = 4;
    }
    chartStatusObj.update();
  }, 'json');
}, 30000);


// Toggle sidebar mobile
document.getElementById('toggleSidebar').addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('show');
});

</script>