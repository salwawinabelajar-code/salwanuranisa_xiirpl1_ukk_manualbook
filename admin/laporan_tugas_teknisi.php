<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

// Filter
$teknisi_filter = isset($_GET['teknisi']) ? (int)$_GET['teknisi'] : 0;
$status_filter = isset($_GET['status']) ? $db->escape_string($_GET['status']) : '';
$start_date = isset($_GET['start_date']) ? $db->escape_string($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? $db->escape_string($_GET['end_date']) : '';

// Query ambil semua tugas teknisi (pengaduan yang memiliki assigned_teknisi_id)
$query = "SELECT p.*, 
          u.nama as user_nama, 
          t.nama as teknisi_nama,
          t.email as teknisi_email
          FROM pengaduan p
          LEFT JOIN users u ON p.user_id = u.id
          LEFT JOIN users t ON p.assigned_teknisi_id = t.id
          WHERE p.assigned_teknisi_id IS NOT NULL";

if ($teknisi_filter > 0) {
    $query .= " AND p.assigned_teknisi_id = $teknisi_filter";
}
if ($status_filter) {
    $query .= " AND p.status = '$status_filter'";
}
if (!empty($start_date) && !empty($end_date)) {
    $query .= " AND DATE(p.created_at) BETWEEN '$start_date' AND '$end_date'";
}
$query .= " ORDER BY p.created_at DESC";
$result = $db->query($query);
$tugas_list = $result->fetch_all(MYSQLI_ASSOC);

// Ambil daftar teknisi untuk filter dropdown
$teknisi_list = $db->query("SELECT id, nama FROM users WHERE role = 'teknisi' ORDER BY nama")->fetch_all(MYSQLI_ASSOC);

// Export Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="laporan_tugas_teknisi_' . date('Y-m-d_H-i-s') . '.xls"');
    
    echo '<html><head><meta charset="UTF-8"><style>
        th { background: #09637E; color: white; padding: 8px; border: 1px solid #ddd; }
        td { padding: 8px; border: 1px solid #ddd; }
    </style></head><body>';
    echo '<h2>Laporan Tugas Teknisi</h2>';
    echo '<p>Tanggal: ' . date('d F Y H:i:s') . '</p>';
    echo '<table border="1">';
    echo '<tr><th>No</th><th>Tanggal Tugas</th><th>Judul Pengaduan</th><th>Pelapor</th><th>Teknisi</th><th>Prioritas</th><th>Status</th><th>Tanggal Kejadian</th></tr>';
    $no = 1;
    foreach ($tugas_list as $t) {
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . date('d/m/Y H:i', strtotime($t['created_at'])) . '</td>';
        echo '<td>' . htmlspecialchars($t['judul']) . '</td>';
        echo '<td>' . htmlspecialchars($t['user_nama']) . '</td>';
        echo '<td>' . htmlspecialchars($t['teknisi_nama']) . '</td>';
        echo '<td>' . $t['prioritas'] . '</td>';
        echo '<td>' . $t['status'] . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($t['tanggal_kejadian'])) . '</td>';
        echo '</tr>';
    }
    echo '</table></body></html>';
    exit();
}

// Print
if (isset($_GET['print']) && $_GET['print'] == 'true') {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan Tugas Teknisi</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            h2 { color: #09637E; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background: #09637E; color: white; padding: 8px; border: 1px solid #ddd; }
            td { padding: 8px; border: 1px solid #ddd; }
            .header { text-align: center; margin-bottom: 20px; }
            .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="header">
            <h2>Laporan Tugas Teknisi</h2>
            <p>Tanggal Cetak: <?php echo date('d F Y H:i:s'); ?></p>
            <p>Filter: <?php echo $teknisi_filter ? 'Teknisi: ' . htmlspecialchars($teknisi_list[array_search($teknisi_filter, array_column($teknisi_list, 'id'))]['nama'] ?? '') : 'Semua Teknisi'; ?>
            <?php echo $status_filter ? " | Status: $status_filter" : ''; ?>
            <?php echo ($start_date && $end_date) ? " | Periode: $start_date s/d $end_date" : ''; ?>
            </p>
        </div>
        <table>
            <thead>
                <tr><th>No</th><th>Tanggal Tugas</th><th>Judul</th><th>Pelapor</th><th>Teknisi</th><th>Prioritas</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($tugas_list as $t): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                    <td><?php echo htmlspecialchars($t['judul']); ?></td>
                    <td><?php echo htmlspecialchars($t['user_nama']); ?></td>
                    <td><?php echo htmlspecialchars($t['teknisi_nama']); ?></td>
                    <td><?php echo $t['prioritas']; ?></td>
                    <td><?php echo $t['status']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="footer">Dicetak melalui AssetCare</div>
        <script>window.print();</script>
    </body>
    </html>
    <?php
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Tugas Teknisi - AssetCare Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary: #09637E; --secondary: #088395; --accent: #7AB2B2; --light: #EBF4F6; }
        body { background-color: #f8f9fa; }
        .main-content { margin-left: 280px; padding: 20px; transition: all 0.3s; }
        .top-navbar {
            background: white; border-radius: 20px; padding: 15px 25px;
            margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;
        }
        .page-title h4 { color: var(--primary); font-weight: 700; margin: 0; }
        .page-title p { margin: 0; color: #6c757d; font-size: 0.85rem; }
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
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); padding: 0;
        }
        .table th { background: var(--light); color: var(--primary); font-weight: 600; white-space: nowrap; }
        .badge-status { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-menunggu { background: #ffc107; color: #212529; }
        .badge-diproses { background: #0dcaf0; color: white; }
        .badge-selesai { background: #198754; color: white; }
        .badge-ditolak { background: #dc3545; color: white; }
        .btn-export { background: #28a745; color: white; border: none; }
        .btn-print { background: #17a2b8; color: white; border: none; }
        @media (max-width: 992px) { .main-content { margin-left: 0; margin-top: 56px; } }
        @media (max-width: 768px) { .filter-card .row > div { margin-bottom: 10px; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <!-- Top Navbar (diperbaiki seperti halaman riwayat) -->
        <div class="top-navbar">
            <div class="page-title">
                <h4><i class="fas fa-clipboard-list me-2"></i>Laporan Tugas Teknisi</h4>
                <p>Lihat laporan tugas yang diberikan kepada teknisi</p>
            </div>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                    <div class="profile-avatar me-2">
                        <?php echo generateInitials($_SESSION['nama']); ?>
                    </div>
                    <div class="d-none d-md-block">
                        <span class="fw-bold"><?php echo $_SESSION['nama']; ?></span><br>
                        <small class="text-muted">Admin</small>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>

        <!-- Filter -->
        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Teknisi</label>
                    <select name="teknisi" class="form-select">
                        <option value="">Semua Teknisi</option>
                        <?php foreach ($teknisi_list as $t): ?>
                            <option value="<?php echo $t['id']; ?>" <?php echo $teknisi_filter == $t['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['nama']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="Menunggu" <?php echo $status_filter == 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                        <option value="Diproses" <?php echo $status_filter == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                        <option value="Selesai" <?php echo $status_filter == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                        <option value="Ditolak" <?php echo $status_filter == 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>

        <!-- Tombol Export & Print -->
        <div class="d-flex justify-content-end gap-2 mb-3">
            <a href="?<?php echo http_build_query(array_merge($_GET, ['export'=>'excel'])); ?>" class="btn btn-export"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['print'=>'true'])); ?>" target="_blank" class="btn btn-print"><i class="fas fa-print me-1"></i> Print</a>
        </div>

        <!-- Tabel Data -->
        <div class="table-container">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tanggal Tugas</th>
                        <th>Judul Pengaduan</th>
                        <th>Pelapor</th>
                        <th>Teknisi</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Tanggal Kejadian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tugas_list)): ?>
                        <tr><td colspan="9" class="text-center py-4">Belum ada data tugas teknisi</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($tugas_list as $t): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($t['judul']); ?></td>
                            <td><?php echo htmlspecialchars($t['user_nama']); ?></td>
                            <td><?php echo htmlspecialchars($t['teknisi_nama']); ?></td>
                            <td><span class="badge bg-<?php echo $t['prioritas'] == 'Tinggi' ? 'danger' : ($t['prioritas'] == 'Sedang' ? 'warning' : 'success'); ?>"><?php echo $t['prioritas']; ?></span></td>
                            <td><span class="badge-status badge-<?php echo strtolower($t['status']); ?>"><?php echo $t['status']; ?></span></td>
                            <td><?php echo date('d/m/Y', strtotime($t['tanggal_kejadian'])); ?></td>
                            <td><a href="detail_pengaduan.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>