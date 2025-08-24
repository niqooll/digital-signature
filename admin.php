<?php
// ========================
// FILE: admin.php (Simple admin panel)
// ========================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Digital Signature System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">🔐 Digital Signature System</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link active" href="admin.php">Admin</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h2>👑 Admin Panel</h2>
                <p class="text-muted">Manage system and view statistics</p>
            </div>
        </div>

        <?php
        try {
            require_once 'classes/Database.php';
            require_once 'utils.php';
            
            $db = new Database();
            
            // Get statistics
            $totalDocs = count($db->getAllDocuments());
            
            $stmt = $db->pdo->prepare("SELECT COUNT(*) as count FROM activity_logs WHERE action = 'verify'");
            $stmt->execute();
            $totalVerifications = $stmt->fetch()['count'];
            
            $stmt = $db->pdo->prepare("SELECT COUNT(*) as count FROM activity_logs WHERE action = 'verify' AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $todayVerifications = $stmt->fetch()['count'];
            
            $stmt = $db->pdo->prepare("SELECT COUNT(*) as count FROM activity_logs WHERE result = 'failed' AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $todayFailures = $stmt->fetch()['count'];
            
        ?>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-file-alt fa-2x"></i>
                            </div>
                            <div>
                                <h4 class="mb-0"><?= $totalDocs ?></h4>
                                <small>Total Dokumen</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-check-circle fa-2x"></i>
                            </div>
                            <div>
                                <h4 class="mb-0"><?= $totalVerifications ?></h4>
                                <small>Total Verifikasi</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-clock fa-2x"></i>
                            </div>
                            <div>
                                <h4 class="mb-0"><?= $todayVerifications ?></h4>
                                <small>Verifikasi Hari Ini</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-exclamation-triangle fa-2x"></i>
                            </div>
                            <div>
                                <h4 class="mb-0"><?= $todayFailures ?></h4>
                                <small>Gagal Hari Ini</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header">
                <h5>📊 Aktivitas Terbaru</h5>
            </div>
            <div class="card-body">
                <?php
                $stmt = $db->pdo->prepare("
                    SELECT al.*, d.original_name 
                    FROM activity_logs al 
                    LEFT JOIN documents d ON al.document_id = d.id 
                    ORDER BY al.created_at DESC 
                    LIMIT 20
                ");
                $stmt->execute();
                $activities = $stmt->fetchAll();
                
                if (!empty($activities)):
                ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Aksi</th>
                                <th>Dokumen</th>
                                <th>Status</th>
                                <th>IP Address</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td><?= date('H:i:s', strtotime($activity['created_at'])) ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?= ucfirst($activity['action']) ?></span>
                                </td>
                                <td><?= $activity['original_name'] ? htmlspecialchars($activity['original_name']) : '-' ?></td>
                                <td>
                                    <span class="badge <?= $activity['result'] === 'success' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= ucfirst($activity['result']) ?>
                                    </span>
                                </td>
                                <td><small><?= $activity['ip_address'] ?></small></td>
                                <td><small><?= htmlspecialchars($activity['details'] ?? '') ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">Belum ada aktivitas.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- System Actions -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6>🔧 System Actions</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="setup.php" class="btn btn-outline-primary">🔧 Setup System</a>
                            <button class="btn btn-outline-warning" onclick="cleanupFiles()">🧹 Cleanup Old Files</button>
                            <a href="api.php/documents" target="_blank" class="btn btn-outline-info">🔌 Test API</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6>💾 System Info</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>PHP Version:</strong> <?= phpversion() ?></p>
                        <p><strong>OpenSSL:</strong> <?= extension_loaded('openssl') ? '✅ Available' : '❌ Not Available' ?></p>
                        <p><strong>GD Extension:</strong> <?= extension_loaded('gd') ? '✅ Available' : '❌ Not Available' ?></p>
                        <p><strong>Upload Max Size:</strong> <?= ini_get('upload_max_filesize') ?></p>
                        <p><strong>Memory Limit:</strong> <?= ini_get('memory_limit') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <?php
        } catch (Exception $e) {
            echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
    <script>
        function cleanupFiles() {
            if (confirm('Are you sure you want to cleanup old files?')) {
                // This would typically make an AJAX call to a cleanup endpoint
                alert('Cleanup functionality would be implemented here');
            }
        }
    </script>
</body>
</html>