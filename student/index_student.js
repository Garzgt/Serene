/**
 * SERENE Student Portal - JavaScript
 * Handles AJAX page loading, sidebar toggle, and interactions
 */

$(document).ready(function() {
    
    // ============================================
    // AUTO-LOAD DASHBOARD ON PAGE LOAD
    // ============================================
    loadPage('dashboard');

    // ============================================
    // SIDEBAR TOGGLE (Mobile & Desktop) - FIXED
    // ============================================
    $('#menuToggle').on('click', function(e) {
        e.preventDefault();
        $('#sidebar').toggleClass('active');
    });

    // Close sidebar when clicking outside (mobile only)
    $(document).on('click', function(e) {
        if ($(window).width() <= 992) {
            if (!$(e.target).closest('#sidebar, #menuToggle').length) {
                $('#sidebar').removeClass('active');
            }
        }
    });

    // ============================================
    // PROFILE DROPDOWN
    // ============================================
    $('#profileDropdown').on('click', function(e) {
        e.stopPropagation();
        $('#profileDropdownMenu').toggleClass('show');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.profile-button').length) {
            $('#profileDropdownMenu').removeClass('show');
        }
    });

    // Profile dropdown menu links
    $('.menu-link-profile').on('click', function(e) {
        e.preventDefault();
        $('#profileDropdownMenu').removeClass('show');
        
        // Remove active from all menu items
        $('.menu-item').removeClass('active');
        
        // Load profile page directly
        loadPage('profile');
    });

    $('.menu-link-settings').on('click', function(e) {
        e.preventDefault();
        $('#profileDropdownMenu').removeClass('show');
        
        // Remove active from all menu items
        $('.menu-item').removeClass('active');
        
        // Load settings page directly
        loadPage('settings');
    });

    // ============================================
    // MENU NAVIGATION WITH AJAX
    // ============================================
    $('.menu-item').on('click', function(e) {
        e.preventDefault();
        
        // Get page name from data attribute
        const page = $(this).data('page');
        
        // Don't load if it's logout or empty
        if (!page || $(this).find('a').hasClass('logout-link')) {
            return;
        }

        // Update active state
        $('.menu-item').removeClass('active');
        $(this).addClass('active');

        // Load page content
        loadPage(page);

        // Close sidebar on mobile
        if ($(window).width() <= 992) {
            $('#sidebar').removeClass('active');
        }
    });

    // Quick Action Buttons (for future dashboard buttons)
    $(document).on('click', '.quick-action-btn', function() {
        const page = $(this).data('page');
        if (page) {
            // Find and click the corresponding menu item
            $(`.menu-item[data-page="${page}"]`).trigger('click');
        }
    });

    // ============================================
    // AJAX PAGE LOADING FUNCTION
    // ============================================
    function loadPage(pageName) {
        // Show loading overlay
        showLoading();

        // Map page names to file paths
        const pageMap = {
            'dashboard': 'pages/dashboard.php',
            'mental-health-checker': 'pages/mental_health_checker.php',
            'submit-concern': 'pages/submit_concern.php',
            'my-submissions': 'pages/my_submissions.php',
            'book-appointment': 'pages/book_appointment.php',
            'my-appointments': 'pages/my_appointments.php',
            'notifications': 'pages/notifications.php',
            'settings': 'pages/settings.php',
            'profile': 'pages/profile.php'
        };

        const pageFile = pageMap[pageName];

        if (!pageFile) {
            console.error('Page not found:', pageName);
            hideLoading();
            return;
        }

        // Update page title and breadcrumb
        updatePageTitle(pageName);

        // AJAX request to load page
        $.ajax({
            url: pageFile,
            method: 'GET',
            dataType: 'html',
            success: function(response) {
                $('#pageContent').html(response);
                hideLoading();
                
                // Scroll to top
                $('.content-wrapper').scrollTop(0);
                
                // Initialize any plugins/scripts for the loaded page
                initializePageScripts(pageName);
            },
            error: function(xhr, status, error) {
                console.error('Error loading page:', error);
                
                // Show error message
                $('#pageContent').html(`
                    <div class="alert alert-danger m-4" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Error loading page!</strong> 
                        <p class="mb-0">The page "<strong>${pageName}</strong>" could not be loaded.</p>
                        <small class="text-muted">Error: ${error} | Status: ${status}</small>
                        <hr>
                        <p class="mb-0"><strong>Possible reasons:</strong></p>
                        <ul class="mb-0">
                            <li>The file <code>pages/${pageFile}</code> does not exist</li>
                            <li>Check file permissions</li>
                            <li>Check console for more details</li>
                        </ul>
                    </div>
                `);
                
                hideLoading();
            }
        });
    }

    // ============================================
    // UPDATE PAGE TITLE & BREADCRUMB
    // ============================================
    function updatePageTitle(pageName) {
        const titles = {
            'dashboard': 'Dashboard',
            'mental-health-checker': 'Mental Health Checker',
            'submit-concern': 'Submit Concern',
            'my-submissions': 'My Submissions',
            'book-appointment': 'Book Appointment',
            'my-appointments': 'My Appointments',
            'notifications': 'Notifications',
            'settings': 'Settings',
            'profile': 'My Profile'
        };

        const title = titles[pageName] || 'Dashboard';
        
        $('#currentPageTitle').text(title);
        $('#breadcrumb').text(`Home / ${title}`);
        
        // Update document title
        document.title = `${title} - SERENE Student`;
    }

 // ============================================
// INITIALIZE PAGE-SPECIFIC SCRIPTS
// ============================================
function initializePageScripts(pageName) {
    // This function will be called after a page is loaded
    // You can initialize DataTables, charts, etc. here
    
    console.log('✅ Page loaded:', pageName);
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
// ✅ LOAD PAGE-SPECIFIC JAVASCRIPT FILES
const scriptMap = {
    'dashboard': 'script/dashboard.js',
    'mental-health-checker': 'script/mental_health_checker.js',
    'submit-concern': 'script/submit_concern.js',
    'my-submissions': 'script/my_submissions.js',
    'book-appointment': 'script/book_appointment.js',
    'my-appointments': 'script/my_appointments.js',
    'notifications': 'script/notifications.js',
    'settings': 'script/settings.js',  // ← MAKE SURE THIS IS HERE
    'profile': 'script/profile.js'
};
    
    const scriptFile = scriptMap[pageName];
    
    if (scriptFile) {
        // Remove previously loaded page scripts
        $('script[data-page-script]').remove();
        
        // Load new script
        const script = document.createElement('script');
        script.src = scriptFile;
        script.setAttribute('data-page-script', pageName);
        script.onload = function() {
            console.log('✅ Script loaded:', scriptFile);
        };
        script.onerror = function() {
            console.error('❌ Failed to load script:', scriptFile);
        };
        document.body.appendChild(script);
    }
}

    // ============================================
    // LOADING OVERLAY FUNCTIONS
    // ============================================
    function showLoading() {
        $('#loadingOverlay').addClass('show');
    }

    function hideLoading() {
        setTimeout(function() {
            $('#loadingOverlay').removeClass('show');
        }, 300);
    }

    // ============================================
    // NOTIFICATION BELL
    // ============================================
    $('#notificationBtn').on('click', function() {
        // Load notifications page
        $('.menu-item[data-page="notifications"]').trigger('click');
    });

    // ============================================
    // SEARCH FUNCTIONALITY - FULL IMPLEMENTATION
    // ============================================
    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) { // Enter key
            e.preventDefault();
            const searchQuery = $(this).val().trim();
            
            if (searchQuery === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Empty Search',
                    text: 'Please enter something to search!',
                    confirmButtonColor: '#800000',
                    customClass: {
                        confirmButton: 'btn btn-maroon'
                    },
                    buttonsStyling: false
                });
                return;
            }
            
            performSearch(searchQuery);
        }
    });

    function performSearch(query) {
        showLoading();
        
        // Update page title
        $('#currentPageTitle').text('Search Results');
        $('#breadcrumb').text(`Home / Search / "${query}"`);
        
        // Remove active state from menu
        $('.menu-item').removeClass('active');
        
        // AJAX search request
        $.ajax({
            url: 'ajax/search.php',
            method: 'POST',
            data: { query: query },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    displaySearchResults(response);
                } else {
                    showSearchError(response.message);
                }
                hideLoading();
            },
            error: function() {
                showSearchError('Search failed. Please try again.');
                hideLoading();
            }
        });
    }

    function displaySearchResults(data) {
        const { query, results } = data;
        const total = results.total;
        
        let html = `
            <div class="search-results-page">
                <div class="search-header">
                    <h4><i class="fas fa-search me-2"></i>Search Results for: "<span class="text-maroon">${query}</span>"</h4>
                    <p class="text-muted">Found ${total} result(s)</p>
                </div>
        `;
        
        if (total === 0) {
            html += `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>No results found</strong>
                    <p class="mb-0 mt-2">Try different keywords or check your spelling.</p>
                </div>
            `;
        } else {
            // Concerns Results
            if (results.concerns && results.concerns.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-comment-dots me-2"></i>My Concerns (${results.concerns.length})</h5>
                        <div class="result-list">
                `;
                
                results.concerns.forEach(concern => {
                    const statusClass = concern.status === 'Pending' ? 'warning' : 
                                       concern.status === 'Resolved' ? 'success' : 'info';
                    const urgencyClass = concern.urgency === 'High' || concern.urgency === 'Critical' ? 'danger' : 
                                        concern.urgency === 'Medium' ? 'warning' : 'secondary';
                    
                    html += `
                        <div class="result-item">
                            <div class="result-icon bg-primary">
                                <i class="fas fa-comment-dots"></i>
                            </div>
                            <div class="result-content">
                                <h6>${concern.concern_title || concern.concern_type}</h6>
                                <p>${concern.description.substring(0, 150)}${concern.description.length > 150 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${concern.status}</span>
                                    <span class="badge bg-${urgencyClass}">${concern.urgency}</span>
                                    ${concern.counselor_name ? `<span class="text-muted"><i class="fas fa-user-md me-1"></i>${concern.counselor_name}</span>` : ''}
                                    <span class="text-muted"><i class="far fa-calendar me-1"></i>${concern.date}</span>
                                </div>
                            </div>
                            <div class="result-action">
                                <button class="btn btn-sm btn-outline-maroon view-concern-btn" data-id="${concern.concern_id}">
                                    <i class="fas fa-eye me-1"></i>View
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // Appointments Results
            if (results.appointments && results.appointments.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-calendar-check me-2"></i>My Appointments (${results.appointments.length})</h5>
                        <div class="result-list">
                `;
                
                results.appointments.forEach(appt => {
                    const statusClass = appt.status === 'Pending' ? 'warning' : 
                                       appt.status === 'Approved' ? 'success' : 
                                       appt.status === 'Completed' ? 'info' : 'danger';
                    
                    html += `
                        <div class="result-item">
                            <div class="result-icon bg-success">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="result-content">
                                <h6>${appt.appointment_type}</h6>
                                <p>${appt.reason.substring(0, 150)}${appt.reason.length > 150 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${appt.status}</span>
                                    <span class="text-muted"><i class="far fa-calendar me-1"></i>${appt.date}</span>
                                    <span class="text-muted"><i class="far fa-clock me-1"></i>${appt.appointment_time}</span>
                                    ${appt.counselor_name ? `<span class="text-muted"><i class="fas fa-user-md me-1"></i>${appt.counselor_name}</span>` : ''}
                                </div>
                            </div>
                            <div class="result-action">
                                <button class="btn btn-sm btn-outline-maroon view-appointment-btn" data-id="${appt.appointment_id}">
                                    <i class="fas fa-eye me-1"></i>View
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // Notifications Results
            if (results.notifications && results.notifications.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-bell me-2"></i>Notifications (${results.notifications.length})</h5>
                        <div class="result-list">
                `;
                
                results.notifications.forEach(notif => {
                    const typeClass = notif.type || 'info';
                    const readClass = notif.is_read ? 'read' : 'unread';
                    
                    html += `
                        <div class="result-item ${readClass}">
                            <div class="result-icon bg-${typeClass}">
                                <i class="fas fa-bell"></i>
                            </div>
                            <div class="result-content">
                                <h6>${notif.title}</h6>
                                <p>${notif.message.substring(0, 150)}${notif.message.length > 150 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${typeClass}">${notif.type}</span>
                                    <span class="text-muted"><i class="far fa-clock me-1"></i>${notif.date}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
        }
        
        html += `</div>`;
        
        $('#pageContent').html(html);
        
        // Add click handlers for view buttons
        $('.view-concern-btn').on('click', function() {
            $('.menu-item[data-page="my-submissions"]').trigger('click');
        });
        
        $('.view-appointment-btn').on('click', function() {
            $('.menu-item[data-page="my-appointments"]').trigger('click');
        });
    }

    function showSearchError(message) {
        const html = `
            <div class="alert alert-danger m-4">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Search Error</strong>
                <p class="mb-0 mt-2">${message}</p>
            </div>
        `;
        $('#pageContent').html(html);
    }

    // ============================================
    // HANDLE BROWSER BACK/FORWARD
    // ============================================
    window.addEventListener('popstate', function(e) {
        if (e.state && e.state.page) {
            loadPage(e.state.page);
        }
    });

    // ============================================
    // AUTO-REFRESH NOTIFICATIONS (Every 30 seconds)
    // ============================================
    setInterval(function() {
        updateNotificationCount();
    }, 30000); // 30 seconds

    function updateNotificationCount() {
        $.ajax({
            url: 'ajax/get_notification_count.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.count > 0) {
                    $('.notification-badge').text(response.count).show();
                    
                    // Update badge on notification menu item
                    const $notifMenuItem = $('.menu-item[data-page="notifications"] .badge-notification');
                    if (response.count > 0) {
                        $notifMenuItem.text(response.count).show();
                    } else {
                        $notifMenuItem.hide();
                    }
                } else {
                    $('.notification-badge').hide();
                }
            },
            error: function() {
                // Silently fail - notification count is not critical
                console.log('ℹ️ Could not fetch notification count');
            }
        });
    }

    // ============================================
    // WINDOW RESIZE HANDLER
    // ============================================
    $(window).on('resize', function() {
        if ($(window).width() > 992) {
            // Desktop view - remove mobile sidebar state
            $('#sidebar').removeClass('active');
        }
    });

    // ============================================
    // KEYBOARD SHORTCUTS
    // ============================================
    $(document).on('keydown', function(e) {
        // ESC key closes sidebar on mobile
        if (e.key === 'Escape' && $(window).width() <= 992) {
            $('#sidebar').removeClass('active');
        }
    });

    // ============================================
    // HELP CARD CLICK - SWEETALERT
    // ============================================
    $(document).on('click', '.help-card', function() {
        Swal.fire({
            title: '<i class="fas fa-question-circle me-2"></i>Need Help?',
            html: `
                <div class="help-modal-content">
                    <p class="mb-4">Contact the Guidance Office for support and assistance.</p>
                    
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-envelope text-maroon"></i>
                            <div>
                                <strong>Email</strong>
                                <p>guidance@pamsu.edu.ph</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <i class="fas fa-phone text-maroon"></i>
                            <div>
                                <strong>Phone</strong>
                                <p>(043) XXX-XXXX</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt text-maroon"></i>
                            <div>
                                <strong>Office Location</strong>
                                <p>Student Affairs Office<br>PamSU - Sto. Tomas Campus</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <i class="fas fa-clock text-maroon"></i>
                            <div>
                                <strong>Office Hours</strong>
                                <p>Monday - Friday<br>8:00 AM - 5:00 PM</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-4 mb-0">
                        <i class="fas fa-shield-alt me-2"></i>
                        <small>All consultations are strictly confidential.</small>
                    </div>
                </div>
            `,
            width: '600px',
            confirmButtonText: '<i class="fas fa-check me-2"></i>Got it',
            confirmButtonColor: '#800000',
            customClass: {
                popup: 'help-modal',
                confirmButton: 'btn btn-maroon'
            },
            buttonsStyling: false,
            showCloseButton: true
        });
    });

    // ============================================
    // INITIALIZE ON PAGE LOAD
    // ============================================
    console.log('🎓 SERENE Student Portal Loaded Successfully');
    console.log('📊 Loading dashboard...');

    // ============================================
    // LOGOUT CONFIRMATION WITH SWEETALERT
    // ============================================
    $(document).on('click', '.logout-link', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Are you sure?',
            text: "You will be logged out from the student portal.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, logout',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            backdrop: true,
            allowOutsideClick: false,
            customClass: {
                confirmButton: 'btn btn-maroon',
                cancelButton: 'btn btn-secondary'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading state
                Swal.fire({
                    title: 'Logging out...',
                    html: 'Please wait while we log you out.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Redirect to logout
                setTimeout(function() {
                    window.location.href = '../auth/logout.php';
                }, 1000);
            }
        });
    });

});