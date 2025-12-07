<?php
require_once '../db_connection.php';
require_once '../notification_helper.php';
require_once '../file_operations.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required parameters
    if (!isset($_POST['file_id']) || !isset($_FILES['file']) || !isset($_POST['file_name'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        exit;
    }

    // Sanitize and validate inputs
    $fileId = filter_var($_POST['file_id'], FILTER_SANITIZE_NUMBER_INT);
    $fileFilename = trim($_POST['file_name']);
    
    // category is optional now, but good for context if needed
    $category = isset($_POST['category']) ? htmlspecialchars($_POST['category'], ENT_QUOTES, 'UTF-8') : '';
    
    // Fallback for backward compatibility
    if (empty($category) && isset($_POST['table1'])) {
        $category = htmlspecialchars($_POST['table1'], ENT_QUOTES, 'UTF-8');
    }

    if (empty($category)) {
        echo json_encode(['status' => 'error', 'message' => 'Category is required']);
        exit;
    }

    // Validate file ID
    if (!$fileId || $fileId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file ID']);
        exit;
    }

    // Validate filename
    if (empty($fileFilename)) {
        echo json_encode(['status' => 'error', 'message' => 'Filename cannot be empty']);
        exit;
    }

    // Handle file upload
    $file = $_FILES['file'];
    
    // Validate file upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        ];
        $errorMessage = isset($uploadErrors[$file['error']]) ? $uploadErrors[$file['error']] : 'Unknown upload error';
        echo json_encode(['status' => 'error', 'message' => $errorMessage]);
        exit;
    }

    // Validate file size (10MB limit)
    $maxFileSize = 10 * 1024 * 1024; // 10MB in bytes
    if ($file['size'] > $maxFileSize) {
        echo json_encode(['status' => 'error', 'message' => 'File size exceeds 10MB limit']);
        exit;
    }

    // Validate file type
    $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'];
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(['status' => 'error', 'message' => 'File type not allowed. Allowed types: ' . implode(', ', $allowedExtensions)]);
        exit;
    }

    try {
        // Start transaction
        $pdo->beginTransaction();

        // Check if a pending file exists in pending_files for this file_id
        // We check if there is a pending revision for this file
        // Note: pending_files table structure might need review, but assuming we store file_id there
        $stmtCheckPending = $pdo->prepare("SELECT COUNT(*) AS pending_count FROM pending_files WHERE file_id = :file_id AND status = 'pending'");
        $stmtCheckPending->bindParam(':file_id', $fileId, PDO::PARAM_INT);
        $stmtCheckPending->execute();
        $pendingCount = $stmtCheckPending->fetch(PDO::FETCH_ASSOC)['pending_count'];

        if ($pendingCount > 0) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'You cannot add a new revision while there is a pending file awaiting admin approval.']);
            exit;
        }

        // Verify the original file exists in the unified files table
        $stmtCheckFile = $pdo->prepare("SELECT id FROM files WHERE id = :file_id");
        $stmtCheckFile->bindParam(':file_id', $fileId, PDO::PARAM_INT);
        $stmtCheckFile->execute();
        
        if (!$stmtCheckFile->fetch()) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Original file not found']);
            exit;
        }

        // Define upload directory
        $uploadDir = '../../uploads/files/' . $category . '/';
        $fileName = basename($file['name']);
        $filePath = $uploadDir . $fileName;
        
        // Construct paths for DB
        $file_path = '/uploads/files/' . $category . '/' . $fileName;
        $file_path2 = '/west2es/uploads/files/' . $category . '/' . $fileName; // Legacy path format?

        // Check for duplicate filenames in master_files (files table now acts as master)
        // But we should check if this specific filename exists in file_versions for this file or globally?
        // Usually we check if the filename exists to avoid overwriting.
        // Let's check if the file physically exists or if it's in the DB.
        
        if (file_exists($filePath)) {
             // If file exists, we might want to rename it or error.
             // For now, let's error to be safe.
             $pdo->rollBack();
             echo json_encode(['status' => 'error', 'message' => 'File with this name already exists in the category folder.']);
             exit;
        }

        // Fetch the current latest version number for the file from file_versions
        $stmt = $pdo->prepare("SELECT MAX(version_no) AS latest_version FROM file_versions WHERE file_id = :file_id");
        $stmt->bindParam(':file_id', $fileId, PDO::PARAM_INT);
        $stmt->execute();
        $currentVersion = $stmt->fetch(PDO::FETCH_ASSOC);
        $newVersion = $currentVersion ? $currentVersion['latest_version'] + 1 : 1;

        // Ensure upload directory exists
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Failed to create upload directory']);
                exit;
            }
        }

        // Move the new file to the uploads directory
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to upload file']);
            exit;
        }

        // Calculate file size
        $fileSizeInBytes = filesize($filePath);
        if ($fileSizeInBytes === false) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to get file size']);
            exit;
        }

        if ($fileSizeInBytes < 1024) {
            $fileSize = $fileSizeInBytes . ' Bytes';
        } elseif ($fileSizeInBytes < 1024 * 1024) {
            $fileSize = round($fileSizeInBytes / 1024, 2) . ' KB';
        } else {
            $fileSize = round($fileSizeInBytes / (1024 * 1024), 2) . ' MB';
        }

        // Insert the new revision into pending_files
        $userId = $_SESSION['user_id'];
        $role = $_SESSION['user_role'];
        
        // Map category to table1/table2 for compatibility
        $table1 = $category;
        $table2 = $category . '_versions';

        $stmt = $pdo->prepare("INSERT INTO pending_files (name, filename, user_id, version_no, file_path, download_path, datetime, file_size, table1, table2, file_id) 
                               VALUES (:name, :filename, :user_id, :version_no, :file_path, :download_path, NOW(), :file_size, :table1, :table2, :file_id)");
        $stmt->bindParam(':name', $fileFilename, PDO::PARAM_STR);
        $stmt->bindParam(':filename', $fileName, PDO::PARAM_STR);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':version_no', $newVersion, PDO::PARAM_INT);
        $stmt->bindParam(':file_path', $file_path, PDO::PARAM_STR); 
        $stmt->bindParam(':download_path', $file_path, PDO::PARAM_STR);
        $stmt->bindParam(':file_size', $fileSize, PDO::PARAM_STR);
        $stmt->bindParam(':table1', $table1, PDO::PARAM_STR);
        $stmt->bindParam(':table2', $table2, PDO::PARAM_STR);
        $stmt->bindParam(':file_id', $fileId, PDO::PARAM_INT);
        
        $stmt->execute();

        // Commit transaction
        $pdo->commit();

        echo json_encode(['status' => 'success', 'message' => 'New revision added successfully and is pending approval.']);

    } catch (Exception $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        // Clean up uploaded file if it exists
        if (isset($filePath) && file_exists($filePath)) {
            unlink($filePath);
        }
        
        error_log("Error in add_revision_file.php: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
