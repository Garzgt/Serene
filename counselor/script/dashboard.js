/**
 * SERENE Counselor Dashboard Script
 * Auto-refresh & Real-time Updates
 */

$(document).ready(function() {
    
    // Set current date
    const today = new Date();
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    $('#currentDate').text(today.toLocaleDateString('en-US', options));

    // Load all dashboard data
    loadDashboardStats();
    loadFlaggedAssessments();
    loadRecentConcerns();
    loadUpcomingAppointments();

    // Refresh buttons
    $('.btn-refresh').on('click', function() {
        const refreshType = $(this).data('refresh');
        
        $(this).find('i').addClass('fa-spin');
        
        switch(refreshType) {
            case 'flagged':
                loadFlaggedAssessments();
                break;
            case 'concerns':
                loadRecentConcerns();
                break;
            case 'appointments':
                loadUpcomingAppointments();
                break;
        }

        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // Auto-refresh every 60 seconds
    setInterval(function() {
        loadDashboardStats();
        loadFlaggedAssessments();
        loadRecentConcerns();
        loadUpcomingAppointments();
    }, 60000);

    // ============================================
    // LOAD DASHBOARD STATISTICS
    // ============================================
    function loadDashboardStats() {
        $.ajax({
            url: 'ajax/dashboard/get_stats.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderStatsCards(response.data);
                } else {
                    showError('#statsCards', response.message);
                }
            },
            error: function() {
                showError('#statsCards', 'Failed to load statistics');
            }
        });
    }

    function renderStatsCards(stats) {
        const html = `
            <div class="stat-card">
                <div class="stat-icon bg-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-details">
                    <h3>${stats.critical_cases}</h3>
                    <p>Critical Mental Health Cases</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-comment-dots"></i>
                </div>
                <div class="stat-details">
                    <h3>${stats.new_concerns}</h3>
                    <p>New Student Concerns</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-details">
                    <h3>${stats.pending_appointments}</h3>
                    <p>Pending Appointments</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-details">
                    <h3>${stats.today_appointments}</h3>
                    <p>Appointments Today</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div class="stat-details">
                    <h3>${stats.active_cases}</h3>
                    <p>Active Cases</p>
                </div>
            </div>
        `;
        
        $('#statsCards').html(html);
    }

    // ============================================
    // LOAD FLAGGED MENTAL HEALTH ASSESSMENTS
    // ============================================
    function loadFlaggedAssessments() {
        $.ajax({
            url: 'ajax/dashboard/get_flagged_assessments.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderFlaggedAssessments(response.data);
                } else {
                    showEmpty('#flaggedAssessmentsTable', 'No critical cases found', 'fas fa-check-circle');
                }
            },
            error: function() {
                showError('#flaggedAssessmentsTable', 'Failed to load data');
            }
        });
    }

    function renderFlaggedAssessments(data) {
        if (data.length === 0) {
            showEmpty('#flaggedAssessmentsTable', 'No critical cases at the moment', 'fas fa-check-circle');
            return;
        }

        let html = `
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Assessment</th>
                        <th>Score</th>
                        <th>Severity</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const severityClass = item.severity_level === 'Severe' ? 'danger' : 'warning';
            
            html += `
                <tr>
                    <td>
                        <div class="student-info">
                            <div class="student-avatar">${initials}</div>
                            <div class="student-details">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>${item.assessment_type}</td>
                    <td><strong>${item.total_score}</strong></td>
                    <td><span class="badge badge-${severityClass}">${item.severity_level}</span></td>
                    <td>${formatDate(item.submitted_at)}</td>
                </tr>
            `;
        });

        html += `
                </tbody>
            </table>
        `;

        $('#flaggedAssessmentsTable').html(html);
    }

    // ============================================
    // LOAD RECENT STUDENT CONCERNS
    // ============================================
    function loadRecentConcerns() {
        $.ajax({
            url: 'ajax/dashboard/get_recent_concerns.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderRecentConcerns(response.data);
                } else {
                    showEmpty('#recentConcernsTable', 'No recent concerns', 'fas fa-inbox');
                }
            },
            error: function() {
                showError('#recentConcernsTable', 'Failed to load data');
            }
        });
    }

    function renderRecentConcerns(data) {
        if (data.length === 0) {
            showEmpty('#recentConcernsTable', 'No recent student concerns', 'fas fa-inbox');
            return;
        }

        let html = `
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Concern Type</th>
                        <th>Urgency</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const urgencyClass = getUrgencyClass(item.urgency);
            const statusClass = getStatusClass(item.status);
            
            html += `
                <tr>
                    <td>
                        <div class="student-info">
                            <div class="student-avatar">${initials}</div>
                            <div class="student-details">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>${item.concern_type}</td>
                    <td><span class="badge badge-${urgencyClass}">${item.urgency}</span></td>
                    <td><span class="badge badge-${statusClass}">${item.status}</span></td>
                    <td>${formatDate(item.submitted_at)}</td>
                </tr>
            `;
        });

        html += `
                </tbody>
            </table>
        `;

        $('#recentConcernsTable').html(html);
    }

    // ============================================
    // LOAD UPCOMING APPOINTMENTS
    // ============================================
    function loadUpcomingAppointments() {
        $.ajax({
            url: 'ajax/dashboard/get_upcoming_appointments.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderUpcomingAppointments(response.data);
                } else {
                    showEmpty('#upcomingAppointmentsTable', 'No upcoming appointments', 'fas fa-calendar-times');
                }
            },
            error: function() {
                showError('#upcomingAppointmentsTable', 'Failed to load data');
            }
        });
    }

    function renderUpcomingAppointments(data) {
        if (data.length === 0) {
            showEmpty('#upcomingAppointmentsTable', 'No upcoming appointments', 'fas fa-calendar-times');
            return;
        }

        let html = `
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const statusClass = getStatusClass(item.status);
            
            html += `
                <tr>
                    <td>
                        <div class="student-info">
                            <div class="student-avatar">${initials}</div>
                            <div class="student-details">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong>${formatDate(item.appointment_date)}</strong><br>
                        <small class="text-muted">${formatTime(item.appointment_time)}</small>
                    </td>
                    <td>${item.appointment_type}</td>
                    <td><span class="badge badge-${statusClass}">${item.status}</span></td>
                </tr>
            `;
        });

        html += `
                </tbody>
            </table>
        `;

        $('#upcomingAppointmentsTable').html(html);
    }

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function getUrgencyClass(urgency) {
        const classes = {
            'Critical': 'danger',
            'High': 'warning',
            'Medium': 'info',
            'Low': 'secondary'
        };
        return classes[urgency] || 'secondary';
    }

    function getStatusClass(status) {
        const classes = {
            'Pending': 'warning',
            'In Progress': 'info',
            'Resolved': 'success',
            'Approved': 'success',
            'Completed': 'success',
            'Rejected': 'danger',
            'Cancelled': 'secondary'
        };
        return classes[status] || 'secondary';
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }

    function formatTime(timeString) {
        const [hours, minutes] = timeString.split(':');
        const hour = parseInt(hours);
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 || 12;
        return `${displayHour}:${minutes} ${ampm}`;
    }

    function showEmpty(selector, message, icon = 'fas fa-inbox') {
        const html = `
            <div class="empty-state">
                <i class="${icon}"></i>
                <p>${message}</p>
            </div>
        `;
        $(selector).html(html);
    }

    function showError(selector, message) {
        const html = `
            <div class="alert alert-danger m-3">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message}
            </div>
        `;
        $(selector).html(html);
    }

});