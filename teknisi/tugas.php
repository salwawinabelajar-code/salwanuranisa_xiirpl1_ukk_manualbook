<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || $_SESSION['role'] != 'teknisi') {
    redirect('../auth/login.php');
}

$teknisi_id = $_SESSION['user_id'];
$search = isset($_GET['search']) ? $db->escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $db->escape_string($_GET['status']) : '';

$query = "SELECT p.*, u.nama as user_nama FROM pengaduan p 
          LEFT JOIN users u ON p.user_id = u.id 
          WHERE p.assigned_teknisi_id = $teknisi_id";
if ($status_filter) $query .= " AND p.status = '$status_filter'";
if ($search) $query .= " AND (p.judul LIKE '%$search%' OR p.deskripsi LIKE '%$search%' OR u.nama LIKE '%$search%')";
$query .= " ORDER BY FIELD(p.status, 'Diproses', 'Selesai'), p.created_at DESC";
$tugas = $db->query($query)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Tugas - AssetCare Teknisi</title>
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
        .filter-card {
            background: white; border-radius: 15px; padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 20px;
        }
        .table-container {
            background: white; border-radius: 15px; overflow-x: auto;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .table th { background: var(--light); color: var(--primary); font-weight: 600; white-space: nowrap; }
        .badge-status { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .badge-diproses { background: #0dcaf0; color: white; }
        .badge-selesai { background: #198754; color: white; }
        .priority-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .priority-rendah { background: #28a745; color: white; }
        .priority-sedang { background: #ffc107; color: #212529; }
        .priority-tinggi { background: #dc3545; color: white; }
        @media (max-width: 992px) { .main-content { margin-left: 0; margin-top: 56px; } }
        @media (max-width: 768px) { .table th, .table td { font-size: 0.8rem; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="top-navbar">
            <div class="page-title">
                <h4><i class="fas fa-tasks me-2"></i>Daftar Tugas</h4>
                <p class="mb-0 text-muted small">Kelola semua tugas yang ditugaskan kepada Anda</p>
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

        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Cari Tugas</label>
                    <input type="text" name="search" class="form-control" placeholder="Judul, deskripsi, atau pelapor..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Diproses" <?php echo $status_filter=='Diproses'?'selected':''; ?>>Diproses</option>
                        <option value="Selesai" <?php echo $status_filter=='Selesai'?'selected':''; ?>>Selesai</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="tugas.php" class="btn btn-outline-secondary w-100"><i class="fas fa-redo me-1"></i> Reset</a>
                </div>
            </form>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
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
                        <?php if(empty($tugas)): ?>
                            <tr><td colspan="7" class="text-center py-4">Belum ada tugas yang ditugaskan</td></tr>
                        <?php else: foreach($tugas as $idx=>$t):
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>