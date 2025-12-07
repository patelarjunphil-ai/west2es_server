<?php
// Ensure that file_path is provided in the URL
if (isset($_GET['file_path'])) {
    $filePath = $_GET['file_path'];

    // Build the absolute file path - account for west2es directory
    $documentRoot = $_SERVER['DOCUMENT_ROOT'];
    
    // Determine the web-accessible URL and absolute file path
    if (strpos($filePath, '/west2es/') === 0) {
        $webPath = $filePath;
        $fileAbsolutePath = $documentRoot . $filePath;
    } else {
        $webPath = '/west2es/' . ltrim($filePath, '/');
        $fileAbsolutePath = $documentRoot . $webPath;
    }

    // Check if the file exists
    if (!file_exists($fileAbsolutePath)) {
        die('<div class="alert alert-warning text-center" role="alert">File not found on the server. Path: ' . htmlspecialchars($fileAbsolutePath) . '</div>');
    }
} else {
    die('<div class="alert alert-warning text-center" role="alert">File path not provided.</div>');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Viewer</title>
    <link rel="icon" type="image/png" href="logo1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    </script>
    <style>
        body { background-color: #525659; height: 100vh; display: flex; flex-direction: column; overflow: hidden; margin: 0; }
        #toolbar {
            background-color: #323639;
            color: white;
            padding: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            z-index: 100;
        }
        #pdf-container {
            flex: 1;
            overflow: auto;
            display: flex;
            justify-content: center;
            padding: 20px;
            background-color: #525659;
        }
        canvas {
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
            max-width: 100%;
        }
        .btn-toolbar {
            background: transparent;
            border: none;
            color: #f1f1f1;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 4px;
            transition: background 0.2s;
        }
        .btn-toolbar:hover { background-color: rgba(255,255,255,0.1); }
        .page-info { font-size: 14px; }
        input[type="number"] {
            width: 50px;
            background: #242729;
            border: 1px solid #555;
            color: white;
            text-align: center;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div id="toolbar">
        <button class="btn-toolbar" id="prev" title="Previous Page"><i class="fas fa-chevron-left"></i></button>
        <span class="page-info">
            Page <input type="number" id="page_num" value="1" min="1"> of <span id="page_count">--</span>
        </span>
        <button class="btn-toolbar" id="next" title="Next Page"><i class="fas fa-chevron-right"></i></button>
        <div class="vr mx-2 bg-secondary"></div>
        <button class="btn-toolbar" id="zoom_out" title="Zoom Out"><i class="fas fa-minus"></i></button>
        <span id="zoom_level">120%</span>
        <button class="btn-toolbar" id="zoom_in" title="Zoom In"><i class="fas fa-plus"></i></button>
        <div class="vr mx-2 bg-secondary"></div>
        <a href="functions/file_functions/download_file.php?file=<?php echo urlencode($webPath); ?>" class="btn-toolbar" title="Download"><i class="fas fa-download"></i></a>
    </div>

    <div id="pdf-container">
        <canvas id="the-canvas"></canvas>
    </div>

    <script>
        const url = '<?php echo htmlspecialchars($webPath); ?>';
        let pdfDoc = null,
            pageNum = 1,
            pageRendering = false,
            pageNumPending = null,
            scale = 1.2,
            canvas = document.getElementById('the-canvas'),
            ctx = canvas.getContext('2d');

        function renderPage(num) {
            pageRendering = true;
            pdfDoc.getPage(num).then(function(page) {
                const viewport = page.getViewport({scale: scale});
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport
                };
                const renderTask = page.render(renderContext);

                renderTask.promise.then(function() {
                    pageRendering = false;
                    if (pageNumPending !== null) {
                        renderPage(pageNumPending);
                        pageNumPending = null;
                    }
                });
            });

            document.getElementById('page_num').value = num;
        }

        function queueRenderPage(num) {
            if (pageRendering) {
                pageNumPending = num;
            } else {
                renderPage(num);
            }
        }

        function onPrevPage() {
            if (pageNum <= 1) {
                return;
            }
            pageNum--;
            queueRenderPage(pageNum);
        }
        document.getElementById('prev').addEventListener('click', onPrevPage);

        function onNextPage() {
            if (pageNum >= pdfDoc.numPages) {
                return;
            }
            pageNum++;
            queueRenderPage(pageNum);
        }
        document.getElementById('next').addEventListener('click', onNextPage);

        document.getElementById('zoom_in').addEventListener('click', () => {
            scale += 0.2;
            document.getElementById('zoom_level').textContent = Math.round(scale * 100) + '%';
            renderPage(pageNum);
        });

        document.getElementById('zoom_out').addEventListener('click', () => {
            if (scale > 0.4) {
                scale -= 0.2;
                document.getElementById('zoom_level').textContent = Math.round(scale * 100) + '%';
                renderPage(pageNum);
            }
        });

        document.getElementById('page_num').addEventListener('change', function() {
            const num = parseInt(this.value);
            if (num > 0 && num <= pdfDoc.numPages) {
                pageNum = num;
                queueRenderPage(pageNum);
            }
        });

        pdfjsLib.getDocument(url).promise.then(function(pdfDoc_) {
            pdfDoc = pdfDoc_;
            document.getElementById('page_count').textContent = pdfDoc.numPages;
            renderPage(pageNum);
        }).catch(function(error) {
            console.error('Error loading PDF:', error);
            document.getElementById('pdf-container').innerHTML = `<div class="alert alert-danger mt-5">Error loading PDF: ${error.message}</div>`;
        });
    </script>
</body>
</html>
