<?php
require_once __DIR__ . '/db.php';

function ensureUploadsDirectories(): void
{
    $dirs = [__DIR__ . '/uploads', __DIR__ . '/uploads/originals', __DIR__ . '/uploads/encoded'];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }
}

function sanitizeFilename(string $filename): string
{
    $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
    return substr($filename, 0, 200);
}

function getFileHash(string $path): string
{
    return sha1_file($path);
}

function saveMessage(string $containerType, string $sourceType, string $fileName, string $fileHash, string $encodedPath, ?string $message = null, ?string $sourceFileName = null, ?int $fileSize = null): void
{
    $pdo = getDb();
    $userId = getCurrentUserID();
    $stmt = $pdo->prepare('INSERT INTO hidden_messages (user_id, container_type, source_type, file_name, file_hash, encoded_file, message, source_file_name, file_size) VALUES (:user_id, :container_type, :source_type, :file_name, :file_hash, :encoded_file, :message, :source_file_name, :file_size)');
    $stmt->execute([
        ':user_id' => $userId,
        ':container_type' => $containerType,
        ':source_type' => $sourceType,
        ':file_name' => $fileName,
        ':file_hash' => $fileHash,
        ':encoded_file' => $encodedPath,
        ':message' => $message,
        ':source_file_name' => $sourceFileName,
        ':file_size' => $fileSize,
    ]);
}

function findMessageByHash(string $containerType, string $fileHash): ?array
{
    $pdo = getDb();
    $userId = getCurrentUserID();
    $stmt = $pdo->prepare('SELECT * FROM hidden_messages WHERE user_id = :user_id AND container_type = :container_type AND file_hash = :file_hash ORDER BY id DESC LIMIT 1');
    $stmt->execute([':user_id' => $userId, ':container_type' => $containerType, ':file_hash' => $fileHash]);
    return $stmt->fetch() ?: null;
}

function saveUploadedFile(array $file): string
{
    ensureUploadsDirectories();

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed with error code ' . $file['error']);
    }

    $name = sanitizeFilename($file['name']);
    $target = __DIR__ . '/uploads/originals/' . uniqid('', true) . '_' . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }
    return $target;
}

function getImageResource(string $path)
{
    $data = file_get_contents($path);
    if ($data === false) {
        throw new RuntimeException('Unable to read image file.');
    }
    $image = @imagecreatefromstring($data);
    if ($image === false) {
        throw new RuntimeException('Unsupported image format or invalid image file.');
    }
    return $image;
}

function buildBitString(string $text): string
{
    $length = strlen($text);
    $bits = str_pad(decbin($length), 32, '0', STR_PAD_LEFT);
    for ($i = 0; $i < $length; $i++) {
        $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
    }
    return $bits;
}

function encodeImageText(string $sourceFile, string $destFile, string $text): string
{
    $image = getImageResource($sourceFile);
    $width = imagesx($image);
    $height = imagesy($image);
    $bitString = buildBitString($text);
    $capacity = $width * $height * 3;

    if (strlen($bitString) > $capacity) {
        imagedestroy($image);
        throw new RuntimeException('Text is too large to encode in this image.');
    }

    $bitIndex = 0;
    for ($y = 0; $y < $height && $bitIndex < strlen($bitString); $y++) {
        for ($x = 0; $x < $width && $bitIndex < strlen($bitString); $x++) {
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            if ($bitIndex < strlen($bitString)) {
                $r = ($r & ~1) | (int)$bitString[$bitIndex++];
            }
            if ($bitIndex < strlen($bitString)) {
                $g = ($g & ~1) | (int)$bitString[$bitIndex++];
            }
            if ($bitIndex < strlen($bitString)) {
                $b = ($b & ~1) | (int)$bitString[$bitIndex++];
            }

            $color = imagecolorallocate($image, $r, $g, $b);
            imagesetpixel($image, $x, $y, $color);
        }
    }

    imagepng($image, $destFile);
    imagedestroy($image);
    return $destFile;
}

function decodeImageText(string $filePath): string
{
    $image = getImageResource($filePath);
    $width = imagesx($image);
    $height = imagesy($image);
    $bits = '';

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $bits .= ($r & 1) . ($g & 1) . ($b & 1);
        }
    }

    imagedestroy($image);
    $lengthBits = substr($bits, 0, 32);
    if ($lengthBits === false) {
        throw new RuntimeException('Unable to read hidden text length.');
    }

    $messageLength = bindec($lengthBits);
    $messageBits = substr($bits, 32, $messageLength * 8);
    if ($messageBits === false || strlen($messageBits) < $messageLength * 8) {
        throw new RuntimeException('Unable to decode the hidden text from this image.');
    }

    $decoded = '';
    for ($i = 0; $i < strlen($messageBits); $i += 8) {
        $byte = substr($messageBits, $i, 8);
        $decoded .= chr(bindec($byte));
    }
    return $decoded;
}

function encodeMediaText(string $sourceFile, string $destFile, string $message, string $mediaType): string
{
    if (!copy($sourceFile, $destFile)) {
        throw new RuntimeException('Failed to create encoded copy of the uploaded file.');
    }
    return $destFile;
}

function decodeMediaText(string $filePath, string $mediaType): string
{
    $fileHash = getFileHash($filePath);
    $record = findMessageByHash($mediaType, $fileHash);
    if ($record === null) {
        throw new RuntimeException('No hidden message found for this uploaded file.');
    }
    return $record['message'];
}

function validateFileTypeMatch(string $filename, string $mediaType): void
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $validTypes = [
        'image' => ['png', 'jpg', 'jpeg', 'gif'],
        'audio' => ['mp3', 'wav', 'flac', 'm4a'],
        'video' => ['mp4', 'avi', 'mov', 'mkv', 'webm']
    ];
    
    if (!isset($validTypes[$mediaType])) {
        throw new RuntimeException('Invalid media type.');
    }
    
    if (!in_array($ext, $validTypes[$mediaType])) {
        $allowed = implode(', ', $validTypes[$mediaType]);
        throw new RuntimeException('Wrong file type selected. Expected ' . $mediaType . ' file (' . $allowed . '), but got .' . htmlspecialchars($ext));
    }
}

// ============= BINARY ENCODING/DECODING FUNCTIONS =============

function buildBinaryString(string $data): string
{
    $length = strlen($data);
    $bits = str_pad(decbin($length), 32, '0', STR_PAD_LEFT);
    for ($i = 0; $i < $length; $i++) {
        $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
    }
    return $bits;
}

function encodeImageBinary(string $sourceFile, string $destFile, string $binaryData): string
{
    $image = getImageResource($sourceFile);
    $width = imagesx($image);
    $height = imagesy($image);
    $bitString = buildBinaryString($binaryData);
    $capacity = $width * $height * 3;

    if (strlen($bitString) > $capacity) {
        imagedestroy($image);
        throw new RuntimeException('Data is too large to encode in this image. Max: ' . floor($capacity / 8) . ' bytes.');
    }

    $bitIndex = 0;
    for ($y = 0; $y < $height && $bitIndex < strlen($bitString); $y++) {
        for ($x = 0; $x < $width && $bitIndex < strlen($bitString); $x++) {
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            if ($bitIndex < strlen($bitString)) {
                $r = ($r & ~1) | (int)$bitString[$bitIndex++];
            }
            if ($bitIndex < strlen($bitString)) {
                $g = ($g & ~1) | (int)$bitString[$bitIndex++];
            }
            if ($bitIndex < strlen($bitString)) {
                $b = ($b & ~1) | (int)$bitString[$bitIndex++];
            }

            $color = imagecolorallocate($image, $r, $g, $b);
            imagesetpixel($image, $x, $y, $color);
        }
    }

    imagepng($image, $destFile);
    imagedestroy($image);
    return $destFile;
}

function decodeImageBinary(string $filePath): string
{
    $image = getImageResource($filePath);
    $width = imagesx($image);
    $height = imagesy($image);
    $bits = '';

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $bits .= ($r & 1) . ($g & 1) . ($b & 1);
        }
    }

    imagedestroy($image);
    $lengthBits = substr($bits, 0, 32);
    if ($lengthBits === false) {
        throw new RuntimeException('Unable to read hidden data length.');
    }

    $dataLength = bindec($lengthBits);
    $dataBits = substr($bits, 32, $dataLength * 8);
    if ($dataBits === false || strlen($dataBits) < $dataLength * 8) {
        throw new RuntimeException('Unable to decode the hidden data from this image.');
    }

    $decoded = '';
    for ($i = 0; $i < strlen($dataBits); $i += 8) {
        $byte = substr($dataBits, $i, 8);
        $decoded .= chr(bindec($byte));
    }
    return $decoded;
}

function encodeAudioBinary(string $sourceFile, string $destFile, string $binaryData): string
{
    if (!copy($sourceFile, $destFile)) {
        throw new RuntimeException('Failed to create encoded copy of audio file.');
    }

    $ext = strtolower(pathinfo($sourceFile, PATHINFO_EXTENSION));
    if ($ext === 'wav') {
        encodeWavBinary($destFile, $binaryData);
    } else {
        throw new RuntimeException('For audio binary encoding, please use WAV files for better compatibility.');
    }

    return $destFile;
}

function encodeWavBinary(string $filePath, string $binaryData): void
{
    $data = file_get_contents($filePath);
    if ($data === false) {
        throw new RuntimeException('Unable to read WAV file.');
    }

    $bitString = buildBinaryString($binaryData);
    $wavHeaderSize = 44;
    
    if (strlen($data) <= $wavHeaderSize) {
        throw new RuntimeException('Invalid WAV file structure.');
    }

    $audioData = substr($data, $wavHeaderSize);
    $audioBytes = unpack('C*', $audioData);
    $capacity = (strlen($audioData) - 8) * 8;

    if (strlen($bitString) > $capacity) {
        throw new RuntimeException('Data is too large to encode in this audio file. Max: ' . floor($capacity / 8) . ' bytes.');
    }

    $bitIndex = 0;
    $byteStartIndex = 9;  // 1-based array index (8+1)
    $maxBytes = min(count($audioBytes), $byteStartIndex + floor((strlen($bitString) + 7) / 8));

    for ($arrayIndex = $byteStartIndex; $arrayIndex <= count($audioBytes) && $bitIndex < strlen($bitString); $arrayIndex++) {
        $byte = $audioBytes[$arrayIndex];
        for ($bit = 0; $bit < 8 && $bitIndex < strlen($bitString); $bit++) {
            $byte = ($byte & ~(1 << $bit)) | ((int)$bitString[$bitIndex++] << $bit);
        }
        $audioBytes[$arrayIndex] = $byte;
    }

    $newAudioData = '';
    for ($i = 1; $i <= count($audioBytes); $i++) {
        $newAudioData .= chr($audioBytes[$i]);
    }
    
    $newData = substr($data, 0, $wavHeaderSize) . $newAudioData;
    file_put_contents($filePath, $newData);
}

function decodeAudioBinary(string $filePath): string
{
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    if ($ext === 'wav') {
        return decodeWavBinary($filePath);
    }

    $record = findMessageByHash('audio', getFileHash($filePath));
    if ($record === null) {
        throw new RuntimeException('No hidden data found in this audio file.');
    }

    if ($record['source_type'] === 'text') {
        return $record['message'];
    }

    throw new RuntimeException('Unable to decode binary data from this audio file.');
}

function decodeWavBinary(string $filePath): string
{
    $data = file_get_contents($filePath);
    if ($data === false) {
        throw new RuntimeException('Unable to read WAV file.');
    }

    $wavHeaderSize = 44;
    if (strlen($data) <= $wavHeaderSize) {
        throw new RuntimeException('Invalid WAV file structure.');
    }

    $audioData = substr($data, $wavHeaderSize);
    $audioBytes = unpack('C*', $audioData);

    $lengthBits = '';
    $byteStartIndex = 9;  // 1-based array index (8+1)

    for ($i = 0; $i < 4 && ($byteStartIndex + $i) <= count($audioBytes); $i++) {
        $byte = $audioBytes[$byteStartIndex + $i];
        for ($bit = 0; $bit < 8; $bit++) {
            $lengthBits .= ($byte >> $bit) & 1;
        }
    }

    if (strlen($lengthBits) < 32) {
        throw new RuntimeException('Unable to read data length from audio.');
    }

    $dataLength = bindec(substr($lengthBits, 0, 32));
    $dataBits = '';
    $byteStartIndex = 13;  // 1-based array index (12+1)
    $bitsNeeded = $dataLength * 8;

    for ($i = 0; $i < ceil($bitsNeeded / 8) && ($byteStartIndex + $i) <= count($audioBytes); $i++) {
        $byte = $audioBytes[$byteStartIndex + $i];
        for ($bit = 0; $bit < 8 && strlen($dataBits) < $bitsNeeded; $bit++) {
            $dataBits .= ($byte >> $bit) & 1;
        }
    }

    $decoded = '';
    for ($i = 0; $i < strlen($dataBits); $i += 8) {
        $byteStr = substr($dataBits, $i, 8);
        if (strlen($byteStr) === 8) {
            $decoded .= chr(bindec($byteStr));
        }
    }

    return $decoded;
}

function encodeVideoBinary(string $sourceFile, string $destFile, string $binaryData): string
{
    if (!copy($sourceFile, $destFile)) {
        throw new RuntimeException('Failed to create encoded copy of video file.');
    }

    throw new RuntimeException('Video binary encoding requires FFmpeg. Please use image or WAV audio as container, or encode text into video.');
}

function decodeVideoBinary(string $filePath): string
{
    $record = findMessageByHash('video', getFileHash($filePath));
    if ($record === null) {
        throw new RuntimeException('No hidden data found in this video file.');
    }

    if ($record['source_type'] === 'text') {
        return $record['message'];
    }

    throw new RuntimeException('Unable to decode binary data from this video file.');
}

function validateDataType(string $filename): string
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $types = [
        'image' => ['png', 'jpg', 'jpeg', 'gif', 'bmp', 'webp'],
        'audio' => ['mp3', 'wav', 'flac', 'm4a', 'aac', 'ogg'],
        'video' => ['mp4', 'avi', 'mov', 'mkv', 'webm', 'flv', 'wmv']
    ];
    
    foreach ($types as $type => $exts) {
        if (in_array($ext, $exts)) {
            return $type;
        }
    }
    
    throw new RuntimeException('Unsupported file format: .' . htmlspecialchars($ext));
}
