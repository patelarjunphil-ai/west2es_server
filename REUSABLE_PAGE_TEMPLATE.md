# Reusable Page Template Guide

This guide provides a "Skeleton Code" that you can copy and paste whenever you want to create a new page in your admin panel. It automatically handles the sidebar, header, footer, and security checks.

## 1. The Skeleton Code (Copy This)

Save this code as a new `.php` file in your `pages/` folder (e.g., `pages/my_new_page.php`).

```php
<?php
/**
 * REUSABLE PAGE TEMPLATE
 * ----------------------
 * 1. Copy this code into a new .php file in the 'pages' folder.
 * 2. Update the "Page Configuration" section below.
 * 3. Add your HTML content in the "Main Content" section.
 */

// --- 1. Security & Configuration ---
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

require_once '../functions/pageTitle.php';
require_once '../functions/db_connection.php';

// --- 2. Page Configuration (UPDATE THIS) ---
// $currentPage: Used by sidebar.php to highlight the active menu item.
// $pageTitle:   Used by header.php to set the browser tab title.
$currentPage = basename($_SERVER['PHP_SELF']); 
$pageTitle   = 'My New Page Title'; 

// --- 3. Include Header ---
include '../includes/header.php'; 
?>

<!-- --- 4. Custom CSS (Optional) --- -->
<!-- If you have a lot of CSS, create a file in assets/css/ and link it here instead -->
<style>
    /* Example: Custom card style */
    .custom-card {
        border-left: 5px solid #0d6efd;
    }
</style>

<!-- --- 5. Layout Includes --- -->
<?php include '../includes/top-navbar.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<!-- --- 6. Main Content Area --- -->
<div class="col-md-9 main-content">
    
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><?php echo $pageTitle; ?></h1>
        <button class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Action Button
        </button>
    </div>

    <!-- Content Card -->
    <div class="card shadow-sm custom-card">
        <div class="card-body">
            <h5 class="card-title">Content Section</h5>
            <p class="card-text">
                This is where your main content goes. You can add tables, forms, or any HTML here.
            </p>
            
            <!-- Example: Simple Table -->
            <div class="table-responsive mt-3">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td>Sample Item</td>
                            <td><span class="badge bg-success">Active</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- --- 7. Include Footer --- -->
<?php include '../includes/footer.php'; ?>

<!-- --- 8. Custom JavaScript (Optional) --- -->
<!-- If you have a lot of JS, create a file in assets/js/ and link it here instead -->
<script>
    $(document).ready(function() {
        console.log("Page Loaded Successfully!");
        
        // Example: SweetAlert test
        // Swal.fire('Hello!', 'This is your new page.', 'success');
    });
</script>
```

---

## 2. How to Add a New Page to the Sidebar

If you create a new page (e.g., `analytics.php`), the sidebar won't know about it automatically. You need to add a link to it in `includes/sidebar.php`.

1.  Open `includes/sidebar.php`.
2.  Find the section where you want the link to appear.
3.  Add this code:

```php
<li class="nav-item py-2">
    <!-- 
       The PHP check ensures the menu highlights when you are on this page.
       Make sure 'analytics.php' matches the filename you created.
    -->
    <a href="analytics.php" class="nav-link text-white <?php echo $currentPage == 'analytics.php' ? 'active' : ''; ?>">
        <i class="fas fa-chart-line me-2"></i>Analytics
    </a>
</li>
```

## 3. How to Make It Dynamic (Advanced)

If you want to pass data from your database to this new page:

1.  Go to the **"Page Configuration"** section at the top of your new file.
2.  Write your PHP query *before* including the header.

**Example:**
```php
// ... inside your new page ...

require_once '../functions/db_connection.php';

// Fetch data
$stmt = $pdo->prepare("SELECT * FROM my_table");
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include Header
include '../includes/header.php';
```

3.  Then, inside the HTML section, loop through `$items`:
```php
<tbody>
    <?php foreach ($items as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['name']) ?></td>
        </tr>
    <?php endforeach; ?>
</tbody>
```
