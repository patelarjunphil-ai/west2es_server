<?php

// Suppress warnings and notices to prevent them from breaking JavaScript
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', 0);

session_start();

// Validate session
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

// Validate and sanitize current_page parameter
$allowedPages = [
    'admin_files', 'aeld_files', 'cild_files', 'if_completed_files', 
    'if_proposals_files', 'lulr_files', 'rp_completed_berf_files', 
    'rp_completed_nonberf_files', 'rp_proposal_berf_files', 
    'rp_proposal_nonberf_files', 't_lr_files', 't_pp_files', 't_rs_files',
    'approved_proposal'
];

// Check if current_page is provided via GET parameter
if (isset($_GET['current_page'])) {
    $currentPage = $_GET['current_page'];
    if (in_array($currentPage, $allowedPages)) {
        $_SESSION['current_page'] = $currentPage;
    } else {
        // Invalid page parameter - use default
        $currentPage = 'admin_files';
        $_SESSION['current_page'] = $currentPage;
    }
} else {
    // No GET parameter - check session or use default
    if (isset($_SESSION['current_page'])) {
        $currentPage = $_SESSION['current_page'];
        // Validate session value
        if (!in_array($currentPage, $allowedPages)) {
            $currentPage = 'admin_files';
            $_SESSION['current_page'] = $currentPage;
        }
    } else {
        // No session value - use default
        $currentPage = 'admin_files';
        $_SESSION['current_page'] = $currentPage;
    }
}

// Database connection
require_once '../functions/db_connection.php';
require_once '../functions/pageTitle.php';

// Validate table names (now categories) to prevent SQL injection
$allowedCategories = [
    'admin_files', 'aeld_files', 'cild_files', 'if_completed_files', 
    'if_proposals_files', 'lulr_files', 'rp_completed_berf_files', 
    'rp_completed_nonberf_files', 'rp_proposal_berf_files', 
    'rp_proposal_nonberf_files', 't_lr_files', 't_pp_files', 't_rs_files',
    'approved_proposal'
];

if (!in_array($currentPage, $allowedCategories)) {
    die('Invalid category name');
}

// Call the function to get the page title
$pageTitle = '';
try {
    $pageTitle = getPageTitle($currentPage);
} catch (Exception $e) {
    error_log("Error getting page title: " . $e->getMessage());
    $pageTitle = "File Management";
}

try {
    // Updated query to use the new unified tables
    $stmt = $pdo->prepare("
        SELECT 
            f.id, 
            f.filename, 
            f.user_id, 
            ud.first_name, 
            ud.last_name, 
            MAX(fv.version_no) AS latest_version, 
            MAX(fv.created_at) as datetime
        FROM 
            files f
        LEFT JOIN 
            file_versions fv 
            ON f.id = fv.file_id
        LEFT JOIN 
            user_data ud 
            ON f.user_id = ud.id_no
        WHERE 
            f.category_slug = :category
            AND f.status = 'active'
        GROUP BY 
            f.id, f.filename, f.user_id, ud.first_name, ud.last_name
        ORDER BY 
            datetime DESC
    ");

    $stmt->execute([':category' => $currentPage]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log error and show user-friendly message
    error_log("Database error in content.php: " . $e->getMessage());
    $files = [];
    $error_message = "Database error occurred. Please try again later.";
}

?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/top-navbar.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="col-md-9 main-content">


<?php
// Include the function to get the file category
require_once '../functions/file_operations.php';

// Get the current page name
$pageName = basename($_SERVER['PHP_SELF'], ".php");

// Get the file category based on the page name
$fileCategory = '';
try {
    $fileCategory = getFileCategory($currentPage);
} catch (Exception $e) {
    error_log("Error getting file category: " . $e->getMessage());
    $fileCategory = "Unknown Category";
}
?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error_message); ?>
    </div>
<?php endif; ?>

<h3 class="mb-3">
    <?php echo htmlspecialchars($fileCategory); ?>
</h3>

<button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addFileModal">Add File</button>

<h4 class="mb-3">List of Files</h4>
    <div class="table-responsive">
   <table id="filesTable" class="table table-bordered table-striped table-hover">
    <colgroup>
        <col width="5%"> <!-- No. -->
        <col width="25%"> <!-- Filename -->
        <col width="20%"> <!-- Date & Time -->
        <col width="15%"> <!-- Uploader -->
        <col width="35%"> <!-- Actions -->
    </colgroup>
    <thead>
        <tr>
            <th class="text-center" data-priority="1">#</th> <!-- Number -->
            <th data-priority="2">Name</th> <!-- Filename -->
            <th class="text-center" data-priority="3">Date & Time</th>
            <th class="text-center" data-priority="4">Uploader</th>
            <th class="text-center" data-priority="5">Action</th>
        </tr>
    </thead>
    <tbody>
        <?php $counter = 1; ?>
        <?php foreach ($files as $file): ?>
            <tr>
                <td class="text-center text-dark fw-bold" data-label="#"><?= $counter++ ?></td> <!-- Numbering flag -->
                <td data-label="Name"><?= htmlspecialchars($file['filename']) ?></td>
                <td class="text-center" data-label="Date & Time"><?= htmlspecialchars(date('F j, Y', strtotime($file['datetime']))) ?></td>
                <td class="text-center" data-label="Uploader"><?= htmlspecialchars($file['first_name']) ?></td>
                <td class="text-center" data-label="Action">
                    <div class="btn-group" role="group">
                        <button class="btn btn-info btn-sm preview-file" data-id="<?= $file['id'] ?>" data-name="<?= $file['filename'] ?>" data-category="<?= $currentPage ?>" data-bs-toggle="modal" data-bs-target="#previewFileModal" title="Preview file revisions">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-success btn-sm edit-file" data-id="<?= $file['id'] ?>" data-category="<?= $currentPage ?>" data-version="<?= $file['version_no'] ?>" data-name="<?= $file['filename'] ?>" data-bs-toggle="modal" data-bs-target="#editFileModal" title="Edit file content/revisions">
                            <i class="fas fa-file-alt"></i>
                        </button>
                        <!-- Edit filename button -->
                        <button class="btn btn-warning btn-sm edit-filename" data-id="<?= $file['id'] ?>" data-name="<?= $file['filename'] ?>" data-category="<?= $currentPage ?>" data-bs-toggle="modal" data-bs-target="#editFilenameModal" title="Edit filename">
                            <i class="fas fa-edit"></i>
                        </button>
                        <!-- Add button for file revision -->
                        <button class="btn btn-primary btn-sm add-revision" data-id="<?= $file['id'] ?>" data-name="<?= $file['filename'] ?>" data-bs-toggle="modal" data-bs-target="#addFileRevisionModal" title="Add new revision">
                            <i class="fas fa-plus"></i>
                        </button>
                        <?php if ($_SESSION['user_role'] !== 'faculty'): ?>
                        <button class="btn btn-danger btn-sm delete-file" data-id="<?= $file['id'] ?>" data-category="<?= $currentPage ?>" data-version="<?= $file['version_no'] ?>" data-name="<?= $file['filename'] ?>" title="Delete file and all revisions">
                                <i class="fas fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

    </div>
</div>

<!-- Include Modals -->
<?php include '../includes/modals/content_modals.php'; ?>


  <?php include '../includes/footer.php'; ?>




<script>
    window.currentPage = "<?= $currentPage ?>";
</script>
<script src="../assets/js/content_scripts.js"></script>
<link rel="stylesheet" href="../assets/css/content_styles.css">