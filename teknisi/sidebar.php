<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top d-lg-none">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">AssetCare Teknisi</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
    </div>
</nav>
<div class="offcanvas offcanvas-start sidebar" tabindex="-1" id="sidebarMenu">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title text-white">AssetCare Teknisi</h5>
        <!-- Tombol close (X) dihapus sesuai permintaan -->
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <div class="text-center mb-4"><h3 class="brand-text">AssetCare</h3><small class="text-white-50">Teknisi Panel</small></div>
        <ul class="nav flex-column flex-grow-1">
            <li class="nav-item"><a class="nav-link <?php echo $current_page=='index.php'?'active':''; ?>" href="index.php"><i class="fas fa-home"></i> <span>Beranda</span></a></li>
            <li class="nav-item"><a class="nav-link <?php echo $current_page=='tugas.php'?'active':''; ?>" href="tugas.php"><i class="fas fa-clipboard-list"></i> <span>Daftar Tugas</span></a></li>
            <li class="nav-item"><a class="nav-link <?php echo $current_page=='riwayat.php'?'active':''; ?>" href="riwayat.php"><i class="fas fa-history"></i> <span>Riwayat Tugas</span></a></li>
            <li class="nav-item"><a class="nav-link <?php echo $current_page=='galeri.php'?'active':''; ?>" href="galeri.php"><i class="fas fa-images"></i> <span>Galeri Perbaikan</span></a></li>
        </ul>
        <div class="mt-auto pt-3 border-top border-white-10">
            <a href="profil.php" class="nav-link <?php echo $current_page=='profil.php'?'active':''; ?>"><i class="fas fa-user"></i> <span>Profil</span></a>
            <a href="../auth/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> <span>Keluar</span></a>
        </div>
    </div>
</div>
<style>
    .sidebar { background: linear-gradient(180deg, #09637E 0%, #088395 100%); color: white; width: 280px; }
    .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; margin: 5px 0; border-radius: 8px; transition: all 0.3s; font-weight: 500; }
    .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: white; }
    .sidebar .nav-link i { width: 25px; }
    @media (min-width: 992px) {
        .offcanvas.sidebar { position: fixed; top: 0; left: 0; bottom: 0; transform: none !important; visibility: visible !important; z-index: 1000; }
        .offcanvas-backdrop { display: none; }
        .main-content { margin-left: 280px; }
    }
    @media (max-width: 991.98px) { .main-content { margin-left: 0; margin-top: 56px; } }
</style>