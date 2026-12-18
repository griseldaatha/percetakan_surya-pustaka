<?php
if (!isset($title)) $title = 'Surya Pustaka';
$role = $_SESSION['role'];
$nama = $_SESSION['nama'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $title ?></title>

  <!-- Bootstrap 5 CSS -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">

  <!-- Font Awesome 6 -->
  <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">

  <style>
    body {
      display: flex;
    }

    .sidebar {
      width: 260px;
      flex-shrink: 0;
      background: #0f172a; /* Dark Navy Theme */
      color: #fff;
      min-height: 100vh;
    }

    .sidebar a {
      color: #9ca3af;
      display: block;
      padding: 12px 16px;
      margin: 4px 12px;
      border-radius: 8px; /* Efek melengkung */
      text-decoration: none;
      transition: .2s;
    }

    .sidebar a:hover {
      color: #3b82f6;
      background: rgba(255, 255, 255, 0.05);
    }

    .sidebar a.active {
      background: rgba(59, 130, 246, 0.15);
      color: #3b82f6;
      font-weight: 500;
    }

    .sidebar a.has-submenu.active {
      background: transparent;
      color: #3b82f6;
      font-weight: 600;
    }

    .sidebar a.has-submenu {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .sidebar a.has-submenu[aria-expanded="true"] .fa-chevron-down {
      transform: rotate(180deg);
    }
    .sidebar .submenu {
      background: rgba(0, 0, 0, 0.15);
      border-radius: 8px;
      margin: 0 12px;
    }
    .sidebar .submenu a {
      padding: 10px 16px 10px 20px;
      font-size: 0.9rem;
      margin: 4px 8px;
    }
    .sidebar .submenu a:hover {
      background: rgba(255, 255, 255, 0.05);
      color: #3b82f6;
    }
    .sidebar .submenu a.active {
      background: rgba(59, 130, 246, 0.15);
      color: #3b82f6;
      font-weight: 600;
    }

    .main {
      flex: 1;
      background: #f8fafc;
    }

    @media (max-width:768px) {
      .sidebar {
        display: none;
      }

      .sidebar.show {
        display: block;
        position: fixed;
        z-index: 1000;
        width: 100%;
      }
    }

    /* Collapse Sidebar Styles */
    .sidebar {
      transition: width 0.3s ease;
      position: relative;
    }
    body.sidebar-collapsed .sidebar {
      width: 70px;
    }
    body.sidebar-collapsed .sidebar .fs-5.fw-bold,
    body.sidebar-collapsed .sidebar .nav-text,
    body.sidebar-collapsed .sidebar .fa-chevron-down {
      display: none !important;
    }
    body.sidebar-collapsed .sidebar a:not(.submenu a) {
      display: flex !important;
      justify-content: center !important;
      align-items: center !important;
      padding: 12px 0 !important;
    }
    /* Logo Area styling saat collapsed */
    body.sidebar-collapsed .sidebar > a:first-child {
      background: transparent !important;
      border: none !important;
      box-shadow: none !important;
      margin: 15px 0 !important;
      padding: 0 !important;
    }
    body.sidebar-collapsed .sidebar a i.me-2,
    body.sidebar-collapsed .sidebar a span i.me-2,
    body.sidebar-collapsed .sidebar a svg.me-2,
    body.sidebar-collapsed .sidebar .d-flex.align-items-center svg.me-3 {
      margin: 0 !important; /* Hapus semua margin */
      font-size: 1.3rem;
    }
    body.sidebar-collapsed .sidebar .submenu {
      position: absolute;
      left: 75px; /* Diberi jarak agar tidak menumpuk ikon */
      width: 220px;
      background: #0f172a;
      
      /* Animasi fade in/out */
      display: block !important;
      visibility: hidden;
      opacity: 0;
      transition: all 0.2s ease;
      
      margin-top: -45px;
      border-radius: 8px; /* Lebih rapi */
      box-shadow: 4px 4px 15px rgba(0,0,0,0.3); /* Shadow lebih tebal */
      z-index: 1050; /* Z-index sangat tinggi */
      padding: 10px 0;
    }
    /* Jembatan transparan agar tidak menutup saat kursor menyeberang */
    body.sidebar-collapsed .sidebar .submenu::before {
      content: '';
      position: absolute;
      left: -20px;
      top: 0;
      width: 20px;
      height: 100%;
      background: transparent;
    }
    body.sidebar-collapsed .sidebar .has-submenu:hover + .submenu,
    body.sidebar-collapsed .sidebar .submenu:hover {
      visibility: visible !important;
      opacity: 1 !important;
    }
    body.sidebar-collapsed .sidebar .submenu a {
      padding: 8px 15px !important;
      margin: 4px 10px !important;
      border-radius: 6px !important;
      text-align: left;
      display: block !important;
      transition: all 0.2s ease;
    }
    body.sidebar-collapsed .sidebar .submenu a:hover {
      background-color: rgba(255, 255, 255, 0.1) !important;
      color: #fff !important;
    }
    body.sidebar-collapsed .sidebar .submenu a i.me-2 {
      margin-right: 0.5rem !important;
      font-size: 1rem;
    }
    body.sidebar-collapsed .sidebar .submenu a .nav-text {
      display: inline !important;
    }

    /* Fix z-index tooltip agar tidak tertutup konten */
    .tooltip {
      z-index: 1090 !important;
    }
  </style>
  <script>
    if (localStorage.getItem('sidebar_collapsed') === 'true') {
        document.documentElement.classList.add('sidebar-collapsed');
    }
  </script>
</head>

<body class="">
<script>
  if (localStorage.getItem('sidebar_collapsed') === 'true') {
      document.body.classList.add('sidebar-collapsed');
  }
</script>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">

  <a href="dashboard.php" class="d-flex align-items-center p-3 text-decoration-none m-3 shadow-sm" style="background: rgba(0,0,0,0.15); border-radius: 12px; border-left: 4px solid #5b9cf6;">
    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#5b9cf6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="me-3"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
    <div class="fs-5 fw-bold text-white" style="letter-spacing: 0.5px;">
      Surya Pustaka
    </div>
  </a>

  <?php if(in_array($role, ['administrator', 'owner', 'operator'])): ?>
  <a href="dashboard.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Dashboard">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-2"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect></svg><span class="nav-text">Dashboard</span>
  </a>
  <a class="has-submenu <?= in_array(basename($_SERVER['PHP_SELF']), ['master_sekolah.php', 'master_produk.php']) ? 'active' : '' ?>" data-bs-toggle="collapse" href="#collapseMaster" role="button" aria-expanded="<?= in_array(basename($_SERVER['PHP_SELF']), ['master_sekolah.php', 'master_produk.php']) ? 'true' : 'false' ?>" aria-controls="collapseMaster" data-bs-toggle="tooltip" data-bs-placement="right" title="Data Master">
      <span><i class="fas fa-database me-2" style="width:20px; text-align:center;"></i><span class="nav-text">Data Master</span></span>
      <i class="fas fa-chevron-down" style="font-size: 0.8em; transition: transform 0.3s ease;"></i>
  </a>
  <div class="collapse <?= in_array(basename($_SERVER['PHP_SELF']), ['master_sekolah.php', 'master_produk.php']) ? 'show' : '' ?> submenu" id="collapseMaster">
      <a href="master_sekolah.php" class="<?= basename($_SERVER['PHP_SELF'])=='master_sekolah.php'?'active':'' ?>">
          <i class="fas fa-school me-2" style="width:16px; text-align:center;"></i><span class="nav-text">Master Sekolah</span>
      </a>
      <a href="master_produk.php" class="<?= basename($_SERVER['PHP_SELF'])=='master_produk.php'?'active':'' ?>">
          <i class="fas fa-boxes me-2" style="width:16px; text-align:center;"></i><span class="nav-text">Master Produk</span>
      </a>
  </div>
  <?php endif; ?>

  <?php if(in_array($role, ['administrator', 'operator', 'sales'])): ?>
  <a href="input_order.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='input_order.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Input Order">
      <i class="fas fa-plus-circle me-2"></i><span class="nav-text">Input Order</span>
  </a>
  <?php endif; ?>

  <?php if(in_array($role, ['administrator', 'operator'])): ?>
  <a href="produksi.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='produksi.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Produksi">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg><span class="nav-text">Produksi</span>
  </a>
  <?php endif; ?>

  <?php if(in_array($role, ['administrator', 'owner', 'operator'])): ?>
  <a href="invoice.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='invoice.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Invoice">
      <i class="fas fa-file-invoice-dollar me-2"></i><span class="nav-text">Invoice</span>
  </a>
  <?php endif; ?>

  <?php if(in_array($role, ['administrator', 'owner', 'operator', 'sales'])): ?>
  <a href="laporan.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='laporan.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Laporan">
      <i class="fas fa-file-alt me-2"></i><span class="nav-text">Laporan</span>
  </a>
  <?php endif; ?>

  <?php if($role == 'administrator'): ?>
  <a href="user.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='user.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Manajemen User">
      <i class="fas fa-user-cog me-2"></i><span class="nav-text">Manajemen User</span>
  </a>
  <?php endif; ?>

  <?php if(in_array($role, ['administrator', 'owner', 'operator'])): ?>
  <a href="histori.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='histori.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Histori">
      <i class="fas fa-history me-2"></i><span class="nav-text">Histori</span>
  </a>
  <?php endif; ?>

  <?php if($role == 'administrator'): ?>
  <a href="pengaturan.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='pengaturan.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Pengaturan">
      <i class="fas fa-cog me-2"></i><span class="nav-text">Pengaturan</span>
  </a>
  <?php endif; ?>

  <a href="logout.php"
     class="<?= basename($_SERVER['PHP_SELF'])=='logout.php'?'active':'' ?>"
     data-bs-toggle="tooltip" data-bs-placement="right" title="Keluar">
      <i class="fas fa-sign-out-alt me-2"></i><span class="nav-text">Keluar</span>
  </a>

</div>

<!-- Main Content -->
<div class="main">

  <nav class="navbar navbar-light bg-white shadow-sm px-3">

    <button class="btn btn-outline-primary d-none d-md-block me-2" id="toggleSidebarDesktop">
      <i class="fas fa-bars"></i>
    </button>
    <button class="btn btn-outline-primary d-md-none" id="toggleSidebar">
      <i class="fas fa-bars"></i>
    </button>

    <span class="ms-auto">
      👤 <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars($role) ?>)
    </span>

  </nav>

<div class="container-fluid p-4">
<?php
// Tampilkan Flash Message jika ada
if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">' . htmlspecialchars($_SESSION['error']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    unset($_SESSION['error']);
}
if (isset($_SESSION['success'])) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">' . htmlspecialchars($_SESSION['success']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    unset($_SESSION['success']);
}
?>