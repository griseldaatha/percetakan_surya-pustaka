<?php
require_once 'includes/auth.php';
requireRole(['administrator', 'operator', 'sales']);

$id = isset($_GET['id']) ? $conn->real_escape_string($_GET['id']) : '';
if (empty($id)) {
    header('Location: produksi.php');
    exit;
}

// Ambil data order
$stmt = $conn->prepare("SELECT o.*, p.nama_produk, s.nama AS nama_sekolah, s.alamat
                        FROM orders o
                        JOIN master_produk p ON o.produk_id = p.produk_id
                        JOIN master_sekolah s ON o.sekolah_id = s.sekolah_id
                        WHERE o.order_id = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
    echo "<script>alert('Order tidak ditemukan.'); window.location.href='produksi.php';</script>";
    exit;
}
$order = $res->fetch_assoc();

// Cek IDOR untuk Sales: Sales hanya boleh mengedit order miliknya sendiri
if ($role == 'sales' && trim(strtolower($order['sales_by'])) !== trim(strtolower($_SESSION['nama']))) {
    echo "<script>alert('Akses Ditolak: Anda hanya diizinkan mengedit order yang Anda buat sendiri.'); window.location.href='laporan.php';</script>";
    exit;
}

// Cek apakah invoice sudah terbit
$cek_inv = $conn->query("SELECT invoice_id FROM invoices WHERE order_id = '$id'");
if ($cek_inv->num_rows > 0) {
    $_SESSION['error'] = "Order ini sudah memiliki invoice tercetak. Dokumen ini telah dikunci permanen secara finansial dan tidak dapat diedit lagi.";
    header('Location: histori.php');
    exit;
}

// Proses update
if (isset($_POST['update'])) {
    $tanggal = $_POST['tanggal'];
    $produk = $conn->real_escape_string($_POST['produk']);
    $sekolah = $conn->real_escape_string($_POST['sekolah']);
    $kelas = $_POST['kelas'];
    $tahun = $_POST['tahun'];
    $sales = $_POST['sales'];
    $jumlah = (int)$_POST['jumlah'];
    $keterangan = $_POST['keterangan'];
    $variasi = $_POST['variasi'];

    // Ambil tim dari produk baru
    $tim = $conn->query("SELECT tim FROM master_produk WHERE produk_id = '$produk'")->fetch_assoc()['tim'];

    $stmt = $conn->prepare("UPDATE orders SET 
        tanggal = ?, produk_id = ?, sekolah_id = ?, kelas_mapel = ?, tahun_ajaran = ?,
        sales_by = ?, jumlah = ?, keterangan = ?, variasi = ?, tim = ?
        WHERE order_id = ?");
    $stmt->bind_param("ssssssissss", $tanggal, $produk, $sekolah, $kelas, $tahun, $sales, $jumlah, $keterangan, $variasi, $tim, $id);


    if ($stmt->execute()) {
        logAktivitas($conn, $user_id, $role, "Mengedit order", $order['order_id']);
        echo "<script>alert('Order berhasil diupdate!'); window.location.href='produksi.php';</script>";
        exit;
    } else {
        $error = "Gagal update: " . $conn->error;
    }
}

// Validasi akses berdasarkan tim
$tim_order = $conn->query("SELECT p.tim FROM orders o JOIN master_produk p ON o.produk_id = p.produk_id WHERE o.order_id = '$id'")->fetch_assoc()['tim'];
if ($_SESSION['tim'] != 'Semua' && $tim_order != $_SESSION['tim'] && $tim_order != 'Semua') {
    echo "<script>alert('Anda tidak berhak mengedit order ini.'); window.location.href='produksi.php';</script>";
    exit;
}

$title = 'Edit Order';
require_once 'includes/header.php';

// Ambil data dropdown
$produk_list = $conn->query("SELECT produk_id, nama_produk FROM master_produk WHERE aktif=1 ORDER BY nama_produk ASC");
$sekolah_list = $conn->query("SELECT sekolah_id, nama FROM master_sekolah WHERE aktif=1 ORDER BY nama ASC");

// Variasi yang sudah dipilih, kita parse untuk ditampilkan
$variasi_arr = [];
if (!empty($order['variasi'])) {
    $pairs = explode(';', $order['variasi']);
    foreach ($pairs as $pair) {
        $kv = explode(':', $pair, 2);
        if (count($kv) == 2) {
            $variasi_arr[trim($kv[0])] = trim($kv[1]);
        }
    }
}
?>

<h4 class="mb-4"><i class="fas fa-edit me-2"></i>Edit Order <?= htmlspecialchars($order['order_id']) ?></h4>

<?php if (isset($error)): ?>
  <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <form method="POST" id="formEdit">
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Nomor Order</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($order['order_id']) ?>" readonly>
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Tanggal</label>
          <input type="date" name="tanggal" class="form-control" value="<?= $order['tanggal'] ?>" required>
        </div>

        <div class="col-md-4 mb-3">
          <label class="form-label">Sales By</label>
          <input type="text" name="sales" class="form-control" value="<?= htmlspecialchars($order['sales_by']) ?>" required>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Produk</label>
          <select name="produk" id="produkSelect" class="form-select" required>
            <?php while($p = $produk_list->fetch_assoc()): ?>
              <option value="<?= $p['produk_id'] ?>" <?= $p['produk_id'] == $order['produk_id'] ? 'selected' : '' ?>><?= $p['nama_produk'] ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Sekolah</label>
          <select name="sekolah" class="form-select" required>
            <?php while($s = $sekolah_list->fetch_assoc()): ?>
              <option value="<?= $s['sekolah_id'] ?>" <?= $s['sekolah_id'] == $order['sekolah_id'] ? 'selected' : '' ?>><?= $s['nama'] ?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>

      <!-- Variasi Container -->
      <div id="variasiContainer" class="row mb-3"></div>

      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Kelas / Mapel</label>
          <input type="text" name="kelas" class="form-control" value="<?= htmlspecialchars($order['kelas_mapel']) ?>" required>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Tahun Ajaran</label>
          <input type="text" name="tahun" class="form-control" value="<?= htmlspecialchars($order['tahun_ajaran']) ?>" required>
        </div>
      </div>
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Jumlah</label>
          <input type="number" name="jumlah" class="form-control" value="<?= $order['jumlah'] ?>" min="1" required>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Keterangan</label>
        <textarea name="keterangan" class="form-control" rows="2"><?= htmlspecialchars($order['keterangan']) ?></textarea>
      </div>
      <input type="hidden" name="variasi" id="variasiHidden" value="<?= htmlspecialchars($order['variasi']) ?>">
      <button type="submit" name="update" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
      <a href="produksi.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Data variasi yang sudah dipilih (dari PHP)
const existingVariasi = <?= json_encode($variasi_arr) ?>;

// Load variasi untuk produk yang sedang dipilih
function loadVariasi(produkId, existing = {}) {
    if (!produkId) {
        $('#variasiContainer').html('');
        return;
    }
    $.get('api/get_variasi_json.php', { produk_id: produkId }, function(variasi) {
        let html = '';
        if (Array.isArray(variasi) && variasi.length > 0) {
            html += '<div class="col-12"><h6 class="text-primary">Spesifikasi / Variasi</h6></div>';
            variasi.forEach(function(v) {
                const currentValue = existing[v.nama_variasi] || '';
                html += '<div class="col-md-6 mb-3">';
                html += '<label class="form-label">' + v.nama_variasi + '</label>';
                if (v.opsi && v.opsi.trim() !== '') {
                    const options = v.opsi.split(';');
                    html += '<select class="form-select variasi-item" data-nama="' + v.nama_variasi + '">';
                    html += '<option value="">-- Pilih --</option>';
                    options.forEach(function(opt) {
                        const trimmed = opt.trim();
                        if (trimmed) {
                            const selected = (trimmed === currentValue) ? ' selected' : '';
                            html += '<option value="' + trimmed + '"' + selected + '>' + trimmed + '</option>';
                        }
                    });
                    html += '</select>';
                } else {
                    html += '<input type="text" class="form-control variasi-item" data-nama="' + v.nama_variasi + '" value="' + currentValue + '" placeholder="Isi ' + v.nama_variasi + '">';
                }
                html += '</div>';
            });
        }
        $('#variasiContainer').html(html);
    });
}

// Saat halaman dimuat, load variasi produk yang sedang dipilih
$(function() {
    const selectedProduk = $('#produkSelect').val();
    loadVariasi(selectedProduk, existingVariasi);

    $('#produkSelect').on('change', function() {
        loadVariasi($(this).val(), {}); // reset existing karena ganti produk
    });

    // Kumpulkan variasi sebelum submit
    $('#formEdit').on('submit', function() {
        let hasil = [];
        $('.variasi-item').each(function() {
            const nama = $(this).data('nama');
            const nilai = $(this).val();
            if (nilai && nilai.trim() !== '') hasil.push(nama + ':' + nilai.trim());
        });
        $('#variasiHidden').val(hasil.join('; '));
    });
});
</script>