<?php
function getSetting($conn, $key, $default = null) {
    $res = $conn->query("SELECT `value` FROM pengaturan WHERE `key` = '$key'");
    if ($res && $res->num_rows > 0) {
        return $res->fetch_assoc()['value'];
    }
    return $default;
}

function generateCustomId($conn, $table, $column, $prefix) {
    $len = strlen($prefix) + 1;
    $res = $conn->query("SELECT MAX(CAST(SUBSTRING($column, $len) AS UNSIGNED)) as max_id FROM $table FOR UPDATE");
    $last = 0;
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $last = (int)$row['max_id'];
    }
    return $prefix . ($last + 1);
}

function generateProdukId($conn) { return generateCustomId($conn, 'master_produk', 'produk_id', 'PRD'); }
function generateSekolahId($conn) { return generateCustomId($conn, 'master_sekolah', 'sekolah_id', 'SCH'); }
function generateOrderId($conn) { return generateCustomId($conn, 'orders', 'order_id', 'ORD'); }
function generateInvoiceId($conn) { return generateCustomId($conn, 'invoices', 'invoice_id', 'INV'); }
function generateVariasiId($conn) { return generateCustomId($conn, 'variasi_produk', 'variasi_id', 'VAR'); }
function generateFotoId($conn) { return generateCustomId($conn, 'order_foto', 'foto_id', 'FOT'); }
function generateAktivitasId($conn) { return generateCustomId($conn, 'aktivitas', 'aktivitas_id', 'LOG'); }

function logAktivitas($conn, $user_id, $role, $aktivitas, $order_id = '') {
    $aktivitas_id = generateAktivitasId($conn);
    $stmt = $conn->prepare("INSERT INTO aktivitas (aktivitas_id, user_id, role, aktivitas, order_id) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssss", $aktivitas_id, $user_id, $role, $aktivitas, $order_id);
    $stmt->execute();
}

function getProgress($cover, $isi, $binding, $kirim) {
    $tahap = 0;
    if ($cover=='Selesai') $tahap++;
    if ($isi=='Selesai') $tahap++;
    if ($binding=='Selesai') $tahap++;
    if ($kirim=='Selesai') $tahap++;
    return $tahap * 25;
}

function terbilang($nilai) {
    $nilai = abs((int)$nilai);
    $huruf = array("", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas");
    $temp = "";
    if ($nilai < 12) {
        $temp = " ". $huruf[$nilai];
    } else if ($nilai < 20) {
        $temp = terbilang($nilai - 10). " Belas";
    } else if ($nilai < 100) {
        $temp = terbilang((int)($nilai/10))." Puluh". terbilang($nilai % 10);
    } else if ($nilai < 200) {
        $temp = " Seratus" . terbilang($nilai - 100);
    } else if ($nilai < 1000) {
        $temp = terbilang((int)($nilai/100)) . " Ratus" . terbilang($nilai % 100);
    } else if ($nilai < 2000) {
        $temp = " Seribu" . terbilang($nilai - 1000);
    } else if ($nilai < 1000000) {
        $temp = terbilang((int)($nilai/1000)) . " Ribu" . terbilang($nilai % 1000);
    } else if ($nilai < 1000000000) {
        $temp = terbilang((int)($nilai/1000000)) . " Juta" . terbilang($nilai % 1000000);
    } else if ($nilai < 1000000000000) {
        $temp = terbilang((int)($nilai/1000000000)) . " Milyar" . terbilang(fmod($nilai,1000000000));
    }
    return $temp;
}

function formatRupiah($angka) {
    return number_format($angka, 0, ',', '.');
}

function formatTanggal($tgl) {
    return date('d M Y', strtotime($tgl));
}

function formatBulanTahun($periode) {
    $bulan = array(1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember');
    $p = explode('-', $periode);
    if(count($p) == 2) {
        return $bulan[(int)$p[1]] . ' ' . $p[0];
    }
    return $periode;
}

function renderPagination($totalRows, $page, $limit) {
    if ($totalRows == 0) return '';
    $totalPages = (int)ceil($totalRows / $limit);
    $offset = ($page - 1) * $limit;
    $start = $offset + 1;
    $end = min($offset + $limit, $totalRows);

    $get = $_GET;
    $buildUrl = function($p) use ($get) {
        $get['page'] = $p;
        return '?' . http_build_query($get);
    };

    $html = '<nav aria-label="Page navigation" class="mt-3">';
    $html .= '<div class="d-flex flex-column flex-md-row justify-content-between align-items-center">';
    $html .= '<div class="text-muted mb-2 mb-md-0 small">';
    $html .= "Menampilkan $start&ndash;$end dari $totalRows data";
    $html .= '</div>';
    $html .= '<ul class="pagination pagination-sm mb-0">';
    
    if ($page <= 1) {
        $html .= '<li class="page-item disabled"><a class="page-link" href="#">&laquo; Prev</a></li>';
    } else {
        $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($page - 1)) . '">&laquo; Prev</a></li>';
    }
    
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i == $page) {
            $html .= '<li class="page-item active"><a class="page-link" href="#">' . $i . '</a></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($i)) . '">' . $i . '</a></li>';
        }
    }
    
    if ($page >= $totalPages) {
        $html .= '<li class="page-item disabled"><a class="page-link" href="#">Next &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($page + 1)) . '">Next &raquo;</a></li>';
    }
    
    $html .= '</ul></div></nav>';
    return $html;
}

function hitungFinansialHarian($conn, $user_id, $terlambat_menit, $lembur_jam, $status) {
    if ($status !== 'Hadir') {
        return ['potongan' => 0, 'bonus' => 0, 'total' => 0];
    }
    
    // Get master config
    $jk = (float)getSetting($conn, 'jam_kerja_harian', 8);
    if ($jk <= 0) $jk = 8;
    
    // Get Gaji Harian from users
    $stmt = $conn->prepare("SELECT gaji_harian FROM users WHERE user_id = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $gaji_harian = 0;
    if ($res->num_rows > 0) {
        $gaji_harian = (float)$res->fetch_assoc()['gaji_harian'];
    }
    $stmt->close();
    
    $tarif_jam = $gaji_harian / $jk;
    
    $potongan = round(($terlambat_menit / 60) * $tarif_jam);
    $bonus = round($lembur_jam * $tarif_jam);
    $total = round($gaji_harian + $bonus - $potongan);
    if ($total < 0) $total = 0;
    
    return [
        'potongan' => $potongan,
        'bonus' => $bonus,
        'total' => $total
    ];
}