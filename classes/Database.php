<?php
require_once 'config/database.php';

class Database {
    private $pdo;
    
    public function __construct() {
        $db = new DatabaseConfig();
        $this->pdo = $db->connect();
    }
    
    public function insertDocument($filename, $originalName, $fileHash, $signature, $qrCode = null) {
        $sql = "INSERT INTO documents (filename, original_name, file_hash, signature, qr_code) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$filename, $originalName, $fileHash, $signature, $qrCode]);
        return $this->pdo->lastInsertId();
    }
    
    public function getDocument($id) {
        $sql = "SELECT * FROM documents WHERE id = ? AND status = 'active'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function getDocumentByHash($hash) {
        $sql = "SELECT * FROM documents WHERE file_hash = ? AND status = 'active'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$hash]);
        return $stmt->fetch();
    }
    
    public function logActivity($documentId, $action, $result, $details = null) {
        $sql = "INSERT INTO activity_logs (document_id, action, ip_address, user_agent, result, details) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $documentId,
            $action,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            $result,
            $details
        ]);
    }
    
    public function getAllDocuments() {
        $sql = "SELECT * FROM documents WHERE status = 'active' ORDER BY created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>