<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'sales') {
        $redirect = 'input_order.php';
    } else {
        $redirect = 'dashboard.php';
    }
    header("Location: $redirect");
    exit;
}

// Proses login
$error = '';
$success = '';
$register_mode = false; // flag to show register form if there's an error during registration

if (isset($_POST['login'])) {
    $user = trim($_POST['username']);
    $pass = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT user_id, password, nama_lengkap, role, aktif FROM users WHERE username=?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res->num_rows == 1) {
        $row = $res->fetch_assoc();
        if (password_verify($pass, $row['password'])) {
            if ($row['aktif'] == 0) {
                $error = 'Mohon maaf, akun Anda masih menunggu persetujuan dari Administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['nama'] = $row['nama_lengkap'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['last_activity'] = time();
                logAktivitas($conn, $row['user_id'], $row['role'], 'Login');
                
                $redirect = 'dashboard.php';
                if ($row['role'] == 'sales') $redirect = 'input_order.php';
                
                header("Location: $redirect");
                exit;
            }
        } else {
            $error = 'Password salah!';
        }
    } else {
        $error = 'Username tidak ditemukan!';
    }
}

// Cek parameter logout atau timeout
$logout_msg = '';
if (isset($_GET['logout'])) {
    $logout_msg = 'Anda berhasil logout.';
} elseif (isset($_GET['timeout'])) {
    $logout_msg = 'Sesi berakhir karena tidak aktif. Silakan login kembali.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Percetakan Buku Sekolah</title>
  <!-- Bootstrap 5 CSS -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome 6 -->
  <link href="assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #eef2f6; /* Soft blue/purple background */
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    .login-wrapper {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }

    .login-card {
      max-width: 900px;
      width: 100%;
      background: #ffffff;
      border-radius: 20px;
      overflow: hidden;
      border: none;
      box-shadow: 0 1rem 3rem rgba(0,0,0,0.1);
    }

    /* ================= LEFT PANEL (DECORATED) ================= */
    .left-panel {
      position: relative;
      background: linear-gradient(135deg, #2563eb, #1e40af);
      color: #ffffff;
      padding: 4rem;
      display: flex;
      flex-direction: column;
      justify-content: center;
      overflow: hidden;
    }

    /* Decorative Elements */
    .deco-dots {
      position: absolute;
      top: 30px;
      right: 30px;
      width: 40px;
      height: 100px;
      background-image: radial-gradient(rgba(255, 255, 255, 0.5) 2px, transparent 2px);
      background-size: 15px 15px;
      z-index: 1;
    }

    .deco-blob {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 500px;
      height: 500px;
      background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 60%);
      border-radius: 50%;
      z-index: 1;
      animation: blobPulse 8s infinite ease-in-out;
    }

    .deco-topo-tl {
      position: absolute;
      top: 0;
      left: 0;
      width: 250px;
      height: 250px;
      opacity: 0.6;
      z-index: 1;
      pointer-events: none;
      animation: waveBreathe 10s infinite ease-in-out;
    }

    .deco-topo-br {
      position: absolute;
      bottom: 0;
      right: 0;
      width: 250px;
      height: 250px;
      opacity: 0.6;
      z-index: 1;
      pointer-events: none;
      animation: waveBreathe 10s infinite ease-in-out reverse;
    }

    .deco-symbol-1 {
      position: absolute;
      top: 10%;
      left: 30%;
      font-size: 28px;
      font-weight: 300;
      color: rgba(255,255,255,0.6);
      z-index: 1;
      line-height: 1;
      animation: spinFloat1 6s infinite ease-in-out;
    }

    .deco-symbol-2 {
      position: absolute;
      top: 20%;
      right: 25%;
      width: 16px;
      height: 16px;
      border: 2px solid rgba(255,255,255,0.6);
      border-radius: 50%;
      z-index: 1;
      animation: spinFloat2 7s infinite ease-in-out;
    }

    .deco-symbol-3 {
      position: absolute;
      bottom: 30%;
      left: 45%;
      font-size: 28px;
      font-weight: 300;
      color: rgba(255,255,255,0.6);
      z-index: 1;
      line-height: 1;
      animation: spinFloat1 8s infinite ease-in-out reverse;
    }

    .deco-symbol-4 {
      position: absolute;
      bottom: 15%;
      left: 15%;
      width: 16px;
      height: 16px;
      border: 2px solid rgba(255,255,255,0.6);
      border-radius: 50%;
      z-index: 1;
      animation: spinFloat2 9s infinite ease-in-out reverse;
    }

    .content-z {
      position: relative;
      z-index: 10;
      animation: textFadeInUp 1s ease-out forwards;
    }

    /* Animasi Keyframes Kreatif */
    @keyframes blobPulse {
      0% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
      50% { transform: translate(-50%, -50%) scale(1.1); opacity: 0.8; }
      100% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
    }
    
    @keyframes spinFloat1 {
      0% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-15px) rotate(90deg); }
      100% { transform: translateY(0) rotate(180deg); }
    }

    @keyframes spinFloat2 {
      0% { transform: translateY(0) scale(1); }
      50% { transform: translateY(15px) scale(1.2); }
      100% { transform: translateY(0) scale(1); }
    }

    @keyframes waveBreathe {
      0% { transform: scale(1); opacity: 0.6; }
      50% { transform: scale(1.05); opacity: 0.4; }
      100% { transform: scale(1); opacity: 0.6; }
    }
    
    @keyframes textFadeInUp {
      0% { opacity: 0; transform: translateY(30px); }
      100% { opacity: 1; transform: translateY(0); }
    }

    /* ================= RIGHT PANEL (FORM) ================= */
    .right-panel {
      padding: 4rem;
      background: #ffffff;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .input-group-custom {
      position: relative;
      margin-bottom: 1.5rem;
    }

    .input-icon-left {
      position: absolute;
      left: 20px;
      top: 50%;
      transform: translateY(-50%);
      color: #888888;
      z-index: 5;
    }

    .custom-pill-input {
      border-radius: 50rem;
      background-color: #2d2d2d;
      color: #f8f9fa;
      border: none;
      padding: 14px 20px 14px 50px;
      width: 100%;
      font-size: 15px;
    }

    .custom-pill-input:focus {
      background-color: #3f3f3f;
      color: #ffffff;
      box-shadow: none;
      outline: none;
    }

    .custom-pill-input::placeholder {
      color: #a0aec0;
    }

    .btn-gradient {
      border-radius: 50rem;
      background: linear-gradient(to right, #3b82f6, #2563eb);
      color: white;
      padding: 14px;
      border: none;
      font-weight: 700;
      font-size: 16px;
      width: 100%;
      transition: all 0.3s ease;
    }

    .btn-gradient:hover {
      background: linear-gradient(to right, #2563eb, #1d4ed8);
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(37,99,235,0.3);
      color: white;
    }

    @media (max-width: 768px) {
      .left-panel, .right-panel {
        padding: 2.5rem;
      }
    }
  </style>
</head>
<body>

<div class="login-wrapper">
  <div class="card login-card">
    <div class="row g-0 h-100">
      
      <!-- KIRI: DECORATED AREA -->
      <div class="col-md-6 left-panel d-none d-md-flex">
        <!-- Dekorasi Murni CSS/SVG -->
        <div class="deco-dots"></div>
        <div class="deco-blob"></div>
        
        <!-- Top Left Topographic Waves -->
        <svg class="deco-topo-tl" viewBox="0 0 100 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M0,20 C15,10 25,20 20,35 C15,50 5,55 0,55" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M0,10 C25,0 35,25 30,45 C25,65 5,70 0,70" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M0,0 C35,-10 45,30 40,55 C35,80 5,85 0,85" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M15,0 C45,0 55,35 50,65 C45,95 5,100 0,100" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M30,0 C55,10 65,40 60,75 C55,110 5,115 0,115" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
        </svg>

        <!-- Bottom Right Topographic Waves -->
        <svg class="deco-topo-br" viewBox="0 0 100 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M100,80 C85,90 75,80 80,65 C85,50 95,45 100,45" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M100,90 C75,100 65,75 70,55 C75,35 95,30 100,30" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M100,100 C65,110 55,70 60,45 C65,20 95,15 100,15" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M85,100 C55,100 45,65 50,35 C55,5 95,0 100,0" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
          <path d="M70,100 C45,90 35,60 40,25 C45,-10 95,-15 100,-15" fill="none" stroke="rgba(255,255,255,0.5)" stroke-width="0.4"/>
        </svg>

        <!-- Simbol Ekstra -->
        <div class="deco-symbol-1">+</div>
        <div class="deco-symbol-2"></div>
        <div class="deco-symbol-3">+</div>
        <div class="deco-symbol-4"></div>

        <!-- Konten Utama Panel Kiri -->
        <div class="content-z h-100 d-flex flex-column justify-content-center px-4">
          <h2 class="fw-bold text-white mb-3" style="font-size: 3rem; line-height: 1.2;">Welcome back!</h2>
          <p class="text-white fs-5 fst-italic mb-0" style="opacity: 0.9;">Let's get back to work.</p>
        </div>
      </div>

      <!-- KANAN: FORM AREA -->
      <div class="col-md-6 right-panel">
        
        <!-- Logo Perusahaan Resmi -->
        <div class="text-center mb-4">
          <img src="assets/img/image_533e58.png" alt="Logo Surya Pustaka" style="width: 140px;">
        </div>
        


        <?php if (!empty($error)): ?>
          <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm py-2 px-3 small mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> <?= $error ?>
            <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.75rem;"></button>
          </div>
        <?php endif; ?>

        <!-- Teks Sambutan (Mobile/Desktop) -->
        <div class="text-center mb-4">
          <h3 class="fw-bold text-dark">Selamat Datang</h3>
          <p class="text-muted small">Silakan masuk ke akun Anda.</p>
        </div>

        <form method="POST">
          <div class="input-group-custom">
            <i class="fas fa-user input-icon-left"></i>
            <input type="text" name="username" class="form-control custom-pill-input" placeholder="Username" required autofocus>
          </div>
          
          <div class="input-group-custom mb-4">
            <i class="fas fa-lock input-icon-left"></i>
            <input type="password" name="password" class="form-control custom-pill-input" placeholder="Password" required>
          </div>

          <button type="submit" name="login" class="btn btn-gradient shadow-sm">
            Masuk
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="assets/vendor/js/bootstrap.bundle.min.js"></script>

</body>
</html>