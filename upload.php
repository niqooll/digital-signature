<?php
// ========================
// FILE: upload.php
// ========================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Dokumen - Digital Signature System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">🔐 Digital Signature System</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link active" href="upload.php">Upload Dokumen</a>
                <a class="nav-link" href="verify.php">Verifikasi</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>📤 Upload Dokumen</h4>
                    </div>
                    <div class="card-body">
                        <?php
                        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
                            try {
                                require_once 'vendor/autoload.php';
                                require_once 'classes/Database.php';
                                require_once 'classes/DigitalSignature.php';
                                require_once 'classes/QRGenerator.php';

                                // Validasi upload
                                $uploadedFile = $_FILES['document'];
                                if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
                                    throw new Exception("Error uploading file: " . $uploadedFile['error']);
                                }

                                // Validasi tipe file (opsional - sesuaikan kebutuhan)
                                $allowedTypes = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt'];
                                $fileExtension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
                                
                                if (!in_array($fileExtension, $allowedTypes)) {
                                    throw new Exception("Tipe file tidak didukung. Gunakan: " . implode(', ', $allowedTypes));
                                }

                                // Setup direktori upload
                                $uploadDir = 'uploads/';
                                if (!file_exists($uploadDir)) {
                                    mkdir($uploadDir, 0755, true);
                                }

                                // Generate nama file unik
                                $filename = uniqid() . '_' . $uploadedFile['name'];
                                $filepath = $uploadDir . $filename;

                                // Pindahkan file
                                if (!move_uploaded_file($uploadedFile['tmp_name'], $filepath)) {
                                    throw new Exception("Gagal menyimpan file");
                                }

                                // Generate hash dan signature
                                $digitalSig = new DigitalSignature();
                                $fileHash = $digitalSig->generateFileHash($filepath);
                                $signature = $digitalSig->signData($fileHash);

                                // Simpan ke database
                                $db = new Database();
                                $documentId = $db->insertDocument($filename, $uploadedFile['name'], $fileHash, $signature);

                                // Generate QR Code
                                $payload = $digitalSig->createPayload($documentId, $uploadedFile['name'], $fileHash, $signature);
                                $qrGenerator = new QRGenerator();
                                $qrFilename = $qrGenerator->generateQR($payload, 'qr_doc_' . $documentId . '.png');

                                // Update database dengan QR filename
                                $updateSql = "UPDATE documents SET qr_code = ? WHERE id = ?";
                                $stmt = $db->pdo->prepare($updateSql);
                                $stmt->execute([$qrFilename, $documentId]);

                                // Log aktivitas
                                $db->logActivity($documentId, 'upload', 'success', 'Document uploaded and signed successfully');

                                $success = true;
                                $resultData = [
                                    'document_id' => $documentId,
                                    'filename' => $uploadedFile['name'],
                                    'hash' => $fileHash,
                                    'qr_code' => $qrFilename,
                                    'payload' => $payload
                                ];

                            } catch (Exception $e) {
                                $error = $e->getMessage();
                                if (isset($documentId)) {
                                    $db->logActivity($documentId, 'upload', 'failed', $error);
                                }
                            }
                        }
                        ?>

                        <?php if (isset($success) && $success): ?>
                        <div class="alert alert-success">
                            <h5>✅ Dokumen berhasil diupload dan ditandatangani!</h5>
                            <hr>
                            <p><strong>ID Dokumen:</strong> <?= $resultData['document_id'] ?></p>
                            <p><strong>Nama File:</strong> <?= htmlspecialchars($resultData['filename']) ?></p>
                            <p><strong>Hash SHA-256:</strong> <code><?= $resultData['hash'] ?></code></p>
                            
                            <div class="mt-3">
                                <h6>QR Code untuk Verifikasi:</h6>
                                <img src="qr_codes/<?= $resultData['qr_code'] ?>" alt="QR Code" class="img-fluid" style="max-width: 200px;">
                                <br><br>
                                <a href="qr_codes/<?= $resultData['qr_code'] ?>" class="btn btn-sm btn-outline-primary" download>Download QR Code</a>
                                <a href="verify.php?doc_id=<?= $resultData['document_id'] ?>" class="btn btn-sm btn-success">Verifikasi Sekarang</a>
                            </div>
                            
                            <div class="mt-3">
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#payloadDetails">
                                    Lihat Payload QR
                                </button>
                                <div class="collapse mt-2" id="payloadDetails">
                                    <div class="card card-body">
                                        <small><code><?= htmlspecialchars($resultData['payload']) ?></code></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php elseif (isset($error)): ?>
                        <div class="alert alert-danger">
                            <strong>❌ Error:</strong> <?= htmlspecialchars($error) ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="document" class="form-label">Pilih Dokumen</label>
                                <input type="file" class="form-control" id="document" name="document" required>
                                <div class="form-text">
                                    Tipe file yang didukung: PDF, DOC, DOCX, JPG, JPEG, PNG, TXT (Max: 10MB)
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="agreement" required>
                                    <label class="form-check-label" for="agreement">
                                        Saya menyetujui bahwa dokumen ini akan dibuat tanda tangan digitalnya
                                    </label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                🔒 Upload dan Buat Tanda Tangan Digital
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h5>ℹ️ Informasi Proses</h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li><strong>Upload Dokumen:</strong> File akan diupload ke server dengan nama unik</li>
                            <li><strong>Generate Hash:</strong> Sistem membuat hash SHA-256 dari file</li>
                            <li><strong>Digital Signature:</strong> Hash ditandatangani menggunakan RSA private key</li>
                            <li><strong>QR Code:</strong> Payload berisi signature dibuat menjadi QR Code</li>
                            <li><strong>Penyimpanan:</strong> Metadata disimpan ke database untuk verifikasi</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>