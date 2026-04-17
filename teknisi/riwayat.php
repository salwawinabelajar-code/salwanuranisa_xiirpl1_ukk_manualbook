<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || $_SESSION['role'] != 'teknisi') {
    redirect('../auth/login.php');
}

$teknisi_id = $_SESSION['user_id'];
$search = isset($_GET['search']) ? $db->escape_string($_GET['search']) : '';
$start_date = isset($_GET['start_date']) ? $db->escape_string($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? $db->escape_string($_GET['end_date']) : '';

// Query tugas selesai
$query = "SELECT p.*, u.nama as user_nama 
          FROM pengaduan p 
          LEFT JOIN users u ON p.user_id = u.id 
          WHERE p.assigned_teknisi_id = $teknisi_id AND p.status = 'Selesai'";
if ($search) $query .= " AND (p.judul LIKE '%$search%' OR p.deskripsi LIKE '%$search%' OR u.nama LIKE '%$search%')";
if ($start_date && $end_date) $query .= " AND DATE(p.updated_at) BETWEEN '$start_date' AND '$end_date'";
$query .= " ORDER BY p.updated_at DESC";
$riwayat = $db->query($query)->fetch_all(MYSQLI_ASSOC);

// Export Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="riwayat_tugas_teknisi_' . date('Y-m-d') . '.xls"');
    echo '<html><head><meta charset="UTF-8"><style>th{background:#09637E;color:#fff;}</style></head><body>';
    echo '<h2>Riwayat Tugas Teknisi</h2>';
    echo '<p>Nama Teknisi: ' . $_SESSION['nama'] . '</p>';
    echo '<p>Tanggal Export: ' . date('d F Y H:i:s') . '</p>';
    echo '<table border="1">';
    echo '<tr><th>No</th><th>Judul</th><th>Pelapor</th><th>Prioritas</th><th>Tanggal Selesai</th><th>Catatan</th></tr>';
    $no=1;
    foreach($riwayat as $r){
        echo "<tr><td>$no</td><td>{$r['judul']}</td><td>{$r['user_nama']}</td><td>{$r['prioritas']}</td><td>".date('d/m/Y H:i',strtotime($r['updated_at']))."</td><td>{$r['catatan_admin']}</td></tr>";
        $no++;
    }
    echo '</table></body></html>';
    exit();
}

// Print
if (isset($_GET['print']) && $_GET['print'] == 'true') {
    ?>
    <!DOCTYPE html>
    <html><head><meta charset="UTF-8"><title>Riwayat Tugas Teknisi</title>
    <style>body{font-family:Arial;padding:20px;} table{border-collapse:collapse;width:100%;} th,td{border:1px solid #ddd;padding:8px;} th{background:#09637E;color:white;}</style></head>
    <body><h2 style="text-align:center">Riwayat Tugas Teknisi</h2><p>Nama: <?php echo $_SESSION['nama']; ?></p><p>Tanggal Cetak: <?php echo date('d F Y H:i:s'); ?></p>
    <table><tr><th>No</th><th>Judul</th><th>Pelapor</th><th>Prioritas</th><th>Tanggal Selesai</th><th>Catatan</th></tr>
    <?php $no=1; foreach($riwayat as $r): ?>
    <tr><td><?=$no++?></td><td><?=htmlspecialchars($r['judul'])?></td><td><?=htmlspecialchars($r['user_nama'])?></td><td><?=$r['prioritas']?></td><td><?=date('d/m/Y H:i',strtotime($r['updated_at']))?></td><td><?=htmlspecialchars($r['catatan_admin'])?></td></tr>
    <?php endforeach; ?>
    </table><script>window.print();</script></body></html>
    <?php exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Tugas - AssetCare Teknisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary: #09637E; --secondary: #088395; --accent: #7AB2B2; --light: #EBF4F6; }
        body { background-color: #f8f9fa; }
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
        .btn-export { background: #28a745; color: white; border: none; }
        .btn-print { background: #17a2b8; color: white; border: none; }
        @media (max-width: 992px) { .main-content { margin-left: 0; margin-top: 56px; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="top-navbar">
            <div class="page-title">
                <h4><i class="fas fa-history me-2"></i>Riwayat Tugas Selesai</h4>
                <p class="mb-0 text-muted small">Lihat semua tugas yang telah Anda selesaikan</p>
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
                <div class="col-md-4">
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-control" placeholder="Judul, deskripsi, pelapor..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                    <a href="riwayat.php" class="btn btn-outline-secondary"><i class="fas fa-redo"></i></a>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-3">
            <a href="?<?php echo http_build_query(array_merge($_GET,['export'=>'excel'])); ?>" class="btn btn-export"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
            <a href="?<?php echo http_build_query(array_merge($_GET,['print'=>'true'])); ?>" target="_blank" class="btn btn-print"><i class="fas fa-print me-1"></i> Print</a>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Judul</th>
                            <th>Pelapor</th>
                            <th>Prioritas</th>
                            <th>Tanggal Selesai</th>
                            <th>Catatan Perbaikan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($riwayat)): ?>
                            <tr><td colspan="7" class="text-center py-4">Belum ada riwayat tugas selesai</td></tr>
                        <?php else: foreach($riwayat as $idx=>$r): ?>
                        <tr>
                            <td><?php echo $idx+1; ?></td>
                            <td><?php echo htmlspecialchars($r['judul']); ?></td>
                            <td><?php echo htmlspecialchars($r['user_nama']); ?></td>
                            <td><span class="badge bg-<?php echo $r['prioritas']=='Tinggi'?'danger':($r['prioritas']=='Sedang'?'warning':'success'); ?>"><?php echo $r['prioritas']; ?></span></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($r['updated_at'])); ?></td>
                            <td><?php echo nl2br(htmlspecialchars(substr($r['catatan_admin'],0,80))); ?>...</td>
                            <td><a href="detail_tugas.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> Detail</a></td>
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