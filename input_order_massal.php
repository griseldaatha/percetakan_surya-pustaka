<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'sales']);

$role       = $_SESSION['role'] ?? '';
$user_id    = $_SESSION['user_id'] ?? 0;
$tim_user   = $_SESSION['tim'] ?? 'Semua';

$check = $conn->query("SHOW COLUMNS FROM orders LIKE 'variasi'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN variasi TEXT AFTER keterangan");
}

$title = 'Input Order Massal';
require_once 'includes/header.php';

if (in_array($role, ['administrator', 'operator'])) {
    if ($tim_user == 'Semua') {
        $produk_list = $conn->query("SELECT id, nama_produk, kategori_produk, harga_default FROM master_produk WHERE aktif=1 ORDER BY nama_produk ASC");
    } else {
        $produk_list = $conn->query("SELECT id, nama_produk, kategori_produk, harga_default FROM master_produk WHERE aktif=1 AND (tim = 'Semua' OR tim = '$tim_user') ORDER BY nama_produk ASC");
    }
} else {
    $produk_list = $conn->query("SELECT id, nama_produk, kategori_produk, harga_default FROM master_produk WHERE aktif=1 ORDER BY nama_produk ASC");
}
$sekolah_list = $conn->query("SELECT id, nama FROM master_sekolah WHERE aktif=1 ORDER BY nama ASC");

if (isset($_POST['simpan_massal'])) {
    $tanggal    = $_POST['tanggal'];
    $sales      = trim($_POST['sales'] ?? '');
    $sekolah    = (int)$_POST['sekolah'];
    $produk_arr = $_POST['produk'] ?? [];
    $kelas_arr  = $_POST['kelas'] ?? [];
    $tahun_arr  = $_POST['tahun'] ?? [];
    $jumlah_arr = $_POST['jumlah'] ?? [];
    $harga_arr  = $_POST['harga_satuan'] ?? [];
    $ket_arr    = $_POST['keterangan'] ?? [];
    $var_arr    = $_POST['variasi'] ?? [];

    $conn->begin_transaction();
    $errors = [];
    $success_count = 0;
    $generated_orders = [];

    if (!function_exists('getKategoriRule')) {
        function getKategoriRule($kategori) {
            $kat = strtolower(trim($kategori ?? ''));
            if ($kat === 'administrasi') return ['kelas' => false, 'tahun' => true];
            if ($kat === 'umum') return ['kelas' => false, 'tahun' => false];
            return ['kelas' => true, 'tahun' => true];
        }
    }

    for ($i = 0; $i < count($produk_arr); $i++) {
        $produk     = (int)$produk_arr[$i];
        $kelas      = trim($kelas_arr[$i] ?? '');
        $tahun      = trim($tahun_arr[$i] ?? '');
        $jumlah     = (int)$jumlah_arr[$i];
        $harga      = (float)$harga_arr[$i];
        $keterangan = trim($ket_arr[$i] ?? '');
        $variasi    = trim($var_arr[$i] ?? '');

        if (empty($produk) || $jumlah < 1) {
            continue;
        }
        
        $res_tim = $conn->query("SELECT tim, kategori_produk FROM master_produk WHERE id = $produk");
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
        echo "<script>alert('$success_count order berhasil dibuat!'); window.location.href='produksi.php';</script>";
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
</style>

<h4 class="mb-4"><i class="fas fa-layer-group me-2"></i>Input Order Massal</h4>
<p class="text-muted small mb-4"><i class="fas fa-info-circle me-1"></i> Nomor Order akan dibuat otomatis saat data disimpan. Field bertanda (*) wajib diisi.</p>

<?php if (isset($error) && $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="POST" id="formMassal">
      <div class="row mb-3">
        <div class="col-md-3">
          <label class="form-label">Tanggal</label>
          <input type="date" name="tanggal" id="m_tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Sales By <span class="text-danger">*</span></label>
          <input type="text" name="sales" id="m_sales" class="form-control" placeholder="Nama sales" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Sekolah <span class="text-danger">*</span></label>
          <div class="position-relative">
            <input type="text" id="sekolah_nama" class="form-control req-field" autocomplete="off" placeholder="Cari sekolah..." required>
            <input type="hidden" name="sekolah" id="sekolah_id" required>
            <ul id="sekolah_suggestions" class="list-group position-absolute w-100 shadow" style="display:none; z-index: 1000; max-height: 200px; overflow-y: auto;"></ul>
            <div class="err-msg"></div>
          </div>
        </div>
      </div>

      <div class="table-responsive mb-3" style="overflow-x: visible;">
        <table class="table table-bordered align-middle" id="tabelMassal">
          <thead class="table-light">
            <tr>
              <th style="width:20%">Produk</th>
              <th style="width:15%">Variasi</th>
              <th style="width:10%">Jumlah</th>
              <th style="width:12%">Harga/Total</th>
              <th style="width:12%">Kelas/Mapel</th>
              <th style="width:10%">Tahun</th>
              <th style="width:12%">Ket.</th>
              <th style="width:9%">Aksi</th>
            </tr>
          </thead>
          <tbody id="bodyMassal">          </tbody>
        </table>
      </div>
      <button type="button" id="btnTambahBaris" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-plus"></i> Tambah Baris</button>
      
      <div id="ringkasanMassal" class="alert alert-info" style="display:none;"></div>
      
      <div>
        <button type="submit" name="simpan_massal" id="btnSimpanMassal" class="btn btn-primary"><i class="fas fa-save"></i> <span>Simpan Semua</span></button>
        <button type="button" id="btnResetMassal" class="btn btn-warning text-dark"><i class="fas fa-undo"></i> Reset Form</button>
        <a href="<?= ($role == 'sales') ? 'laporan.php' : 'dashboard.php' ?>" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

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

const produkOptions = `<?php
  $options = '<option value="" data-harga="0" data-kategori="">-- Produk --</option>';
  $produk_list->data_seek(0);
  while($p = $produk_list->fetch_assoc()) {
      $options .= '<option value="'.$p['id'].'" data-harga="'.$p['harga_default'].'" data-kategori="'.htmlspecialchars($p['kategori_produk']).'">'.htmlspecialchars($p['nama_produk']).'</option>';
  }
  echo $options;
?>`;

let barisCount = 0;

function tambahBarisMassal() {
    barisCount++;
    let prevTahun = '';
    let prevKelas = '';
    if (barisCount > 1) {
        prevTahun = $('#bodyMassal tr:last').find('.m-tahun').val() || '';
        prevKelas = $('#bodyMassal tr:last').find('input[name="kelas[]"]').val() || '';
    }

    let tr = `<tr id="baris_${barisCount}">
        <td>
            <select name="produk[]" class="form-select form-select-sm m-produk req-field" required>${produkOptions}</select>
        </td>
        <td class="m-variasi-container"></td>
        <td>
            <input type="number" name="jumlah[]" class="form-control form-control-sm m-jumlah req-field" placeholder="Jml" min="1" required>
        </td>
        <td>
            <input type="number" name="harga_satuan[]" class="form-control form-control-sm m-harga bg-light" readonly tabindex="-1" style="cursor:not-allowed;" required>
            <div class="currency-preview m-total mt-1">Rp0</div>
        </td>
        <td>
            <input type="text" name="kelas[]" class="form-control form-control-sm m-kelas js-enter" placeholder="Contoh: VII A" value="${prevKelas}" required>
            <div class="err-msg"></div>
        </td>
        <td>
            <input type="text" name="tahun[]" class="form-control form-control-sm m-tahun js-enter" placeholder="24/25" value="${prevTahun}" required>
            <div class="err-msg"></div>
        </td>
        <td><input type="text" name="keterangan[]" class="form-control form-control-sm m-ket js-enter" placeholder="Catatan"></td>
        <td class="text-nowrap text-center">
            <button type="button" class="btn btn-sm btn-info btn-dup" title="Duplicate"><i class="fas fa-copy"></i></button>
            <button type="button" class="btn btn-sm btn-danger btn-hapus-baris"><i class="fas fa-times"></i></button>
        </td>
    </tr>`;
    $('#bodyMassal').append(tr);
    $(`#baris_${barisCount} .m-produk`).focus();
}

$(document).ready(function() {
    
    $('#bodyMassal').on('click', '.btn-hapus-baris', function() {
        $(this).closest('tr').remove();
        barisCount--;
        updateRingkasanMassal();
    });

    $('#btnTambahBaris').click(tambahBarisMassal);
    
    $('#btnResetMassal').on('click', function() {
        $('#formMassal')[0].reset();
        $('#bodyMassal').html('');
        barisCount = 0;
        tambahBarisMassal();
        updateRingkasanMassal();
    });

    // Duplicate Baris
    $('#bodyMassal').on('click', '.btn-dup', function() {
        const row = $(this).closest('tr');
        const clone = row.clone();
        barisCount++;
        clone.attr('id', `baris_${barisCount}`);
        
        // Reset id data row
        clone.find('.m-produk').attr('data-row', barisCount);
        
        // Salin values
        clone.find('.m-produk').val(row.find('.m-produk').val());
        clone.find('.m-jumlah').val(row.find('.m-jumlah').val());
        clone.find('.m-harga').val(row.find('.m-harga').val());
        clone.find('input[name="kelas[]"]').val(row.find('input[name="kelas[]"]').val());
        clone.find('input[name="tahun[]"]').val(row.find('input[name="tahun[]"]').val());
        clone.find('input[name="keterangan[]"]').val(row.find('input[name="keterangan[]"]').val());
        
        row.after(clone);
        row.find('.m-jumlah').trigger('change');
        updateRingkasanMassal();
    });
    
    const updateRingkasanMassal = () => {
        let countBaris = $('#bodyMassal tr').length;
        let totalItems = 0;
        let grandTotal = 0;
        
        $('#bodyMassal tr').each(function() {
            let jml = parseInt($(this).find('.m-jumlah').val()) || 0;
            let hrg = parseFloat($(this).find('.m-harga').val()) || 0;
            totalItems += jml;
            grandTotal += (hrg * jml);
            
            // Highlight baris belum lengkap (produk belum dipilih)
            let isProdEmpty = !$(this).find('.m-produk').val();
            if(isProdEmpty) {
                $(this).addClass('table-danger');
            } else {
                $(this).removeClass('table-danger');
            }
        });
        
        if (countBaris > 0) {
            $('#ringkasanMassal').html(`<strong>Ringkasan</strong><br>Jumlah baris: ${countBaris}<br>Total item: ${totalItems.toLocaleString('id-ID')}<br>Estimasi nilai: ${formatRupiah(grandTotal)}`).show();
        } else {
            $('#ringkasanMassal').hide();
        }
    };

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

    // Auto Harga & Load Variasi
    $('#bodyMassal').on('change', '.m-produk', function() {
        const row = $(this).closest('tr');
        const produkId = $(this).val();
        const option = this.options[this.selectedIndex];
        let harga = option.getAttribute('data-harga') || 0;
        let kategoriRaw = option.getAttribute('data-kategori') || '';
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
                    html += `<small class="fw-bold d-block mt-1">${v.nama_variasi}</small>`;
                    if (v.opsi) {
                        const opts = v.opsi.split(';');
                        html += `<select class="form-select form-select-sm variasi-item js-enter" data-nama="${v.nama_variasi}">`;
                        html += `<option value="">-- Pilih --</option>`;
                        opts.forEach(o => { const t = o.trim(); if(t) html += `<option value="${t}">${t}</option>`; });
                        html += `</select>`;
                    } else {
                        html += `<input type="text" class="form-control form-control-sm variasi-item js-enter" data-nama="${v.nama_variasi}" placeholder="${v.nama_variasi}">`;
                    }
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
