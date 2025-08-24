<?php
require_once 'config/keys.php';

class DigitalSignature {
    private $keyConfig;
    
    public function __construct() {
        $this->keyConfig = new KeyConfig();
    }
    
    public function generateFileHash($filePath) {
        if (!file_exists($filePath)) {
            throw new Exception("File tidak ditemukan: " . $filePath);
        }
        return hash_file('sha256', $filePath);
    }
    
    public function signData($data) {
        $privateKey = openssl_pkey_get_private($this->keyConfig->getPrivateKey());
        
        if (!$privateKey) {
            throw new Exception("Gagal memuat private key");
        }
        
        $signature = '';
        $success = openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        
        openssl_free_key($privateKey);
        
        if (!$success) {
            throw new Exception("Gagal membuat tanda tangan digital");
        }
        
        return base64_encode($signature);
    }
    
    public function verifySignature($data, $signature, $publicKey = null) {
        if ($publicKey === null) {
            $publicKey = $this->keyConfig->getPublicKey();
        }
        
        $pubKey = openssl_pkey_get_public($publicKey);
        
        if (!$pubKey) {
            throw new Exception("Gagal memuat public key");
        }
        
        $signature = base64_decode($signature);
        $result = openssl_verify($data, $signature, $pubKey, OPENSSL_ALGO_SHA256);
        
        openssl_free_key($pubKey);
        
        return $result === 1;
    }
    
    public function createPayload($documentId, $filename, $fileHash, $signature, $timestamp = null) {
        if ($timestamp === null) {
            $timestamp = time();
        }
        
        return json_encode([
            'document_id' => $documentId,
            'filename' => $filename,
            'file_hash' => $fileHash,
            'signature' => $signature,
            'timestamp' => $timestamp,
            'version' => '1.0'
        ]);
    }
    
    public function parsePayload($payload) {
        $data = json_decode($payload, true);
        
        if ($data === null) {
            throw new Exception("Payload tidak valid");
        }
        
        $required = ['document_id', 'filename', 'file_hash', 'signature', 'timestamp'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                throw new Exception("Field '{$field}' tidak ditemukan dalam payload");
            }
        }
        
        return $data;
    }
}
?>