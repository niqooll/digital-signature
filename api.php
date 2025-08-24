<?php
// ========================
// FILE: api.php (REST API untuk integrasi)
// ========================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'vendor/autoload.php';
require_once 'classes/Database.php';
require_once 'classes/DigitalSignature.php';
require_once 'classes/QRGenerator.php';

class API {
    private $db;
    private $digitalSig;
    private $qrGen;

    public function __construct() {
        $this->db = new Database();
        $this->digitalSig = new DigitalSignature();
        $this->qrGen = new QRGenerator();
    }

    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = $_SERVER['PATH_INFO'] ?? '';
        
        try {
            switch ($method) {
                case 'GET':
                    return $this->handleGet($path);
                case 'POST':
                    return $this->handlePost($path);
                default:
                    return $this->error('Method not allowed', 405);
            }
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    private function handleGet($path) {
        switch ($path) {
            case '/documents':
                return $this->getAllDocuments();
            case '/document':
                $id = $_GET['id'] ?? null;
                if (!$id) return $this->error('Document ID required', 400);
                return $this->getDocument($id);
            case '/verify':
                $payload = $_GET['payload'] ?? null;
                if (!$payload) return $this->error('Payload required', 400);
                return $this->verifyPayload($payload);
            default:
                return $this->error('Endpoint not found', 404);
        }
    }

    private function handlePost($path) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        switch ($path) {
            case '/upload':
                return $this->uploadDocument($input);
            case '/verify':
                return $this->verifyPayload($input['payload'] ?? null);
            default:
                return $this->error('Endpoint not found', 404);
        }
    }

    private function getAllDocuments() {
        $documents = $this->db->getAllDocuments();
        return $this->success($documents);
    }

    private function getDocument($id) {
        $document = $this->db->getDocument($id);
        if (!$document) {
            return $this->error('Document not found', 404);
        }
        return $this->success($document);
    }

    private function verifyPayload($payload) {
        if (!$payload) {
            return $this->error('Payload is required', 400);
        }

        try {
            $data = $this->digitalSig->parsePayload($payload);
            $document = $this->db->getDocument($data['document_id']);

            if (!$document) {
                return $this->error('Document not found', 404);
            }

            $filepath = 'uploads/' . $document['filename'];
            if (!file_exists($filepath)) {
                return $this->error('Document file not found', 404);
            }

            $currentHash = $this->digitalSig->generateFileHash($filepath);
            $isHashValid = ($currentHash === $document['file_hash'] && $currentHash === $data['file_hash']);
            $isSignatureValid = $this->digitalSig->verifySignature($data['file_hash'], $data['signature']);

            $result = [
                'valid' => $isHashValid && $isSignatureValid,
                'document_id' => $document['id'],
                'filename' => $document['original_name'],
                'hash_match' => $isHashValid,
                'signature_valid' => $isSignatureValid,
                'verification_time' => date('c'),
                'document_created' => $document['created_at']
            ];

            // Log verification
            $this->db->logActivity(
                $document['id'], 
                'verify', 
                $result['valid'] ? 'success' : 'failed',
                'API verification'
            );

            return $this->success($result);
        } catch (Exception $e) {
            return $this->error('Verification failed: ' . $e->getMessage(), 400);
        }
    }

    private function uploadDocument($input) {
        // Note: This is simplified - in real API you'd handle multipart/form-data
        return $this->error('Upload via API not implemented in this demo', 501);
    }

    private function success($data, $code = 200) {
        http_response_code($code);
        return json_encode([
            'success' => true,
            'data' => $data,
            'timestamp' => date('c')
        ]);
    }

    private function error($message, $code = 400) {
        http_response_code($code);
        return json_encode([
            'success' => false,
            'error' => $message,
            'code' => $code,
            'timestamp' => date('c')
        ]);
    }
}

// Run API
$api = new API();
echo $api->handleRequest();

?>
