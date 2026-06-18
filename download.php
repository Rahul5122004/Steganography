<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

requireLogin();

try {
    $encodedName = $_GET['file'] ?? '';
    $extractedName = $_GET['extracted_file'] ?? '';
    
    if (empty($encodedName) && empty($extractedName)) {
        throw new RuntimeException('No file specified.');
    }
    
    $filePath = '';
    
    if (!empty($encodedName)) {
        // Prevent path traversal attacks
        if (strpos($encodedName, '..') !== false || strpos($encodedName, '/') !== false) {
            throw new RuntimeException('Invalid file name.');
        }
        $filePath = __DIR__ . '/uploads/encoded/' . $encodedName;
    } else if (!empty($extractedName)) {
        // Prevent path traversal attacks
        if (strpos($extractedName, '..') !== false || strpos($extractedName, '/') !== false) {
            throw new RuntimeException('Invalid file name.');
        }
        $filePath = __DIR__ . '/uploads/' . $extractedName;
    }
    
    if (!file_exists($filePath)) {
        throw new RuntimeException('File not found.');
    }
    
    // Serve the file with download headers
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
} catch (Throwable $error) {
    http_response_code(404);
    echo 'Error: ' . htmlspecialchars($error->getMessage());
}
?>
