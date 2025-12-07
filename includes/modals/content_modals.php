<!-- Add File Modal -->
<div class="modal fade" id="addFileModal" tabindex="-1" aria-labelledby="addFileModalLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addFileModalLabel">
                    <i class="fas fa-file-upload me-2"></i> Add New File 
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addFileForm" enctype="multipart/form-data" action="../functions/file_functions/add_file.php" method="POST">
                    <div class="mb-4">
                        <label for="fileName" class="form-label fw-bold">File Name</label>
                        <input type="text" class="form-control form-control-lg" id="fileName" name="fileName" placeholder="Enter a descriptive file name" required>
                        <input type="hidden" name="category" value="<?= $currentPage ?>">
                        <small class="text-muted">Provide a clear and descriptive name for the file.</small>
                    </div>
                    <div class="mb-4">
                        <label for="fileInput" class="form-label fw-bold">Upload File</label>
                        <input type="file" class="form-control form-control-lg" id="fileInput" name="fileInput" required>
                        <small class="text-muted">Supported formats: PDF, DOCX, XLSX, etc. Max size: 10MB.</small>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Save File
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Preview File Modal -->
<div class="modal fade" id="previewFileModal" tabindex="-1" aria-labelledby="previewFileModalLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="previewFileModalLabel">
                    <i class="fas fa-eye me-2"></i> File Revisions <span id="previewRevision2File"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- Modal Body -->
            <div class="modal-body">
                <!-- Table Section -->
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th>Version</th>
                                <th>Filename</th>
                                <th>Date & Time</th>
                                <th>File Size</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="revisionTableBody">
                            <!-- Revisions will be dynamically loaded here -->
                        </tbody>
                    </table>
                </div>
                <!-- Message for Empty State -->
                <div id="noRevisionsMessage" class="text-center text-muted mt-4 d-none">
                    <i class="fas fa-info-circle me-2"></i>No revisions available for this file.
                </div>
            </div>
            <!-- Modal Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>


<!-- Edit File Modal -->
<div class="modal fade" id="editFileModal" tabindex="-1" aria-labelledby="editFileModalLabel">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="editFileModalLabel">
                    <i class="fas fa-edit me-2"></i> Edit File Revisions <span id="editRevision2File"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- Modal Body -->
            <div class="modal-body">
                <h5 class="mb-4 fw-bold text-muted">
                    <i class="fas fa-history me-2"></i> File Revision History
                </h5>
                <div class="table-responsive">
                    <table id="revisionsTable" class="table table-hover table-bordered align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th>Version</th>
                                <th>Filename</th>
                                <th>Date & Time</th>
                                <th>File Size</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Revision rows will be dynamically loaded -->
                        </tbody>
                    </table>
                </div>
                <!-- Empty State Message -->
                <div id="noRevisionsMessage" class="text-center text-muted mt-4 d-none">
                    <i class="fas fa-info-circle me-2"></i>No revisions available.
                </div>
            </div>
            <!-- Modal Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Revision Modal -->
<div class="modal fade" id="addFileRevisionModal" tabindex="-1" aria-labelledby="addFileRevisionModalLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addFileRevisionModalLabel">
                    <i class="fas fa-plus me-2"></i> Add New Revision <span id="addRevision2File"></span> 
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- Modal Body -->
            <div class="modal-body">
                <form id="addRevisionForm" enctype="multipart/form-data">
                    <!-- Hidden Field -->
                    <input type="hidden" id="addFileId" name="file_id">
                    <input type="hidden" id="addFileName" name="file_name">
                    <input type="hidden" name="category" value="<?= $currentPage ?>">

                    
                    <!-- Upload Revision File -->
                    <div class="mb-4">
                        <label for="addRevisionFile" class="form-label fw-bold">Upload New Revision</label>
                        <input type="file" class="form-control form-control-lg" id="addRevisionFile" name="file" required>
                        <small class="text-muted">Supported formats: PDF, DOCX, XLSX, etc. Max size: 10MB.</small>
                        <div class="invalid-feedback">Please select a file to upload.</div>
                    </div>
                    <!-- Footer Buttons -->
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" id="addRevisionBtn">
                            <i class="fas fa-save me-1"></i> Add Revision
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>




<!-- Edit Revision Modal -->
<div class="modal fade" id="editRevisionModal" tabindex="-1" aria-labelledby="editRevisionModalLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="editRevisionModalLabel">
                    <i class="fas fa-edit me-2"></i> Edit Revision
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- Modal Body -->
            <div class="modal-body">
                <form id="editRevisionForm" enctype="multipart/form-data">
                    <!-- Hidden Field -->
                    <input type="hidden" id="editRevisionId" name="revision_id">
                    <input type="hidden" name="category" value="<?= $currentPage ?>">
                    <input type="hidden" id="editRevisionVersion" name="version_no" >

                    <!-- Upload New File -->
                    <div class="mb-4">
                        <label for="editRevisionFile" class="form-label fw-bold">Upload New File</label>
                        <input type="file" class="form-control form-control-lg" id="editRevisionFile" name="file" required>
                        <small class="text-muted">Replace the existing revision with a new file.</small>
                        <div class="invalid-feedback">Please select a file to upload.</div>
                    </div>
                    <!-- Footer Buttons -->
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


<!-- Edit Filename Modal -->
<div class="modal fade" id="editFilenameModal" tabindex="-1" aria-labelledby="editFilenameModalLabel">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="editFilenameModalLabel">
                    <i class="fas fa-edit me-2"></i> Edit Filename
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editFilenameForm">
                    <input type="hidden" id="editFilenameId" name="file_id">
                    <input type="hidden" id="editFilenameCategory" name="category">
                    
                    <div class="mb-3">
                        <label for="editFilenameInput" class="form-label fw-bold">Current Label</label>
                        <input type="text" class="form-control" id="editFilenameInput" name="filename" required>
                        <small class="text-muted">Enter the new label (this is not a filename or file)</small>
                    </div>
                    
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Preview Document Modal -->
<div class="modal fade" id="previewDocModal" tabindex="-1" aria-labelledby="previewDocModalLabel">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="previewDocModalLabel">
                    <i class="fas fa-file-alt me-2"></i> Preview Document
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <iframe id="docPreviewIframe" src="" width="100%" height="600px" style="border: none;"></iframe>
            </div>
        </div>
    </div>
</div>

<!-- Rename Revision Modal -->
<div class="modal fade" id="renameRevisionModal" tabindex="-1" aria-labelledby="renameRevisionModalLabel">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="renameRevisionModalLabel">
                    <i class="fas fa-tag me-2"></i> Rename Revision File
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="renameRevisionForm">
                    <input type="hidden" id="renameRevisionId" name="revision_id">
                    <input type="hidden" id="renameRevisionCategory" name="category">

                    <div class="mb-3">
                        <label for="renameRevisionInput" class="form-label fw-bold">New Filename (without extension)</label>
                        <input type="text" class="form-control" id="renameRevisionInput" name="new_filename" required>
                        <small class="text-muted">Enter the new filename. The extension will be preserved.</small>
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Rename
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
