<?php
// ========================
// FILE: setup.php (Script untuk setup otomatis)
// ========================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Digital Signature System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3>🔧 Setup Digital Signature System</h3>
                    </div>
                    <div class="card-body">
                        <?php
                        $setupSteps = [];
                        $errors = [];

                        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                            // Step 1: Check directories
                            $dirs = ['uploads', 'qr_codes', 'keys'];
                            foreach ($dirs as $dir) {
                                if (!file_exists($dir)) {
                                    if (mkdir($dir, 0755, true)) {
                                        $setupSteps[] = "✅ Direktori '$dir' berhasil dibuat";
                                    } else {
                                        $errors[] = "❌ Gagal membuat direktori '$dir'";
                                    }
                                } else {
                                    $setupSteps[] = "✅ Direktori '$dir' sudah ada";
                                }
                            }

                            // Step 2: Generate RSA Keys
                            if (!file_exists('keys/private.pem') || !file_exists('keys/public.pem')) {
                                try {
                                    $config = array(
                                        "digest_alg" => "sha256",
                                        "private_key_bits" => 2048,
                                        "private_key_type" => OPENSSL_KEYTYPE_RSA,
                                    );

                                    $res = openssl_pkey_new($config);

                                    openssl_pkey_export($res, $privateKey);
                                    $publicKey = openssl_pkey_get_details($res);
                                    $publicKey = $publicKey["key"];

                                    file_put_contents('keys/private.pem', $privateKey);
                                    file_put_contents('keys/public.pem', $publicKey);

                                    $setupSteps[] = "✅ RSA key pair berhasil dibuat";
                                } catch (Exception $e) {
                                    $errors[] = "❌ Gagal membuat RSA keys: " . $e->getMessage();
                                }
                            } else {
                                $setupSteps[] = "✅ RSA keys sudah ada";
                            }

                            // Step 3: Test database connection
                            try {
                                require_once 'config/database.php';
                                $db = new DatabaseConfig();
                                $pdo = $db->connect();
                                $setupSteps[] = "✅ Koneksi database berhasil";

                                // Check if tables exist
                                $tables = ['documents', 'activity_logs', 'public_keys'];
                                foreach ($tables as $table) {
                                    $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
                                    $stmt->execute([$table]);
                                    if ($stmt->rowCount() > 0) {
                                        $setupSteps[] = "✅ Tabel '$table' sudah ada";
                                    } else {
                                        $errors[] = "⚠️ Tabel '$table' belum ada - jalankan SQL script";
                                    }
                                }
                            } catch (Exception $e) {
                                $errors[] = "❌ Database error: " . $e->getMessage();
                            }

                            // Step 4: Check PHP extensions
                            $extensions = ['openssl', 'gd', 'pdo_mysql'];
                            foreach ($extensions as $ext) {
                                if (extension_loaded($ext)) {
                                    $setupSteps[] = "✅ PHP extension '$ext' tersedia";
                                } else {
                                    $errors[] = "❌ PHP extension '$ext' tidak tersedia";
                                }
                            }

                            // Step 5: Check Composer
                            if (file_exists('vendor/autoload.php')) {
                                $setupSteps[] = "✅ Composer dependencies terinstall";
                            } else {
                                $errors[] = "❌ Composer dependencies belum terinstall - jalankan 'composer install'";
                            }

                            // Step 6: Check permissions
                            $writableDirs = ['uploads', 'qr_codes', 'keys'];
                            foreach ($writableDirs as $dir) {
                                if (is_writable($dir)) {
                                    $setupSteps[] = "✅ Direktori '$dir' dapat ditulis";
                                } else {
                                    $errors[] = "❌ Direktori '$dir' tidak dapat ditulis - periksa permissions";
                                }
                            }
                        }
                        ?>

                        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                            <?php if (!empty($setupSteps)): ?>
                            <div class="alert alert-success">
                                <h5>Setup Steps Completed:</h5>
                                <ul class="mb-0">
                                    <?php foreach ($setupSteps as $step): ?>
                                    <li><?= $step ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h5>Issues Found:</h5>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                    <li><?= $error ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>

                            <?php if (empty($errors)): ?>
                            <div class="alert alert-success">
                                <h5>🎉 Setup Selesai!</h5>
                                <p>Sistem sudah siap digunakan. Anda bisa mulai mengupload dokumen.</p>
                                <a href="index.php" class="btn btn-primary">Ke Halaman Utama</a>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                        <p>Script ini akan melakukan setup otomatis untuk sistem Digital Signature:</p>
                        <ul>
                            <li>Membuat direktori yang diperlukan (uploads, qr_codes, keys)</li>
                            <li>Generate RSA key pair</li>
                            <li>Test koneksi database</li>
                            <li>Cek PHP extensions yang diperlukan</li>
                            <li>Cek permissions direktori</li>
                        </ul>

                        <form method="POST">
                            <button type="submit" class="btn btn-primary">🚀 Mulai Setup</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- SQL Script Display -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5>📊 SQL Script Database</h5>
                    </div>
                    <div class="card-body">
                        <p>Copy script SQL ini ke phpMyAdmin untuk membuat tabel yang diperlukan:</p>
                        <textarea class="form-control" rows="15" readonly>
                        </textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>