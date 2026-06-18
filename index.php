<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

requireLogin();
$containerTypes = ['image' => 'Image', 'audio' => 'Audio/Voice', 'video' => 'Video'];
$sourceTypes = ['text' => 'Text Message', 'image' => 'Image File', 'audio' => 'Audio File', 'video' => 'Video File'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Steganography App - Advanced LSB Encoding</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 1rem;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: white;
            padding: 1.2rem 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .header h1 {
            color: #333;
            font-size: 1.6rem;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .username {
            color: #667eea;
            font-weight: 600;
        }
        .logout-btn {
            padding: 0.6rem 1.2rem;
            background: #f44336;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .logout-btn:hover {
            background: #d32f2f;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(550px, 1fr));
            gap: 2rem;
        }
        .card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
        }
        .card h2 {
            color: #333;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .card-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
        }
        input[type="text"],
        input[type="password"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 0.85rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="file"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        button {
            width: 100%;
            padding: 0.9rem;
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
        .note {
            color: #666;
            font-size: 0.85rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        .hidden {
            display: none;
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: block;
        }
        input[type="file"] {
            position: absolute;
            left: -9999px;
        }
        .file-input-label {
            display: block;
            padding: 0.85rem;
            background: #f5f5f5;
            border: 2px dashed #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
            color: #666;
            font-size: 0.95rem;
        }
        .file-input-label:hover {
            background: #efefef;
            border-color: #667eea;
            color: #667eea;
        }
        .file-input-label.has-file {
            border-color: #4caf50;
            background: #f1f8f5;
            color: #2e7d32;
        }
        .info-box {
            background: #e8f5e9;
            border-left: 4px solid #4caf50;
            padding: 0.8rem;
            border-radius: 6px;
            font-size: 0.85rem;
            color: #2e7d32;
            margin-top: 1rem;
        }
        @media (max-width: 900px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔐 Advanced LSB Steganography</h1>
        <div class="user-info">
            <span class="username">Welcome, <?php echo htmlspecialchars(getCurrentUsername()); ?></span>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
    </div>

    <div class="container">
        <div class="cards-grid">
            <!-- Encode Card -->
            <div class="card">
                <h2><span class="card-icon">🔒</span> Encode Data</h2>
                <form action="encode.php" method="post" enctype="multipart/form-data" onsubmit="return validateEncode()">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="container_type">Container Type</label>
                            <select id="container_type" name="container_type" onchange="updateEncodeUI()" required>
                                <option value="">-- Select Container --</option>
                                <?php foreach ($containerTypes as $key => $label) : ?>
                                    <option value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="source_type">Hide This Type</label>
                            <select id="source_type" name="source_type" onchange="updateEncodeUI()" required>
                                <option value="">-- Select Data Type --</option>
                                <?php foreach ($sourceTypes as $key => $label) : ?>
                                    <option value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div id="message-group" class="form-group hidden">
                        <label for="message">Message to Hide</label>
                        <textarea id="message" name="message" placeholder="Enter your secret message here..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="container_file">Select Container File</label>
                        <div class="file-input-wrapper">
                            <input id="container_file" type="file" name="container_file" required onchange="handleFileSelect(this, 'container')">
                            <label for="container_file" class="file-input-label" id="file-label-container">
                                📁 Click to select container file
                            </label>
                        </div>
                    </div>

                    <div id="source-file-group" class="form-group hidden">
                        <label for="source_file">Select Data File</label>
                        <div class="file-input-wrapper">
                            <input id="source_file" type="file" name="source_file" onchange="handleFileSelect(this, 'source')">
                            <label for="source_file" class="file-input-label" id="file-label-source">
                                📁 Click to select data file
                            </label>
                        </div>
                    </div>

                    <button type="submit">🔐 Encode Data</button>
                    <div class="info-box">
                        ℹ️ Max 500MB • Uses LSB algorithm • Maintains file quality • Secure & reversible
                    </div>
                </form>
            </div>

            <!-- Decode Card -->
            <div class="card">
                <h2><span class="card-icon">🔓</span> Decode Data</h2>
                <form action="decode.php" method="post" enctype="multipart/form-data" onsubmit="return validateDecode()">
                    
                    <div class="form-group">
                        <label for="decode_container_type">Container Type</label>
                        <select id="decode_container_type" name="container_type" onchange="updateDecodeUI()" required>
                            <option value="">-- Select Container --</option>
                            <?php foreach ($containerTypes as $key => $label) : ?>
                                <option value="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="decode_file">Select Encoded Container</label>
                        <div class="file-input-wrapper">
                            <input id="decode_file" type="file" name="container_file" required onchange="handleFileSelect(this, 'decode')">
                            <label for="decode_file" class="file-input-label" id="file-label-decode">
                                📁 Click to select encoded file
                            </label>
                        </div>
                    </div>

                    <button type="submit">🔓 Decode Data</button>
                    <div class="info-box">
                        ℹ️ Extracts hidden text or binary files • No container modification
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const containerTypeMap = {
            image: ['png', 'jpg', 'jpeg', 'gif', 'bmp', 'webp'],
            audio: ['wav', 'mp3', 'flac', 'm4a', 'aac', 'ogg'],
            video: ['mp4', 'avi', 'mov', 'mkv', 'webm', 'flv']
        };

        const sourceTypeMap = {
            text: [],
            image: ['png', 'jpg', 'jpeg', 'gif', 'bmp', 'webp'],
            audio: ['wav', 'mp3', 'flac', 'm4a', 'aac', 'ogg'],
            video: ['mp4', 'avi', 'mov', 'mkv', 'webm', 'flv']
        };

        function getFileExtension(filename) {
            return filename.split('.').pop().toLowerCase();
        }

        function validateFileType(input, typeName, typeMap) {
            if (!input.files || !input.files[0]) return true;
            const ext = getFileExtension(input.files[0].name);
            const allowed = typeMap[typeName] || [];
            if (!allowed.includes(ext)) {
                alert('❌ Wrong file type! Expected ' + typeName + ' file.\nAllowed formats: ' + allowed.join(', '));
                input.value = '';
                return false;
            }
            return true;
        }

        function handleFileSelect(input, mode) {
            const label = document.getElementById('file-label-' + mode);
            if (input.files && input.files[0]) {
                label.textContent = '✓ ' + input.files[0].name;
                label.classList.add('has-file');
                
                if (mode === 'container') {
                    const containerType = document.getElementById('container_type').value;
                    validateFileType(input, containerType, containerTypeMap);
                } else if (mode === 'source') {
                    const sourceType = document.getElementById('source_type').value;
                    validateFileType(input, sourceType, sourceTypeMap);
                } else if (mode === 'decode') {
                    const containerType = document.getElementById('decode_container_type').value;
                    validateFileType(input, containerType, containerTypeMap);
                }
            } else {
                label.textContent = '📁 Click to select a file';
                label.classList.remove('has-file');
            }
        }

        function updateEncodeUI() {
            const containerType = document.getElementById('container_type').value;
            const sourceType = document.getElementById('source_type').value;
            const messageGroup = document.getElementById('message-group');
            const sourceFileGroup = document.getElementById('source-file-group');

            // Update container file accept
            const containerInput = document.getElementById('container_file');
            const containerExts = containerTypeMap[containerType] || [];
            containerInput.accept = '.' + containerExts.join(',.');

            // Show/hide message input
            if (sourceType === 'text') {
                messageGroup.classList.remove('hidden');
                sourceFileGroup.classList.add('hidden');
                document.getElementById('message').required = true;
                document.getElementById('source_file').required = false;
            } else {
                messageGroup.classList.add('hidden');
                sourceFileGroup.classList.remove('hidden');
                document.getElementById('message').required = false;
                document.getElementById('source_file').required = true;
                
                // Update source file accept
                const sourceInput = document.getElementById('source_file');
                const sourceExts = sourceTypeMap[sourceType] || [];
                sourceInput.accept = '.' + sourceExts.join(',.');
            }

            // Reset file inputs
            containerInput.value = '';
            document.getElementById('source_file').value = '';
            document.getElementById('file-label-container').textContent = '📁 Click to select container file';
            document.getElementById('file-label-source').textContent = '📁 Click to select data file';
            document.getElementById('file-label-container').classList.remove('has-file');
            document.getElementById('file-label-source').classList.remove('has-file');
        }

        function updateDecodeUI() {
            const containerType = document.getElementById('decode_container_type').value;
            const decodeInput = document.getElementById('decode_file');
            const decodeExts = containerTypeMap[containerType] || [];
            decodeInput.accept = '.' + decodeExts.join(',.');
            
            decodeInput.value = '';
            document.getElementById('file-label-decode').textContent = '📁 Click to select encoded file';
            document.getElementById('file-label-decode').classList.remove('has-file');
        }

        function validateEncode() {
            const containerType = document.getElementById('container_type').value;
            const sourceType = document.getElementById('source_type').value;
            const containerInput = document.getElementById('container_file');

            if (!containerType || !sourceType) {
                alert('Please select both container and data type.');
                return false;
            }

            if (!validateFileType(containerInput, containerType, containerTypeMap)) {
                return false;
            }

            if (sourceType === 'text') {
                const message = document.getElementById('message').value.trim();
                if (!message) {
                    alert('Please enter a message to hide.');
                    return false;
                }
            } else {
                const sourceInput = document.getElementById('source_file');
                if (!sourceInput.files || !sourceInput.files[0]) {
                    alert('Please select a source file.');
                    return false;
                }
                if (!validateFileType(sourceInput, sourceType, sourceTypeMap)) {
                    return false;
                }
                if (sourceInput.files[0].size > 524288000) {
                    alert('Source file exceeds 500MB limit.');
                    return false;
                }
            }

            return true;
        }

        function validateDecode() {
            const containerType = document.getElementById('decode_container_type').value;
            const decodeInput = document.getElementById('decode_file');

            if (!containerType) {
                alert('Please select container type.');
                return false;
            }

            return validateFileType(decodeInput, containerType, containerTypeMap);
        }

        // Drag and drop support
        document.querySelectorAll('.file-input-label').forEach(label => {
            label.addEventListener('dragover', (e) => {
                e.preventDefault();
                label.style.background = '#e3f2fd';
                label.style.borderColor = '#667eea';
            });
            label.addEventListener('dragleave', (e) => {
                e.preventDefault();
                label.style.background = '';
                label.style.borderColor = '';
            });
            label.addEventListener('drop', (e) => {
                e.preventDefault();
                label.style.background = '';
                label.style.borderColor = '';
                const input = label.previousElementSibling;
                if (input && input.type === 'file') {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    input.files = files;
                    const event = new Event('change', { bubbles: true });
                    input.dispatchEvent(event);
                }
            });
        });
    </script>
</body>
</html>
