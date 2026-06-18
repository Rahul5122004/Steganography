# Quick Start Guide - Advanced LSB Steganography

## Installation

### 1. Database Setup
```bash
# Run setup.sql to create/recreate database
mysql -u root -p < setup.sql

# Or in phpMyAdmin:
# - Import setup.sql file
# - Visit http://localhost/phpmyadmin
# - Create new database "steganography_app"
# - Import setup.sql
```

### 2. Configuration
Edit `db.php` if needed:
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'steganography_app');
define('DB_USER', 'root');
define('DB_PASS', '');  // Add password if needed
```

### 3. Access the App
```
http://localhost/steganography-app/
```

## Basic Usage

### Scenario 1: Hide Text Message in Image

1. **Go to Home Page** → Click "Encode Data" tab
2. **Select Container Type:** Image
3. **Select Hide This Type:** Text Message
4. **Upload Container File:** Choose a PNG/JPG image
5. **Enter Message:** Type your secret text
6. **Click "Encode Data"**
7. **Download** the encrypted image containing your message

**To Decode:**
1. **Go to Home Page** → Click "Decode Data" tab
2. **Select Container Type:** Image
3. **Upload Container File:** The encoded image
4. **Click "Decode Data"**
5. **View** the extracted message in the text area
6. **Copy** to clipboard with Copy button

### Scenario 2: Hide One Image Inside Another

1. **Home → Encode Data**
2. **Container Type:** Image (the large one, e.g., landscape photo 4000×3000)
3. **Hide This Type:** Image File
4. **Upload Container File:** Your large image
5. **Upload Source File:** A small image to hide (e.g., logo 500×500)
6. **Click "Encode Data"**
7. **Download** the encoded image (looks visually identical)

**To Decode:**
1. **Home → Decode Data**
2. **Container Type:** Image
3. **Upload Container File:** The encoded image
4. **Click "Decode Data"**
5. **Download the extracted image** link provided

### Scenario 3: Hide Audio Inside Audio (WAV files only)

1. **Home → Encode Data**
2. **Container Type:** Audio/Voice
3. **Hide This Type:** Audio File
4. **Upload Container File:** A large WAV file (e.g., song.wav)
5. **Upload Source File:** Another WAV file to hide (e.g., secret.wav)
6. **Click "Encode Data"**
7. **Download** the encoded WAV

**To Decode:**
1. **Home → Decode Data**
2. **Container Type:** Audio/Voice
3. **Upload Container File:** The encoded WAV
4. **Click "Decode Data"**
5. **Download the extracted WAV file**

## File Size Guide

**Maximum hidden data: 500MB per operation**

**Rough Capacity Estimates:**

| Container | Size | Text Capacity | Image Capacity | Audio Capacity |
|-----------|------|---------------|----------------|----------------|
| Image 640×480 | 900KB | 270KB | ~200KB image | N/A |
| Image 1920×1080 | 6MB | 1.7MB | ~1.2MB image | N/A |
| Image 4000×3000 | 35MB | 10MB | ~7MB image | N/A |
| Audio 1min WAV | 10MB | 3MB | 2.5MB data | 2MB audio |
| Audio 10min WAV | 500MB | 150MB | 125MB data | 100MB audio |

## Supported Formats

**Container Files:**
- 📷 Image: PNG, JPG, GIF, BMP, WebP
- 🎵 Audio: WAV, MP3, FLAC, M4A, AAC, OGG
- 🎬 Video: MP4, AVI, MOV, MKV, WebM, FLV

**Source (Hidden) Files:**
- 📄 Text: Any text (UTF-8)
- 📷 Image: PNG, JPG, GIF, BMP, WebP
- 🎵 Audio: WAV, MP3, FLAC, M4A, AAC, OGG
- 🎬 Video: MP4, AVI, MOV, MKV, WebM, FLV

## Tips & Tricks

### Best Practices

1. **Use PNG for images** - lossless, no quality loss
2. **Use WAV for audio** - most reliable for binary data
3. **Use larger containers** - bigger files hold more data
4. **Keep backups** - original containers unchanged, but save encoded file
5. **Document your combinations** - remember which type is hidden

### Quality

- **LSB embedding is lossless** - quality indistinguishable to human eye
- **Only visible under magnification** ≥ 200x
- **No compression** - original quality preserved
- **Safe bit usage** - uses only least significant bits

### File Security

- Files stored in `uploads/encoded/` and `uploads/originals/`
- Database tracks all encoding operations per user
- Each user can only access their own hidden messages
- Encoded files downloadable immediately

## Troubleshooting

### "Wrong file type! Expected Image file"
- Selected container type doesn't match uploaded file
- e.g., uploaded MP3 but selected "Image" container
- **Fix:** Match the dropdown to your actual file type

### "Data is too large to encode"
- Hidden data exceeds container capacity
- **Fix:** Use larger container or smaller data

### "Unable to decode the hidden data"
- Container is not encoded or type mismatch
- Database record deleted
- **Fix:** Try with the originally encoded file

### "File not found" on decode
- Original container file type selection wrong
- **Fix:** Remember what type was used for encoding

## Advanced

### Manual Database Queries

Check your encodings:
```sql
SELECT source_type, container_type, file_size, created_at 
FROM hidden_messages 
WHERE user_id = 1 
ORDER BY created_at DESC;
```

View capacity estimate:
```bash
# Image: width × height × 3 bits = bytes
# 1000×1000 × 3 × 1 bit = 375,000 bytes

# Audio WAV: samples × bits = total bits
# 44.1kHz × 60sec × 2 channels × 16bits × 1bit LSB usage
```

## Common Workflows

### Backup Sensitive Files
```
1. Encode document.pdf inside photo.png
2. Share photo.png (looks normal)
3. Only recipients with app know to decode
4. Extract original PDF
```

### Secret Messages
```
1. Write message in text editor
2. Encode text into family photo.jpg
3. Email the photo to friend
4. Friend uses app to decode message
5. Original photo appears unchanged
```

### Media Portfolio Sharing
```
1. Hide watermark logo in main images
2. Hide previews in thumbnails
3. Hide metadata in audio files
4. Only authorized receivers can extract
```

---

## Support

📖 **Documentation:**
- [FEATURES.md](FEATURES.md) - Detailed feature list
- [MIGRATION.md](MIGRATION.md) - Database migration guide
- [README.md](README.md) - Project information

🐛 **Issues?**
- Check the error message carefully
- Ensure database is running
- Verify file permissions on uploads folder
- Check PHP error logs

---

**Version:** 2.0
**Last Updated:** 2026
