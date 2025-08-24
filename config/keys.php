<?php
class KeyConfig {
    private $privateKeyPath = 'keys/private.pem';
    private $publicKeyPath = 'keys/public.pem';
    
    public function getPrivateKey() {
        if (!file_exists($this->privateKeyPath)) {
            throw new Exception("Private key tidak ditemukan. Jalankan generate_keys.php terlebih dahulu.");
        }
        return file_get_contents($this->privateKeyPath);
    }
    
    public function getPublicKey() {
        if (!file_exists($this->publicKeyPath)) {
            throw new Exception("Public key tidak ditemukan. Jalankan generate_keys.php terlebih dahulu.");
        }
        return file_get_contents($this->publicKeyPath);
    }
}
?>