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
    
    // Handle different path formats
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>
    <style>
        body { background-color: #f4f7fb; font-family: "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        .viewer-container {
            max-width: 850px;
            margin: 40px auto;
            background: white;
            padding: 50px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            min-height: 100vh;
        }
        #output { line-height: 1.6; color: #333; }
        #output p { margin-bottom: 1em; }
        #output h1, #output h2, #output h3 { color: #2c3e50; margin-top: 1.5em; margin-bottom: 0.5em; }
        #output table { border-collapse: collapse; width: 100%; margin-bottom: 1em; }
        #output td, #output th { border: 1px solid #ddd; padding: 8px; }
        #output img { max-width: 100%; height: auto; }
        .toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #fff;
            padding: 10px 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
        }
        .content-wrapper { margin-top: 60px; }
    </style>
</head>
<body>
    <div class="toolbar">
        <h5 class="m-0 text-truncate" style="max-width: 70%;"><i class="fas fa-file-word text-primary me-2"></i><?php echo htmlspecialchars($fileName); ?></h5>
        <div>
            <a href="functions/file_functions/download_file.php?file=<?php echo urlencode($webPath); ?>" class="btn btn-primary btn-sm"><i class="fas fa-download me-1"></i> Download</a>
        </div>
    </div>

    <div class="content-wrapper">
        <div class="viewer-container">
            <div id="loading" class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2 text-muted">Loading document...</p>
            </div>
            <div id="output"></div>
            <div id="error" class="alert alert-danger d-none"></div>
        </div>
    </div>

    <script>
        const filePath = '<?php echo htmlspecialchars($webPath); ?>';
        console.log('Fetching document from:', filePath);
        
        fetch(filePath, { cache: "no-store" })
            .then(response => {
                if (!response.ok) throw new Error("HTTP error " + response.status + " " + response.statusText);
                return response.arrayBuffer();
            })
            .then(arrayBuffer => {
                return mammoth.convertToHtml({arrayBuffer: arrayBuffer});
            })
            .then(displayResult)
            .catch(handleError);

        function displayResult(result) {
            document.getElementById('loading').classList.add('d-none');
            document.getElementById('output').innerHTML = result.value;
            
            if (result.messages.length > 0) {
                console.log("Mammoth messages:", result.messages);
            }
        }

        function handleError(err) {
            console.error(err);
            document.getElementById('loading').classList.add('d-none');
            const errorDiv = document.getElementById('error');
            errorDiv.classList.remove('d-none');
            errorDiv.textContent = 'Error loading document: ' + err.message;
        }
    </script>
</body>
</html>
