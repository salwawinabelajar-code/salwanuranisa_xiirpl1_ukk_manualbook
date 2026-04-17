<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || $_SESSION['role'] != 'teknisi') {
    redirect('../auth/login.php');
}

$teknisi_id = $_SESSION['user_id'];

// Statistik
$stats = [];
$result = $db->query("SELECT 
    COUNT(*) as total,
    SUM(status = 'Diproses') as diproses,
    SUM(status = 'Selesai') as selesai
    FROM pengaduan WHERE assigned_teknisi_id = $teknisi_id");
$stats = $result->fetch_assoc();

// Tugas hari ini
$today = date('Y-m-d');
$result = $db->query("SELECT COUNT(*) as hari_ini FROM pengaduan 
    WHERE assigned_teknisi_id = $teknisi_id AND DATE(created_at) = '$today'");
$hari_ini = $result->fetch_assoc()['hari_ini'];

// Tugas terbaru (5 tugas, dengan prioritas)
$result = $db->query("SELECT p.*, u.nama as user_nama 
    FROM pengaduan p 
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.assigned_teknisi_id = $teknisi_id 
    ORDER BY p.created_at DESC LIMIT 5");
$recent_tasks = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Teknisi - AssetCare</title>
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
            color: white; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; font-weight: 700;
        }
        .stat-card {
            background: white; border-radius: 20px; padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); transition: all 0.3s;
            height: 100%;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 2.5rem; font-weight: 700; }
        .table-container {
            background: white; border-radius: 15px; overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .table th { background: var(--light); color: var(--primary); font-weight: 600; }
        .badge-status { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .badge-diproses { background: #0dcaf0; color: white; }
        .badge-selesai { background: #198754; color: white; }
        .priority-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .priority-rendah { background: #28a745; color: white; }
        .priority-sedang { background: #ffc107; color: #212529; }
        .priority-tinggi { background: #dc3545; color: white; }
        @media (max-width: 992px) { .main-content { margin-left: 0; margin-top: 56px; } }
        @media (max-width: 768px) { .stat-number { font-size: 1.8rem; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="top-navbar">
            <div class="page-title">
                <h4><i class="fas fa-tachometer-alt me-2"></i>Dashboard Teknisi</h4>
                <p class="mb-0 text-muted small">Selamat datang, <?php echo $_SESSION['nama']; ?></p>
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

        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card text-center">
                    <div class="stat-number text-primary"><?php echo $hari_ini; ?></div>
                    <div class="text-muted">Tugas Hari Ini</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card text-center">
                    <div class="stat-number text-info"><?php echo $stats['diproses'] ?? 0; ?></div>
                    <div class="text-muted">Sedang Diproses</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card text-center">
                    <div class="stat-number text-success"><?php echo $stats['selesai'] ?? 0; ?></div>
                    <div class="text-muted">Selesai</div>
                </div>
            </div>
        </div>

        <div class="table-container">
            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                    <h5 class="mb-0">Tugas Terbaru (5 Terakhir)</h5>
                    <a href="tugas.php" class="btn btn-primary btn-sm">Lihat Semua Tugas <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal Kejadian</th>
                                <th>Judul</th>
                                <th>Pelapor</th>
                                <th>Prioritas</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($recent_tasks)): ?>
                            <tr><td colspan="7" class="text-center">Belum ada tugas</td></tr>
                            <?php else: foreach($recent_tasks as $idx=>$t): 
                                $priority_class = '';
                                if($t['prioritas'] == 'Rendah') $priority_class = 'priority-rendah';
                                elseif($t['prioritas'] == 'Sedang') $priority_class = 'priority-sedang';
                                else $priority_class = 'priority-tinggi';
                            ?>
                            <tr>
                                <td><?php echo $idx+1; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($t['tanggal_kejadian'])); ?></td>
                                <td><?php echo htmlspecialchars($t['judul']); ?></td>
                                <td><?php echo htmlspecialchars($t['user_nama']); ?></td>
                                <td><span class="priority-badge <?php echo $priority_class; ?>"><?php echo $t['prioritas']; ?></span></td>
                                <td><span class="badge-status badge-<?php echo strtolower($t['status']); ?>"><?php echo $t['status']; ?></span></td>
                                <td><a href="detail_tugas.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> Detail</a></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>