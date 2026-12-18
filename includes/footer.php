  </div><!-- container-fluid -->
</div><!-- main -->
<!-- jQuery -->
<script src="assets/vendor/jquery-3.7.1.min.js"></script>
<!-- Bootstrap JS -->
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js (halaman yang butuh bisa load sendiri) -->
<script>
  // Manajemen Tooltip Sidebar
  let tooltipInstances = [];

  function initSidebarTooltips() {
    // Hapus tooltip lama jika ada
    tooltipInstances.forEach(t => t.dispose());
    tooltipInstances = [];
    
    // Hanya inisialisasi jika sidebar collapsed
    if (document.body.classList.contains('sidebar-collapsed')) {
      const tooltipTriggerList = [].slice.call(document.querySelectorAll('.sidebar [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function (tooltipTriggerEl) {
        tooltipInstances.push(new bootstrap.Tooltip(tooltipTriggerEl, {
          animation: true,
          trigger: 'hover'
        }));
      });
    }
  }

  // Panggil saat load pertama kali
  initSidebarTooltips();

  // Toggle sidebar di mobile
  if (document.getElementById('toggleSidebar')) {
      document.getElementById('toggleSidebar').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('show');
      });
  }

  // Toggle sidebar collapse di desktop
  const toggleDesktop = document.getElementById('toggleSidebarDesktop');
  if (toggleDesktop) {
      toggleDesktop.addEventListener('click', function() {
          document.body.classList.toggle('sidebar-collapsed');
          if (document.body.classList.contains('sidebar-collapsed')) {
              localStorage.setItem('sidebar_collapsed', 'true');
          } else {
              localStorage.setItem('sidebar_collapsed', 'false');
          }
          // Refresh tooltip saat toggle ditekan
          initSidebarTooltips();
      });
  }
</script>
</body>
</html>