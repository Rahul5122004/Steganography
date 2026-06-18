# Steganography App

This project is a Steganography application that allows users to encode and decode text within image, audio, and video files. The application provides a user-friendly interface for hiding messages in various media formats, ensuring secure communication.

## Features

- **Image Encoding/Decoding**: Hide and extract text within image files.
- **Audio Encoding/Decoding**: Embed and retrieve text in audio files.
- **Video Encoding/Decoding**: Conceal and decode text in video files.
- **Utility Functions**: Helper functions for file handling.

## Project Structure

```
steganography-app
├── db.php               # MySQL connection helper
├── decode.php           # Decode hidden text form handler
├── encode.php           # Encode hidden text form handler
├── functions.php        # Encoding/decoding and upload helpers
├── index.php            # Main web interface
├── README.md            # Project documentation
└── setup.sql            # Database + table creation script
```

## Setup

1. Place this folder in your local PHP/web server document root (for example, XAMPP `htdocs`).
2. Create the database using `setup.sql`.
3. Update `db.php` with your MySQL credentials if needed.
4. Open the app in your browser:
   - `http://localhost/stegoo/newww/steganography-app/index.php`

## Database

- Database name: `steganography_app`
- Table: `hidden_messages`

## Usage

1. Use the `Encode` form to upload a file and hide text.
2. Use the `Decode` form to upload an encoded file and retrieve the hidden message.

## Notes

- Image encoding is implemented with PNG-friendly least-significant-bit (LSB) steganography.
- Audio and video decoding lookup the hidden message by file hash in the database.

## License

This project is licensed under the MIT License.