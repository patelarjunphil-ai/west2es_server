<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

// Get the current file name
$currentPage = basename($_SERVER['PHP_SELF']);

require_once '../functions/pageTitle.php';
$pageTitle = getPageTitle($currentPage);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/top-navbar.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<?php
// Fetch pending users
require_once '../functions/db_connection.php';
try {
    $stmt = $pdo->prepare("SELECT id_no, deped_id_no, last_name, first_name, middle_name, email FROM user_data WHERE status = 'pending'");
    $stmt->execute();
    $pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching data: " . $e->getMessage();
}
?>

   <div class="col-md-9 main-content">
    <h3 class="mb-3">Pending Users</h3>
    <div class="table-responsive">
        <table class="table table-bordered" id="pendingUsersTable">
            <thead>
                <tr>
                    <th>DEPED No</th>
                    <th>Last Name</th>
                    <th>First Name</th>
                    <th>Middle Name</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($error)): ?>
                    <tr><td colspan="6" class="text-center text-danger"><?= htmlspecialchars($error) ?></td></tr>
                <?php elseif (empty($pendingUsers)): ?>
                    <tr><td colspan="6" class="text-center">No pending users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($pendingUsers as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['deped_id_no'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($user['last_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($user['first_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($user['middle_name'] ?? '') ?></td>
                            <td><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                            <td>
                                <button class="btn btn-success btn-sm activate-user" data-id="<?= $user['id_no'] ?>" title="Activate">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn btn-danger btn-sm delete-user" data-id="<?= $user['id_no'] ?>" title="Reject/Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


    

  <?php include '../includes/footer.php'; ?>