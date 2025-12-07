# How to Upload Vendor Directory to Web Host

## Method 1: Compress and Upload (Recommended)

### Step 1: Create a ZIP file of the vendor directory
1. On your local machine, navigate to `C:\xampp2\htdocs\west2es\`
2. Right-click on the `vendor` folder
3. Select "Send to" → "Compressed (zipped) folder"
4. This creates `vendor.zip`

### Step 2: Upload via FTP/cPanel
1. Upload `vendor.zip` to your web host's root directory (same location as your other PHP files)
2. Use cPanel File Manager or FTP client
3. **Important:** Upload to the same directory where `view_word.php` is located

### Step 3: Extract on the web host
**Via cPanel File Manager:**
1. Log into cPanel
2. Go to File Manager
3. Navigate to your website root
4. Find `vendor.zip`
5. Right-click → Extract
6. This creates the `vendor` folder

**Via SSH (if available):**
```bash
cd /path/to/your/website
unzip vendor.zip
rm vendor.zip  # Optional: remove zip file after extraction
```

## Method 2: Upload Entire Folder via FTP (If folder is small)

1. Use an FTP client (FileZilla, WinSCP, etc.)
2. Connect to your web host
3. Navigate to your website root
4. Upload the entire `vendor` folder
5. **Important:** Make sure to upload in "Binary" mode, not "ASCII"
6. Ensure "Preserve directory structure" is enabled

## Method 3: Use cPanel File Manager

1. Log into cPanel
2. Open File Manager
3. Navigate to your website root
4. Click "Upload" button
5. Select the `vendor.zip` file
6. After upload, right-click the zip file → Extract
7. Delete the zip file after extraction

## Verification After Upload

After uploading, verify the upload was successful:

1. Check that `vendor/autoload.php` exists
2. Check file count (should be ~458 files)
3. Run `check_requirements.php` on your web host

### Quick Verification via FTP/cPanel:
- Navigate to: `your-website-root/vendor/autoload.php`
- File should exist and have content (not empty)

## Common Issues When Re-uploading

### Issue: Upload incomplete
**Solution:** 
- Compress the vendor folder first (creates a single file)
- Upload the zip file
- Extract on server
- This ensures all files transfer correctly

### Issue: Some files missing
**Solution:**
- Delete the old vendor folder on the server first
- Then upload the complete vendor folder again
- Or extract the zip file (which will overwrite)

### Issue: File permissions
**Solution:**
- Set folder permissions to 755
- Set file permissions to 644
- Can be done via cPanel File Manager → Right-click → Change Permissions

## File Size Consideration

The vendor directory is typically 20-50 MB. If your upload times out:
1. Use compression (ZIP) - reduces size significantly
2. Upload via FTP client (more reliable than browser)
3. Check your hosting provider's upload limits

## After Successful Upload

1. Delete `vendor.zip` from server (to save space)
2. Run `check_requirements.php` to verify
3. Test `view_word.php` with a sample .docx file


