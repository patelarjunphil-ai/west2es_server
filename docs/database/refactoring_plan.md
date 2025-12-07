# Database Refactoring Plan: Unified File Management

## Current Architecture Analysis
Currently, the system uses a **"Table per Category"** approach:
- **14+ Categories**: `admin_files`, `aeld_files`, `cild_files`, etc.
- **2 Tables per Category**: Each has a main table (e.g., `admin_files`) and a versions table (e.g., `admin_files_versions`).
- **Total Tables**: Over 28 tables just for file storage.
- **Logic**: `content.php` dynamically selects tables based on the `current_page` parameter.

**Pros:**
- Data isolation (if one table corrupts, others are safe).

**Cons:**
- **Scalability**: Adding a new category requires creating 2 new tables and updating the whitelist in `content.php`.
- **Maintenance**: Changing a column requires updating 28+ tables.
- **Reporting**: It's difficult to get a "global view" of all files across the system.
- **Code Complexity**: Dynamic table names (`$table1`, `$table2`) increase the risk of SQL injection (though currently handled with whitelisting) and make the code harder to read.

---

## Proposed Architecture: Unified Table Approach

Instead of separate tables, we will use **two central tables** for all files, using a `category` column to distinguish them.

### 1. New Database Schema

#### `file_categories` (Optional but Recommended)
*Manages the list of available categories dynamically.*
```sql
CREATE TABLE file_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- e.g., "Administrative Files"
    slug VARCHAR(50) UNIQUE NOT NULL, -- e.g., "admin_files"
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### `files`
*Stores the main file metadata.*
```sql
CREATE TABLE files (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL, -- Owner/Creator
    category_slug VARCHAR(50) NOT NULL, -- Replaces the table name (e.g., 'admin_files')
    filename VARCHAR(255) NOT NULL, -- Display name
    status ENUM('active', 'archived', 'deleted') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user_data(id_no),
    INDEX (category_slug) -- Index for fast filtering
);
```

#### `file_versions`
*Stores the actual file versions and paths.*
```sql
CREATE TABLE file_versions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    file_id INT NOT NULL,
    version_no INT NOT NULL DEFAULT 1,
    file_path VARCHAR(255) NOT NULL,
    file_size VARCHAR(50),
    file_type VARCHAR(20), -- e.g., 'pdf', 'docx'
    uploaded_by INT NOT NULL, -- User who uploaded this specific version
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES user_data(id_no)
);
```

---

## Benefits of Refactoring

1.  **Simplified Database**: Reduces 28+ tables down to 2-3 tables.
2.  **Easier Maintenance**: Adding a new category is just an `INSERT` into `file_categories` (or just using a new slug), no new tables needed.
3.  **Better Reporting**: You can easily run queries like "Show me all files uploaded by User X" or "Show me the total size of all files" without joining 14 tables.
4.  **Cleaner Code**: `content.php` no longer needs dynamic table names.
    *   **Old:** `SELECT * FROM {$table1} ...`
    *   **New:** `SELECT * FROM files WHERE category_slug = ? ...`

## Migration Plan

1.  **Create** the new tables (`files`, `file_versions`).
2.  **Script** a migration to copy data from the old tables to the new ones:
    *   Loop through the `$allowedPages` list.
    *   For each category, `INSERT` data into `files` with the corresponding `category_slug`.
    *   `INSERT` corresponding versions into `file_versions`.
3.  **Update** `content.php` to query the new tables.
4.  **Update** `file_operations.php` (upload, delete, revision logic) to work with the new structure.
5.  **Verify** everything works.
6.  **Drop** the old tables (after backup).

## Example Query Change

**Current (content.php):**
```php
$table1 = $_GET['current_page']; // e.g., 'admin_files'
$sql = "SELECT * FROM {$table1} ...";
```

**New:**
```php
$category = $_GET['current_page']; // e.g., 'admin_files'
$sql = "SELECT * FROM files WHERE category_slug = :category ...";
```
