function formatDateTime(datetime) {
    try {
        const date = new Date(datetime); // Convert string to a Date object

        // Format the date to "Month Day, Year" (date only, no time)
        const options = {
            month: 'long',
            day: 'numeric',
            year: 'numeric'
        };

        return date.toLocaleDateString('en-US', options);
    } catch (error) {
        console.error('Error formatting datetime:', error);
        return datetime; // Return original value if formatting fails
    }
}

$(document).ready(function () {
    // Initialize DataTable
    $('#filesTable').DataTable({
        columnDefs: [
            {
                targets: 0, // Number column
                className: 'text-center',
                width: '5%'
            },
            {
                targets: 1, // Filename column
                width: '25%'
            },
            {
                targets: 2, // Date & Time column
                className: 'text-center',
                width: '20%'
            },
            {
                targets: 3, // Uploader column
                className: 'text-center',
                width: '15%'
            },
            {
                targets: 4, // Actions column
                className: 'text-center',
                orderable: false,
                width: '35%'
            }
        ],
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50], [5, 10, 25, 50]],
        order: [[2, 'desc']], // Sort by date descending
        autoWidth: false,
        // Mobile-specific settings
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
            '<"row"<"col-sm-12"tr>>' +
            '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        // Ensure proper mobile handling
        deferRender: true,
        processing: true
    });

    // Use the global variable defined in content.php
    var category = window.currentPage;

    // Preview file revisions
    $(document).on('click', '.preview-file', function (e) {
        e.preventDefault();
        const fileId = $(this).data('id');
        const fileName = $(this).data('name');
        const category = $(this).data('category');

        // Show loading state
        Swal.fire({
            title: 'Loading...',
            text: 'Fetching file revisions...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $('#previewRevision2File').text(`to ${fileName}`);

        console.log('Fetching revisions for File ID:', fileId, 'Category:', category);

        // Fetch revisions via AJAX
        $.get('../functions/file_functions/fetch_file_revisions.php', {
            file_id: fileId,
            category: category
        }, function (response) {
            console.log('Fetch revisions response:', response);
            Swal.close();

            if (response.status === 'success') {
                // Show the modal
                $('#previewFileModal').modal('show');

                let revisions = '';
                if (response.data && response.data.length > 0) {
                    console.log('Revisions found:', response.data.length);
                    response.data.forEach(revision => {
                        const fileExtension = revision.filename.split('.').pop().toLowerCase();
                        let viewerButton = '';

                        if (fileExtension === 'pdf') {
                            viewerButton = `<a href="../view_pdf.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank" title="Preview PDF file"><i class="fas fa-eye"></i></a>`;
                        } else if (fileExtension === 'doc' || fileExtension === 'docx') {
                            viewerButton = `<a href="../view_word.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank" title="Preview Word document"><i class="fas fa-eye"></i></a>`;
                        } else if (fileExtension === 'xls' || fileExtension === 'xlsx') {
                            viewerButton = `<a href="../view_excel.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank" title="Preview Excel file"><i class="fas fa-eye"></i></a>`;
                        } else {
                            viewerButton = `<button class="btn btn-danger btn-sm" disabled title="Unsupported: ${revision.filename}"><i class="fas fa-eye-slash"></i> Unsupported</button>`;
                        }

                        revisions += `
                            <tr>
                                <td>Version ${revision.version_no}</td>
                                <td>${revision.filename}</td>
                                <td>${formatDateTime(revision.datetime)}</td>
                                <td>${revision.file_size}</td>
                                <td>
                                    <a href="#" class="btn btn-sm btn-primary download-file2" data-url="${revision.file_path}" title="Download this revision"><i class="fas fa-download"></i></a>
                                    ${viewerButton}
                                </td>
                            </tr>
                        `;
                    });
                    $('#revisionTableBody').html(revisions);
                    $('#noRevisionsMessage').addClass('d-none');
                    $('#previewFileModal .table-responsive').removeClass('d-none');
                } else {
                    console.log('No revisions found in data array');
                    $('#revisionTableBody').empty();
                    $('#noRevisionsMessage').removeClass('d-none');
                    $('#previewFileModal .table-responsive').addClass('d-none');
                }
            } else {
                console.error('Server returned error:', response.message);
                Swal.fire('Error!', 'Error fetching revisions: ' + response.message, 'error');
            }
        }, 'json').fail(function (jqXHR, textStatus, errorThrown) {
            console.error('AJAX Request Failed:', textStatus, errorThrown);
            console.error('Response Text:', jqXHR.responseText);
            Swal.fire('Error!', 'Failed to fetch file revisions. Check console for details.', 'error');
        });
    });

    // Delete file
    $(document).on('click', '.delete-file', function (e) {
        e.preventDefault();
        const fileId = $(this).data('id');
        const fileName = $(this).data('name');
        const category = $(this).data('category');
        const fileVersion = $(this).data('version');

        Swal.fire({
            title: 'Delete File?',
            html: `Are you sure you want to delete <strong>${fileName}</strong>?<br><br>This will delete the file and all its revisions. This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading state
                Swal.fire({
                    title: 'Deleting...',
                    text: 'Please wait while we delete the file.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Send AJAX request to delete the file
                $.ajax({
                    url: '../functions/file_functions/delete_file.php',
                    method: 'POST',
                    data: {
                        file_id: fileId,
                        category: category,
                        file_version: fileVersion
                    },
                    success: function (response) {
                        if (response.status === 'success') {
                            Swal.fire({
                                title: 'Deleted!',
                                text: response.message,
                                icon: 'success',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    },
                    error: function () {
                        Swal.fire('Error!', 'An unexpected error occurred while deleting the file.', 'error');
                    }
                });
            }
        });
    });

    // Edit button click to load revisions for a file
    $(document).on('click', '.edit-file', function () {
        const fileId = $(this).data('id');
        const category = $(this).data('category');
        const fileName = $(this).data('name');

        // Store file information in the modal for refresh functionality
        $('#editFileModal').data('file-id', fileId);
        $('#editFileModal').data('category', category);

        $('#editRevision2File').text(`to ${fileName}`);

        // Fetch revisions via AJAX
        $.get('../functions/file_functions/fetch_file_revisions.php', { file_id: fileId, category: category }, function (response) {
            if (response.status === 'success') {
                // Populate revisions table
                let revisionsHtml = '';
                let maxVersion = 0;

                // Find the maximum version_no that is greater than 1
                response.data.forEach(revision => {
                    if (revision.version_no > 1 && revision.version_no > maxVersion) {
                        maxVersion = revision.version_no;
                    }
                });

                response.data.forEach(revision => {
                    revisionsHtml += `
                        <tr>
                            <td>${revision.version_no}</td>
                            <td>${revision.filename}</td>
                            <td>${formatDateTime(revision.datetime)}</td>
                            <td>${revision.file_size}</td>
                            <td>
                                <button class="btn btn-warning btn-sm edit-revision" data-id="${revision.id}" 
                                data-category="${category}" 
                                data-version="${revision.version_no}" title="Edit this revision">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-info btn-sm rename-revision" data-id="${revision.id}" 
                                data-filename="${revision.filename}" data-category="${category}" 
                                title="Rename this revision file">
                                    <i class="fas fa-tag"></i> Rename
                                </button>
                                 ${revision.version_no === maxVersion && revision.version_no > 1 ?
                            `<button class="btn btn-danger btn-sm delete-revision" 
                                    data-category="${category}" 
                                    data-id="${revision.file_id}" data-version="${revision.version_no}" title="Delete this revision">
                                    <i class="fas fa-trash"></i> Delete
                                </button>` : ''}
                               
                            </td>
                        </tr>
                    `;
                });
                $('#revisionsTable tbody').html(revisionsHtml);

                // Add event listeners to the Edit buttons
                addEditButtonListeners();

                // Add event listeners to the Rename buttons
                addRenameButtonListeners();

                // Show the modal
                $('#editFileModal').modal('show');
            } else {
                alert('Error: ' + response.message);
            }
        }, 'json');
    });

    // Add click event listeners for the Edit Revision buttons
    function addEditButtonListeners() {
        $('.edit-revision').off('click').on('click', function () {
            const revisionId = $(this).data('id');
            const fileName = $(this).data('name');
            const category = $(this).data('category');
            const revisionVersion = $(this).data('version');

            // Populate the hidden input field with the revision ID
            $('#editRevisionId').val(revisionId);
            $('#editRevisionVersion').val(revisionVersion);
            $('#editRevision2File').text(`to ${fileName}`);

            // Show the Edit Revision Modal
            $('#editRevisionModal').modal('show');
        });
    }

    // Add click event listeners for the Rename Revision buttons
    function addRenameButtonListeners() {
        $('.rename-revision').off('click').on('click', function () {
            const revisionId = $(this).data('id');
            const currentFilename = $(this).data('filename');
            const category = $(this).data('category');

            // Extract filename without extension for better UX
            const filenameWithoutExtension = currentFilename.replace(/\.[^/.]+$/, "");

            // Set modal fields
            $('#renameRevisionId').val(revisionId);
            $('#renameRevisionCategory').val(category);
            $('#renameRevisionInput').val(filenameWithoutExtension);

            // Show the Bootstrap modal
            $('#renameRevisionModal').modal('show');
        });
    }

    // Handle rename revision form submission
    $('#renameRevisionForm').on('submit', function (e) {
        e.preventDefault();
        const revisionId = $('#renameRevisionId').val();
        const category = $('#renameRevisionCategory').val();
        const newFilename = $('#renameRevisionInput').val();

        if (!newFilename) {
            alert('You need to enter a filename!');
            return;
        }

        // Get the file_id from the modal's data attribute
        const fileId = $('#editFileModal').data('file-id');
        $.ajax({
            url: '../functions/file_functions/rename_revision_file.php',
            type: 'POST',
            data: {
                revision_id: revisionId,
                new_filename: newFilename,
                category: category,
                file_id: fileId
            },
            success: function (response) {
                if (response.status === 'success') {
                    $('#renameRevisionModal').modal('hide');
                    refreshRevisionsTable();
                } else {
                    Swal.fire('Error!', response.message || 'Error renaming file. Please try again.', 'error');
                }
            },
            error: function (xhr, status, error) {
                console.log('AJAX error:', xhr.responseText);
                Swal.fire('Error!', 'An error occurred while trying to rename the file. Details: ' + xhr.responseText, 'error');
            }
        });
    });

    // Function to refresh the revisions table
    function refreshRevisionsTable() {
        const fileId = $('#editFileModal').data('file-id');
        const category = $('#editFileModal').data('category');

        if (fileId && category) {
            $.get('../functions/file_functions/fetch_file_revisions.php', {
                file_id: fileId,
                category: category
            }, function (response) {
                if (response.status === 'success') {
                    let revisionsHtml = '';
                    let maxVersion = 0;

                    response.data.forEach(revision => {
                        if (revision.version_no > 1 && revision.version_no > maxVersion) {
                            maxVersion = revision.version_no;
                        }
                    });

                    response.data.forEach(revision => {
                        const fileExtension = revision.filename.split('.').pop().toLowerCase();
                        let viewerButton = '';
                        if (fileExtension === 'pdf') {
                            viewerButton = `<a href="../view_pdf.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank" title="Preview PDF file"><i class="fas fa-eye"></i></a>`;
                        } else if (fileExtension === 'doc' || fileExtension === 'docx') {
                            viewerButton = `<a href="../view_word.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank" title="Preview Word document"><i class="fas fa-eye"></i></a>`;
                        } else if (fileExtension === 'xls' || fileExtension === 'xlsx') {
                            viewerButton = `<a href="../view_excel.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank" title="Preview Excel file"><i class="fas fa-eye"></i></a>`;
                        } else {
                            viewerButton = `<button class="btn btn-danger btn-sm" disabled title="Unsupported: ${revision.filename} (ext: ${fileExtension})"><i class="fas fa-eye-slash"></i> Unsupported</button>`;
                        }

                        revisionsHtml += `
                            <tr>
                                <td>${revision.version_no}</td>
                                <td>${revision.filename}</td>
                                <td>${formatDateTime(revision.datetime)}</td>
                                <td>${revision.file_size}</td>
                                <td>
                                    <a href="#" class="btn btn-sm btn-primary download-file2" data-url="${revision.file_path}" title="Download this revision"><i class="fas fa-download"></i></a>
                                    ${viewerButton}
                                    <button class="btn btn-warning btn-sm edit-revision" data-id="${revision.id}" 
                                    data-category="${category}" 
                                    data-version="${revision.version_no}" title="Edit this revision">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-info btn-sm rename-revision" data-id="${revision.id}" 
                                    data-filename="${revision.filename}" data-category="${category}" 
                                    title="Rename this revision file">
                                        <i class="fas fa-tag"></i> Rename
                                    </button>
                                     ${revision.version_no === maxVersion && revision.version_no > 1 ?
                                `<button class="btn btn-danger btn-sm delete-revision" 
                                        data-category="${category}" 
                                        data-id="${revision.file_id}" data-version="${revision.version_no}" title="Delete this revision">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>` : ''}
                                </td>
                            </tr>
                        `;
                    });

                    $('#revisionsTable tbody').html(revisionsHtml);
                    addEditButtonListeners();
                    addRenameButtonListeners();
                } else {
                    console.error('Error refreshing revisions:', response.message);
                }
            }, 'json');
        }
    }

    // Save changes to a revision
    $('#editRevisionForm').on('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);

        $.ajax({
            url: '../functions/file_functions/update_revision_file.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    $('#editRevisionModal').modal('hide');
                    $('#editFileModal').modal('hide');
                    location.reload();
                } else {
                    alert(response.message || 'Error updating the revision. Please try again.');
                }
            },
            error: function () {
                alert('An error occurred while updating the revision.');
            }
        });
    });

    // Delete revision
    $(document).on('click', '.delete-revision', function () {
        const revisionId = $(this).data('id');
        const fileName = $(this).data('name');
        const category = $(this).data('category');
        const revisionVersion = $(this).data('version');
        $('#deleteFile').text(`to ${fileName}`);

        Swal.fire({
            title: 'Are you sure?',
            text: 'This will delete this revision. This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '../functions/file_functions/delete_revision.php',
                    type: 'POST',
                    data: { file_id: revisionId, category: category, file_version: revisionVersion },
                    success: function (response) {
                        if (response.status === 'success') {
                            Swal.fire('Deleted!', 'Revision deleted successfully!', 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error!', response.message || 'Error deleting revision. Please try again.', 'error');
                        }
                    },
                    error: function () {
                        Swal.fire('Error!', 'An error occurred while trying to delete the revision.', 'error');
                    }
                });
            }
        });
    });

    // Add revision button handler
    $(document).on('click', '.add-revision', function () {
        const fileId = $(this).data('id');
        const fileName = $(this).data('name');

        $('#addFileId').val(fileId);
        $('#addFileName').val(fileName);
        $('#addRevision2File').text(`to ${fileName}`);
    });

    // Download file handler
    $(document).on('click', '.download-file', function () {
        const button = $(this);
        const fileUrl = button.data('url');
        const fileName = fileUrl.split('/').pop();

        Swal.fire({
            title: 'Download Confirmation',
            text: `Do you want to download ${fileName}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, download it!',
            cancelButtonText: 'No, cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loader if exists
                if (button.find('.loader').length) {
                    button.find('.loader').show();
                }
                button.prop('disabled', true);

                const downloadUrl = `../functions/file_functions/download_file.php?file=${encodeURIComponent(fileUrl)}`;

                window.location.href = downloadUrl;

                setTimeout(() => {
                    if (button.find('.loader').length) {
                        button.find('.loader').hide();
                    }
                    button.prop('disabled', false);
                }, 1000);
            }
        });
    });

    // Edit filename button
    $(document).on('click', '.edit-filename', function () {
        const fileId = $(this).data('id');
        const fileName = $(this).data('name');
        const category = $(this).data('category');

        // Remove extension for display
        const nameWithoutExt = fileName.replace(/\.[^/.]+$/, "");

        $('#editFilenameId').val(fileId);
        $('#editFilenameCategory').val(category);
        $('#editFilenameInput').val(nameWithoutExt);
    });

    // Edit filename form submission
    $('#editFilenameForm').on('submit', function (e) {
        e.preventDefault();

        const fileId = $('#editFilenameId').val();
        const category = $('#editFilenameCategory').val();
        const newName = $('#editFilenameInput').val();

        if (!newName) {
            Swal.fire('Error', 'Please enter a filename', 'error');
            return;
        }

        $.ajax({
            url: '../functions/file_functions/rename_file.php',
            type: 'POST',
            data: {
                file_id: fileId,
                category: category,
                new_filename: newName
            },
            success: function (response) {
                if (response.status === 'success') {
                    $('#editFilenameModal').modal('hide');
                    Swal.fire('Success', 'Filename updated successfully', 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to update filename', 'error');
                }
            },
            error: function () {
                Swal.fire('Error', 'An unexpected error occurred', 'error');
            }
        });
    });
});
