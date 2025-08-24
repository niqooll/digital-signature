<?php
// ========================
// FILE: list.php
// ========================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Dokumen - Digital Signature System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">🔐 Digital Signature System</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="upload.php">Upload Dokumen</a>
                <a class="nav-link" href="verify.php">Verifikasi</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4>📋 Daftar Semua Dokumen</h4>
                        <a href="upload.php" class="btn btn-primary btn-sm">+ Upload Baru</a>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            require_once 'classes/Database.php';
                            $db = new Database();
                            $documents = $db->getAllDocuments();
                            
                            if (!empty($documents)):
                        ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama File</th>
                                        <th>Hash SHA-256</th>
                                        <th>Tanggal Upload</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($documents as $doc): ?>
                                    <tr>
                                        <td><?= $doc['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($doc['original_name']) ?></strong>
                                            <br><small class="text-muted"><?= $doc['filename'] ?></small>
                                        </td>
                                        <td>
                                            <code class="small"><?= substr($doc['file_hash'], 0, 16) ?>...</code>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($doc['created_at'])) ?></td>
                                        <td>
                                            <span class="badge bg-success">Aktif</span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="verify.php?doc_id=<?= $doc['id'] ?>" class="btn btn-outline-primary">
                                                    🔍 Verifikasi
                                                </a>
                                                <?php if ($doc['qr_code'] && file_exists('qr_codes/' . $doc['qr_code'])): ?>
                                                <a href="qr_codes/<?= $doc['qr_code'] ?>" class="btn btn-outline-secondary" download>
                                                    📱 QR Code
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <small class="text-muted">
                                Total: <?= count($documents) ?> dokumen
                            </small>
                        </div>
                        
                        <?php else: ?>
                        <div class="text-center py-5">
                            <h5 class="text-muted">Belum Ada Dokumen</h5>
                            <p class="text-muted">Silakan upload dokumen pertama Anda</p>
                            <a href="upload.php" class="btn btn-primary">Upload Dokumen</a>
                        </div>
                        <?php endif; ?>
                        
                        <?php
                        } catch (Exception $e) {
                            echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>