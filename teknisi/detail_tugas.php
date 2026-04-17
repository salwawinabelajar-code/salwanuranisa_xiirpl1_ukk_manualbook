<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || $_SESSION['role'] != 'teknisi') {
    redirect('../auth/login.php');
}

$teknisi_id = $_SESSION['user_id'];
$nama_teknisi = $_SESSION['nama'];

if (!isset($_GET['id'])) {
    redirect('tugas.php');
}

$pengaduan_id = (int)$_GET['id'];
$error = '';
$success = '';

// Cek apakah tugas ini milik teknisi yang login
$check = $db->query("SELECT id FROM pengaduan WHERE id = $pengaduan_id AND assigned_teknisi_id = $teknisi_id");
if ($check->num_rows == 0) {
    redirect('tugas.php');
}

// Proses selesaikan tugas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['selesai_tugas'])) {
    $catatan_teknisi = $db->escape_string($_POST['catatan_teknisi']);
    
    if (!isset($_FILES['foto_after']) || $_FILES['foto_after']['error'] != 0) {
        $error = "Foto hasil perbaikan wajib diupload!";
    } else {
        $upload_dir_admin = '../assets/uploads/admin_foto/';
        $galeri_dir = '../assets/uploads/galeri/';
        if (!is_dir($upload_dir_admin)) mkdir($upload_dir_admin, 0777, true);
        if (!is_dir($galeri_dir)) mkdir($galeri_dir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES['foto_after']['name']);
        $target_admin = $upload_dir_admin . $filename;
        $target_galeri = $galeri_dir . $filename;
        
        $allowed = ['image/jpeg','image/png','image/gif'];
        if (in_array($_FILES['foto_after']['type'], $allowed) && $_FILES['foto_after']['size'] <= 2097152) {
            if (move_uploaded_file($_FILES['foto_after']['tmp_name'], $target_admin)) {
                // Copy ke folder galeri
                copy($target_admin, $target_galeri);
                
                // Format catatan rapi
                $catatan_lengkap = "\n\n[TEKNISI: $nama_teknisi]\n$catatan_teknisi";
                $query = "UPDATE pengaduan SET 
                            status = 'Selesai', 
                            foto_admin = '$filename', 
                            catatan_admin = CONCAT(IFNULL(catatan_admin,''), '$catatan_lengkap') 
                          WHERE id = $pengaduan_id AND assigned_teknisi_id = $teknisi_id";
                
                if ($db->conn->query($query)) {
                    // Ambil data pengaduan untuk keperluan galeri
                    $pengaduan = $db->query("SELECT p.*, u.nama as user_nama 
                                              FROM pengaduan p 
                                              JOIN users u ON p.user_id = u.id 
                                              WHERE p.id = $pengaduan_id")->fetch_assoc();
                    
                    // Cek apakah sudah ada di galeri
                    $cek = $db->query("SELECT id FROM galeri WHERE foto_before = '{$pengaduan['lampiran']}'");
                    if ($cek->num_rows == 0) {
                        $judul_galeri = "Perbaikan: " . $pengaduan['judul'];
                        $deskripsi_galeri = "Pengaduan dari {$pengaduan['user_nama']} telah selesai diperbaiki oleh teknisi {$nama_teknisi}.\n\n" .
                                            "📝 **Catatan Perbaikan:**\n" . $catatan_teknisi;
                        // Simpan ke galeri
                        $db->query("INSERT INTO galeri (user_id, judul, foto_before, foto_after, deskripsi) 
                                    VALUES ({$pengaduan['user_id']}, '$judul_galeri', '{$pengaduan['lampiran']}', '$filename', '$deskripsi_galeri')");
                    }
                    $success = "Tugas berhasil diselesaikan! Dokumentasi telah ditambahkan ke galeri.";
                    header("Location: detail_tugas.php?id=$pengaduan_id");
                    exit;
                } else {
                    $error = "Gagal update: " . $db->conn->error;
                }
            } else {
                $error = "Gagal upload foto.";
            }
        } else {
            $error = "File harus gambar max 2MB (JPG/PNG/GIF).";
        }
    }
}

// Ambil data pengaduan lengkap dengan nama teknisi
$query = "SELECT p.*, u.nama as nama_user, u.email as email_user, t.nama as nama_teknisi 
          FROM pengaduan p 
          LEFT JOIN users u ON p.user_id = u.id 
          LEFT JOIN users t ON p.assigned_teknisi_id = t.id
          WHERE p.id = $pengaduan_id";
$result = $db->query($query);
$pengaduan = $result->fetch_assoc();

// Cek apakah sudah ada di galeri
$sudah_di_galeri = false;
if ($pengaduan['lampiran']) {
    $cek_galeri = $db->query("SELECT id FROM galeri WHERE foto_before = '" . $pengaduan['lampiran'] . "'");
    $sudah_di_galeri = ($cek_galeri && $cek_galeri->num_rows > 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tugas - AssetCare Teknisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary: #09637E; --secondary: #088395; --accent: #7AB2B2; --light: #EBF4F6; }
        body { background-color: #f8f9fa; }
        .main-content { margin-left: 280px; padding: 20px; }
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
            color: white; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; font-weight: 700;
        }
        .detail-card {
            background: white; border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            padding: 25px;
            margin-bottom: 20px;
        }
        .badge-status {
            padding: 6px 12px; border-radius: 20px;
            font-size: 0.85rem; font-weight: 600;
        }
        .badge-diproses { background: #0dcaf0; color: white; }
        .badge-selesai { background: #198754; color: white; }
        .image-preview { max-width: 300px; border-radius: 10px; }
        @media (max-width: 992px) { .main-content { margin-left: 0; margin-top: 56px; } }
        @media (max-width: 768px) { .image-preview { max-width: 100%; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="top-navbar">
            <div class="page-title">
                <h4><i class="fas fa-clipboard-list me-2"></i>Detail Tugas</h4>
                <p class="mb-0 text-muted small">Lihat detail tugas dan selesaikan perbaikan</p>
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

        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="detail-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">Informasi Pengaduan</h5>
                        <span class="badge-status badge-<?php echo strtolower($pengaduan['status']); ?>"><?php echo $pengaduan['status']; ?></span>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3"><div class="fw-bold text-muted">Judul Pengaduan</div><div class="h5"><?php echo htmlspecialchars($pengaduan['judul']); ?></div></div>
                        <div class="col-md-6 mb-3"><div class="fw-bold text-muted">Tanggal Kejadian</div><div><?php echo date('d F Y', strtotime($pengaduan['tanggal_kejadian'])); ?></div></div>
                        <div class="col-md-6 mb-3"><div class="fw-bold text-muted">Kategori</div><div><span class="badge bg-light text-dark"><?php echo $pengaduan['kategori']; ?></span></div></div>
                        <div class="col-md-6 mb-3"><div class="fw-bold text-muted">Prioritas</div><div><span class="badge bg-<?php echo getPriorityColor($pengaduan['prioritas']); ?>"><?php echo $pengaduan['prioritas']; ?></span></div></div>
                        <div class="col-md-6 mb-3"><div class="fw-bold text-muted">Dibuat Pada</div><div><?php echo date('d/m/Y H:i', strtotime($pengaduan['created_at'])); ?></div></div>
                        <div class="col-md-6 mb-3"><div class="fw-bold text-muted">Terakhir Diupdate</div><div><?php echo date('d/m/Y H:i', strtotime($pengaduan['updated_at'])); ?></div></div>
                        <div class="col-md-6 mb-3"><div class="fw-bold text-muted">Teknisi Penanggung Jawab</div><div><?php echo !empty($pengaduan['nama_teknisi']) ? htmlspecialchars($pengaduan['nama_teknisi']) : 'Belum ditugaskan'; ?></div></div>
                    </div>
                    
                    <div class="mb-4"><div class="fw-bold text-muted mb-2">Deskripsi Kerusakan</div><div class="border rounded p-3 bg-light"><?php echo nl2br(htmlspecialchars($pengaduan['deskripsi'])); ?></div></div>
                    
                    <?php if ($pengaduan['lampiran']): ?>
                    <div class="mb-4">
                        <div class="fw-bold text-muted mb-2">Foto Sebelum Perbaikan (Dari User)</div>
                        <img src="../assets/uploads/<?php echo $pengaduan['lampiran']; ?>" class="image-preview img-fluid" onerror="this.src='../assets/images/no-image.jpg';">
                    </div>
                    <?php else: ?>
                    <div class="mb-4"><div class="fw-bold text-muted mb-2">Foto Sebelum Perbaikan</div><div class="alert alert-secondary">Tidak ada foto lampiran</div></div>
                    <?php endif; ?>
                    
                    <?php if ($pengaduan['foto_admin']): ?>
                    <div class="mb-4">
                        <div class="fw-bold text-muted mb-2">Foto Sesudah Perbaikan (Hasil Perbaikan)</div>
                        <img src="../assets/uploads/admin_foto/<?php echo $pengaduan['foto_admin']; ?>" class="image-preview img-fluid" onerror="this.src='../assets/images/no-image.jpg';">
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($pengaduan['catatan_admin']): ?>
                    <div class="mb-4">
                        <div class="fw-bold text-muted mb-2">Catatan Perbaikan</div>
                        <div class="alert alert-info"><?php echo nl2br(htmlspecialchars($pengaduan['catatan_admin'])); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="detail-card mb-4">
                    <h5 class="mb-4">Informasi Pelapor</h5>
                    <div class="d-flex align-items-center mb-3">
                        <div class="profile-avatar me-3" style="width: 60px; height: 60px; font-size: 1.5rem;"><?php echo generateInitials($pengaduan['nama_user']); ?></div>
                        <div><div class="h6 mb-1"><?php echo $pengaduan['nama_user']; ?></div><div class="text-muted"><i class="fas fa-envelope me-1"></i><?php echo $pengaduan['email_user']; ?></div></div>
                    </div>
                </div>
                
                <?php if ($pengaduan['status'] == 'Diproses'): ?>
                <div class="detail-card">
                    <h5 class="mb-4">Selesaikan Tugas</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Foto Hasil Perbaikan <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" name="foto_after" accept="image/*" required>
                            <small class="text-muted">Maksimal 2MB (JPG, PNG, GIF)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catatan Perbaikan</label>
                            <textarea class="form-control" name="catatan_teknisi" rows="4" placeholder="Tulis detail perbaikan yang dilakukan..."></textarea>
                            <small class="text-muted">Catatan ini akan muncul di riwayat pengaduan user dan admin, serta di galeri.</small>
                        </div>
                        <button type="submit" name="selesai_tugas" class="btn btn-success w-100"><i class="fas fa-check-circle me-1"></i> Selesaikan Tugas</button>
                    </form>
                </div>
                <?php elseif ($pengaduan['status'] == 'Selesai'): ?>
                <div class="detail-card">
                    <h5 class="mb-4">Status Tugas</h5>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i> Tugas ini telah selesai dikerjakan.
                    </div>
                    <?php if ($sudah_di_galeri): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-images me-2"></i> Dokumentasi sudah masuk ke Galeri Perbaikan.
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>