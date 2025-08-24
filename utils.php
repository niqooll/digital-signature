<?php
// ========================
// FILE: utils.php (Utility functions)
// ========================

class Utils {
    
    /**
     * Format file size in human readable format
     */
    public static function formatBytes($size, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        
        return round($size, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Generate secure random string
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Validate file type
     */
    public static function isAllowedFileType($filename, $allowedTypes = null) {
        if ($allowedTypes === null) {
            $allowedTypes = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt', 'csv'];
        }
        
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $allowedTypes);
    }
    
    /**
     * Sanitize filename
     */
    public static function sanitizeFilename($filename) {
        // Remove any path information
        $filename = basename($filename);
        
        // Replace dangerous characters
        $filename = preg_replace('/[^a-zA-Z0-9\.\-_]/', '_', $filename);
        
        // Remove multiple consecutive underscores
        $filename = preg_replace('/_{2,}/', '_', $filename);
        
        return $filename;
    }
    
    /**
     * Log system activity
     */
    public static function logToFile($message, $logFile = 'system.log') {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;
        
        $logDir = 'logs';
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logDir . '/' . $logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Get client IP address
     */
    public static function getClientIP() {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) && !empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, 
                    FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Rate limiting check
     */
    public static function checkRateLimit($identifier, $maxRequests = 10, $timeWindow = 3600) {
        $cacheFile = 'cache/rate_limit_' . md5($identifier);
        $currentTime = time();
        
        // Create cache directory if not exists
        if (!file_exists('cache')) {
            mkdir('cache', 0755, true);
        }
        
        // Read current count
        $data = [];
        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true) ?: [];
        }
        
        // Clean old entries
        $data = array_filter($data, function($timestamp) use ($currentTime, $timeWindow) {
            return ($currentTime - $timestamp) < $timeWindow;
        });
        
        // Check if limit exceeded
        if (count($data) >= $maxRequests) {
            return false;
        }
        
        // Add current request
        $data[] = $currentTime;
        file_put_contents($cacheFile, json_encode($data));
        
        return true;
    }
    
    /**
     * Generate QR code verification URL
     */
    public static function generateVerificationUrl($documentId, $baseUrl = null) {
        if ($baseUrl === null) {
            $baseUrl = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . 
                      $_SERVER['HTTP_HOST'] . 
                      dirname($_SERVER['SCRIPT_NAME']);
        }
        
        return rtrim($baseUrl, '/') . '/verify.php?doc_id=' . $documentId;
    }
    
    /**
     * Validate digital signature payload
     */
    public static function validatePayloadStructure($payload) {
        try {
            $data = json_decode($payload, true);
            
            if ($data === null) {
                return false;
            }
            
            $requiredFields = ['document_id', 'filename', 'file_hash', 'signature', 'timestamp'];
            
            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    return false;
                }
            }
            
            // Validate data types
            if (!is_numeric($data['document_id']) || 
                !is_string($data['filename']) || 
                !is_string($data['file_hash']) || 
                !is_string($data['signature']) || 
                !is_numeric($data['timestamp'])) {
                return false;
            }
            
            // Validate hash format (SHA-256)
            if (!preg_match('/^[a-f0-9]{64}$/', $data['file_hash'])) {
                return false;
            }
            
            // Validate timestamp (not too old, not in future)
            $currentTime = time();
            $maxAge = 365 * 24 * 60 * 60; // 1 year
            
            if ($data['timestamp'] > $currentTime || 
                ($currentTime - $data['timestamp']) > $maxAge) {
                return false;
            }
            
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Clean up old files
     */
    public static function cleanupOldFiles($directory, $maxAge = 2592000) { // 30 days
        if (!is_dir($directory)) {
            return 0;
        }
        
        $deleted = 0;
        $currentTime = time();
        
        $files = glob($directory . '/*');
        foreach ($files as $file) {
            if (is_file($file) && ($currentTime - filemtime($file)) > $maxAge) {
                if (unlink($file)) {
                    $deleted++;
                }
            }
        }
        
        return $deleted;
    }
}

?>