<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Tanda Tangan Digital</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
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
                <div class="jumbotron bg-primary text-white p-4 rounded">
                    <h1 class="display-4">Sistem Tanda Tangan Digital</h1>
                    <p class="lead">Sistem keamanan dokumen menggunakan tanda tangan digital dan QR Code untuk verifikasi keaslian.</p>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h5 class="card-title">📄 Upload Dokumen</h5>
                        <p class="card-text">Unggah dokumen untuk dibuat tanda tangan digital dan QR Code.</p>
                        <a href="upload.php" class="btn btn-primary">Upload Sekarang</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h5 class="card-title">🔍 Verifikasi QR</h5>
                        <p class="card-text">Verifikasi keaslian dokumen menggunakan QR Code atau token manual.</p>
                        <a href="verify.php" class="btn btn-success">Verifikasi</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h5 class="card-title">📊 Daftar Dokumen</h5>
                        <p class="card-text">Lihat semua dokumen yang telah diupload dan statusnya.</p>
                        <a href="list.php" class="btn btn-info">Lihat Daftar</a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (file_exists('classes/Database.php')): ?>
        <div class="row mt-4">
            <div class="col-md-12">
                <h3>Dokumen Terbaru</h3>
                <?php
                try {
                    require_once 'classes/Database.php';
                    $db = new Database();
                    $documents = array_slice($db->getAllDocuments(), 0, 5);
                    
                    if (!empty($documents)):
                ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama File</th>
                                <th>Tanggal Upload</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td><?= $doc['id'] ?></td>
                                <td><?= htmlspecialchars($doc['original_name']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($doc['created_at'])) ?></td>
                                <td><span class="badge bg-success">Aktif</span></td>
                                <td>
                                    <a href="verify.php?doc_id=<?= $doc['id'] ?>" class="btn btn-sm btn-outline-primary">Verifikasi</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info">Belum ada dokumen yang diupload.</div>
                <?php endif; ?>
                <?php
                } catch (Exception $e) {
                    echo '<div class="alert alert-warning">Database belum dikonfigurasi dengan benar.</div>';
                }
                ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p>&copy; 2025 Digital Signature System - Skripsi Project</p>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>