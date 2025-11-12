/**
 * STUDENT DASHBOARD - JavaScript
 * Handles dashboard data loading and interactions
 */

$(document).ready(function() {
    
    // Load dashboard data
    loadRecentConcerns();
    loadUpcomingAppointments();

    // Auto-refresh every 30 seconds
    setInterval(function() {
        loadRecentConcerns();
        loadUpcomingAppointments();
    }, 30000);

});

// ============================================
// LOAD RECENT CONCERNS
// ============================================
function loadRecentConcerns() {
    $.ajax({
        url: 'ajax/dashboard/get_recent_concerns.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                displayRecentConcerns(response.data);
            } else {
                showEmptyState('#recentConcernsTable', 'No concerns submitted yet');
            }
        },
        error: function() {
            showEmptyState('#recentConcernsTable', 'Failed to load concerns');
        }
    });
}

function displayRecentConcerns(concerns) {
    if (concerns.length === 0) {
        showEmptyState('#recentConcernsTable', 'No concerns submitted yet');
        return;
    }

    let html = '';
    
    concerns.forEach(concern => {
        const statusClass = getStatusClass(concern.status);
        const urgencyClass = getUrgencyClass(concern.urgency);
        
        html += `
            <div class="student-dashboard-recent-item">
                <div class="student-dashboard-recent-item-header">
                    <h6 class="student-dashboard-recent-item-title">${concern.concern_type}</h6>
                    <span class="badge bg-${statusClass}">${concern.status}</span>
                </div>
                <p class="mb-2 text-muted">${truncateText(concern.description, 100)}</p>
                <div class="student-dashboard-recent-item-meta">
                    <span><i class="far fa-calendar"></i>${concern.date}</span>
                    <span><i class="fas fa-flag"></i>${concern.urgency}</span>
                </div>
            </div>
        `;
    });
    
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
                displayUpcomingAppointments(response.data);
            } else {
                showEmptyState('#upcomingAppointmentsTable', 'No upcoming appointments');
            }
        },
        error: function() {
            showEmptyState('#upcomingAppointmentsTable', 'Failed to load appointments');
        }
    });
}

function displayUpcomingAppointments(appointments) {
    if (appointments.length === 0) {
        showEmptyState('#upcomingAppointmentsTable', 'No upcoming appointments');
        return;
    }

    let html = '';
    
    appointments.forEach(appt => {
        const statusClass = getStatusClass(appt.status);
        
        html += `
            <div class="student-dashboard-recent-item">
                <div class="student-dashboard-recent-item-header">
                    <h6 class="student-dashboard-recent-item-title">${appt.appointment_type}</h6>
                    <span class="badge bg-${statusClass}">${appt.status}</span>
                </div>
                <p class="mb-2 text-muted">${truncateText(appt.reason, 100)}</p>
                <div class="student-dashboard-recent-item-meta">
                    <span><i class="far fa-calendar"></i>${appt.date}</span>
                    <span><i class="far fa-clock"></i>${appt.time}</span>
                    ${appt.counselor_name ? `<span><i class="fas fa-user-md"></i>${appt.counselor_name}</span>` : ''}
                </div>
            </div>
        `;
    });
    
    $('#upcomingAppointmentsTable').html(html);
}

// ============================================
// HELPER FUNCTIONS
// ============================================
function showEmptyState(selector, message) {
    const html = `
        <div class="student-dashboard-empty-state">
            <i class="fas fa-inbox"></i>
            <p>${message}</p>
        </div>
    `;
    $(selector).html(html);
}

function getStatusClass(status) {
    const statusMap = {
        'Pending': 'warning',
        'In Progress': 'info',
        'Resolved': 'success',
        'Closed': 'secondary',
        'Approved': 'success',
        'Rejected': 'danger',
        'Completed': 'info',
        'Cancelled': 'secondary'
    };
    return statusMap[status] || 'secondary';
}

function getUrgencyClass(urgency) {
    const urgencyMap = {
        'Low': 'secondary',
        'Medium': 'warning',
        'High': 'danger',
        'Critical': 'danger'
    };
    return urgencyMap[urgency] || 'secondary';
}

function truncateText(text, length) {
    if (text.length <= length) return text;
    return text.substring(0, length) + '...';
}