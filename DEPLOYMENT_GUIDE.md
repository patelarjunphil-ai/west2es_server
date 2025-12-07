# Web Host Deployment Guide for west2es

## Required Files to Upload

### 1. Upload the `vendor` directory
The `vendor` directory contains all PHP dependencies including PhpOffice\PhpWord. This is **CRITICAL** and must be uploaded.

**Options:**
- **Option A (Recommended):** Upload the entire `vendor` folder via FTP/cPanel File Manager
- **Option B: Install dependencies on the web host (see below)

### 2. Required PHP Extensions on Web Host

Your web host must have these PHP extensions enabled:
- ✅ **zip** (required for PhpWord to read .docx files)
- ✅ **xml** (usually enabled by default)
- ✅ **mbstring** (usually enabled by default)
- ✅ **gd** (if you use image processing)

### 3. Files to Upload

Upload these files/folders:
- ✅ All PHP files (`.php` files)
- ✅ `vendor/` directory (entire folder with all contents)
- ✅ `composer.json` and `composer.lock` (for dependency management)
- ✅ `assets/` directory
- ✅ `functions/` directory
- ✅ `includes/` directory
- ✅ `pages/` directory
- ✅ `modals/` directory
- ✅ `uploads/` directory (if it contains files)
- ✅ `config.php`

### 4. Files NOT to Upload (Optional)
- `composer.phar` (not needed on server)
- `composer-setup.php` (not needed on server)
- `vendor.rar` (already extracted)
- `.git/` directory (if using git)
- Test files like `check_zip.php` (optional)

## Installation Methods

### Method 1: Upload vendor directory (Easiest)
1. Compress the `vendor` folder on your local machine
2. Upload the compressed file to your web host
3. Extract it on the web host (via cPanel or SSH)
4. Ensure `vendor/autoload.php` exists at: `your-domain.com/vendor/autoload.php`

### Method 2: Install via Composer on Web Host (If SSH access available)
```bash
# SSH into your web host
cd /path/to/your/website
composer install --no-dev
```

### Method 3: Install via cPanel Terminal (If available)
```bash
cd public_html  # or your website root
composer install --no-dev
```

## Verify Installation

After uploading, create a test file on your web host to verify:

**File: `check_requirements.php`**
```php
<?php
echo "<h2>PHP Requirements Check</h2>";

// Check vendor directory
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    echo "✓ vendor/autoload.php exists<br>";
} else {
    echo "✗ vendor/autoload.php NOT FOUND<br>";
}

// Check zip extension
if (extension_loaded('zip')) {
    echo "✓ Zip extension is loaded<br>";
} else {
    echo "✗ Zip extension is NOT loaded - Contact your hosting provider<br>";
}

// Check ZipArchive class
if (class_exists('ZipArchive')) {
    echo "✓ ZipArchive class is available<br>";
} else {
    echo "✗ ZipArchive class is NOT available<br>";
}

// Check PhpWord
try {
    require __DIR__ . '/vendor/autoload.php';
    if (class_exists('PhpOffice\PhpWord\IOFactory')) {
        echo "✓ PhpOffice\PhpWord is loaded correctly<br>";
    } else {
        echo "✗ PhpOffice\PhpWord is NOT loaded<br>";
    }
} catch (Exception $e) {
    echo "✗ Error loading vendor/autoload.php: " . $e->getMessage() . "<br>";
}

// Show PHP version
echo "<br><strong>PHP Version:</strong> " . phpversion() . "<br>";
echo "<strong>Loaded php.ini:</strong> " . php_ini_loaded_file() . "<br>";
?>
```

Upload this file and visit: `https://your-domain.com/check_requirements.php`

## Common Issues and Solutions

### Issue 1: "vendor/autoload.php not found"
**Solution:** Upload the `vendor` directory to your web host

### Issue 2: "Class ZipArchive not found"
**Solution:** Contact your hosting provider to enable the `zip` PHP extension

### Issue 3: Path issues
**Solution:** Ensure all paths in your code use `__DIR__` or relative paths correctly

### Issue 4: Permission issues
**Solution:** Set proper file permissions (usually 644 for files, 755 for directories)

## Contact Your Hosting Provider

If the zip extension is not enabled, contact your hosting provider and ask them to:
1. Enable the `php-zip` extension
2. Restart PHP-FPM or Apache (if needed)

Most modern hosting providers have zip enabled by default, but some shared hosting may require enabling it via cPanel or a support ticket.

