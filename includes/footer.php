   <!-- Footer Section -->
  <footer class="bg-primary text-white text-center py-3 mt-auto">
    <div class="container">
      <p class="mb-0">© 2024 Cadiz West 2 Elementary School Portal. All rights reserved.</p>
      <!-- <p class="mb-0">Developed by Gweneth | Powered by Bootstrap</p> -->
    
    </div>
  </footer>

  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Bootstrap JS -->
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js" defer></script>
  <!-- DataTables JS -->
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js" defer></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js" defer ></script>
 
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.5.11/dist/sweetalert2.all.min.js"></script>






  
<script>
     function formatDateTime(datetime) {
    const date = new Date(datetime); // Convert string to a Date object

    // Format the date to "Month Day, Year Hour:Minute AM/PM"
    const options = { 
      month: 'long', 
      day: 'numeric', 
      year: 'numeric', 
    };
    
     return date.toLocaleDateString('en-US', options);
  }

</script>   



  <script>
    document.addEventListener("DOMContentLoaded", function() {
  const searchInput = document.getElementById('searchInput2'); // The input field for the search
  const clearButton = document.getElementById('clearButton'); // Clear button for search input
  const searchSuggestions = document.getElementById('searchSuggestions'); // Suggestions dropdown
  let selectedIndex = -1; // Keeps track of the selected suggestion

  // Show the "X" button when there's input
  searchInput.addEventListener("input", function() {
    const query = searchInput.value.trim();
    
    if (query.length > 0) {
      clearButton.style.display = "block";
      fetchSearchSuggestions(query);
    } else {
      clearButton.style.display = "none";
      searchSuggestions.style.display = "none";
    }
  });

  // Clear input when "X" button is clicked
  clearButton.addEventListener("click", function() {
    searchInput.value = '';
    clearButton.style.display = "none";
    searchSuggestions.style.display = "none";
    selectedIndex = -1; // Reset the selected index
  });

  // Fetch search suggestions from the PHP backend
  function fetchSearchSuggestions(query) {
    fetch(`../functions/search_suggestions.php?query=${encodeURIComponent(query)}`)
      .then(response => response.json())
      .then(data => {
        if (data.status === 'success') {
          let resultsHtml = '';
          data.data.forEach(file => {
            resultsHtml += `
              <li class="list-group-item">
                <a href="#" class="search-result" data-table="${file.source_table}" data-id="${file.id}">
                  ${file.filename}
                </a>
              </li>
            `;
          });

          searchSuggestions.innerHTML = resultsHtml;
          searchSuggestions.style.display = "block"; // Show the suggestions
        } else if (data.status === 'no_results') {
          searchSuggestions.innerHTML = '<li class="list-group-item text-muted">No results found</li>';
          searchSuggestions.style.display = "block"; // Show the empty message
        }
      })
      .catch(error => {
        console.error('Error:', error);
      });
  }



  // Hide suggestions when clicked outside
  document.addEventListener("click", function(event) {
    if (!searchInput.contains(event.target) && !searchSuggestions.contains(event.target)) {
      searchSuggestions.style.display = "none";
    }
  });

  // When a suggestion is clicked, populate the input with the suggestion
  searchSuggestions.addEventListener("click", function(event) {
    if (event.target && event.target.matches(".list-group-item")) {
      searchInput.value = event.target.textContent;
      searchSuggestions.style.display = "none";
      clearButton.style.display = "block";  // Ensure the X button is shown
    }
  });

  // Keyboard navigation (down arrow, up arrow, enter)
  searchInput.addEventListener("keydown", function(e) {
    const items = searchSuggestions.getElementsByClassName("list-group-item");

    if (e.key === "ArrowDown") {
      // Navigate down the suggestions
      if (selectedIndex < items.length - 1) {
        selectedIndex++;
        highlightSuggestion(items[selectedIndex]);
      }
    } else if (e.key === "ArrowUp") {
      // Navigate up the suggestions
      if (selectedIndex > 0) {
        selectedIndex--;
        highlightSuggestion(items[selectedIndex]);
      }
    } else if (e.key === "Enter" && selectedIndex >= 0) {
      // Select the current suggestion on Enter
      searchInput.value = items[selectedIndex].textContent;
      searchSuggestions.style.display = "none";
      clearButton.style.display = "block";
      selectedIndex = -1; // Reset the selected index
    }
  });

  // Highlight the currently selected suggestion
  function highlightSuggestion(item) {
    const items = searchSuggestions.getElementsByClassName("list-group-item");
    // Reset previously selected items
    Array.from(items).forEach(item => item.classList.remove("active"));
    item.classList.add("active");
  }
});


  
    $(document).on('click', '.search-result', function (e) {
    e.preventDefault();

    const table = $(this).data('table');
    const id = $(this).data('id');

    fetch(`../functions/fetch_file_details.php?table=${table}&id=${id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`Network response was not ok (status: ${response.status})`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success' && data.data && data.data.file && data.data.revisions) {
                const file = data.data.file;
                const revisions = data.data.revisions;

                let revisionsHtml = '';

                 // Clear the search input and hide the search results
                $('#searchInput').val(''); // Clear the input field
                $('#searchResults').addClass('d-none').html(''); // Hide and clear the list


                if (revisions && revisions.length > 0) {
                    revisionsHtml += `
                        <table class="table">
                            <thead>
                                <tr>
                                    <th style="width: 7%;">Version</th>
                                    <th style="width: 10%;">Datetime</th>
                                    <th style="width: 7%;">File Size</th>
                                    <th style="width: 15%;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;

                    

                    revisions.forEach(revision => {

                      // Extract file extension from filename
                        // const fileExtension = revision.filename.split('.').pop().toLowerCase();

                        // let viewerButton = ''; // Initialize the viewer button HTML
                        // if (fileExtension === 'pdf') {
                        //   viewerButton = `
                        //     <a href="../view_pdf.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank"> 
                        //         <i class="fas fa-eye"></i>   
                        //     </a>`;

                        // } else if (fileExtension === 'doc' || fileExtension === 'docx') {
                        //     // Word file viewer
                        //     viewerButton = `
                        //         <a href="../view_word.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank"> 
                        //             <i class="fas fa-eye"></i>   
                        //         </a>`;
                        // } else {
                        //     // Unsupported file type message
                        //     viewerButton = `
                        //         <button class="btn btn-danger btn-sm" disabled>
                        //             <i class="fas fa-eye-slash"></i> Unsupported
                        //         </button>`;
                        // }

                        // Extract file extension from filename
                    const fileExtension = revision.filename.split('.').pop().toLowerCase();

                    let viewerButton = ''; // Initialize the viewer button HTML

                    if (fileExtension === 'pdf') {
                        viewerButton = `
                            <a href="../view_pdf.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank"> 
                                <i class="fas fa-eye"></i>   
                            </a>`;
                    } else if (fileExtension === 'doc' || fileExtension === 'docx') {
                        // Word file viewer
                        viewerButton = `
                            <a href="../view_word.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank"> 
                                <i class="fas fa-eye"></i>   
                            </a>`;
                    } else if (fileExtension === 'xls' || fileExtension === 'xlsx') {
                        // Excel file viewer
                        viewerButton = `
                            <a href="../view_excel.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank"> 
                                <i class="fas fa-eye"></i>   
                            </a>`;
                    } else if (fileExtension === 'ppt' || fileExtension === 'pptx') {
                      // PowerPoint file viewer
                      viewerButton = `
                          <a href="../view_ppt.php?file_path=${revision.file_path}" class="btn btn-secondary btn-sm" target="_blank"> 
                              <i class="fas fa-eye"></i>   
                          </a>`;        
                    } else {
                        // Unsupported file type message
                        viewerButton = `
                            <button class="btn btn-danger btn-sm" disabled>
                                <i class="fas fa-eye-slash"></i> Unsupported
                            </button>`;
                    }

                        
                        revisionsHtml += `
                            <tr>
                                <td>${revision.version_no}</td>
                                <td>${formatDateTime(revision.datetime)}</td>
                                <td>${revision.file_size}</td>
                                 <td>
                                    <a href="#" class="btn btn-sm btn-primary download-file2" data-url="${revision.file_path}"><i class="fas fa-download"></i></a>
                                    ${viewerButton} <!-- Dynamically generated viewer button -->
                                </td>
                            </tr>
                        `;
                    });

                    revisionsHtml += `
                            </tbody>
                        </table>
                    `;
                } else {
                    revisionsHtml = "<p>No revisions found for this file.</p>";
                }


                    let SearchTable = table;

                    switch(SearchTable) {
                            case 'admin_files':
                             fileCategory = "Files/Administrative Files";
                                break;
                            case 'cild_files':
                                fileCategory = "Files/Curriculum Implementation and Learning Delivery";
                                break;

                            case 'lulr_files':
                                fileCategory = "Localization and Utilization of Learning Resources";
                                break;    
                            
                            case 'aeld_files':
                                fileCategory = "Assessment/Evaluation of Learner's Development ";
                                break;        
                            
                            case 'if_proposals_files':
                                fileCategory = "Innovation Files/Proposals";
                                break;            

                            case 'if_completed_files':
                                fileCategory = "Innovation Files/Completed";
                                break;   
                                
                            case "rp_proposal_berf_files":
                                fileCategory = "Research Papers/Proposals/Berf";       
                                break;       

                            case "rp_proposal_nonberf_files":
                                fileCategory = "Research Papers/Proposals/Non Berf";  
                                break;           

                            case "rp_completed_berf_files":
                                fileCategory = "Research Papers/Proposals/Non Berf";  
                                break;
                                
                            case "rp_completed_nonberf_files":
                                fileCategory = "Research Papers/Proposals/Non Berf";  
                                break;    
                                
                                case "t_lr_files":
                                fileCategory = "Transparency/Liquidation Report";  
                                break;           

                            case "t_pp_files":
                                fileCategory = "Transparency/Project Proposal"; 
                                break;
                                
                            case "t_rs_files":
                                fileCategory = "Transparency/Realignment and Supplementals";       
                                break;           
                                  
                        
                    }

                    

                $('#fileDetailsModal .modal-body').html(`
                    <p><strong>Name:</strong> ${file.filename}</p>
                    <p><strong>File Folder:</strong> ${fileCategory}</p>
                    ${revisionsHtml}
                `);

                $('#fileDetailsModal').modal('show');
            } else {
                console.error('Unexpected response format:', data);
                alert('Error fetching file details: Unexpected response format.');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            alert('An error occurred while fetching file details.');
        });
});    


  </script>




  
  <script>
    // Expose session variables to JavaScript
    sessionStorage.setItem('user_role', <?php echo json_encode($_SESSION['user_role'] ?? ''); ?>);
    sessionStorage.setItem('user_id', <?php echo json_encode($_SESSION['user_id'] ?? ''); ?>);
  </script>



<script>
$(document).on('click', '.download-file2', function () {
    const fileUrl = $(this).data('url'); // Retrieve the file URL
    const fileName = fileUrl.split('/').pop(); // Extract file name
    
    Swal.fire({
        title: 'Download Confirmation',
        text: `Do you want to download ${fileName}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, download it!',
        cancelButtonText: 'No, cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Pass the fileUrl directly. download_file.php handles absolute/relative paths robustly now.
            const downloadUrl = `../functions/file_functions/download_file.php?file=${encodeURIComponent(fileUrl)}`;
            window.location.href = downloadUrl; // Trigger download
        }
    });
});
</script>



<script>
    function initializeSidebar() {
      const sidebarMenus = document.querySelectorAll(".has-submenu");

      // Helper function to open/close a menu
      function setMenuState(menu, isOpen) {
        const submenu = menu.querySelector(".submenu");
        const icon = menu.querySelector(".fa-chevron-right");
        
        if (isOpen) {
          menu.classList.add("show");
          if (submenu) {
            submenu.classList.remove("collapse");
            submenu.style.display = "block";
          }
          if (icon) icon.style.transform = "rotate(90deg)";
        } else {
          menu.classList.remove("show");
          if (submenu) {
            submenu.classList.add("collapse");
            submenu.style.display = "none";
          }
          if (icon) icon.style.transform = "rotate(0deg)";
        }
      }

      sidebarMenus.forEach((menu) => {
        // Remove existing listeners to avoid duplicates if re-initialized
        const link = menu.querySelector(".nav-link");
        const newLink = link.cloneNode(true);
        link.parentNode.replaceChild(newLink, link);
        
        const activeLink = menu.querySelector(".nav-link.active");

        // 1. Initial State: Open if contains active link, otherwise close
        if (activeLink) {
          setMenuState(menu, true);
        } else {
          setMenuState(menu, false);
        }

        // 2. Click Handler
        newLink.addEventListener("click", (e) => {
          e.preventDefault();
          
          const isCurrentlyOpen = menu.classList.contains("show");

          // Optional: Close other menus (Accordion style)
          sidebarMenus.forEach(otherMenu => {
            if (otherMenu !== menu && otherMenu.classList.contains("show")) {
              setMenuState(otherMenu, false);
            }
          });

          // Toggle current menu
          setMenuState(menu, !isCurrentlyOpen);
        });
      });

      // Sidebar toggle for mobile view
      const sidebarToggle = document.getElementById("sidebarToggle");
      const sidebar = document.querySelector(".sidebar");

      if (sidebarToggle && sidebar) {
        // Clone to remove old listeners
        const newToggle = sidebarToggle.cloneNode(true);
        sidebarToggle.parentNode.replaceChild(newToggle, sidebarToggle);
        
        newToggle.addEventListener("click", (e) => {
          e.preventDefault();
          sidebar.classList.toggle("show");
        });
      }
    }

    document.addEventListener("DOMContentLoaded", initializeSidebar);
    document.addEventListener("htmx:load", initializeSidebar);
  </script>

  


<script>
document.addEventListener('DOMContentLoaded', function () {
    const logoutButton = document.getElementById('logoutButton');

    if (logoutButton) {
        logoutButton.addEventListener('click', function (e) {
            e.preventDefault();

            Swal.fire({
                title: 'Are you sure?',
                text: "You will be logged out!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Logout!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
        });
    }
});
</script>



<script>
    // Global event delegation for Pending Users actions
    (function() {
        // Prevent duplicate attachment if footer is re-loaded
        if (window.pendingUsersHandlersAttached) return;
        window.pendingUsersHandlersAttached = true;

        const handleUserAction = (id_no, action) => {
            const isActivate = action === 'activate';
            const title = isActivate ? 'Activate User?' : 'Reject User?';
            const text = isActivate ? 'Do you want to activate this user?' : 'Do you want to reject and delete this user request?';
            const confirmBtnText = isActivate ? 'Yes, activate' : 'Yes, reject';
            const confirmBtnColor = isActivate ? '#28a745' : '#d33';
            
            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmBtnColor,
                cancelButtonColor: '#3085d6',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    let url, method, body;
                    
                    if (isActivate) {
                        url = '../functions/update_user_status.php';
                        method = 'POST';
                        body = JSON.stringify({ id_no, status: 'active' });
                    } else {
                        url = `../functions/delete_faculty.php?id=${id_no}`;
                        method = 'GET'; 
                        body = null;
                    }

                    const fetchOptions = {
                        method: method,
                        headers: isActivate ? { 'Content-Type': 'application/json' } : {}
                    };
                    
                    if (body) fetchOptions.body = body;

                    fetch(url, fetchOptions)
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                Swal.fire('Success', data.message || 'Action completed successfully.', 'success')
                                    .then(() => {
                                        window.location.reload();
                                    });
                            } else {
                                Swal.fire('Error', data.message || 'Action failed.', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire('Error', 'An unexpected error occurred.', 'error');
                        });
                }
            });
        };

        document.addEventListener('click', function(e) {
            const activateBtn = e.target.closest('.activate-user');
            const deleteBtn = e.target.closest('.delete-user');

            if (activateBtn) {
                const id_no = activateBtn.getAttribute('data-id');
                handleUserAction(id_no, 'activate');
            } else if (deleteBtn) {
                const id_no = deleteBtn.getAttribute('data-id');
                handleUserAction(id_no, 'delete');
            }
        });
    })();
</script>




<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>








<script>
    function hideLoader() {
        const loader = document.getElementById("loader");
        if (loader) {
            // If we are in an HTMX boost context, we might want to hide it faster or differently
            // But for now, let's keep the animation
            loader.style.transition = "opacity 0.5s ease";
            loader.style.opacity = "0";
            setTimeout(() => {
                loader.style.display = "none";
            }, 500); 
        }
    }

    document.addEventListener("DOMContentLoaded", hideLoader);
    // Listen for HTMX load events (triggered after content swap)
    document.addEventListener("htmx:load", hideLoader);
</script>






</body>
</html>




