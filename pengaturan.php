<?php
require_once 'includes/auth.php';
requireRole(['administrator']);

$title = 'Pengaturan Sistem';
require_once 'includes/header.php';

// Ambil data pengaturan saat ini
$settings = [];
$res = $conn->query("SELECT `key`, `value` FROM pengaturan");
while ($row = $res->fetch_assoc()) {
    $settings[$row['key']] = $row['value'];
}

// Proses penyimpanan
if (isset($_POST['simpan'])) {
    $nama_perusahaan = $_POST['nama_perusahaan'];
    $alamat = $_POST['alamat'];
    $auto_logout = (int)$_POST['auto_logout_menit'];
    $hari_kerja = (int)($_POST['hari_kerja_per_bulan'] ?? 26);
    $jam_kerja = (int)($_POST['jam_kerja_per_hari'] ?? 8);

    // Update atau insert
    $stmt = $conn->prepare("INSERT INTO pengaturan (`key`, `value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=?");
    $keys = ['nama_perusahaan', 'alamat', 'auto_logout_menit', 'hari_kerja_per_bulan', 'jam_kerja_per_hari'];
    $vals = [$nama_perusahaan, $alamat, $auto_logout, $hari_kerja, $jam_kerja];

    $success = true;
    foreach ($keys as $i => $k) {
        $v = $vals[$i];
        $stmt->bind_param("sss", $k, $v, $v);
        if (!$stmt->execute()) $success = false;
    }

    logAktivitas($conn, $user_id, $role, "Mengubah pengaturan sistem");
    $msg = $success ? "Pengaturan berhasil disimpan!" : "Gagal menyimpan pengaturan.";
    $msg_type = $success ? "success" : "danger";

    // Refresh data
    $res = $conn->query("SELECT `key`, `value` FROM pengaturan");
    $settings = [];
    while ($row = $res->fetch_assoc()) {
        $settings[$row['key']] = $row['value'];
    }

    echo "<div class='alert alert-$msg_type alert-dismissible fade show' role='alert'>
            $msg
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}
?>

<h4 class="mb-4"><i class="fas fa-cog me-2"></i>Pengaturan Sistem</h4>

<div class="row justify-content-center">
  <div class="col-lg-9 col-xl-8">
    <form method="POST">
      
      <!-- Pengaturan Umum -->
      <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
          <h5 class="fw-bold text-primary mb-0"><i class="fas fa-building me-2"></i>Pengaturan Umum</h5>
        </div>
        <div class="card-body p-4">
          <div class="row g-4">
            <div class="col-md-6">
              <label class="form-label fw-semibold text-secondary">Nama Perusahaan</label>
              <input type="text" name="nama_perusahaan" class="form-control bg-light border-0" style="padding: 12px 15px; border-radius: 8px;"
                     value="<?= htmlspecialchars($settings['nama_perusahaan'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold text-secondary">Auto Logout (menit)</label>
              <input type="number" name="auto_logout_menit" class="form-control bg-light border-0" style="padding: 12px 15px; border-radius: 8px;"
                     value="<?= htmlspecialchars($settings['auto_logout_menit'] ?? '30') ?>" 
                     min="1" required>
              <small class="text-muted d-block mt-1" style="font-size: 0.8rem;">Sesi berakhir jika tidak ada aktivitas.</small>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold text-secondary">Alamat Lengkap</label>
              <textarea name="alamat" class="form-control bg-light border-0" rows="2" style="padding: 12px 15px; border-radius: 8px;"><?= htmlspecialchars($settings['alamat'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Action Area -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-5 gap-3">
        <small class="text-muted order-2 order-md-1">
          <i class="fas fa-info-circle me-1 text-info"></i> Perubahan auto logout berlaku pada sesi berikutnya.
        </small>
        <button type="submit" name="simpan" class="btn btn-primary px-5 py-2 shadow-sm order-1 order-md-2" style="border-radius: 8px; font-weight: 500;">
          <i class="fas fa-save me-2"></i>Simpan Pengaturan
        </button>
      </div>

    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>