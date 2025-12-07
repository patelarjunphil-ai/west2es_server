<?php
// Start session and verify user access
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo '<div class="alert alert-danger text-center" role="alert">Unauthorized Access</div>';
    exit;
}

// Ensure that file_path is properly retrieved
if (isset($_GET['file_path'])) {
    $filePath = $_GET['file_path'];

    // Process the file - account for west2es directory
    $documentRoot = $_SERVER['DOCUMENT_ROOT'];
    
    // Determine the web-accessible URL and absolute file path
    if (strpos($filePath, '/west2es/') === 0) {
        $webPath = $filePath;
        $fileAbsolutePath = $documentRoot . $filePath;
    } else {
        $webPath = '/west2es/' . ltrim($filePath, '/');
        $fileAbsolutePath = $documentRoot . $webPath;
    }

    if (!file_exists($fileAbsolutePath)) {
        die('<div class="alert alert-warning text-center" role="alert">File not found on the server.</div>');
    }
    
    $fileName = basename($fileAbsolutePath);
} else {
    die('<div class="alert alert-warning text-center" role="alert">File path not provided.</div>');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($fileName); ?> - View</title>
    <link rel="icon" type="image/png" href="logo1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- SheetJS Community Edition -->
    <script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
    <style>
        body { background-color: #f4f7fb; font-family: "Segoe UI", Roboto, Helvetica, Arial, sans-serif; display: flex; flex-direction: column; height: 100vh; margin: 0; overflow: hidden; }
        .toolbar {
            background: #fff;
            padding: 10px 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
            flex-shrink: 0;
        }
        .sheet-tabs {
            background: #e9ecef;
            padding: 0 10px;
            display: flex;
            gap: 2px;
            overflow-x: auto;
            border-bottom: 1px solid #dee2e6;
            flex-shrink: 0;
        }
        .sheet-tab {
            padding: 8px 15px;
            background: #dee2e6;
            border: 1px solid #ced4da;
            border-bottom: none;
            border-radius: 5px 5px 0 0;
            cursor: pointer;
            font-size: 14px;
            user-select: none;
            white-space: nowrap;
        }
        .sheet-tab.active {
            background: #fff;
            font-weight: bold;
            border-bottom: 1px solid #fff;
            margin-bottom: -1px;
            z-index: 1;
        }
        .viewer-container {
            flex: 1;
            overflow: auto;
            background: white;
            padding: 20px;
            position: relative;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 14px;
        }
        th, td {
            border: 1px solid #e0e0e0;
            padding: 4px 8px;
            white-space: nowrap;
        }
        th {
            background-color: #f8f9fa;
            font-weight: 600;
            text-align: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        /* Excel-like row numbers */
        td:first-child, th:first-child {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: center;
            width: 40px;
            position: sticky;
            left: 0;
            z-index: 20;
            border-right: 2px solid #d0d0d0;
        }
        th:first-child { z-index: 30; }
        
        #loading { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); }
    </style>
</head>
<body>
    <div class="toolbar">
        <h5 class="m-0 text-truncate" style="max-width: 70%;"><i class="fas fa-file-excel text-success me-2"></i><?php echo htmlspecialchars($fileName); ?></h5>
        <div>
            <a href="functions/file_functions/download_file.php?file=<?php echo urlencode($webPath); ?>" class="btn btn-success btn-sm"><i class="fas fa-download me-1"></i> Download</a>
        </div>
    </div>

    <div class="sheet-tabs" id="sheetTabs"></div>

    <div class="viewer-container">
        <div id="loading" class="text-center">
            <div class="spinner-border text-success" role="status"></div>
            <p class="mt-2 text-muted">Loading spreadsheet...</p>
        </div>
        <div id="output"></div>
        <div id="error" class="alert alert-danger d-none m-3"></div>
    </div>

    <script>
        const filePath = '<?php echo htmlspecialchars($webPath); ?>';
        let workbook = null;

        fetch(filePath)
            .then(response => {
                if (!response.ok) throw new Error("HTTP error " + response.status);
                return response.arrayBuffer();
            })
            .then(arrayBuffer => {
                workbook = XLSX.read(arrayBuffer, {type: 'array'});
                renderTabs();
                // Select first sheet by default
                if (workbook.SheetNames.length > 0) {
                    renderSheet(workbook.SheetNames[0]);
                }
                document.getElementById('loading').classList.add('d-none');
            })
            .catch(handleError);

        function renderTabs() {
            const tabsContainer = document.getElementById('sheetTabs');
            tabsContainer.innerHTML = '';
            
            workbook.SheetNames.forEach((sheetName, index) => {
                const tab = document.createElement('div');
                tab.className = 'sheet-tab' + (index === 0 ? ' active' : '');
                tab.textContent = sheetName;
                tab.onclick = () => {
                    document.querySelectorAll('.sheet-tab').forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');
                    renderSheet(sheetName);
                };
                tabsContainer.appendChild(tab);
            });
        }

        function renderSheet(sheetName) {
            const sheet = workbook.Sheets[sheetName];
            const html = XLSX.utils.sheet_to_html(sheet, { id: "excelTable", editable: false });
            
            const output = document.getElementById('output');
            output.innerHTML = html;
            
            // Post-process table to add Bootstrap classes or styling if needed
            const table = output.querySelector('table');
            if (table) {
                table.classList.add('table', 'table-hover');
                // Remove the default inline styles from SheetJS for cleaner look
                // table.removeAttribute('style');
            }
        }

        function handleError(err) {
            console.error(err);
            document.getElementById('loading').classList.add('d-none');
            const errorDiv = document.getElementById('error');
            errorDiv.classList.remove('d-none');
            errorDiv.textContent = 'Error loading spreadsheet: ' + err.message;
        }
    </script>
</body>
</html>
