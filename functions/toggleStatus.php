<?php
require_once 'db_connection.php';
require_once 'notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $status = $_POST['status'];

    try {
        // Start transaction for data consistency
        $pdo->beginTransaction();

        // Fetch the details of the pending file
        $stmt = $pdo->prepare("SELECT * FROM pending_files WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $pendingFile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pendingFile) {
            // Validate table1 (category) field
            if (empty($pendingFile['table1'])) {
                throw new Exception('Missing category (table1) value in pending_files');
            }

            $versionNo = intval($pendingFile['version_no']); // Convert version_no to an integer
            $categorySlug = $pendingFile['table1'];

            if ($status === 'approve') {
                if ($versionNo === 1) {
                    // This is a new file
                    // Insert into unified 'files' table
                    $stmtFiles = $pdo->prepare("INSERT INTO files (filename, user_id, category_slug, status) VALUES (:filename, :user_id, :category_slug, 'active')");
                    $stmtFiles->bindParam(':filename', $pendingFile['name'], PDO::PARAM_STR); // Display name
                    $stmtFiles->bindParam(':user_id', $pendingFile['user_id'], PDO::PARAM_INT);
                    $stmtFiles->bindParam(':category_slug', $categorySlug, PDO::PARAM_STR);
                    $stmtFiles->execute();
                    $fileId = $pdo->lastInsertId();

                    // Insert into unified 'file_versions' table
                    $stmtVersions = $pdo->prepare("INSERT INTO file_versions 
                        (file_id, version_no, filename, file_path, created_at, file_size)
                        VALUES (:file_id, :version_no, :filename, :file_path, :created_at, :file_size)");
                    $stmtVersions->bindParam(':file_id', $fileId, PDO::PARAM_INT);
                    $stmtVersions->bindParam(':version_no', $versionNo, PDO::PARAM_INT);
                    $stmtVersions->bindParam(':filename', $pendingFile['filename'], PDO::PARAM_STR); // Actual filename
                    $stmtVersions->bindParam(':file_path', $pendingFile['file_path'], PDO::PARAM_STR);
                    $stmtVersions->bindParam(':created_at', $pendingFile['datetime'], PDO::PARAM_STR);
                    $stmtVersions->bindParam(':file_size', $pendingFile['file_size'], PDO::PARAM_STR);
                    $stmtVersions->execute();

                } else {
                    // This is a revision
                    // We expect file_id to be present in pending_files for revisions
                    if (empty($pendingFile['file_id'])) {
                        throw new Exception('Missing file_id for revision approval');
                    }
                    
                    $fileId = $pendingFile['file_id'];

                    // Insert into unified 'file_versions' table
                    $stmtVersions = $pdo->prepare("INSERT INTO file_versions 
                        (file_id, version_no, filename, file_path, created_at, file_size)
                        VALUES (:file_id, :version_no, :filename, :file_path, :created_at, :file_size)");
                    $stmtVersions->bindParam(':file_id', $fileId, PDO::PARAM_INT);
                    $stmtVersions->bindParam(':version_no', $versionNo, PDO::PARAM_INT);
                    $stmtVersions->bindParam(':filename', $pendingFile['filename'], PDO::PARAM_STR);
                    $stmtVersions->bindParam(':file_path', $pendingFile['file_path'], PDO::PARAM_STR);
                    $stmtVersions->bindParam(':created_at', $pendingFile['datetime'], PDO::PARAM_STR);
                    $stmtVersions->bindParam(':file_size', $pendingFile['file_size'], PDO::PARAM_STR);
                    $stmtVersions->execute();
                }

                // Log the approval action (optional)
                try {
                    $approverId = $_SESSION['user_id'] ?? 0;
                    $approverName = ($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '');
                    
                    $logStmt = $pdo->prepare("INSERT INTO file_approval_logs 
                        (pending_file_id, file_name, approved_by, approved_by_name, approval_date, target_table1, target_table2) 
                        VALUES (?, ?, ?, ?, NOW(), ?, ?)");
                    $logStmt->execute([
                        $id, 
                        $pendingFile['name'], 
                        $approverId, 
                        $approverName,
                        $categorySlug,
                        $categorySlug . '_versions'
                    ]);

                    // NEW: Send notification to the user
                    $stmtRole = $pdo->prepare("SELECT role FROM user_data WHERE id = ?");
                    $stmtRole->execute([$pendingFile['user_id']]);
                    $userRole = $stmtRole->fetchColumn() ?: 'faculty';

                    $userMsg = "Your file '{$pendingFile['name']}' has been approved.";
                    logNotification($pendingFile['user_id'], $userRole, 'file_approved', $userMsg);

                } catch (Exception $e) {
                    // Log error but don't fail the approval process
                    error_log("Failed to log approval/notification: " . $e->getMessage());
                }
            }

            // ONLY DELETE FROM PENDING_FILES AFTER SUCCESSFUL INSERTION
            $deleteStmt = $pdo->prepare("DELETE FROM pending_files WHERE id = :id");
            $deleteStmt->bindParam(':id', $id, PDO::PARAM_INT);
            $deleteStmt->execute();

            // Commit the transaction
            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'File approved successfully']);
        } else {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'File not found']);
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("File approval error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}
?>
