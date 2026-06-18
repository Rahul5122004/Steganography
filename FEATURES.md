# Advanced LSB Steganography Features

## 🎯 What's New

### Multi-Format Encoding Support
Hide any type of data inside any container using LSB (Least Significant Bit) algorithm:

**Supported Combinations:**
```
Container Types:
├─ Image (PNG, JPG, GIF, BMP, WebP)
├─ Audio (WAV, MP3, FLAC, M4A, AAC, OGG)
└─ Video (MP4, AVI, MOV, MKV, WebM, FLV)

Source Data Types:
├─ Text Messages
├─ Image Files
├─ Audio Files
└─ Video Files
```

### Example Use Cases:
- Hide an image inside another image
- Hide audio inside audio
- Hide video inside video
- Hide images inside audio/video
- Hide text anywhere

## 🔐 How It Works

### LSB Algorithm
Embeds secret data in the least significant bits of container media:

**For Images:**
- Uses RGB pixel values (3 bits per pixel)
- Format: [32-bit length][binary data...][padding]
- Capacity: Width × Height × 3 bits ÷ 8 = bytes

**For Audio (WAV):**
- Uses sample values
- Format: [32-bit length][binary data...]
- Capacity: Number of samples × bits per sample usage

**Capacity with 500MB Limit:**
- Most common images/audio: 5-500MB hidden data possible
- Actual depends on container size

## ✨ Features

### Encoding
1. Select container type (Image/Audio/Video)
2. Select source data type (Text/Image/Audio/Video)
3. Upload container file
4. For text: enter message
5. For files: upload source file
6. Click "Encode Data"
7. Download encoded container

### Decoding
1. Select container type
2. Upload encoded container
3. Click "Decode Data"
4. View text inline OR download extracted file

### Limitations & Notes
- **Maximum Size:** 500MB total data to hide
- **WAV Audio:** Most reliable for audio encoding
- **Video:** Binary video encoding requires FFmpeg
- **File Size:** Original container size must be ≥ source data size
- **Quality:** LSB causes minimal quality loss (visible only with magnification)

## 🛡️ Security Notes

- Uses LSB embedding (not encryption)
- Data is **hidden, not encrypted**
- For sensitive data: Encrypt before embedding
- File hash stored in database for verification
- Per-user database isolation

## 📊 Example Scenarios

### Image in Image (1000×1000 PNG)
```
1000 × 1000 pixels × 3 colors × 1 bit = 3,000,000 bits
= 375,000 bytes = ~366 KB capacity
Can hide another image of ~300×300 pixels
```

### Text in Audio (WAV file, 44.1kHz, 16-bit)
```
60 seconds × 44100 samples × 1 bit = 2,646,000 bits
= 330,750 bytes = ~322 KB capacity
Can hide ~80,000 characters of text
```

## 🔧 Technical Details

### Database Storage
```sql
hidden_messages table:
- container_type: image|audio|video
- source_type: text|image|audio|video
- message: TEXT (for text sources)
- source_file_name: VARCHAR (for binary sources)
- file_size: BIGINT (actual data size)
- file_hash: SHA1 of encoded file
```

### Functions
- `buildBinaryString()` - Data → bits
- `encodeImageBinary()` - LSB in image
- `decodeImageBinary()` - Extract from image
- `encodeAudioBinary()` - LSB in audio
- `decodeAudioBinary()` - Extract from audio
- `validateFileTypeMatch()` - File type check
- `validateDataType()` - Detect data type

## 📝 Usage Examples

### Hide Text in Image
```
1. Container Type: Image
2. Source Type: Text Message
3. Upload image file
4. Enter secret message
5. Download encoded image
```

### Hide Image in Image
```
1. Container Type: Image
2. Source Type: Image File
3. Upload large image as container
4. Upload smaller image to hide
5. Download encoded image
```

### Hide Audio in Audio (WAV only for binary)
```
1. Container Type: Audio
2. Source Type: Audio File
3. Upload large WAV file as container
4. Upload smaller audio file to hide
5. Download encoded WAV
```

## ⚠️ Known Limitations

1. **Video Binary Encoding**: Requires FFmpeg (not implemented)
2. **Audio/Video Text**: Uses database storage (not embedded)
3. **Compression**: No compression before embedding
4. **Error Correction**: No error correction codes

## 🚀 Future Enhancements

- [ ] Implement FFmpeg for video binary encoding
- [ ] Add compression before embedding
- [ ] Add encryption layer
- [ ] Support JPEG encoding (lossy safe regions)
- [ ] Batch encoding/decoding

---

**Version:** 2.0 (Multi-Format LSB)
**Limit:** 500MB per encoding operation
