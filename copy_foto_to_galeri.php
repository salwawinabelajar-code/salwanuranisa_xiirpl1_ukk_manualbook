<?php
require_once 'config/database.php';
$db = new Database();

$galeri_dir = 'assets/uploads/galeri/';
$admin_foto_dir = 'assets/uploads/admin_foto/';
$user_upload_dir = 'assets/uploads/';

if (!is_dir($galeri_dir)) {
    mkdir($galeri_dir, 0777, true);
}

// Ambil semua data galeri
$result = $db->query("SELECT id, foto_before, foto_after FROM galeri");
if ($result && $result->num_rows > 0) {
    $updated = 0;
    while ($row = $result->fetch_assoc()) {
        // Copy foto_after dari admin_foto ke galeri
        $source = $admin_foto_dir . $row['foto_after'];
        $dest = $galeri_dir . $row['foto_after'];
        if (file_exists($source) && !file_exists($dest)) {
            copy($source, $dest);
            echo "✅ Copy foto_after: " . $row['foto_after'] . "<br>";
            $updated++;
        }
        
        // Copy foto_before dari uploads user ke galeri
        $source_before = $user_upload_dir . $row['foto_before'];
        $dest_before = $galeri_dir . $row['foto_before'];
        if (file_exists($source_before) && !file_exists($dest_before)) {
            copy($source_before, $dest_before);
            echo "✅ Copy foto_before: " . $row['foto_before'] . "<br>";
            $updated++;
        }
    }
    echo "<hr>Total file yang disalin: $updated";
} else {
    echo "Tidak ada data galeri.";
}
?>