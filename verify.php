<?php
// ========================
// FILE: verify.php
// ========================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Dokumen - Digital Signature System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qr-scanner/1.4.2/qr-scanner.umd.min.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">🔐 Digital Signature System</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="upload.php">Upload Dokumen</a>
                <a class="nav-link active" href="verify.php">Verifikasi</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>🔍 Verifikasi Dokumen</h4>
                    </div>
                    <div class="card-body">
                        <?php
                        $verificationResult = null;
                        $error = null;

                        // Handle verifikasi berdasarkan ID dokumen
                        if (isset($_GET['doc_id'])) {
                            try {
                                require_once 'classes/Database.php';
                                require_once 'classes/DigitalSignature.php';

                                $db = new Database();
                                $document = $db->getDocument($_GET['doc_id']);

                                if ($document) {
                                    $digitalSig = new DigitalSignature();
                                    $filepath = 'uploads/' . $document['filename'];
                                    
                                    if (file_exists($filepath)) {
                                        $currentHash = $digitalSig->generateFileHash($filepath);
                                        $isHashValid = ($currentHash === $document['file_hash']);
                                        $isSignatureValid = $digitalSig->verifySignature($document['file_hash'], $document['signature']);

                                        $verificationResult = [
                                            'valid' => $isHashValid && $isSignatureValid,
                                            'document' => $document,
                                            'current_hash' => $currentHash,
                                            'hash_match' => $isHashValid,
                                            'signature_valid' => $isSignatureValid,
                                            'verification_time' => date('Y-m-d H:i:s')
                                        ];

                                        $db->logActivity($document['id'], 'verify', 
                                            $verificationResult['valid'] ? 'success' : 'failed', 
                                            'Verification via document ID');
                                    } else {
                                        throw new Exception("File dokumen tidak ditemukan di server");
                                    }
                                } else {
                                    throw new Exception("Dokumen dengan ID tersebut tidak ditemukan");
                                }
                            } catch (Exception $e) {
                                $error = $e->getMessage();
                            }
                        }

                        // Handle verifikasi manual payload
                        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payload'])) {
                            try {
                                require_once 'classes/Database.php';
                                require_once 'classes/DigitalSignature.php';

                                $payload = trim($_POST['payload']);
                                $digitalSig = new DigitalSignature();
                                $data = $digitalSig->parsePayload($payload);

                                $db = new Database();
                                $document = $db->getDocument($data['document_id']);

                                if ($document) {
                                    // Verifikasi hash dokumen
                                    $filepath = 'uploads/' . $document['filename'];
                                    if (file_exists($filepath)) {
                                        $currentHash = $digitalSig->generateFileHash($filepath);
                                        $isHashValid = ($currentHash === $document['file_hash'] && $currentHash === $data['file_hash']);
                                        $isSignatureValid = $digitalSig->verifySignature($data['file_hash'], $data['signature']);

                                        $verificationResult = [
                                            'valid' => $isHashValid && $isSignatureValid,
                                            'document' => $document,
                                            'payload_data' => $data,
                                            'current_hash' => $currentHash,
                                            'hash_match' => $isHashValid,
                                            'signature_valid' => $isSignatureValid,
                                            'verification_time' => date('Y-m-d H:i:s')
                                        ];

                                        $db->logActivity($document['id'], 'verify', 
                                            $verificationResult['valid'] ? 'success' : 'failed', 
                                            'Verification via manual payload');
                                    } else {
                                        throw new Exception("File dokumen tidak ditemukan di server");
                                    }
                                } else {
                                    throw new Exception("Dokumen tidak ditemukan dalam database");
                                }
                            } catch (Exception $e) {
                                $error = $e->getMessage();
                            }
                        }
                        ?>

                        <!-- Hasil Verifikasi -->
                        <?php if ($verificationResult): ?>
                        <div class="alert <?= $verificationResult['valid'] ? 'alert-success' : 'alert-danger' ?>">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <?= $verificationResult['valid'] ? '✅' : '❌' ?>
                                </div>
                                <div>
                                    <h5 class="alert-heading mb-1">
                                        <?= $verificationResult['valid'] ? 'DOKUMEN VALID' : 'DOKUMEN TIDAK VALID' ?>
                                    </h5>
                                    <p class="mb-0">
                                        <?= $verificationResult['valid'] 
                                            ? 'Dokumen telah terverifikasi dan tidak mengalami perubahan' 
                                            : 'Dokumen tidak dapat diverifikasi atau telah mengalami perubahan' ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Detail Verifikasi -->
                        <div class="card">
                            <div class="card-header">
                                <h6>📋 Detail Verifikasi</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>ID Dokumen:</strong> <?= $verificationResult['document']['id'] ?></p>
                                        <p><strong>Nama File:</strong> <?= htmlspecialchars($verificationResult['document']['original_name']) ?></p>
                                        <p><strong>Tanggal Upload:</strong> <?= date('d/m/Y H:i:s', strtotime($verificationResult['document']['created_at'])) ?></p>
                                        <p><strong>Waktu Verifikasi:</strong> <?= $verificationResult['verification_time'] ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Status Hash:</strong> 
                                            <span class="badge <?= $verificationResult['hash_match'] ? 'bg-success' : 'bg-danger' ?>">
                                                <?= $verificationResult['hash_match'] ? 'Valid' : 'Invalid' ?>
                                            </span>
                                        </p>
                                        <p><strong>Status Signature:</strong> 
                                            <span class="badge <?= $verificationResult['signature_valid'] ? 'bg-success' : 'bg-danger' ?>">
                                                <?= $verificationResult['signature_valid'] ? 'Valid' : 'Invalid' ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <hr>
                                <div class="accordion" id="hashAccordion">
                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#hashDetails">
                                                Detail Hash Verification
                                            </button>
                                        </h2>
                                        <div id="hashDetails" class="accordion-collapse collapse" data-bs-parent="#hashAccordion">
                                            <div class="accordion-body">
                                                <p><strong>Hash Tersimpan:</strong></p>
                                                <code class="d-block mb-2"><?= $verificationResult['document']['file_hash'] ?></code>
                                                
                                                <p><strong>Hash Saat Ini:</strong></p>
                                                <code class="d-block mb-2"><?= $verificationResult['current_hash'] ?></code>
                                                
                                                <?php if (isset($verificationResult['payload_data'])): ?>
                                                <p><strong>Hash dari QR:</strong></p>
                                                <code class="d-block"><?= $verificationResult['payload_data']['file_hash'] ?></code>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php elseif ($error): ?>
                        <div class="alert alert-danger">
                            <strong>❌ Error:</strong> <?= htmlspecialchars($error) ?>
                        </div>
                        <?php endif; ?>

                        <!-- Form Verifikasi Manual -->
                        <div class="mt-4">
                            <ul class="nav nav-tabs" id="verifyTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual" type="button">
                                        📝 Input Manual
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="camera-tab" data-bs-toggle="tab" data-bs-target="#camera" type="button">
                                        📷 Scan QR Code
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="upload-tab" data-bs-toggle="tab" data-bs-target="#upload" type="button">
                                        🖼️ Upload QR Image
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content mt-3" id="verifyTabsContent">
                                <!-- Manual Input -->
                                <div class="tab-pane fade show active" id="manual" role="tabpanel">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="payload" class="form-label">Payload QR Code</label>
                                            <textarea class="form-control" id="payload" name="payload" rows="4" 
                                                placeholder='{"document_id":1,"filename":"document.pdf","file_hash":"abc123...","signature":"def456...","timestamp":1234567890}'></textarea>
                                            <div class="form-text">
                                                Paste payload JSON dari QR Code yang ingin diverifikasi
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary">🔍 Verifikasi</button>
                                    </form>
                                </div>

                                <!-- Camera Scanner -->
                                <div class="tab-pane fade" id="camera" role="tabpanel">
                                    <div class="text-center">
                                        <video id="qr-video" width="100%" style="max-width: 400px; border: 2px dashed #ccc;"></video>
                                        <br><br>
                                        <button id="start-camera" class="btn btn-success me-2">📷 Start Camera</button>
                                        <button id="stop-camera" class="btn btn-danger">⏹️ Stop Camera</button>
                                        <div id="cam-result" class="mt-3"></div>
                                    </div>
                                </div>

                                <!-- Upload QR Image -->
                                <div class="tab-pane fade" id="upload" role="tabpanel">
                                    <div class="mb-3">
                                        <label for="qr-file" class="form-label">Upload QR Code Image</label>
                                        <input type="file" class="form-control" id="qr-file" accept="image/*">
                                        <div class="form-text">Upload gambar QR Code untuk dibaca otomatis</div>
                                    </div>
                                    <div id="upload-result"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6>🏃‍♂️ Quick Verification</h6>
                    </div>
                    <div class="card-body">
                        <p>Masukkan ID dokumen untuk verifikasi cepat:</p>
                        <form method="GET">
                            <div class="input-group">
                                <input type="number" class="form-control" name="doc_id" placeholder="ID Dokumen" required>
                                <button class="btn btn-outline-secondary" type="submit">Go</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h6>ℹ️ Cara Verifikasi</h6>
                    </div>
                    <div class="card-body">
                        <ol class="small">
                            <li><strong>Input Manual:</strong> Copy-paste payload JSON dari QR Code</li>
                            <li><strong>Scan Camera:</strong> Gunakan kamera untuk scan QR Code langsung</li>
                            <li><strong>Upload Image:</strong> Upload foto QR Code untuk dibaca</li>
                            <li><strong>Quick ID:</strong> Masukkan ID dokumen jika diketahui</li>
                        </ol>
                    </div>
                </div>

                <?php if (file_exists('classes/Database.php')): ?>
                <div class="card mt-3">
                    <div class="card-header">
                        <h6>📊 Statistik Verifikasi</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            require_once 'classes/Database.php';
                            $db = new Database();
                            
                            // Get statistics
                            $totalDocs = count($db->getAllDocuments());
                            
                            // Count verifications today
                            $stmt = $db->pdo->prepare("SELECT COUNT(*) as count FROM activity_logs WHERE action = 'verify' AND DATE(created_at) = CURDATE()");
                            $stmt->execute();
                            $todayVerifications = $stmt->fetch()['count'];
                            
                            echo "<p><strong>Total Dokumen:</strong> $totalDocs</p>";
                            echo "<p><strong>Verifikasi Hari Ini:</strong> $todayVerifications</p>";
                        } catch (Exception $e) {
                            echo "<p class='text-muted'>Statistik tidak tersedia</p>";
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
    <script>
        // QR Code Scanner functionality
        let scanner = null;

        document.getElementById('start-camera').addEventListener('click', function() {
            startQRScanner();
        });

        document.getElementById('stop-camera').addEventListener('click', function() {
            stopQRScanner();
        });

        function startQRScanner() {
            const video = document.getElementById('qr-video');
            const resultDiv = document.getElementById('cam-result');
            
            if (typeof QrScanner !== 'undefined') {
                scanner = new QrScanner(video, result => {
                    resultDiv.innerHTML = `
                        <div class="alert alert-success">
                            <strong>QR Code terdeteksi!</strong><br>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="payload" value="${result}">
                                <button type="submit" class="btn btn-sm btn-primary mt-2">Verifikasi Sekarang</button>
                            </form>
                        </div>
                        <div class="mt-2">
                            <small><strong>Payload:</strong></small>
                            <div class="border p-2 mt-1">
                                <small><code>${result}</code></small>
                            </div>
                        </div>
                    `;
                    stopQRScanner();
                });
                
                scanner.start().then(() => {
                    document.getElementById('start-camera').disabled = true;
                    document.getElementById('stop-camera').disabled = false;
                    resultDiv.innerHTML = '<div class="alert alert-info">Kamera aktif. Arahkan ke QR Code...</div>';
                }).catch(err => {
                    resultDiv.innerHTML = '<div class="alert alert-danger">Error: ' + err + '</div>';
                });
            } else {
                resultDiv.innerHTML = '<div class="alert alert-warning">QR Scanner library tidak tersedia</div>';
            }
        }

        function stopQRScanner() {
            if (scanner) {
                scanner.stop();
                scanner.destroy();
                scanner = null;
            }
            document.getElementById('start-camera').disabled = false;
            document.getElementById('stop-camera').disabled = true;
        }

        // QR Code file upload reader (simplified - would need additional library for full implementation)
        document.getElementById('qr-file').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const resultDiv = document.getElementById('upload-result');
            
            if (file) {
                resultDiv.innerHTML = '<div class="alert alert-info">Fitur baca QR dari file akan diimplementasikan dengan library tambahan</div>';
                // Here you would implement QR code reading from uploaded image
                // This typically requires additional JavaScript libraries like jsQR
            }
        });
    </script>
</body>
</html>