<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || $_SESSION['role'] != 'teknisi') {
    redirect('../auth/login.php');
}

$error = '';
$success = '';

// Edit galeri (hanya judul & deskripsi)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_galeri'])) {
    $id = (int)$_POST['id'];
    $judul = $db->escape_string($_POST['judul']);
    $deskripsi = $db->escape_string($_POST['deskripsi']);
    $query = "UPDATE galeri SET judul='$judul', deskripsi='$deskripsi' WHERE id=$id";
    if ($db->conn->query($query)) {
        $success = "Laporan berhasil diperbarui.";
    } else {
        $error = "Gagal update: " . $db->conn->error;
    }
}

// Ambil data galeri lengkap dengan rating dan komentar
$query = "SELECT g.*, u.nama as uploader_nama,
          COUNT(DISTINCT r.id) as total_rating,
          COUNT(DISTINCT k.id) as total_komentar,
          COALESCE(AVG(r.rating), 0) as avg_rating
          FROM galeri g
          LEFT JOIN users u ON g.user_id = u.id
          LEFT JOIN rating_galeri r ON g.id = r.galeri_id
          LEFT JOIN komentar_galeri k ON g.id = k.galeri_id
          GROUP BY g.id
          ORDER BY g.created_at DESC";
$result = $db->query($query);
$galeri = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Ambil komentar per galeri
$komentar_per_galeri = [];
$rating_per_galeri = [];
foreach ($galeri as $g) {
    $gid = $g['id'];
    $komentar_per_galeri[$gid] = $db->query("SELECT k.*, u.nama, u.role FROM komentar_galeri k JOIN users u ON k.user_id = u.id WHERE k.galeri_id = $gid ORDER BY k.created_at DESC")->fetch_all(MYSQLI_ASSOC);
    $rating_per_galeri[$gid] = $db->query("SELECT r.*, u.nama FROM rating_galeri r JOIN users u ON r.user_id = u.id WHERE r.galeri_id = $gid ORDER BY r.created_at DESC")->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Galeri Perbaikan - AssetCare Teknisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary: #09637E; --secondary: #088395; --accent: #7AB2B2; --light: #EBF4F6; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 280px; padding: 20px 30px; transition: all 0.3s; }
        .top-navbar {
            background: white; border-radius: 20px; padding: 15px 25px;
            margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;
            gap: 15px;
        }
        .page-title h4 { color: var(--primary); font-weight: 700; margin: 0; }
        .profile-avatar {
            width: 45px; height: 45px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 1.2rem;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white; border-radius: 15px; padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon {
            width: 50px; height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 12px; display: flex; align-items: center;
            justify-content: center; margin-bottom: 15px;
        }
        .stat-icon i { font-size: 1.5rem; color: white; }
        .stat-info h3 { font-size: 1.8rem; font-weight: 700; color: var(--primary); margin: 0; }
        .stat-info p { margin: 0; color: #6c757d; font-size: 0.85rem; }
        .galeri-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
        }
        .galeri-card {
            background: white; border-radius: 15px; overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }
        .galeri-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(9,99,126,0.15); }
        .foto-container {
            display: flex; height: 220px; position: relative;
            overflow: hidden; cursor: pointer;
        }
        .foto-container::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(to bottom, transparent 50%, rgba(0,0,0,0.6) 100%);
            z-index: 1; pointer-events: none;
        }
        .foto-container img { width: 50%; object-fit: cover; transition: transform 0.5s; }
        .foto-container:hover img { transform: scale(1.05); }
        .foto-label {
            position: absolute; bottom: 12px;
            background: rgba(0,0,0,0.75); color: white;
            padding: 5px 14px; border-radius: 25px;
            font-size: 0.75rem; font-weight: 600; z-index: 2;
        }
        .foto-label.before { left: 20%; transform: translateX(-50%); }
        .foto-label.after { left: 70%; transform: translateX(-50%); }
        .card-content { padding: 20px; }
        .card-title {
            color: var(--primary); font-weight: 700; font-size: 1rem;
            margin: 0 0 8px 0; display: flex;
            justify-content: space-between; align-items: center;
        }
        .rating-stars { color: #ffc107; font-size: 0.85rem; letter-spacing: 1px; }
        .card-meta {
            display: flex; gap: 15px; color: #6c757d; font-size: 0.8rem;
            margin-bottom: 15px; padding-bottom: 12px; border-bottom: 1px solid #eee;
        }
        .stats-badge {
            background: var(--light); border-radius: 12px; padding: 10px;
            margin-bottom: 15px; display: flex; justify-content: space-around;
        }
        .stat-item { text-align: center; }
        .stat-value { font-weight: 800; font-size: 1.1rem; color: var(--primary); }
        .stat-label { font-size: 0.7rem; color: #6c757d; }
        .btn-group-aksi { display: flex; gap: 8px; margin-bottom: 10px; }
        .btn-aksi { font-size: 0.8rem; padding: 6px 0; border-radius: 10px; font-weight: 500; }
        .modal-header-custom {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white; padding: 15px 20px;
            border-radius: 16px 16px 0 0;
        }
        .modal-content-custom { border-radius: 16px; overflow: hidden; }
        .modal-img-preview { display: flex; gap: 15px; margin-bottom: 20px; }
        .modal-img-preview img { width: 50%; border-radius: 12px; object-fit: cover; max-height: 200px; }
        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 15px; }
        @media (max-width: 992px) {
            .main-content { margin-left: 0; margin-top: 56px; padding: 15px; }
            .top-navbar { flex-direction: column; text-align: center; }
            .galeri-grid { grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); }
        }
        @media (max-width: 768px) {
            .modal-img-preview { flex-direction: column; }
            .modal-img-preview img { width: 100%; }
            .profile-avatar { width: 40px; height: 40px; font-size: 1rem; }
        }
        @media (max-width: 576px) {
            .galeri-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="top-navbar">
            <div class="page-title">
                <h4><i class="fas fa-images me-2"></i>Galeri Perbaikan</h4>
                <p>Lihat dokumentasi sebelum dan sesudah perbaikan (teknisi hanya bisa mengedit judul & deskripsi)</p>
            </div>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                    <div class="profile-avatar me-2"><?php echo generateInitials($_SESSION['nama']); ?></div>
                    <div class="d-none d-md-block"><span class="fw-bold"><?php echo $_SESSION['nama']; ?></span><br><small class="text-muted">Teknisi</small></div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>

        <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show"><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

        <?php if (!empty($galeri)): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-images"></i></div>
                <div class="stat-info"><h3><?php echo count($galeri); ?></h3><p>Total Dokumentasi</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-star"></i></div>
                <div class="stat-info">
                    <h3><?php 
                        $total_rating = 0; $count_rating = 0;
                        foreach ($galeri as $g) {
                            if ($g['total_rating'] > 0) {
                                $total_rating += $g['avg_rating'];
                                $count_rating++;
                            }
                        }
                        echo $count_rating > 0 ? round($total_rating / $count_rating, 1) : '0';
                    ?></h3>
                    <p>Rata-rata Rating</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-comments"></i></div>
                <div class="stat-info">
                    <h3><?php 
                        $total_komentar = 0;
                        foreach ($komentar_per_galeri as $k) $total_komentar += count($k);
                        echo $total_komentar;
                    ?></h3>
                    <p>Total Umpan Balik</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($galeri)): ?>
            <div class="empty-state">
                <i class="fas fa-camera fa-3x text-muted mb-3"></i>
                <h5 class="mb-2">Belum Ada Dokumentasi Riwayat Perbaikan</h5>
                <p class="text-muted mb-3">Dokumentasi akan muncul setelah pengaduan selesai dan foto diupload.</p>
            </div>
        <?php else: ?>
            <div class="galeri-grid">
                <?php foreach ($galeri as $g): ?>
                    <div class="galeri-card">
                        <div class="foto-container" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $g['id']; ?>">
                            <img src="../assets/uploads/galeri/<?php echo $g['foto_before']; ?>" onerror="this.src='../assets/images/no-image.jpg'">
                            <img src="../assets/uploads/galeri/<?php echo $g['foto_after']; ?>" onerror="this.src='../assets/images/no-image.jpg'">
                            <span class="foto-label before"><i class="fas fa-image me-1"></i>Sebelum</span>
                            <span class="foto-label after"><i class="fas fa-check-circle me-1"></i>Sesudah</span>
                        </div>
                        <div class="card-content">
                            <div class="card-title">
                                <span><?php echo htmlspecialchars(substr($g['judul'], 0, 35)) . (strlen($g['judul']) > 35 ? '...' : ''); ?></span>
                                <span class="rating-stars">
                                    <?php $avg = round($g['avg_rating'] ?? 0); ?>
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <?php echo $i <= $avg ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; ?>
                                    <?php endfor; ?>
                                </span>
                            </div>
                            <div class="card-meta">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($g['uploader_nama'] ?? 'Admin'); ?></span>
                                <span><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($g['created_at'])); ?></span>
                            </div>
                            <div class="stats-badge">
                                <div class="stat-item"><div class="stat-value"><?php echo $g['total_rating']; ?></div><div class="stat-label">Rating</div></div>
                                <div class="stat-item"><div class="stat-value"><?php echo $g['total_komentar']; ?></div><div class="stat-label">Komentar</div></div>
                            </div>
                            <div class="btn-group-aksi">
                                <button class="btn btn-outline-primary btn-aksi flex-fill" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $g['id']; ?>">
                                    <i class="fas fa-eye me-1"></i> Detail
                                </button>
                                <button class="btn btn-outline-warning btn-aksi flex-fill" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $g['id']; ?>">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </button>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-info btn-aksi flex-fill" data-bs-toggle="modal" data-bs-target="#ratingModal<?php echo $g['id']; ?>">
                                    <i class="fas fa-star me-1"></i> Rating (<?php echo $g['total_rating']; ?>)
                                </button>
                                <button class="btn btn-outline-secondary btn-aksi flex-fill" data-bs-toggle="modal" data-bs-target="#komentarModal<?php echo $g['id']; ?>">
                                    <i class="fas fa-comments me-1"></i> Komentar (<?php echo $g['total_komentar']; ?>)
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL DETAIL -->
                    <div class="modal fade" id="detailModal<?php echo $g['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content modal-content-custom">
                                <div class="modal-header-custom">
                                    <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i>Detail Dokumentasi</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <div class="modal-img-preview">
                                        <div><img src="../assets/uploads/galeri/<?php echo $g['foto_before']; ?>" onerror="this.src='../assets/images/no-image.jpg'"><p class="text-center mt-2 fw-bold text-muted small">Sebelum Perbaikan</p></div>
                                        <div><img src="../assets/uploads/galeri/<?php echo $g['foto_after']; ?>" onerror="this.src='../assets/images/no-image.jpg'"><p class="text-center mt-2 fw-bold text-muted small">Sesudah Perbaikan</p></div>
                                    </div>
                                    <h6 class="fw-bold mt-3" style="color: var(--primary);"><?php echo htmlspecialchars($g['judul']); ?></h6>
                                    <div class="text-muted small mb-3">
                                        <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($g['uploader_nama'] ?? 'Admin'); ?>
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-calendar me-1"></i> <?php echo date('d F Y H:i', strtotime($g['created_at'])); ?>
                                    </div>
                                    <?php if (!empty($g['deskripsi'])): ?>
                                        <div class="p-3 bg-light rounded"><p class="mb-0"><?php echo nl2br(htmlspecialchars($g['deskripsi'])); ?></p></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL EDIT -->
                    <div class="modal fade" id="editModal<?php echo $g['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content modal-content-custom">
                                <div class="modal-header-custom">
                                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Dokumentasi</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="id" value="<?php echo $g['id']; ?>">
                                    <div class="modal-body p-4">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Judul</label>
                                            <input type="text" class="form-control" name="judul" value="<?php echo htmlspecialchars($g['judul']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Deskripsi</label>
                                            <textarea class="form-control" name="deskripsi" rows="4"><?php echo htmlspecialchars($g['deskripsi']); ?></textarea>
                                        </div>
                                        <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i> Anda hanya bisa mengedit judul dan deskripsi. Foto tidak dapat diubah.</div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="edit_galeri" class="btn" style="background: linear-gradient(135deg, #09637E, #088395); color: white;">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL RATING -->
                    <div class="modal fade" id="ratingModal<?php echo $g['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content modal-content-custom">
                                <div class="modal-header-custom"><h5 class="modal-title"><i class="fas fa-star me-2"></i>Rating dari Pengguna</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body" style="max-height: 400px; overflow-y: auto;">
                                    <?php if (empty($rating_per_galeri[$g['id']])): ?>
                                        <div class="text-center py-4"><i class="fas fa-star fa-2x text-muted mb-2"></i><p class="text-muted">Belum ada rating</p></div>
                                    <?php else: foreach ($rating_per_galeri[$g['id']] as $r): ?>
                                        <div class="border-bottom pb-2 mb-2">
                                            <div class="d-flex justify-content-between"><span class="fw-bold"><i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($r['nama']); ?></span><span class="text-muted small"><?php echo date('d M Y H:i', strtotime($r['created_at'])); ?></span></div>
                                            <div class="mt-1"><?php for ($i=1;$i<=5;$i++): ?><?php echo $i<=$r['rating']?'<i class="fas fa-star text-warning"></i>':'<i class="far fa-star text-warning"></i>'; ?><?php endfor; ?><span class="ms-2">(<?php echo $r['rating']; ?>/5)</span></div>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL KOMENTAR -->
                    <div class="modal fade" id="komentarModal<?php echo $g['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content modal-content-custom">
                                <div class="modal-header-custom"><h5 class="modal-title"><i class="fas fa-comments me-2"></i>Umpan Balik Pengguna</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body" style="max-height: 400px; overflow-y: auto;">
                                    <?php if (empty($komentar_per_galeri[$g['id']])): ?>
                                        <div class="text-center py-4"><i class="fas fa-comment fa-2x text-muted mb-2"></i><p class="text-muted">Belum ada komentar</p></div>
                                    <?php else: foreach ($komentar_per_galeri[$g['id']] as $k): ?>
                                        <div class="border-bottom pb-2 mb-2">
                                            <div class="d-flex justify-content-between"><span class="fw-bold"><i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($k['nama']); ?><?php if($k['role']=='admin'): ?><span class="badge bg-primary ms-1" style="font-size:9px;">Admin</span><?php endif; ?></span><span class="text-muted small"><?php echo date('d M Y H:i', strtotime($k['created_at'])); ?></span></div>
                                            <div class="mt-1"><?php echo nl2br(htmlspecialchars($k['komentar'])); ?></div>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>setTimeout(()=>{document.querySelectorAll('.alert').forEach(el=>{el.style.transition='opacity 0.5s';el.style.opacity='0';setTimeout(()=>el.remove(),500);})},5000);</script>
</body>
</html>