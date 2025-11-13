/**
 * SERENE Counselor Portal - Complete JavaScript
 * WITH DYNAMIC CSS & JS LOADING
 * Perfect & Production Ready
 */

$(document).ready(function() {
    
    // ============================================
    // AUTO-LOAD DASHBOARD ON PAGE LOAD
    // ============================================
    loadPage('dashboard');

    // ============================================
    // SIDEBAR TOGGLE (Mobile)
    // ============================================
    $('#sidebarToggle').on('click', function(e) {
        e.preventDefault();
        $('#sidebar').toggleClass('active');
    });

    // Close sidebar when clicking outside (mobile only)
    $(document).on('click', function(e) {
        if ($(window).width() <= 992) {
            if (!$(e.target).closest('#sidebar, #sidebarToggle').length) {
                $('#sidebar').removeClass('active');
            }
        }
    });

    // ============================================
    // PROFILE DROPDOWN TOGGLE
    // ============================================
    $('#profileBtn').on('click', function(e) {
        e.stopPropagation();
        $('#profileMenu').toggleClass('show');
    });

    // Close profile menu when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.profile-btn').length) {
            $('#profileMenu').removeClass('show');
        }
    });

    // ============================================
    // PROFILE MENU LINKS
    // ============================================
    $('.menu-link-profile').on('click', function(e) {
        e.preventDefault();
        $('#profileMenu').removeClass('show');
        $('.nav-item').removeClass('active');
        loadPage('profile');
    });

    $('.menu-link-settings').on('click', function(e) {
        e.preventDefault();
        $('#profileMenu').removeClass('show');
        $('.nav-item').removeClass('active');
        loadPage('settings');
    });

    // ============================================
    // SIDEBAR NAVIGATION
    // ============================================
    $('.nav-item').on('click', function(e) {
        e.preventDefault();
        
        const page = $(this).data('page');
        
        // Don't load if it's logout or empty
        if (!page || $(this).find('a').hasClass('logout-link')) {
            return;
        }

        // Update active state
        $('.nav-item').removeClass('active');
        $(this).addClass('active');

        // Load page content
        loadPage(page);

        // Close sidebar on mobile
        if ($(window).width() <= 992) {
            $('#sidebar').removeClass('active');
        }
    });

    // ============================================
    // DYNAMIC RESOURCE LOADER
    // ============================================
    function loadPageResources(pageName) {
        // Remove previously loaded page-specific resources
        $('link[data-page-style]').remove();
        $('script[data-page-script]').remove();

        // Map page names to file names
        const fileMap = {
            'dashboard': 'dashboard',
            'mental-health-reports': 'mental_health_reports',
            'student-concerns': 'student_concerns',
            'appointments': 'appointments',
            'incident-reports': 'incident_reports',
            'active-cases': 'active_cases',
            'notifications': 'notifications',
            'settings': 'settings',
            'profile': 'profile'
        };

        const fileName = fileMap[pageName];

        if (!fileName) {
            console.warn('⚠️ No resources mapped for page:', pageName);
            return;
        }

        // Load CSS
        const cssPath = `style/${fileName}.css`;
        const cssLink = $('<link>', {
            rel: 'stylesheet',
            href: cssPath,
            'data-page-style': pageName
        });
        $('head').append(cssLink);
        console.log('✅ Loaded CSS:', cssPath);

        // Load JS
        const jsPath = `script/${fileName}.js`;
        $.getScript(jsPath)
            .done(function() {
                console.log('✅ Loaded JS:', jsPath);
            })
            .fail(function(jqxhr, settings, exception) {
                console.warn('⚠️ JS file not found or error:', jsPath, exception);
            });
    }

    // ============================================
    // AJAX PAGE LOADING FUNCTION
    // ============================================
    function loadPage(pageName) {
        // Show loading overlay
        showLoading();

        // Map page names to file paths
        const pageMap = {
            'dashboard': 'pages/dashboard.php',
            'mental-health-reports': 'pages/mental_health_reports.php',
            'student-concerns': 'pages/student_concerns.php',
            'appointments': 'pages/appointments.php',
            'incident-reports': 'pages/incident_reports.php',
            'active-cases': 'pages/active_cases.php',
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

        // Load page-specific CSS and JS
        loadPageResources(pageName);

        // AJAX request to load page
        $.ajax({
            url: pageFile,
            method: 'GET',
            dataType: 'html',
            success: function(response) {
                $('#pageContent').html(response);
                hideLoading();
                
                // Scroll to top
                $('.content-container').scrollTop(0);
                
                // Initialize page scripts
                initializePageScripts(pageName);
            },
            error: function(xhr, status, error) {
                console.error('Error loading page:', error);
                
                // Show friendly error message
                $('#pageContent').html(`
                    <div class="alert alert-danger m-4" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Error loading page!</strong>
                        <p class="mb-0">The page "<strong>${pageName}</strong>" could not be loaded.</p>
                        <small class="text-muted">Error: ${error} | Status: ${status}</small>
                        <hr>
                        <p class="mb-0"><strong>Possible reasons:</strong></p>
                        <ul class="mb-0">
                            <li>The file <code>${pageFile}</code> does not exist</li>
                            <li>Check file permissions</li>
                            <li>Check console for details</li>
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
            'mental-health-reports': 'Mental Health Reports',
            'student-concerns': 'Student Concerns',
            'appointments': 'Appointments',
            'incident-reports': 'Incident Reports',
            'active-cases': 'Active Cases',
            'notifications': 'Notifications',
            'settings': 'Settings',
            'profile': 'My Profile'
        };

        const title = titles[pageName] || 'Dashboard';
        
        $('#currentPageTitle').text(title);
        $('#breadcrumb').text(`Home / ${title}`);
        
        // Update document title
        document.title = `${title} - SERENE Counselor`;
    }

    // ============================================
    // INITIALIZE PAGE-SPECIFIC SCRIPTS
    // ============================================
    function initializePageScripts(pageName) {
        console.log('✅ Page loaded:', pageName);
        
        // Initialize Bootstrap tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Initialize Bootstrap popovers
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
    // NOTIFICATION BELL CLICK
    // ============================================
    $('#notificationBtn').on('click', function() {
        // Load notifications page
        $('.nav-item[data-page="notifications"]').trigger('click');
    });

    // ============================================
    // SEARCH FUNCTIONALITY - FULL IMPLEMENTATION
    // ============================================
    $('.search-container input').on('keypress', function(e) {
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
        
        // Remove page-specific resources for search
        $('link[data-page-style]').remove();
        $('script[data-page-script]').remove();
        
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
            // STUDENTS
            if (results.students.length > 0) {
                html += `
                    <div class="result-section">
                        <h5 class="section-title"><i class="fas fa-user-graduate me-2"></i>Students (${results.students.length})</h5>
                        <div class="result-grid">
                `;
                
                results.students.forEach(student => {
                    html += `
                        <div class="student-card">
                            <div class="student-avatar">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="student-info">
                                <h6>${student.first_name} ${student.last_name}</h6>
                                <p class="student-number">${student.student_number}</p>
                                <p class="course">${student.course} ${student.year_level}-${student.section}</p>
                                <p class="contact"><i class="fas fa-envelope me-1"></i>${student.email}</p>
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
                                <h6>${mh.student_name} - ${mh.assessment_type}</h6>
                                <p>Score: ${mh.total_score} | Severity: ${mh.severity_level}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${severityClass}">${mh.severity_level}</span>
                                    <span class="badge bg-${statusClass}">${mh.status}</span>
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
                                <h6>${concern.student_name} - ${concern.concern_type}</h6>
                                <p>${concern.description.substring(0, 100)}${concern.description.length > 100 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${concern.status}</span>
                                    <span class="badge bg-${urgencyClass}">${concern.urgency}</span>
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
                                <h6>${appt.student_name} - ${appt.appointment_type}</h6>
                                <p>${appt.reason.substring(0, 100)}${appt.reason.length > 100 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${appt.status}</span>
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
                                <h6>${incident.student_name} - ${incident.incident_type}</h6>
                                <p>${incident.description.substring(0, 100)}${incident.description.length > 100 ? '...' : ''}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${incident.status}</span>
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
                                <h6>${caseItem.student_name} - ${caseItem.case_title}</h6>
                                <p>Case #: ${caseItem.case_number} | Type: ${caseItem.case_type}</p>
                                <div class="result-meta">
                                    <span class="badge bg-${statusClass}">${caseItem.status}</span>
                                    <span class="badge bg-${severityClass}">${caseItem.severity}</span>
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
    // LOGOUT WITH SWEETALERT
    // ============================================
    $(document).on('click', '.logout-link', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Logout Confirmation',
            text: "Are you sure you want to logout from the counselor portal?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-sign-out-alt me-2"></i>Yes, Logout',
            cancelButtonText: '<i class="fas fa-times me-2"></i>Cancel',
            reverseButtons: true,
            backdrop: true,
            allowOutsideClick: false,
            customClass: {
                confirmButton: 'btn btn-maroon px-4',
                cancelButton: 'btn btn-secondary px-4'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading state
                Swal.fire({
                    title: 'Logging out...',
                    html: '<div class="spinner-border text-maroon mb-3" role="status"></div><p>Please wait while we log you out safely.</p>',
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    allowEscapeKey: false
                });
                
                // Redirect to logout after 1 second
                setTimeout(function() {
                    window.location.href = '../auth/logout.php';
                }, 1000);
            }
        });
    });

    // ============================================
    // AUTO-REFRESH NOTIFICATIONS (Every 30 sec)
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
                    // Update navbar badge
                    $('.notification-badge').text(response.count).show();
                    
                    // Update sidebar badge
                    const $notifMenuItem = $('.nav-item[data-page="notifications"] .nav-badge');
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
                // Silent fail - notification count is not critical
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
    // ESC KEY TO CLOSE SIDEBAR (Mobile)
    // ============================================
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            if ($(window).width() <= 992) {
                $('#sidebar').removeClass('active');
            }
            // Also close profile menu
            $('#profileMenu').removeClass('show');
        }
    });

    // ============================================
    // HANDLE BROWSER BACK/FORWARD
    // ============================================
    window.addEventListener('popstate', function(e) {
        if (e.state && e.state.page) {
            loadPage(e.state.page);
        }
    });

    // ============================================
    // SMOOTH SCROLL TO TOP
    // ============================================
    function smoothScrollToTop() {
        $('html, body, .content-container').animate({
            scrollTop: 0
        }, 300);
    }

    // Add to page load
    $(document).on('click', '.nav-item', smoothScrollToTop);

    // ============================================
    // INITIALIZE ON PAGE LOAD
    // ============================================
    console.log('🩺 SERENE Counselor Portal Loaded Successfully');
    console.log('📊 Auto-loading dashboard...');
    console.log('✅ All event listeners initialized');
    console.log('🎨 Dynamic CSS/JS loading enabled');
    
    // Show a welcome toast (optional)
    setTimeout(function() {
        console.log('👋 Welcome to the Counselor Portal!');
    }, 1000);

});