<?php

// functions/file_operations.php

/**
 * Sets file operation variables based on the category (formerly table1).
 * 
 * @param string $category The category slug (e.g., 'admin_files').
 * @param array $file The file array from $_FILES.
 * @return array An associative array containing upload paths and legacy table names.
 */
function setFileTableVariables($category, $file) {
    // Sanitize category to prevent directory traversal
    $category = basename($category);
    
    // Define base paths
    // uploadDir: Absolute path for moving uploaded files (relative to the calling script in functions/file_functions/)
    // We assume the calling script is in functions/file_functions/
    // So ../../uploads/files/category/ is correct.
    $uploadDir = '../../uploads/files/' . $category . '/';
    
    // uploadDir2: Relative path from web root (legacy variable, might be used for display)
    $uploadDir2 = 'uploads/files/' . $category . '/';
    
    // file_path: Web accessible path (absolute from root)
    $file_path = '/uploads/files/' . $category . '/' . basename($file['name']);
    
    // download_path: Path for download scripts (relative to the calling script)
    // Usually ../uploads/... if calling from pages/ or functions/
    // But let's standardize on the web path or relative path.
    // The legacy code used '../uploads/files/...' which implies calling from a folder one level deep (like pages/).
    $download_path = '../uploads/files/' . $category . '/' . basename($file['name']);
    
    // table2: Legacy version table name. We keep this for compatibility with any scripts 
    // that haven't been fully refactored to ignore it, but ideally they should use 'file_versions'.
    // The convention was {category}_versions.
    $table2 = $category . '_versions';

    return [
        'uploadDir' => $uploadDir,
        'uploadDir2' => $uploadDir2,
        'file_path' => $file_path,
        'download_path' => $download_path,
        'table2' => $table2
    ];
}

// File: functions/file_functions/getFileCategory.php

function getFileCategory($pageName) {
    // Initialize the fileCategory variable
    $fileCategory = "";

    // Use a switch statement to set the fileCategory
    switch ($pageName) {
        case 'admin_files':
            $fileCategory = "Files/Administrative Files";
            break;
        case 'cild_files':
            $fileCategory = "Files/Curriculum Implementation and Learning Delivery";
            break;
        case 'lulr_files':
            $fileCategory = "Localization and Utilization of Learning Resources";
            break;    
        case 'aeld_files':
            $fileCategory = "Assessment/Evaluation of Learner's Development";
            break;        
        case 'if_proposals_files':
            $fileCategory = "Innovation Files/Proposals";
            break;            
        case 'if_completed_files':
            $fileCategory = "Innovation Files/Completed";
            break;   
        case 'rp_proposal_berf_files':
            $fileCategory = "Research Papers/Proposals/Berf";
            break;       
        case 'rp_proposal_nonberf_files':
            $fileCategory = "Research Papers/Proposals/Non Berf";
            break;           
        case 'rp_completed_berf_files':
            $fileCategory = "Research Papers/Completed/Berf";
            break;
        case 'rp_completed_nonberf_files':
            $fileCategory = "Research Papers/Completed/Non Berf";
            break;    
        case 't_lr_files':
            $fileCategory = "Transparency/Liquidation Report";
            break;           
        case 't_pp_files':
            $fileCategory = "Transparency/Project Proposal";
            break;
        case 't_rs_files':
            $fileCategory = "Transparency/Realignment and Supplementals";
            break;
        case 'approved_proposal':
            return 'Approved Proposal';
        default:
            $fileCategory = "Unknown Category"; // Fallback if no match
            break;
    }

    return $fileCategory;
}
?>

