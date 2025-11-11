/**
 * SERENE Admin Panel - JavaScript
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

    $('#sidebarToggle').on('click', function(e) {
        e.preventDefault();
        $('#sidebar').removeClass('active');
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
        if (!page || $(this).find('a').attr('href') === '../auth/logout.php') {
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
            'incidents': 'pages/incidents.php',
            'mental-health': 'pages/mental_health.php',
            'student-concerns': 'pages/student_concerns.php',
            'active-cases': 'pages/active_cases.php',
            'user-monitoring': 'pages/user_monitoring.php',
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
            'incidents': 'Incident Management',
            'mental-health': 'Mental Health Concerns',
            'student-concerns': 'Student Concerns',
            'active-cases': 'Active Cases',
            'user-monitoring': 'User Monitoring',
            'notifications': 'Notifications',
            'settings': 'Settings',
            'profile': 'My Profile'
        };

        const title = titles[pageName] || 'Dashboard';
        
        $('#currentPageTitle').text(title);
        $('#breadcrumb').text(`Home / ${title}`);
        
        // Update document title
        document.title = `${title} - SERENE Admin`;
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
    $('.search-bar input').on('keypress', function(e) {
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
                    <p class="text-muted">Found ${total} result(s) across the system</p>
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
            // STUDENTS
            if (results.students.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-user-graduate me-2"></i>Students (${results.students.length})</h5>
                        <div class="result-grid">
                `;
                
                results.students.forEach(student => {
                    const statusClass = student.status === 'active' ? 'success' : 'secondary';
                    html += `
                        <div class="user-card">
                            <div class="user-avatar bg-primary">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="user-info">
                                <h6>${student.first_name} ${student.last_name}</h6>
                                <p class="user-id">${student.student_number}</p>
                                <p class="user-detail">${student.course} ${student.year_level}-${student.section}</p>
                                <p class="user-email"><i class="fas fa-envelope me-1"></i>${student.email}</p>
                                <span class="badge bg-${statusClass}">${student.status}</span>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // COUNSELORS
            if (results.counselors.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-user-md me-2"></i>Counselors (${results.counselors.length})</h5>
                        <div class="result-grid">
                `;
                
                results.counselors.forEach(counselor => {
                    const statusClass = counselor.status === 'active' ? 'success' : 'secondary';
                    const availClass = counselor.availability_status === 'available' ? 'success' : 'warning';
                    html += `
                        <div class="user-card">
                            <div class="user-avatar bg-success">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="user-info">
                                <h6>${counselor.first_name} ${counselor.last_name}</h6>
                                <p class="user-id">${counselor.employee_number}</p>
                                <p class="user-detail">${counselor.position}</p>
                                ${counselor.specialization ? `<p class="user-spec"><i class="fas fa-star me-1"></i>${counselor.specialization}</p>` : ''}
                                <p class="user-email"><i class="fas fa-envelope me-1"></i>${counselor.email}</p>
                                <span class="badge bg-${statusClass}">${counselor.status}</span>
                                <span class="badge bg-${availClass}">${counselor.availability_status}</span>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // ALL USERS
            if (results.users.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-users me-2"></i>All Users (${results.users.length})</h5>
                        <div class="result-list">
                `;
                
                results.users.forEach(user => {
                    const roleClass = user.role === 'admin' ? 'danger' : user.role === 'counselor' ? 'info' : 'primary';
                    const statusClass = user.status === 'active' ? 'success' : 'secondary';
                    const roleIcon = user.role === 'admin' ? 'fa-user-shield' : user.role === 'counselor' ? 'fa-user-md' : 'fa-user-graduate';
                    
                    html += `
                        <div class="result-item">
                            <div class="result-icon bg-${roleClass}">
                                <i class="fas ${roleIcon}"></i>
                            </div>
                            <div class="result-content">
                                <h6>${user.first_name} ${user.last_name}</h6>
                                <p>Email: ${user.email} | Joined: ${user.joined_date}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${roleClass}">${user.role}</span>
                                    <span class="badge bg-${statusClass}">${user.status}</span>
                                    ${user.last_login_formatted ? `<span class="text-muted"><i class="far fa-clock me-1"></i>Last login: ${user.last_login_formatted}</span>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // MENTAL HEALTH REPORTS
            if (results.mental_health.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-brain me-2"></i>Mental Health Reports (${results.mental_health.length})</h5>
                        <div class="result-list">
                `;
                
                results.mental_health.forEach(mh => {
                    const severityClass = mh.severity_level === 'Severe' || mh.severity_level === 'Moderately Severe' ? 'danger' : 
                                         mh.severity_level === 'Moderate' ? 'warning' : 'info';
                    const statusClass = mh.status === 'pending' ? 'warning' : 'success';
                    
                    html += `
                        <div class="result-item">
                            <div class="result-icon bg-${severityClass}">
                                <i class="fas fa-brain"></i>
                            </div>
                            <div class="result-content">
                                <h6>${mh.student_name} (${mh.student_number}) - ${mh.assessment_type}</h6>
                                <p>Score: ${mh.total_score} | Severity: ${mh.severity_level}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${severityClass}">${mh.severity_level}</span>
                                    <span class="badge bg-${statusClass}">${mh.status}</span>
                                    ${mh.reviewed_by ? `<span class="text-muted"><i class="fas fa-user-md me-1"></i>Reviewed by: ${mh.reviewed_by}</span>` : ''}
                                    <span class="text-muted"><i class="far fa-calendar me-1"></i>${mh.date}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // STUDENT CONCERNS
            if (results.concerns.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-comment-dots me-2"></i>Student Concerns (${results.concerns.length})</h5>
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
                                <h6>${concern.student_name} (${concern.student_number}) - ${concern.concern_type}</h6>
                                <p>${concern.description.substring(0, 150)}${concern.description.length > 150 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${concern.status}</span>
                                    <span class="badge bg-${urgencyClass}">${concern.urgency}</span>
                                    ${concern.counselor_name ? `<span class="text-muted"><i class="fas fa-user-md me-1"></i>${concern.counselor_name}</span>` : ''}
                                    <span class="text-muted"><i class="far fa-calendar me-1"></i>${concern.date}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // APPOINTMENTS
            if (results.appointments.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-calendar-check me-2"></i>Appointments (${results.appointments.length})</h5>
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
                                <h6>${appt.student_name} (${appt.student_number}) - ${appt.appointment_type}</h6>
                                <p>${appt.reason.substring(0, 150)}${appt.reason.length > 150 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${appt.status}</span>
                                    ${appt.counselor_name ? `<span class="text-muted"><i class="fas fa-user-md me-1"></i>${appt.counselor_name}</span>` : ''}
                                    <span class="text-muted"><i class="far fa-calendar me-1"></i>${appt.date}</span>
                                    <span class="text-muted"><i class="far fa-clock me-1"></i>${appt.appointment_time}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // INCIDENTS
            if (results.incidents.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-file-alt me-2"></i>Incident Reports (${results.incidents.length})</h5>
                        <div class="result-list">
                `;
                
                results.incidents.forEach(incident => {
                    const statusClass = incident.status === 'Draft' ? 'secondary' : 
                                       incident.status === 'Submitted' ? 'info' : 'success';
                    
                    html += `
                        <div class="result-item">
                            <div class="result-icon bg-warning">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="result-content">
                                <h6>${incident.student_name} (${incident.student_number}) - ${incident.incident_type}</h6>
                                <p>${incident.description.substring(0, 150)}${incident.description.length > 150 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${incident.status}</span>
                                    <span class="text-muted"><i class="fas fa-user-md me-1"></i>By: ${incident.counselor_name}</span>
                                    <span class="text-muted"><i class="far fa-calendar me-1"></i>${incident.date}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += `</div></div>`;
            }
            
            // ACTIVE CASES
            if (results.cases.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-folder-open me-2"></i>Active Cases (${results.cases.length})</h5>
                        <div class="result-list">
                `;
                
                results.cases.forEach(caseItem => {
                    const severityClass = caseItem.severity === 'Critical' || caseItem.severity === 'High' ? 'danger' : 
                                         caseItem.severity === 'Medium' ? 'warning' : 'info';
                    const statusClass = caseItem.status === 'Active' ? 'success' : 'secondary';
                    
                    html += `
                        <div class="result-item">
                            <div class="result-icon bg-info">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <div class="result-content">
                                <h6>${caseItem.student_name} (${caseItem.student_number}) - ${caseItem.case_title}</h6>
                                <p>Case #: ${caseItem.case_number} | Type: ${caseItem.case_type}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${caseItem.status}</span>
                                    <span class="badge bg-${severityClass}">${caseItem.severity}</span>
                                    <span class="text-muted"><i class="fas fa-user-md me-1"></i>${caseItem.counselor_name}</span>
                                    <span class="text-muted"><i class="far fa-calendar me-1"></i>${caseItem.date}</span>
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
    // INITIALIZE ON PAGE LOAD
    // ============================================
    console.log('🚀 SERENE Admin Panel Loaded Successfully');
    console.log('📊 Loading dashboard...');








    // ============================================
    // LOGOUT CONFIRMATION WITH SWEETALERT
    // ============================================
    $(document).on('click', '.logout-link', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Are you sure?',
            text: "You will be logged out from the admin panel.",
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
            }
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