<?php
require_once 'includes/auth.php';
requireRole(['administrator']);

$tim_user = $_SESSION['tim'] ?? 'Semua';
$title = 'Manajemen User';
require_once 'includes/header.php';

// Proses Tambah User
if (isset($_POST['tambah_user'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $nama = $_POST['nama_lengkap'];
    $role_baru = $_POST['role'];
    $tim_baru = $_POST['tim'] ?? 'Semua';

    // Admin tim hanya bisa membuat user dengan tim yang sama
    if ($tim_user != 'Semua' && $role_baru != 'sales' && $tim_baru != $tim_user) {
        $msg = "Anda hanya dapat membuat user dengan tim Anda sendiri.";
        $msg_type = "danger";
    } else {
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $msg = "Username sudah digunakan!";
            $msg_type = "danger";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();
            try {
                $res_code = $conn->query("SELECT MAX(CAST(SUBSTRING(user_id, 4) AS UNSIGNED)) as max_id FROM users");
                $last_num = 0;
                if ($res_code->num_rows > 0) {
                    $last_num = (int)$res_code->fetch_assoc()['max_id'];
                }
                $new_user_id = 'USR' . ($last_num + 1);
                
                $stmt = $conn->prepare("INSERT INTO users (user_id, username, password, nama_lengkap, role, tim) VALUES (?,?,?,?,?,?)");
                $stmt->bind_param("ssssss", $new_user_id, $username, $hashed, $nama, $role_baru, $tim_baru);
                $stmt->execute();
                $conn->commit();
                
                logAktivitas($conn, $user_id, $role, "Menambah user baru: $username");
                $msg = "User berhasil ditambahkan!";
                $msg_type = "success";
            } catch (Exception $e) {
                $conn->rollback();
                $msg = "Gagal menambah user: " . $e->getMessage();
                $msg_type = "danger";
            }
        }
    }
    echo "<script>alert('$msg'); window.location.href='user.php';</script>";
    exit;
}

// Proses Edit User (nama, role, tim, status)
if (isset($_POST['edit_user'])) {
    $edit_id = $_POST['edit_id'];
    $nama = $_POST['nama_lengkap'];
    $role_baru = $_POST['role'];
    $tim_baru = $_POST['tim'] ?? 'Semua';
    $aktif = (int)$_POST['aktif'];

    // Cek apakah admin tim berhak mengedit user ini
    $user_edit = $conn->query("SELECT tim, role FROM users WHERE user_id = '$edit_id'")->fetch_assoc();
    if ($tim_user != 'Semua' && $user_edit['role'] != 'sales' && $user_edit['tim'] != $tim_user) {
        $msg = "Anda tidak berhak mengedit user ini.";
        $msg_type = "danger";
    } elseif ($tim_user != 'Semua' && $role_baru != 'sales' && $tim_baru != $tim_user) {
        $msg = "Anda hanya dapat mengatur tim sesuai tim Anda.";
        $msg_type = "danger";
    } else {
        $stmt = $conn->prepare("UPDATE users SET nama_lengkap=?, role=?, tim=?, aktif=? WHERE user_id=?");
        $stmt->bind_param("sssis", $nama, $role_baru, $tim_baru, $aktif, $edit_id);
        if ($stmt->execute()) {
            logAktivitas($conn, $user_id, $role, "Mengedit user ID $edit_id");
            $msg = "User berhasil diupdate!";
            $msg_type = "success";
        } else {
            $msg = "Gagal mengupdate user.";
            $msg_type = "danger";
        }
    }
    echo "<script>alert('$msg'); window.location.href='user.php';</script>";
    exit;
}

// Proses Reset Password (admin bisa reset, admin tim hanya untuk user di timnya)
if (isset($_POST['reset_password'])) {
    $reset_id = $_POST['reset_id'];
    $new_pass = $_POST['new_password'];

    $user_reset = $conn->query("SELECT tim, role FROM users WHERE user_id = '$reset_id'")->fetch_assoc();
    if ($tim_user != 'Semua' && $user_reset['role'] != 'sales' && $user_reset['tim'] != $tim_user) {
        $msg = "Anda tidak berhak mereset password user ini.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
        $stmt->bind_param("ss", $hashed, $reset_id);
        $stmt->execute();
        logAktivitas($conn, $user_id, $role, "Reset password user ID $reset_id");
        $msg = "Password berhasil direset!";
    }
    echo "<script>alert('$msg'); window.location.href='user.php';</script>";
    exit;
}

// Query data user dengan filter tim untuk admin tim (hanya role operasional, sembunyikan role 'user')
$where = "role != 'user'";
if ($tim_user != 'Semua') {
    // Admin tim hanya lihat user dengan tim yang sama, atau sales
    $where .= " AND (tim = '$tim_user' OR role = 'sales')";
}

$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$total = $conn->query("SELECT COUNT(*) AS total FROM users WHERE $where")->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($total / $limit));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

$users = $conn->query("SELECT user_id, username, nama_lengkap, role, tim, aktif FROM users WHERE $where ORDER BY aktif DESC, username ASC LIMIT $limit OFFSET $offset");
?>

<div class="card border-0 mb-4 position-relative overflow-hidden" style="background: #1e3a5f; border-radius: 12px; box-shadow: 0 4px 15px rgba(30, 58, 95, 0.15);">
  <!-- Realistic Users Cards -->
  <svg class="position-absolute bottom-0" style="right: 5%; opacity: 0.95;" width="200" height="100%" viewBox="-10 -10 160 120" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet">
    <defs>
      <filter id="shadow" x="-20%" y="-20%" width="140%" height="140%">
        <feDropShadow dx="2" dy="5" stdDeviation="4" flood-opacity="0.15" />
      </filter>
    </defs>

    <!-- Left Card (Operator - Green) -->
    <g transform="translate(15, 30) rotate(-12)" filter="url(#shadow)">
      <rect x="0" y="0" width="50" height="70" rx="6" fill="#f8fafc" />
      <path d="M0 6 Q0 0 6 0 L44 0 Q50 0 50 6 L50 20 L0 20 Z" fill="#22c55e" />
      <circle cx="25" cy="35" r="9" fill="#e2e8f0" />
      <circle cx="25" cy="31" r="4" fill="#94a3b8" />
      <path d="M15 42 Q25 32 35 42 Z" fill="#94a3b8" />
      <rect x="10" y="52" width="30" height="4" rx="2" fill="#cbd5e1" />
      <rect x="15" y="60" width="20" height="3" rx="1.5" fill="#e2e8f0" />
    </g>
    
    <!-- Right Card (Sales - Yellow) -->
    <g transform="translate(75, 30) rotate(12)" filter="url(#shadow)">
      <rect x="0" y="0" width="50" height="70" rx="6" fill="#f8fafc" />
      <path d="M0 6 Q0 0 6 0 L44 0 Q50 0 50 6 L50 20 L0 20 Z" fill="#f59e0b" />
      <circle cx="25" cy="35" r="9" fill="#e2e8f0" />
      <circle cx="25" cy="31" r="4" fill="#94a3b8" />
      <path d="M15 42 Q25 32 35 42 Z" fill="#94a3b8" />
      <rect x="10" y="52" width="30" height="4" rx="2" fill="#cbd5e1" />
      <rect x="15" y="60" width="20" height="3" rx="1.5" fill="#e2e8f0" />
    </g>
    
    <!-- Center Card (Admin - Red) -->
    <g transform="translate(40, 10)" filter="url(#shadow)">
      <rect x="0" y="0" width="60" height="85" rx="8" fill="#ffffff" />
      <path d="M0 8 Q0 0 8 0 L52 0 Q60 0 60 8 L60 25 L0 25 Z" fill="#ef4444" />
      <circle cx="30" cy="45" r="12" fill="#e2e8f0" />
      <circle cx="30" cy="39" r="5" fill="#94a3b8" />
      <path d="M18 55 Q30 42 42 55 Z" fill="#94a3b8" />
      <rect x="15" y="66" width="30" height="5" rx="2.5" fill="#64748b" />
      <rect x="22" y="75" width="16" height="4" rx="2" fill="#cbd5e1" />
    </g>
  </svg>
  
  <div class="card-body p-4 p-md-5 position-relative z-1 d-flex align-items-center text-white">
    <div class="rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; background: rgba(255,255,255,0.1);">
      <i class="fas fa-users fs-3"></i>
    </div>
    <div>
      <h3 class="fw-bold mb-1" style="letter-spacing: -0.5px;">Manajemen User</h3>
      <p class="mb-0 fs-6" style="color: rgba(255,255,255,0.8);">Kelola akun pengguna</p>
    </div>
  </div>
</div>

<button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
  <i class="fas fa-user-plus me-1"></i> Tambah User
</button>

<div class="table-responsive">
  <table class="table table-bordered table-hover bg-white">
    <thead class="table-dark">
      <tr>
        <th>No</th>
        <th>Username</th>
        <th>Nama Lengkap</th>
        <th>Role</th>
        <th>Tim</th>
        <th>Status</th>
        <th style="width:200px">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      $no = $offset + 1;
      if ($users->num_rows == 0):
      ?>
      <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada data yang ditemukan.</td></tr>
      <?php 
      else:
      while($row = $users->fetch_assoc()):
      ?>
      <tr class="<?= $row['aktif'] ? '' : 'table-secondary' ?>">
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['username']) ?></td>
        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
        <td>
          <?php
          $badge = $row['role'] == 'administrator' ? 'danger' : ($row['role'] == 'owner' ? 'dark' : ($row['role'] == 'operator' ? 'success' : 'warning'));
          ?>
          <span class="badge bg-<?= $badge ?>"><?= ucfirst($row['role']) ?></span>
        </td>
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
          <button class="btn btn-sm btn-warning" 
                  data-bs-toggle="modal" data-bs-target="#modalEditUser"
                  onclick="isiEdit('<?= $row['user_id'] ?>', '<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES) ?>', '<?= $row['role'] ?>', '<?= $row['tim'] ?>', <?= $row['aktif'] ?>)">
            <i class="fas fa-edit"></i> Edit
          </button>
          <button class="btn btn-sm btn-info" 
                  data-bs-toggle="modal" data-bs-target="#modalResetPassword"
                  onclick="isiReset('<?= $row['user_id'] ?>')">
            <i class="fas fa-key"></i> Reset
          </button>

        </td>
      </tr>
      <?php endwhile; endif; ?>
    </tbody>
  </table>
</div>

<?= renderPagination($total, $page, $limit) ?>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalTambahUser" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah User Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required minlength="6">
        </div>
        <div class="mb-3">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Role</label>
          <select name="role" id="roleTambah" class="form-select" required onchange="toggleTimTambah()">
            <option value="">Pilih Role</option>
            <option value="owner">Owner</option>
            <option value="administrator">Administrator</option>
            <option value="operator">Operator</option>
            <option value="sales">Sales</option>
          </select>
        </div>
        <div class="mb-3" id="timContainerTambah">
          <label class="form-label">Tim</label>
          <select name="tim" class="form-select">
            <?php if ($tim_user == 'Semua'): ?>
              <option value="Semua">Semua</option>
            <?php endif; ?>
            <option value="Selatan">Selatan</option>
            <option value="Utara">Utara</option>
          </select>
          <small class="text-muted">Hanya berlaku untuk Admin & Operator.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="tambah_user" class="btn btn-primary">Simpan</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="modalEditUser" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="edit_id" id="edit_id">
        <div class="mb-3">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Role</label>
          <select name="role" id="edit_role" class="form-select" required onchange="toggleTimEdit()">
            <option value="owner">Owner</option>
            <option value="administrator">Administrator</option>
            <option value="operator">Operator</option>
            <option value="sales">Sales</option>
          </select>
        </div>
        <div class="mb-3" id="timContainerEdit">
          <label class="form-label">Tim</label>
          <select name="tim" id="edit_tim" class="form-select">
            <?php if ($tim_user == 'Semua'): ?>
              <option value="Semua">Semua</option>
            <?php endif; ?>
            <option value="Selatan">Selatan</option>
            <option value="Utara">Utara</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="aktif" id="edit_aktif" class="form-select" required>
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="edit_user" class="btn btn-primary">Update</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="modalResetPassword" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reset Password</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="reset_id" id="reset_id">
        <div class="mb-3">
          <label class="form-label">Password Baru</label>
          <input type="password" name="new_password" class="form-control" required minlength="6">
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="reset_password" class="btn btn-info">Reset Password</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Tampilkan/sembunyikan tim berdasarkan role
function toggleTimTambah() {
    const role = $('#roleTambah').val();
    if (role === 'sales') {
        $('#timContainerTambah').hide();
    } else {
        $('#timContainerTambah').show();
    }
}

function toggleTimEdit() {
    const role = $('#edit_role').val();
    if (role === 'sales') {
        $('#timContainerEdit').hide();
    } else {
        $('#timContainerEdit').show();
    }
}

// Isi modal edit
function isiEdit(id, nama, role, tim, aktif) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_role').value = role;
    document.getElementById('edit_tim').value = tim;
    document.getElementById('edit_aktif').value = aktif;
    toggleTimEdit();
}

// Isi modal reset password
function isiReset(id) {
    document.getElementById('reset_id').value = id;
}

// Inisialisasi
$(function() {
    toggleTimTambah();
});
</script>