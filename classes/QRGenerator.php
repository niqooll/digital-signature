<?php
require_once 'vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class QRGenerator {
    private $outputDir;
    
    public function __construct($outputDir = 'qr_codes/') {
        $this->outputDir = $outputDir;
        
        // Pastikan direktori ada
        if (!file_exists($this->outputDir)) {
            mkdir($this->outputDir, 0755, true);
        }
    }
    
    public function generateQR($data, $filename = null) {
        if ($filename === null) {
            $filename = 'qr_' . uniqid() . '.png';
        }
        
        $qrCode = new QrCode($data);
        $qrCode->setSize(300);
        $qrCode->setMargin(20);
        
        $writer = new PngWriter();
        $result = $writer->write($qrCode);
        
        $filepath = $this->outputDir . $filename;
        file_put_contents($filepath, $result->getString());
        
        return $filename;
    }
    
    public function readQR($imagePath) {
        // Untuk membaca QR code, kita perlu library tambahan
        // Atau bisa menggunakan JavaScript di frontend
        throw new Exception("QR Code reading belum diimplementasikan. Gunakan input manual atau JavaScript scanner.");
    }
}
?>