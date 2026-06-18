<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

requireLogin();

$decodedData = null;
$decodedDataType = null;
$decodedFileName = null;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Invalid request method.');
    }

    $containerType = $_POST['container_type'] ?? '';
    $file = $_FILES['container_file'] ?? null;

    if (empty($containerType) || empty($file)) {
        throw new RuntimeException('Container type and file upload are required.');
    }

    $uploadedPath = saveUploadedFile($file);

    validateFileTypeMatch($file['name'], $containerType);

    $fileHash = getFileHash($uploadedPath);
    $record = findMessageByHash($containerType, $fileHash);

    if ($record === null) {
        throw new RuntimeException('No hidden data found in this file.');
    }

    $sourceType = $record['source_type'];
    $decodedDataType = $sourceType;

    if ($sourceType === 'text') {
        if ($containerType === 'image') {
            $decodedData = decodeImageText($uploadedPath);
        } else {
            $decodedData = $record['message'];
        }
    } else {
        if ($containerType === 'image') {
            $decodedData = decodeImageBinary($uploadedPath);
        } elseif ($containerType === 'audio') {
            $decodedData = decodeAudioBinary($uploadedPath);
        } elseif ($containerType === 'video') {
            $decodedData = decodeVideoBinary($uploadedPath);
        }

        if ($decodedData && $sourceType !== 'text') {
            $decodedFileName = $record['source_file_name'] ?? 'hidden_' . uniqid() . '.' . pathinfo($record['source_file_name'] ?? '', PATHINFO_EXTENSION);
            $tempFile = __DIR__ . '/uploads/decoded_' . uniqid() . '_' . $decodedFileName;
            file_put_contents($tempFile, $decodedData);
            $decodedData = $tempFile;
        }
    }
} catch (Throwable $error) {
    $errorMessage = $error->getMessage();
}

function fileSizeFormatted(string $filePath): string {
    if (!file_exists($filePath)) return '0 B';
    $size = filesize($filePath);
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($size, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Decode Result - Steganography App</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem 1rem;
        }
        .container {
            background: white;
            padding: 3rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #333;
            margin-bottom: 2rem;
            text-align: center;
            font-size: 1.8rem;
        }
        .message {
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }
        .success {
            background: #d4edda;
            border: 2px solid #c3e6cb;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            border: 2px solid #f5c6cb;
            color: #721c24;
        }
        .decoded-box {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .decoded-box h3 {
            color: #333;
            margin-bottom: 0.8rem;
            font-size: 0.95rem;
        }
        .decoded-text {
            background: white;
            padding: 1rem;
            border-radius: 6px;
            border-left: 4px solid #667eea;
            white-space: pre-wrap;
            word-break: break-word;
            color: #333;
            font-family: 'Courier New', monospace;
            font-size: 0.95rem;
            line-height: 1.5;
            max-height: 300px;
            overflow-y: auto;
        }
        .copy-btn {
            padding: 0.7rem 1.2rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s;
            width: auto;
            display: inline-block;
        }
        .copy-btn:hover {
            background: #764ba2;
        }
        .download-btn {
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            transition: transform 0.3s;
            width: 100%;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-top: 1rem;
        }
        .download-btn:hover {
            transform: scale(1.05);
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        .back-link:hover {
            color: #764ba2;
        }
        .icon {
            font-size: 3rem;
            text-align: center;
            margin-bottom: 1rem;
        }
        .binary-info {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }
        .binary-info p {
            color: #1565c0;
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Decode Result</h1>

        <?php if (!empty($errorMessage)) : ?>
            <div class="icon">❌</div>
            <div class="message error">
                <strong>Error:</strong> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php elseif ($decodedData !== null) : ?>
            <div class="icon">🔓</div>
            <div class="message success">
                <strong>Success!</strong> Hidden data extracted successfully.
            </div>

            <?php if ($decodedDataType === 'text') : ?>
                <div class="decoded-box">
                    <h3>Hidden Message (Text):</h3>
                    <div class="decoded-text" id="decoded-text"><?php echo htmlspecialchars($decodedData); ?></div>
                    <button class="copy-btn" onclick="copyToClipboard()">📋 Copy Text</button>
                </div>
            <?php else : ?>
                <div class="decoded-box">
                    <h3>Hidden File Extracted</h3>
                    <div class="binary-info">
                        <p><strong>File Type:</strong> <?php echo htmlspecialchars(ucfirst($decodedDataType)); ?></p>
                        <p><strong>File Name:</strong> <?php echo htmlspecialchars($decodedFileName ?? 'hidden_file'); ?></p>
                        <p><strong>File Size:</strong> <?php echo fileSizeFormatted($decodedData); ?></p>
                    </div>
                    <a href="download.php?extracted_file=<?php echo urlencode(basename($decodedData)); ?>" class="download-btn">
                        ⬇️ Download Extracted File
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <a href="index.php" class="back-link">← Back to Home</a>
    </div>

    <script>
        function copyToClipboard() {
            const text = document.getElementById('decoded-text').textContent;
            navigator.clipboard.writeText(text).then(() => {
                alert('✓ Text copied to clipboard!');
            }).catch(() => {
                alert('Failed to copy text.');
            });
        }
    </script>
</body>
</html>
