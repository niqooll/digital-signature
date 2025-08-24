<?php
// ========================
// FILE: fix_keys.php
// Script untuk debug dan fix masalah private key
// ========================


// TAMBAHKAN INI
// Menentukan path konfigurasi OpenSSL secara manual
$opensslConfPath = 'C:/xampp/apache/conf/openssl.cnf'; 
if (file_exists($opensslConfPath)) {
    putenv('OPENSSL_CONF=' . $opensslConfPath);
}
// BATAS PENAMBAHAN


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Fix Private Key Error</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>🔧 Fix Private Key Error</h2>
        
        <?php
        echo "<h4>📋 System Diagnostics:</h4>";
        
        // Check 1: OpenSSL Extension
        echo "<p><strong>OpenSSL Extension:</strong> ";
        if (extension_loaded('openssl')) {
            echo "<span class='text-success'>✅ Available</span></p>";
        } else {
            echo "<span class='text-danger'>❌ Not Available - Enable in php.ini</span></p>";
        }
        
        // Check 2: Keys Directory
        echo "<p><strong>Keys Directory:</strong> ";
        if (is_dir('keys')) {
            echo "<span class='text-success'>✅ Exists</span></p>";
        } else {
            echo "<span class='text-warning'>⚠️ Not exists - Creating...</span></p>";
            mkdir('keys', 0755, true);
            echo "<p><span class='text-success'>✅ Created</span></p>";
        }
        
        // Check 3: Private Key File
        echo "<p><strong>Private Key File:</strong> ";
        if (file_exists('keys/private.pem')) {
            $size = filesize('keys/private.pem');
            echo "<span class='text-success'>✅ Exists ($size bytes)</span></p>";
            
            // Check content
            $content = file_get_contents('keys/private.pem');
            if (strpos($content, '-----BEGIN PRIVATE KEY-----') !== false) {
                echo "<p><strong>Private Key Format:</strong> <span class='text-success'>✅ Valid</span></p>";
            } else {
                echo "<p><strong>Private Key Format:</strong> <span class='text-danger'>❌ Invalid</span></p>";
            }
        } else {
            echo "<span class='text-danger'>❌ Not exists</span></p>";
        }
        
        // Check 4: Public Key File
        echo "<p><strong>Public Key File:</strong> ";
        if (file_exists('keys/public.pem')) {
            $size = filesize('keys/public.pem');
            echo "<span class='text-success'>✅ Exists ($size bytes)</span></p>";
        } else {
            echo "<span class='text-danger'>❌ Not exists</span></p>";
        }
        
        // Check 5: File Permissions (Windows)
        echo "<p><strong>Keys Directory Writable:</strong> ";
        if (is_writable('keys')) {
            echo "<span class='text-success'>✅ Writable</span></p>";
        } else {
            echo "<span class='text-danger'>❌ Not writable</span></p>";
        }
        
        if (isset($_POST['generate_keys'])) {
            echo "<hr><h4>🔑 Generating New Keys:</h4>";
            
            try {
                // Force regenerate keys
                $config = array(
                    "digest_alg" => "sha256",
                    "private_key_bits" => 2048,
                    "private_key_type" => OPENSSL_KEYTYPE_RSA,
                );

                echo "<p>Creating RSA key pair...</p>";
                $res = openssl_pkey_new($config);
                
                if (!$res) {
                    throw new Exception("Failed to create RSA key pair: " . openssl_error_string());
                }

                // Extract private key
                $success = openssl_pkey_export($res, $privateKey);
                if (!$success) {
                    throw new Exception("Failed to export private key: " . openssl_error_string());
                }

                // Get public key
                $publicKeyDetails = openssl_pkey_get_details($res);
                if (!$publicKeyDetails) {
                    throw new Exception("Failed to get public key details: " . openssl_error_string());
                }
                $publicKey = $publicKeyDetails["key"];

                // Save keys
                if (file_put_contents('keys/private.pem', $privateKey) === false) {
                    throw new Exception("Failed to write private key file");
                }
                
                if (file_put_contents('keys/public.pem', $publicKey) === false) {
                    throw new Exception("Failed to write public key file");
                }

                echo "<div class='alert alert-success'>";
                echo "<h5>✅ Keys Generated Successfully!</h5>";
                echo "<p><strong>Private Key Size:</strong> " . strlen($privateKey) . " bytes</p>";
                echo "<p><strong>Public Key Size:</strong> " . strlen($publicKey) . " bytes</p>";
                echo "</div>";
                
                // Test the keys immediately
                echo "<h5>🧪 Testing Keys:</h5>";
                
                // Test signing
                $testData = "test message for signing";
                $signature = '';
                
                $privateKeyResource = openssl_pkey_get_private($privateKey);
                if ($privateKeyResource) {
                    $signResult = openssl_sign($testData, $signature, $privateKeyResource, OPENSSL_ALGO_SHA256);
                    openssl_free_key($privateKeyResource);
                    
                    if ($signResult) {
                        echo "<p><strong>Signing Test:</strong> <span class='text-success'>✅ Success</span></p>";
                        
                        // Test verification
                        $publicKeyResource = openssl_pkey_get_public($publicKey);
                        if ($publicKeyResource) {
                            $verifyResult = openssl_verify($testData, $signature, $publicKeyResource, OPENSSL_ALGO_SHA256);
                            openssl_free_key($publicKeyResource);
                            
                            if ($verifyResult === 1) {
                                echo "<p><strong>Verification Test:</strong> <span class='text-success'>✅ Success</span></p>";
                                echo "<div class='alert alert-success'><strong>🎉 All tests passed! Keys are working properly.</strong></div>";
                            } else {
                                echo "<p><strong>Verification Test:</strong> <span class='text-danger'>❌ Failed</span></p>";
                            }
                        } else {
                            echo "<p><strong>Public Key Load:</strong> <span class='text-danger'>❌ Failed</span></p>";
                        }
                    } else {
                        echo "<p><strong>Signing Test:</strong> <span class='text-danger'>❌ Failed</span></p>";
                    }
                } else {
                    echo "<p><strong>Private Key Load:</strong> <span class='text-danger'>❌ Failed</span></p>";
                }
                
            } catch (Exception $e) {
                echo "<div class='alert alert-danger'>";
                echo "<h5>❌ Error Generating Keys:</h5>";
                echo "<p>" . $e->getMessage() . "</p>";
                echo "</div>";
            }
        }
        
        if (isset($_POST['test_existing'])) {
            echo "<hr><h4>🧪 Testing Existing Keys:</h4>";
            
            try {
                require_once 'config/keys.php';
                $keyConfig = new KeyConfig();
                
                $privateKey = $keyConfig->getPrivateKey();
                $publicKey = $keyConfig->getPublicKey();
                
                echo "<p><strong>Private Key Loaded:</strong> <span class='text-success'>✅ Success</span></p>";
                echo "<p><strong>Public Key Loaded:</strong> <span class='text-success'>✅ Success</span></p>";
                
                // Test digital signature class
                require_once 'classes/DigitalSignature.php';
                $digitalSig = new DigitalSignature();
                
                // Create a test file
                $testFile = 'test_file.txt';
                file_put_contents($testFile, 'This is a test file for signature verification.');
                
                $fileHash = $digitalSig->generateFileHash($testFile);
                echo "<p><strong>File Hash:</strong> <code>$fileHash</code></p>";
                
                $signature = $digitalSig->signData($fileHash);
                echo "<p><strong>Signature:</strong> <span class='text-success'>✅ Generated</span></p>";
                
                $isValid = $digitalSig->verifySignature($fileHash, $signature);
                echo "<p><strong>Signature Verification:</strong> " . ($isValid ? "<span class='text-success'>✅ Valid</span>" : "<span class='text-danger'>❌ Invalid</span>") . "</p>";
                
                // Cleanup
                unlink($testFile);
                
                if ($isValid) {
                    echo "<div class='alert alert-success'><strong>🎉 All systems working! You can now upload documents.</strong></div>";
                } else {
                    echo "<div class='alert alert-danger'><strong>❌ Signature verification failed. Please regenerate keys.</strong></div>";
                }
                
            } catch (Exception $e) {
                echo "<div class='alert alert-danger'>";
                echo "<h5>❌ Error Testing Keys:</h5>";
                echo "<p>" . $e->getMessage() . "</p>";
                echo "</div>";
            }
        }
        ?>
        
        <hr>
        <div class="row">
            <div class="col-md-6">
                <form method="POST">
                    <button type="submit" name="generate_keys" class="btn btn-primary">
                        🔑 Generate New Keys
                    </button>
                    <p class="form-text">This will create new RSA key pair (overwrites existing)</p>
                </form>
            </div>
            
            <div class="col-md-6">
                <form method="POST">
                    <button type="submit" name="test_existing" class="btn btn-success">
                        🧪 Test Existing Keys
                    </button>
                    <p class="form-text">Test if current keys are working properly</p>
                </form>
            </div>
        </div>
        
        <hr>
        <h5>📝 Manual Steps if Above Fails:</h5>
        <ol>
            <li><strong>Check PHP OpenSSL:</strong> Ensure OpenSSL extension is enabled in php.ini</li>
            <li><strong>File Permissions:</strong> Ensure keys/ folder is writable</li>
            <li><strong>Manual Key Generation:</strong> Use online RSA key generator if needed</li>
            <li><strong>Check Path:</strong> Ensure config/keys.php has correct file paths</li>
        </ol>
        
        <div class="alert alert-info">
            <strong>💡 Quick Fix:</strong> If nothing works, delete the keys/ folder completely and run this script again to generate fresh keys.
        </div>
        
        <a href="upload.php" class="btn btn-outline-primary">← Back to Upload</a>
    </div>
</body>
</html>