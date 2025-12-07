<?php
require_once '../db_connection.php';
require_once '../notification_helper.php';
require_once '../file_operations.php';


require __DIR__ . '/../../config.php';

require_once __DIR__ . '/../../vendor/autoload.php'; // ✅ Corrected vendor path

use Pusher\Pusher;

header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Begin transaction as the first step
        $pdo->beginTransaction();

        // Get the category
        $category = $_POST['category'] ?? '';
        
        if (empty($category)) {
             // Fallback for backward compatibility if table1 is sent
             $category = $_POST['table1'] ?? '';
        }

        if (empty($category)) {
            echo json_encode(['status' => 'error', 'message' => 'Category is required.']);
            $pdo->rollBack();
            exit;
        }

        // Define upload directory based on category
        // We can still use the helper or just define it here.
        // Let's use the helper if possible, but we need to adapt it.
        // For now, let's manually define it to ensure it works with the new structure.
        $uploadDir = '../../uploads/files/' . $category . '/';
        $file_path = '/uploads/files/' . $category . '/' . basename($_FILES['fileInput']['name']);
        $download_path = '../uploads/files/' . $category . '/' . basename($_FILES['fileInput']['name']);
        
        // Validate inputs
        if (empty($_POST['fileName']) || empty($_FILES['fileInput']['name'])) {
            echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
            $pdo->rollBack();
            exit;
        }

        $fileName = filter_var($_POST['fileName'], FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $userId = $_SESSION['user_id']; 
        $file = $_FILES['fileInput'];

        // Extract file information
        $originalFileName = $file['name'];
        $fileExtension = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));
        $fileNameWithoutExt = pathinfo($originalFileName, PATHINFO_FILENAME);
        
        $fileNameFull = $originalFileName;
        $filePath = $uploadDir . $fileNameFull;

        // Check for duplicate Display Name in master_files
        $stmtMasterName = $pdo->prepare("SELECT COUNT(*) FROM master_files WHERE name = :name");
        $stmtMasterName->execute([':name' => $fileName]);
        if ($stmtMasterName->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'A file with this Display Name already exists.']);
            $pdo->rollBack();
            exit;
        }

        // Check for duplicate Display Name in pending_files
        $stmtPendingName = $pdo->prepare("SELECT COUNT(*) FROM pending_files WHERE name = :name");
        $stmtPendingName->execute([':name' => $fileName]);
        if ($stmtPendingName->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'A file with this Display Name is already pending approval.']);
            $pdo->rollBack();
            exit;
        }

        // Handle Filename Collision
        // Check if file exists on disk OR in database
        $stmtCheckFile = $pdo->prepare("SELECT COUNT(*) FROM master_files WHERE filename = :filename");
        $stmtCheckFile->execute([':filename' => $fileNameFull]);
        $masterExists = $stmtCheckFile->fetchColumn() > 0;

        $stmtCheckPending = $pdo->prepare("SELECT COUNT(*) FROM pending_files WHERE filename = :filename");
        $stmtCheckPending->execute([':filename' => $fileNameFull]);
        $pendingExists = $stmtCheckPending->fetchColumn() > 0;

        if (file_exists($filePath) || $masterExists || $pendingExists) {
            // If auto_rename is NOT confirmed, return duplicate status
            if (!isset($_POST['auto_rename']) || $_POST['auto_rename'] !== 'true') {
                echo json_encode([
                    'status' => 'duplicate', 
                    'message' => 'A file with this filename already exists. Do you want to upload it as a copy (with a unique name)?'
                ]);
                $pdo->rollBack();
                exit;
            }

            // If confirmed, rename it
            $fileNameFull = $fileNameWithoutExt . '_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileNameFull;
        }

        // Update paths with potentially new filename
        $file_path = '/uploads/files/' . $category . '/' . $fileNameFull;
        $download_path = '../uploads/files/' . $category . '/' . $fileNameFull;

        // File upload directory
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Save file
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to upload file.']);
            $pdo->rollBack();
            exit;
        }

        // Convert file size to human-readable format (Bytes, KB, MB)
        $fileSizeInBytes = filesize($filePath);
        if ($fileSizeInBytes < 1024) {
            $fileSize = $fileSizeInBytes . ' Bytes';
        } elseif ($fileSizeInBytes < 1024 * 1024) {
            $fileSize = round($fileSizeInBytes / 1024, 2) . ' KB';
        } else {
            $fileSize = round($fileSizeInBytes / (1024 * 1024), 2) . ' MB';
        }

        
        date_default_timezone_set('Asia/Manila');
        $currentDatetime = date('Y-m-d H:i:s');

        // Insert into pending_files
        // We store 'category' in 'table1' column for now to maintain schema compatibility
        // We store 'category_versions' in 'table2' column
        $table1 = $category;
        $table2 = $category . '_versions';

        $stmt = $pdo->prepare("INSERT INTO pending_files (name, filename, user_id, version_no, file_path, download_path, datetime, file_size, table1, table2) 
                               VALUES (:name, :filename, :user_id, 1, :file_path, :download_path, :datetime, :file_size, :table1, :table2)");
        $stmt->bindParam(':name', $fileName, PDO::PARAM_STR);
        $stmt->bindParam(':filename', $fileNameFull, PDO::PARAM_STR);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':file_path', $file_path, PDO::PARAM_STR);
        $stmt->bindParam(':download_path', $download_path, PDO::PARAM_STR);
        $stmt->bindParam(':datetime', $currentDatetime, PDO::PARAM_STR);
        $stmt->bindParam(':file_size', $fileSize, PDO::PARAM_STR);
        $stmt->bindParam(':table1', $table1, PDO::PARAM_STR);
        $stmt->bindParam(':table2', $table2, PDO::PARAM_STR);
        $stmt->execute();


                // Get Updated Pending Files Count
        $stmt = $pdo->query("SELECT COUNT(*) AS pending_count FROM pending_files WHERE status = 'pending'");
        $pendingFilesCount = $stmt->fetch(PDO::FETCH_ASSOC)['pending_count'];

        
        // Log the notification
        $role = $_SESSION['user_role'];
        $userFullName = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];

        logNotification($userId, $role, 'add', "User $userFullName added a new pending admin file: $fileName");

        // Commit the transaction
        $pdo->commit();

          // Trigger Pusher Event for Real-time Update
        // $pusher->trigger('pending-files-channel', 'update-pending-count', [
        //     'pending_count' => $pendingFilesCount
        // ]);

        $response = ['status' => 'success', 'message' => 'File uploaded successfully', 'pending_count' => $pendingFilesCount];


        echo json_encode(['status' => 'success', 'message' => 'File uploaded successfully.']);
    } catch (Exception $e) {
        // Roll back the transaction if an error occurs
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}

