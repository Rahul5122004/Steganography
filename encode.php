<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

requireLogin();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Invalid request method.');
    }

    $containerType = $_POST['container_type'] ?? '';
    $sourceType = $_POST['source_type'] ?? '';
    $message = trim($_POST['message'] ?? '');
    $containerFile = $_FILES['container_file'] ?? null;
    $sourceFile = $_FILES['source_file'] ?? null;

    if (empty($containerType) || empty($sourceType) || empty($containerFile)) {
        throw new RuntimeException('Container type, source type, and container file are required.');
    }

    if ($sourceType === 'text' && empty($message)) {
        throw new RuntimeException('Message text is required when encoding text.');
    }

    if ($sourceType !== 'text' && empty($sourceFile)) {
        throw new RuntimeException('Source file is required for binary encoding.');
    }

    validateFileTypeMatch($containerFile['name'], $containerType);

    $containerPath = saveUploadedFile($containerFile);
    $baseName = basename($containerPath);
    $encodedName = uniqid('encoded_', true) . '_' . sanitizeFilename($containerFile['name']);
    $encodedPath = __DIR__ . '/uploads/encoded/' . $encodedName;

    if ($sourceType === 'text') {
        if ($containerType === 'image') {
            encodeImageText($containerPath, $encodedPath, $message);
            $sourceFileName = null;
            $fileSize = strlen($message);
        } else {
            encodeMediaText($containerPath, $encodedPath, $message, $containerType);
            $sourceFileName = null;
            $fileSize = strlen($message);
        }
    } else {
        $sourcePath = saveUploadedFile($sourceFile);
        validateDataType($sourceFile['name']);
        $sourceFileName = basename($sourceFile['name']);
        $binaryData = file_get_contents($sourcePath);
        
        if ($binaryData === false) {
            throw new RuntimeException('Unable to read source file.');
        }

        $fileSize = strlen($binaryData);

        if ($fileSize > 524288000) {
            throw new RuntimeException('Source file exceeds 500MB limit.');
        }

        if ($containerType === 'image') {
            encodeImageBinary($containerPath, $encodedPath, $binaryData);
        } elseif ($containerType === 'audio') {
            encodeAudioBinary($containerPath, $encodedPath, $binaryData);
        } elseif ($containerType === 'video') {
            encodeVideoBinary($containerPath, $encodedPath, $binaryData);
        }

        unlink($sourcePath);
    }

    saveMessage($containerType, $sourceType, $containerFile['name'], getFileHash($encodedPath), $encodedName, ($sourceType === 'text' ? $message : null), $sourceFileName, $fileSize);
    $successMessage = 'Data encoded successfully! File size: ' . formatBytes($fileSize);
    $downloadUrl = 'download.php?file=' . urlencode(basename($encodedPath));
} catch (Throwable $error) {
    $errorMessage = $error->getMessage();
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encode Result - Steganography App</title>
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
            max-width: 500px;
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
            margin-bottom: 2rem;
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
        .download-section {
            margin: 2rem 0;
        }
        button {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        button:active {
            transform: translateY(0);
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
    </style>
</head>
<body>
    <div class="container">
        <h1>Encode Result</h1>

        <?php if (!empty($errorMessage)) : ?>
            <div class="icon">❌</div>
            <div class="message error">
                <strong>Error:</strong> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php else : ?>
            <div class="icon">✅</div>
            <div class="message success">
                <strong>Success!</strong> <?php echo htmlspecialchars($successMessage); ?>
            </div>
            <div class="download-section">
                <form method="get" action="download.php">
                    <input type="hidden" name="file" value="<?php echo htmlspecialchars(basename($encodedPath)); ?>">
                    <button type="submit">⬇️ Download Encoded File</button>
                </form>
            </div>
        <?php endif; ?>

        <a href="index.php" class="back-link">← Back to Home</a>
    </div>
</body>
</html>
