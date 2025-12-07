# File System Refactoring Documentation (v2)

**Date:** November 30, 2025
**Objective:** Refactor the file management system to use a unified database schema (`files` and `file_versions`) instead of category-specific tables, improving scalability and maintainability.

## 1. Database Schema Changes

### New Tables
*   **`files`**: The primary table for storing file metadata.
    *   Columns: `id`, `filename`, `user_id`, `category_slug`, `status`, `created_at`, `updated_at`.
    *   Replaces: All category-specific main tables (e.g., `admin_files`, `aeld_files`) and `master_files`.
*   **`file_versions`**: Stores version history for each file.
    *   Columns: `id`, `file_id` (FK to `files.id`), `version_no`, `filename` (at time of upload), `file_path`, `datetime`, `file_size`.
    *   Replaces: All category-specific version tables (e.g., `admin_files_versions`).

### Legacy Table Updates
*   **`pending_files`**: Retained for the approval workflow.
    *   `table1` column now stores the **category slug** (e.g., `admin_files`).
    *   `table2` column stores the legacy version table name (e.g., `admin_files_versions`) for backward compatibility in some logs, but is largely effectively just `{category}_versions`.

## 2. Backend Script Refactoring (`functions/file_functions/`)

All core file operation scripts were updated to interact with the new unified tables.

| Script | Changes Made |
| :--- | :--- |
| **`add_file.php`** | Accepts `category` parameter. Inserts into `pending_files` mapping `category` to `table1`. |
| **`add_revision_file.php`** | Accepts `category`. Verifies original file in `files`. Inserts revision into `pending_files`. |
| **`delete_file.php`** | Deletes from `files` table (cascading delete to `file_versions`). Handles physical file deletion for all versions. |
| **`delete_revision.php`** | Deletes specific version from `file_versions`. Prevents deletion of Version 1. Handles physical file deletion. |
| **`edit_filename.php`** | Updates `filename` in the `files` table. |
| **`fetch_revisions.php`** | Queries `file_versions` table for a given `file_id`. |
| **`fetch_file_revisions.php`** | Queries `file_versions` table (used for edit modal). |
| **`rename_revision_file.php`** | Updates `filename` and `file_path` in `file_versions`. Renames physical file. |
| **`update_revision_file.php`** | Updates `file_versions` with new file content/metadata. Replaces physical file. |

## 3. Helper & Workflow Updates

*   **`functions/file_operations.php`**:
    *   Updated `setFileTableVariables()` to dynamically generate file paths based on the `category` slug.
    *   Removed hardcoded switch-case logic for table names, making the system more extensible.
*   **`functions/toggleStatus.php` (Approval Workflow)**:
    *   Updated to insert approved files into `files` and `file_versions`.
    *   **Version 1**: Inserts into `files` (creates new file entity) and `file_versions`.
    *   **Version > 1**: Inserts into `file_versions` linked to existing `file_id`.
    *   Removed insertion into `master_files` and legacy category tables.

## 4. Frontend Updates

*   **`pages/content.php`**:
    *   Updated the main SQL query to fetch files from the `files` table, filtering by `category_slug`.
    *   Joins with `file_versions` to get the latest version number and details.
    *   Updated UI interactions (Edit, Delete, Preview) to pass `file_id` and `category` correctly to the backend.

## 5. Directory Structure

*   File uploads are stored in: `uploads/files/{category_slug}/`
*   This structure is maintained by the updated `setFileTableVariables` function.

## 6. Deprecated Items

The following tables are no longer actively written to by the new logic, though they may still exist in the database:
*   `master_files`
*   `admin_files`, `admin_files_versions`
*   `aeld_files`, `aeld_files_versions`
*   `cild_files`, `cild_files_versions`
*   ...and all other category-specific tables.

## 7. Future Recommendations

*   **Data Migration**: A migration script should be run to move existing data from category-specific tables to `files` and `file_versions` if this has not already been done.
*   **Cleanup**: After verifying data integrity, legacy tables can be dropped.
*   **Dynamic Categories**: Consider creating a `file_categories` table to manage categories dynamically instead of hardcoding slugs in `content.php` and `sidebar.php`.
