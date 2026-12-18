<?php
require_once '../includes/auth.php';
requireRole(['administrator', 'operator', 'sales', 'owner']);
$produk_id = $conn->real_escape_string($_GET['produk_id']);
$res = $conn->query("SELECT * FROM variasi_produk WHERE produk_id='$produk_id' ORDER BY variasi_id");
while($row = $res->fetch_assoc()) {
    ?>
    <div class="card mb-2">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <strong><?= htmlspecialchars($row['nama_variasi']) ?></strong>
                <?php if(!empty($row['opsi'])): ?>
                    <br><small class="text-muted">Opsi: <?= htmlspecialchars(str_replace(';', ', ', $row['opsi'])) ?></small>
                <?php else: ?>
                    <br><small class="text-muted"><em>Input bebas</em></small>
                <?php endif; ?>
            </div>
            <?php if ($_SESSION['role'] === 'administrator'): ?>
            <button class="btn btn-sm btn-danger" onclick="hapusVariasi('<?= $row['variasi_id'] ?>')"><i class="fas fa-trash"></i></button>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
?>