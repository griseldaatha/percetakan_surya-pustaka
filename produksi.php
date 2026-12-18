<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'owner']);
$title = 'Produksi';
require_once 'includes/header.php';

$default_tab = 'aktif';
$tab = $_GET['tab'] ?? $default_tab;
?>

<style>
/* CSS Baru untuk Produksi Pixel Perfect */
.nav-pills.custom-tabs .nav-link {
    border-radius: 50px;
    padding: 0.5rem 1.5rem;
    color: #4b5563;
    background-color: #f1f5f9;
    font-weight: 600;
    margin-right: 0.5rem;
    font-size: 0.95rem;
}
.nav-pills.custom-tabs .nav-link.active {
    background-color: #3b82f6;
    color: white;
}
.tab-badge {
    background-color: rgba(255, 255, 255, 0.25);
    color: white;
    border-radius: 50%;
    padding: 0.15rem 0.6rem;
    font-size: 0.8rem;
    font-weight: bold;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.nav-pills.custom-tabs .nav-link:not(.active) .tab-badge {
    background-color: #cbd5e1;
    color: #475569;
}
.custom-search-input {
    border-radius: 8px;
    border: 1px solid #e5e7eb;
}
.btn-tampilkan {
    background-color: #2563eb;
    color: white;
    border-radius: 8px;
}
.action-bar-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 0.75rem 1rem;
    margin-bottom: 1.5rem;
}
.custom-checkbox {
    width: 20px;
    height: 20px;
    border-radius: 4px;
    border: 1px solid #d1d5db;
    accent-color: #374151; /* Dark gray for checked */
    cursor: pointer;
    vertical-align: middle;
}
.pill-btn {
    border-radius: 20px;
    padding: 0.4rem 1rem;
    font-size: 0.85rem;
    font-weight: 600;
    border: none;
}
.btn-selesai-terpilih { background-color: #dcfce7; color: #166534; }
.btn-hapus-terpilih { background-color: #fee2e2; color: #991b1b; }
.btn-cetak-invoice { background-color: #e0e7ff; color: #3730a3; }
</style>

<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- Realistic Production Clipboard -->
  <svg class="position-absolute bottom-0" style="right: 5%; opacity: 0.95;" width="180" height="100%" viewBox="-10 -10 130 140" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet">
    <defs>
      <filter id="shadow-prod" x="-20%" y="-20%" width="140%" height="140%">
        <feDropShadow dx="2" dy="5" stdDeviation="4" flood-opacity="0.2" />
      </filter>
    </defs>
    <!-- Clipboard Board -->
    <rect x="15" y="10" width="80" height="110" rx="6" fill="#1e293b" filter="url(#shadow-prod)" />
    
    <!-- Paper -->
    <rect x="22" y="20" width="66" height="90" fill="#f8fafc" />
    
    <!-- Clip -->
    <rect x="40" y="5" width="30" height="15" rx="3" fill="#94a3b8" />
    <rect x="40" y="5" width="30" height="5" rx="3" fill="#cbd5e1" /> <!-- Highlight -->
    <circle cx="55" cy="10" r="3" fill="#334155" />
    
    <!-- Tasks -->
    <!-- Task 1 -->
    <rect x="28" y="32" width="12" height="12" rx="3" fill="#22c55e" />
    <rect x="45" y="34" width="35" height="4" rx="2" fill="#94a3b8" />
    <rect x="45" y="40" width="20" height="4" rx="2" fill="#cbd5e1" />
    
    <!-- Task 2 -->
    <rect x="28" y="52" width="12" height="12" rx="3" fill="#3b82f6" />
    <rect x="45" y="54" width="30" height="4" rx="2" fill="#94a3b8" />
    <rect x="45" y="60" width="25" height="4" rx="2" fill="#cbd5e1" />
    
    <!-- Task 3 -->
    <rect x="28" y="72" width="12" height="12" rx="3" fill="#f59e0b" />
    <rect x="45" y="74" width="35" height="4" rx="2" fill="#94a3b8" />
    <rect x="45" y="80" width="15" height="4" rx="2" fill="#cbd5e1" />
    
    <!-- Floating Gear (3D look) -->
    <g transform="translate(95, 95)" filter="url(#shadow-prod)">
      <circle cx="0" cy="0" r="20" fill="#64748b" />
      <circle cx="0" cy="0" r="18" fill="#94a3b8" />
      <circle cx="0" cy="0" r="8" fill="#1e3a5f" />
      <circle cx="0" cy="0" r="9" fill="none" stroke="#cbd5e1" stroke-width="2" />
      <!-- Teeth -->
      <path d="M-3 -22 L3 -22 L4 -18 L-4 -18 Z" fill="#94a3b8" />
      <path d="M-3 22 L3 22 L4 18 L-4 18 Z" fill="#94a3b8" />
      <path d="M-22 -3 L-22 3 L-18 4 L-18 -4 Z" fill="#94a3b8" />
      <path d="M22 -3 L22 3 L18 4 L18 -4 Z" fill="#94a3b8" />
      <!-- Diagonal Teeth -->
      <path d="M-17 -13 L-13 -17 L-10 -14 L-14 -10 Z" fill="#94a3b8" />
      <path d="M17 13 L13 17 L10 14 L14 10 Z" fill="#94a3b8" />
      <path d="M-17 13 L-13 17 L-10 14 L-14 10 Z" fill="#94a3b8" />
      <path d="M17 -13 L13 -17 L10 -14 L14 -10 Z" fill="#94a3b8" />
    </g>
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 d-flex align-items-center text-white">
    <div class="rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; background: rgba(255,255,255,0.1);">
      <i class="fas fa-clipboard-list fs-3"></i>
    </div>
    <div>
      <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Produksi</h3>
      <p class="mb-0 fs-6" style="color: rgba(255,255,255,0.8);">Lihat pesanan dan progres pengerjaannya</p>
    </div>
  </div>
</div>

<div class="mb-4">
  <!-- Tab Navigasi -->
  <ul class="nav nav-pills custom-tabs" id="produksiTab" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $tab=='aktif' ? 'active' : '' ?>" id="tab-aktif" data-bs-toggle="pill" data-bs-target="#panel-aktif" type="button" role="tab">Order aktif <span class="tab-badge ms-1" id="countAktif">0</span></button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $tab=='semua' ? 'active' : '' ?>" id="tab-semua" data-bs-toggle="pill" data-bs-target="#panel-semua" type="button" role="tab">Semua order</button>
    </li>
  </ul>
</div>

<!-- Filter Bar Global -->
<div class="row g-2 mb-3">
  <div class="col-md-7">
    <input type="text" id="filterGlobal" class="form-control custom-search-input py-2" placeholder="Cari no. order / sekolah">
  </div>
  <div class="col-md-3">
    <select id="filterStatusGlobal" class="form-select custom-search-input py-2">
      <option value="">Semua status</option>
      <option value="Wait">Wait</option>
      <option value="Proses">Proses</option>
      <option value="Selesai">Selesai</option>
    </select>
  </div>
  <div class="col-md-2">
    <button class="btn btn-tampilkan w-100 py-2 fw-bold" id="btnFilterGlobal"><i class="fas fa-filter me-1"></i> Tampilkan</button>
  </div>
</div>

<!-- Action Bar (Multi-Select) -->
<div class="action-bar-card d-flex align-items-center justify-content-between shadow-sm">
  <div class="d-flex align-items-center">
    <input type="checkbox" class="custom-checkbox me-2" id="selectAllGlobal">
    <label for="selectAllGlobal" class="text-secondary mb-0" style="font-weight:500; cursor:pointer;">Pilih semua</label>
  </div>
  <div>
    <?php if ($role !== 'owner'): ?>
    <button class="pill-btn btn-selesai-terpilih me-2" id="btnSelesaiTerpilih" disabled>Selesai terpilih</button>
    <?php if ($role === 'administrator'): ?>
    <button class="pill-btn btn-hapus-terpilih me-2" id="btnHapusTerpilih" disabled>Hapus terpilih</button>
    <?php endif; ?>
    <button class="pill-btn btn-cetak-invoice" id="btnCetakInvoice" disabled>Buat/Cetak invoice</button>
    <?php endif; ?>
  </div>
</div>

<!-- Panels -->
<div class="tab-content">
  <!-- Panel Aktif -->
  <div class="tab-pane fade <?= $tab=='aktif' ? 'show active' : '' ?>" id="panel-aktif" role="tabpanel">
    <div id="produksi-aktif"></div>
    <div class="text-center mt-3" id="loader-aktif" style="display:none;">
      <div class="spinner-border text-primary" role="status"></div>
    </div>
  </div>

  <!-- Panel Semua -->
  <div class="tab-pane fade <?= $tab=='semua' ? 'show active' : '' ?>" id="panel-semua" role="tabpanel">
    <div id="produksi-semua"></div>
    <div class="text-center mt-3">
      <button class="btn btn-outline-primary" id="btnLoadMore" style="display:none;">Muat Lebih Banyak</button>
      <div id="loader-semua" class="mt-2" style="display:none;">
        <span class="spinner-border spinner-border-sm"></span>
      </div>
    </div>
  </div>
</div>

<!-- Modal Upload Foto -->
<div class="modal fade" id="modalUploadFoto" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Upload Foto</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="formUploadFoto" enctype="multipart/form-data">
          <input type="hidden" name="order_id" id="uploadOrderId">
          <div class="mb-3">
            <label class="form-label">Pilih Foto</label>
            <input type="file" name="foto" class="form-control" accept="image/*" required>
          </div>
          <button type="submit" class="btn btn-primary">Upload</button>
        </form>
        <div id="uploadStatus" class="mt-2"></div>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Variabel global
let pageAktif = 1;
let pageSemua = 1;
const limitAktif = 25;
const limitSemua = 10;
let pollingTimer = null;

// ==================== TAB AKTIF ====================
function loadAktif() {
  $('#loader-aktif').show();
  const params = {
    mode: 'aktif',
    page: pageAktif,
    limit: limitAktif,
    q: $('#filterGlobal').val(),
    status: $('#filterStatusGlobal').val()
  };
  $.get('api/get_produksi.php', params, function(data) {
    $('#produksi-aktif').html(data.html);
    $('#countAktif').text(data.total);
    $('#loader-aktif').hide();
    attachEvents();
    if(typeof updateMultiSelectState === 'function') updateMultiSelectState();
  }, 'json');
}

// ==================== TAB SEMUA ====================
function loadSemua(reset = true, targetPage = null) {
  if (reset) {
    pageSemua = targetPage !== null ? targetPage : 1;
    $('#produksi-semua').empty();
  }
  const params = {
    mode: 'semua',
    page: pageSemua,
    limit: limitSemua,
    q: $('#filterGlobal').val(),
    status: $('#filterStatusGlobal').val()
  };
  $('#loader-semua').show();
  $.get('api/get_produksi.php', params, function(data) {
    if (reset) {
      $('#produksi-semua').html(data.html);
    } else {
      $('#produksi-semua').append(data.html);
    }
    if (data.has_more) {
      $('#btnLoadMore').show();
    } else {
      $('#btnLoadMore').hide();
    }
    $('#loader-semua').hide();
    attachEvents();
    if(typeof updateMultiSelectState === 'function') updateMultiSelectState();
  }, 'json');
}

// Trigger Filter Global
$('#btnFilterGlobal').on('click', function(e) {
  e.preventDefault();
  if ($('#panel-aktif').hasClass('active')) {
    loadAktif();
  } else {
    loadSemua(true);
  }
});


function attachEvents() {
  // Update status
  $('.btn-update').off('click').on('click', function() {
    const orderId = $(this).data('order');
    const tahap = $(this).data('tahap');
    const statusBaru = $(this).data('status');
    if (confirm(`Ubah ${tahap} menjadi ${statusBaru}?`)) {
      $.post('api/update_status.php', { order_id: orderId, tahap: tahap, status: statusBaru }, function(res) {
        if (res.success) {
          loadAktif();
          if ($('#panel-semua').hasClass('active')) loadSemua(true);
        } else {
          alert('Gagal: ' + (res.message || 'Error'));
        }
      }, 'json');
    }
  });

  // Upload foto
  $('.btn-upload-foto').off('click').on('click', function() {
    $('#uploadOrderId').val($(this).data('order'));
    $('#uploadStatus').html('');
  });

  // Delete (admin only)
  $('.btn-delete').off('click').on('click', function() {
    const orderId = $(this).data('order');
    if (confirm('Yakin ingin menghapus order ini? Tindakan ini tidak dapat dibatalkan.')) {
      $.post('api/delete_order.php', { order_id: orderId }, function(res) {
        if (res.success) {
          loadAktif();
          if ($('#panel-semua').hasClass('active')) loadSemua(true);
        } else {
          alert('Gagal: ' + (res.message || 'Terjadi kesalahan'));
        }
      }, 'json');
    }
  });
}

// Upload foto handler
$('#formUploadFoto').on('submit', function(e) {
  e.preventDefault();
  var formData = new FormData(this);
  $.ajax({
    url: 'api/upload_foto.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,

    success: function(res) {
      if (typeof res === 'string') {
        try { res = JSON.parse(res); } catch(e) {
          $('#uploadStatus').html('<div class="alert alert-danger">Respon tidak valid</div>');
          return;
        }
      }
      if (res.success) {
        $('#uploadStatus').html('<div class="alert alert-success">Upload berhasil!</div>');
        loadAktif();
        if ($('#panel-semua').hasClass('active')) loadSemua(true);
        setTimeout(() => { $('#modalUploadFoto').modal('hide'); }, 1500);
      } else {
        $('#uploadStatus').html('<div class="alert alert-danger">Gagal: ' + (res.message || '') + '</div>');
      }
    }







  });
});

// Intercept Pagination Clicks
$(document).on('click', '.pagination a.page-link', function(e) {
  e.preventDefault();
  const url = new URL(this.href, window.location.origin);
  const p = url.searchParams.get('page');
  if (p) {
    loadSemua(true, parseInt(p));
  }
});

// Filter semua
$('#btnFilterAll').on('click', function() { loadSemua(true); });
$('#filterNoAll, #filterSekolahAll').on('keypress', function(e) {
  if (e.which === 13) loadSemua(true);
});
$('#filterStatusAll').on('change', function() { loadSemua(true); });

// Tab events
$('button[data-bs-toggle="pill"]').on('shown.bs.tab', function(e) {
  if (e.target.id === 'tab-aktif') {
    startPolling();
  } else {
    stopPolling();
    if ($('#produksi-semua').is(':empty')) loadSemua(true);
  }
});

// Polling
function startPolling() {
  loadAktif();
  pollingTimer = setInterval(loadAktif, 10000);
}
function stopPolling() {
  clearInterval(pollingTimer);
}

// Hentikan polling jika tab tidak aktif
document.addEventListener('visibilitychange', function() {
  if (document.hidden) {
    stopPolling();
  } else {
    if ($('#tab-aktif').hasClass('active')) startPolling();
  }
});

// Initial
if ($('#tab-aktif').hasClass('active')) startPolling();
else loadSemua(true);

// ==================== MULTI-SELECT LOGIC ====================

// Fungsi utilitas untuk update state UI
function updateMultiSelectState() {
  const total = $('.tab-pane.active .order-checkbox').length;
  const checked = $('.tab-pane.active .order-checkbox:checked').length;
  
  // Bug 2: Sinkronisasi Select All
  $('#selectAllGlobal').prop('checked', total > 0 && total === checked);
  
  // Bug 3: Disabled State Tombol (Hapus dan Selesai biasa)
  $('#btnSelesaiTerpilih, #btnHapusTerpilih').prop('disabled', checked === 0);
  
  // Cetak Invoice hanya aktif jika minimal 1 dipilih DAN semua yang dipilih berstatus 'Selesai'
  let allSelesai = true;
  if (checked === 0) {
      allSelesai = false;
  } else {
      $('.tab-pane.active .order-checkbox:checked').each(function() {
          if ($(this).data('status') !== 'Selesai') {
              allSelesai = false;
          }
      });
  }
  $('#btnCetakInvoice').prop('disabled', !allSelesai);
  
  // Bug 1: Pause Auto Refresh
  if ($('#tab-aktif').hasClass('active')) {
    if (checked > 0) {
      stopPolling(); // Hentikan auto-refresh jika ada yang dicentang
    } else {
      // Resume polling tanpa immediate load agar pengalaman mulus
      stopPolling();
      pollingTimer = setInterval(loadAktif, 10000);
    }
  }
}

$('#selectAllGlobal').on('change', function() {
  const isChecked = $(this).is(':checked');
  $('.tab-pane.active .order-checkbox').prop('checked', isChecked);
  updateMultiSelectState();
});

$(document).on('change', '.order-checkbox', function() {
  updateMultiSelectState();
});

$('button[data-bs-toggle="pill"]').on('shown.bs.tab', function(e) {
  $('#selectAllGlobal').prop('checked', false);
  $('.order-checkbox').prop('checked', false);
  updateMultiSelectState();
});

// Bug 4: Lock UI selama proses
function lockUI(btn, text) {
  $(btn).data('original-html', $(btn).html());
  $(btn).html(`<span class="spinner-border spinner-border-sm"></span> ${text}`);
  $('#btnSelesaiTerpilih, #btnHapusTerpilih, #btnCetakInvoice').prop('disabled', true);
  $('.order-checkbox, #selectAllGlobal').prop('disabled', true);
}

function unlockUI(btn) {
  $(btn).html($(btn).data('original-html'));
  $('.order-checkbox, #selectAllGlobal').prop('disabled', false);
  updateMultiSelectState();
}

// Bug 5: Helper promise agar .when() menunggu seluruh request tanpa terputus error satu pun
function reflectPromise(promise) {
  return promise.then(
    v => ({ status: 'fulfilled', value: v }),
    e => ({ status: 'rejected', reason: e })
  );
}

$('#btnHapusTerpilih').on('click', function() {
  let checked = $('.tab-pane.active .order-checkbox:checked');
  if (checked.length === 0) return;
  if (!confirm(`Apakah Anda yakin ingin menghapus ${checked.length} data?`)) return;

  lockUI(this, 'Memproses...');

  let promises = [];
  checked.each(function() {
    promises.push(reflectPromise($.post('api/delete_order.php', { order_id: $(this).val() })));
  });

  $.when.apply($, promises).then(function() {
    $('#selectAllGlobal').prop('checked', false);
    loadAktif();
    if ($('#panel-semua').hasClass('active')) loadSemua(true);
    unlockUI('#btnHapusTerpilih');
  });
});

$('#btnSelesaiTerpilih').on('click', function() {
  let checked = $('.tab-pane.active .order-checkbox:checked');
  if (checked.length === 0) return;
  if (!confirm(`Apakah Anda yakin ingin menyelesaikan ${checked.length} data?`)) return;

  lockUI(this, 'Memproses...');

  let promises = [];
  checked.each(function() {
    let orderId = $(this).val();
    let card = $(this).closest('.order-card');
    
    let targetBtn = card.find('.btn-update[data-status="Selesai"]').filter(function() {
        return $(this).closest('.col-6').find('.badge').text().trim() === 'Proses';
    }).first();
    
    if (targetBtn.length === 0) {
        targetBtn = card.find('.btn-update[data-status="Selesai"]').first();
    }
    
    if (targetBtn.length > 0) {
        let tahap = targetBtn.data('tahap');
        promises.push(reflectPromise($.post('api/update_status.php', { order_id: orderId, tahap: tahap, status: 'Selesai' })));
    }
  });

  if (promises.length > 0) {
    $.when.apply($, promises).then(function() {
      $('#selectAllGlobal').prop('checked', false);
      loadAktif();
      if ($('#panel-semua').hasClass('active')) loadSemua(true);
      unlockUI('#btnSelesaiTerpilih');
    });
  } else {
    alert('Tidak ada aksi Selesai yang bisa dijalankan pada data terpilih.');
    unlockUI('#btnSelesaiTerpilih');
  }
});

$('#btnCetakInvoice').on('click', function() {
  let checked = $('.tab-pane.active .order-checkbox:checked');
  if (checked.length === 0) return;
  
  if (!confirm(`Apakah Anda yakin ingin mencetak invoice untuk ${checked.length} order yang dipilih?`)) return;

  // Create a dynamic form and submit it to buat_invoice.php
  let form = $('<form>', {
      'action': 'buat_invoice.php',
      'method': 'POST'
  });

  checked.each(function() {
      form.append($('<input>', {
          'type': 'hidden',
          'name': 'ids[]',
          'value': $(this).val()
      }));
  });

  $('body').append(form);
  form.submit();
});

</script>