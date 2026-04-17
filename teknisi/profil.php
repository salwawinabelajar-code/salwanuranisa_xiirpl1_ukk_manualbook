<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || $_SESSION['role'] != 'teknisi') {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Ambil data user
$result = $db->query("SELECT * FROM users WHERE id = '$user_id'");
$user = $result->fetch_assoc();

// Handle edit profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['edit_profil'])) {
        $nama = $db->escape_string($_POST['nama']);
        $email = $db->escape_string($_POST['email']);
        
        $check = $db->query("SELECT id FROM users WHERE email = '$email' AND id != '$user_id'");
        if ($check->num_rows > 0) {
            $error = "Email sudah digunakan oleh user lain!";
        } else {
            $query = "UPDATE users SET nama = '$nama', email = '$email' WHERE id = '$user_id'";
            if ($db->conn->query($query)) {
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;
                $_SESSION['success'] = "Profil berhasil diperbarui!";
                redirect('profil.php');
            } else {
                $error = "Gagal memperbarui profil: " . $db->conn->error;
            }
        }
    }
    
    if (isset($_POST['ganti_password'])) {
        $password_lama = $_POST['password_lama'];
        $password_baru = $_POST['password_baru'];
        $konfirmasi_password = $_POST['konfirmasi_password'];
        
        if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
            $error = "Semua field password harus diisi!";
        } elseif ($password_baru !== $konfirmasi_password) {
            $error = "Password baru dan konfirmasi password tidak cocok!";
        } elseif (strlen($password_baru) < 6) {
            $error = "Password baru minimal 6 karakter!";
        } else {
            $check = $db->query("SELECT password FROM users WHERE id = '$user_id'");
            if ($check->num_rows > 0) {
                $user_data = $check->fetch_assoc();
                if (password_verify($password_lama, $user_data['password'])) {
                    $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
                    $query = "UPDATE users SET password = '$hashed_password' WHERE id = '$user_id'";
                    if ($db->conn->query($query)) {
                        $_SESSION['success'] = "Password berhasil diubah!";
                        redirect('profil.php');
                    } else {
                        $error = "Gagal mengubah password: " . $db->conn->error;
                    }
                } else {
                    $error = "Password lama salah!";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Teknisi - AssetCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary: #09637E; --secondary: #088395; --accent: #7AB2B2; --light: #EBF4F6; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 280px; padding: 20px; transition: all 0.3s; }
        .top-navbar {
            background: white; border-radius: 20px; padding: 15px 25px;
            margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 15px;
        }
        .page-title h4 { color: var(--primary); font-weight: 700; margin: 0; }
        .profile-avatar {
            width: 45px; height: 45px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 1.2rem;
        }
        .profile-card {
            background: white; border-radius: 20px; padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .user-avatar-large {
            width: 120px; height: 120px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 3rem; font-weight: bold;
            margin: 0 auto 20px;
        }
        .info-item {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .info-label { color: #666; font-weight: 600; min-width: 130px; }
        .info-value { color: #333; font-weight: 500; }
        .badge-teknisi { background: var(--accent); color: white; padding: 5px 15px; border-radius: 20px; }
        @media (max-width: 992px) { .main-content { margin-left: 0; margin-top: 56px; } }
        @media (max-width: 768px) { .info-item { flex-direction: column; align-items: flex-start; gap: 5px; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="top-navbar">
            <div class="page-title">
                <h4><i class="fas fa-user-circle me-2"></i>Profil Teknisi</h4>
                <p class="mb-0 text-muted small">Kelola informasi akun Anda</p>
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

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?><button type="button" class="btn-close"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?><button type="button" class="btn-close"></button></div>
        <?php endif; ?>

        <div class="profile-card">
            <div class="user-avatar-large"><?php echo generateInitials($user['nama']); ?></div>
            <h3 class="text-center mb-2"><?php echo htmlspecialchars($user['nama']); ?></h3>
            <div class="text-center mb-4"><span class="badge-teknisi">Teknisi</span></div>
            
            <div class="info-item"><span class="info-label">Email</span><span class="info-value"><?php echo $user['email']; ?></span></div>
            <div class="info-item"><span class="info-label">Bergabung Sejak</span><span class="info-value"><?php echo date('d F Y', strtotime($user['created_at'])); ?></span></div>
            <div class="info-item"><span class="info-label">ID User</span><span class="info-value">#<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></span></div>
            
            <div class="d-flex gap-3 mt-4">
                <button class="btn btn-primary flex-fill" data-bs-toggle="modal" data-bs-target="#editProfilModal">Edit Profil</button>
                <button class="btn btn-outline-primary flex-fill" data-bs-toggle="modal" data-bs-target="#gantiPasswordModal">Ganti Password</button>
            </div>
        </div>

        <!-- Statistik Teknisi -->
        <?php
        $stats_teknisi = $db->query("SELECT 
            (SELECT COUNT(*) FROM pengaduan WHERE assigned_teknisi_id = $user_id AND status = 'Diproses') as diproses,
            (SELECT COUNT(*) FROM pengaduan WHERE assigned_teknisi_id = $user_id AND status = 'Selesai') as selesai,
            (SELECT COUNT(*) FROM pengaduan WHERE assigned_teknisi_id = $user_id) as total_tugas
        ")->fetch_assoc();
        ?>
        <div class="profile-card mt-4">
            <h5 class="mb-3">Statistik Kinerja</h5>
            <div class="row text-center">
                <div class="col-4"><div class="h2 text-info"><?php echo $stats_teknisi['diproses']; ?></div><div>Diproses</div></div>
                <div class="col-4"><div class="h2 text-success"><?php echo $stats_teknisi['selesai']; ?></div><div>Selesai</div></div>
                <div class="col-4"><div class="h2 text-primary"><?php echo $stats_teknisi['total_tugas']; ?></div><div>Total Tugas</div></div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Profil -->
    <div class="modal fade" id="editProfilModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #09637E, #088395); color: white;">
                    <h5 class="modal-title">Edit Profil</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="text-center mb-4">
                            <div class="user-avatar-large d-inline-block" style="width:80px;height:80px;font-size:2rem;"><?php echo generateInitials($user['nama']); ?></div>
                        </div>
                        <div class="mb-3"><label class="form-label">Nama Lengkap</label><input type="text" class="form-control" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" required></div>
                        <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo $user['email']; ?>" required></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_profil" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ganti Password -->
    <div class="modal fade" id="gantiPasswordModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #09637E, #088395); color: white;">
                    <h5 class="modal-title">Ganti Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Password Lama</label><input type="password" class="form-control" name="password_lama" required></div>
                        <div class="mb-3"><label class="form-label">Password Baru</label><input type="password" class="form-control" name="password_baru" required></div>
                        <div class="mb-3"><label class="form-label">Konfirmasi Password</label><input type="password" class="form-control" name="konfirmasi_password" required></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="ganti_password" class="btn btn-primary">Ganti</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>