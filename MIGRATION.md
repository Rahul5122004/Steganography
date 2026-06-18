# Database Migration Guide

## Upgrading from v1.0 to v2.0

If you have an existing steganography app installation with data, follow these steps:

### Option A: Fresh Database (Recommended for New Setup)

1. Drop existing database:
```sql
DROP DATABASE IF EXISTS `steganography_app`;
```

2. Run setup.sql:
```bash
mysql -u root -p < setup.sql
```

3. Re-create your accounts on the new system

### Option B: Migrate Existing Data

If you have important encoded files and want to preserve them:

#### Step 1: Backup Current Data
```sql
-- Create backup table
CREATE TABLE hidden_messages_v1 AS SELECT * FROM hidden_messages;
```

#### Step 2: Add New Columns
```sql
-- Add new columns to existing table
ALTER TABLE `hidden_messages` 
ADD COLUMN `container_type` ENUM('image','audio','video') AFTER `media_type`,
ADD COLUMN `source_type` ENUM('text','image','audio','video') DEFAULT 'text' AFTER `container_type`,
ADD COLUMN `source_file_name` VARCHAR(255) DEFAULT NULL AFTER `encoded_file`,
ADD COLUMN `file_size` BIGINT DEFAULT NULL AFTER `source_file_name`;
```

#### Step 3: Migrate Existing Data
```sql
-- Copy old media_type → container_type
UPDATE `hidden_messages` 
SET `container_type` = `media_type`;

-- Set source_type to 'text' for all existing records
UPDATE `hidden_messages` 
SET `source_type` = 'text';

-- Set file_size based on message length
UPDATE `hidden_messages` 
SET `file_size` = CHAR_LENGTH(`message`);
```

#### Step 4: Remove Old Column (Optional)
```sql
-- Only after verifying migration
ALTER TABLE `hidden_messages` 
DROP COLUMN `media_type`;
```

## Verification

After migration, verify the data:

```sql
-- Check new structure
DESCRIBE hidden_messages;

-- Verify data migration
SELECT COUNT(*) as total_records FROM hidden_messages;
SELECT source_type, COUNT(*) FROM hidden_messages GROUP BY source_type;
```

## Rollback Instructions

If something goes wrong:

```sql
-- Restore from v1 backup
DROP TABLE hidden_messages;
RENAME TABLE hidden_messages_v1 TO hidden_messages;
```

## Post-Migration Testing

1. **Test Decoding Old Files:**
   - Upload old encoded image
   - Select same media type
   - Should successfully decode text message

2. **Test New Features:**
   - Try encoding text (new button)
   - Try encoding image in image
   - Try decoding from new encodings

3. **Test Binary Extraction:**
   - Encode image in image
   - Try decoding
   - Should offer download link for extracted image

## Compatibility Notes

✅ **Backward Compatible:**
- Old text-only encodings still decode correctly
- File naming schema unchanged
- Download system still works

⚠️ **Changed:**
- Database table structure
- Form fields (new dual type selectors)
- Decode result page (now shows binaries differently)

## Support

If migration fails:

1. Check MySQL error logs
2. Verify table structure: `DESCRIBE hidden_messages;`
3. Look for duplicate column names
4. Ensure all old data was copied: `SELECT COUNT(*) FROM hidden_messages_v1;`

---

**Migration completed by:** Run all setup.sql or manual ALTER queries above
**Testing required:** 3-5 minutes
