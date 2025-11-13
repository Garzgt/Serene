/**
 * SERENE Counselor - Mental Health Reports Script
 * Auto-refresh on search/filter changes
 */

$(document).ready(function() {

    // Load assessments on page load
    loadAssessments();

    // Search input - auto refresh on typing (debounced)
    let searchTimeout;
    $('#searchInput').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadAssessments();
        }, 500); // 500ms delay after user stops typing
    });

    // Filter changes - auto refresh immediately
    $('#filterType, #filterSeverity, #filterStatus').on('change', function() {
        loadAssessments();
    });

    // Refresh button
    $('#refreshBtn').on('click', function() {
        $(this).find('i').addClass('fa-spin');
        loadAssessments();
        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // View assessment details
    $(document).on('click', '.btn-view-assessment', function() {
        const assessmentId = $(this).data('id');
        viewAssessmentDetails(assessmentId);
    });

    // ============================================
    // LOAD ASSESSMENTS FUNCTION
    // ============================================
    function loadAssessments() {
        const filters = {
            search: $('#searchInput').val().trim(),
            type: $('#filterType').val(),
            severity: $('#filterSeverity').val(),
            status: $('#filterStatus').val()
        };

        $.ajax({
            url: 'ajax/mental_health_reports/get_assessments.php',
            method: 'POST',
            data: filters,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderAssessmentsTable(response.data);
                    updateStatistics(response.stats);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load mental health reports');
            }
        });
    }

    // ============================================
    // RENDER ASSESSMENTS TABLE
    // ============================================
    function renderAssessmentsTable(data) {
        if (data.length === 0) {
            const emptyHtml = `
                <div class="empty-state-mh">
                    <i class="fas fa-inbox"></i>
                    <h5>No Assessments Found</h5>
                    <p>No mental health assessments match your filters.</p>
                </div>
            `;
            $('#assessmentsTableContainer').html(emptyHtml);
            return;
        }

        let html = `
            <table class="assessment-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Assessment Type</th>
                        <th>Score</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Date Taken</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
        `;

        data.forEach(item => {
            const initials = item.first_name.charAt(0) + item.last_name.charAt(0);
            const severityBadge = getSeverityBadge(item.severity_level);
            const statusBadge = getStatusBadge(item.status);

            html += `
                <tr>
                    <td>
                        <div class="student-info-cell">
                            <div class="student-avatar-mh">${initials}</div>
                            <div class="student-details-mh">
                                <h6>${item.first_name} ${item.last_name}</h6>
                                <p>${item.student_number}</p>
                            </div>
                        </div>
                    </td>
                    <td><strong>${item.assessment_type}</strong></td>
                    <td><span class="score-display">${item.total_score}</span></td>
                    <td>${severityBadge}</td>
                    <td>${statusBadge}</td>
                    <td>${formatDate(item.submitted_at)}</td>
                    <td>
                        <button class="btn btn-action btn-view btn-view-assessment" data-id="${item.assessment_id}">
                            <i class="fas fa-eye me-1"></i>View
                        </button>
                    </td>
                </tr>
            `;
        });

        html += `
                </tbody>
            </table>
        `;

        $('#assessmentsTableContainer').html(html);
    }

    // ============================================
    // UPDATE STATISTICS
    // ============================================
    function updateStatistics(stats) {
        $('#statTotal').text(stats.total || 0);
        $('#statCritical').text(stats.critical || 0);
        $('#statPending').text(stats.pending || 0);
        $('#statReviewed').text(stats.reviewed || 0);
    }

    // ============================================
    // VIEW ASSESSMENT DETAILS
    // ============================================
    function viewAssessmentDetails(assessmentId) {
        $('#viewAssessmentModal').modal('show');
        $('#assessmentDetailsContent').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-maroon" role="status"></div>
                <p class="text-muted mt-2">Loading details...</p>
            </div>
        `);

        $.ajax({
            url: 'ajax/mental_health_reports/get_assessment_details.php',
            method: 'POST',
            data: { assessment_id: assessmentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderAssessmentDetails(response.data);
                } else {
                    $('#assessmentDetailsContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${response.message}
                        </div>
                    `);
                }
            },
            error: function() {
                $('#assessmentDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Failed to load assessment details
                    </div>
                `);
            }
        });
    }

    // ============================================
    // RENDER ASSESSMENT DETAILS
    // ============================================
    function renderAssessmentDetails(data) {
        const severityBadge = getSeverityBadge(data.severity_level);
        const statusBadge = getStatusBadge(data.status);

        let html = `
            <div class="assessment-details-container">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-2">Student Information</h6>
                        <div class="assessment-detail-row">
                            <strong>Name:</strong>
                            <span>${data.first_name} ${data.last_name}</span>
                        </div>
                        <div class="assessment-detail-row">
                            <strong>Student Number:</strong>
                            <span>${data.student_number}</span>
                        </div>
                        <div class="assessment-detail-row">
                            <strong>Course:</strong>
                            <span>${data.course} ${data.year_level}-${data.section}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-2">Assessment Information</h6>
                        <div class="assessment-detail-row">
                            <strong>Type:</strong>
                            <span>${data.assessment_type}</span>
                        </div>
                        <div class="assessment-detail-row">
                            <strong>Date Submitted:</strong>
                            <span>${formatDateTime(data.submitted_at)}</span>
                        </div>
                        <div class="assessment-detail-row">
                            <strong>Status:</strong>
                            <span>${statusBadge}</span>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <h6 class="text-muted mb-2">Score Summary</h6>
                    <div class="assessment-detail-row">
                        <strong>Total Score:</strong>
                        <span class="score-display">${data.total_score}</span>
                    </div>
                    <div class="assessment-detail-row">
                        <strong>Severity Level:</strong>
                        <span>${severityBadge}</span>
                    </div>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-2">Individual Responses</h6>
        `;

        // Display questions and answers
        const numQuestions = data.assessment_type === 'PHQ-9' ? 9 : 7;
        for (let i = 1; i <= numQuestions; i++) {
            const score = data[`q${i}`];
            html += `
                <div class="assessment-detail-row">
                    <strong>Question ${i}:</strong>
                    <span>${score} ${getScoreLabel(score)}</span>
                </div>
            `;
        }

        html += `
                </div>

                ${data.counselor_remarks ? `
                    <div class="mb-3">
                        <h6 class="text-muted mb-2">Counselor Remarks</h6>
                        <div class="alert alert-info">
                            ${data.counselor_remarks}
                        </div>
                    </div>
                ` : ''}

                ${data.status === 'pending' ? `
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-success flex-fill" onclick="updateAssessmentStatus(${data.assessment_id}, 'reviewed')">
                            <i class="fas fa-check me-1"></i>Mark as Reviewed
                        </button>
                        <button class="btn btn-info flex-fill" onclick="updateAssessmentStatus(${data.assessment_id}, 'forwarded')">
                            <i class="fas fa-share me-1"></i>Forward to Specialist
                        </button>
                    </div>
                ` : ''}
            </div>
        `;

        $('#assessmentDetailsContent').html(html);
    }

    // ============================================
    // UPDATE ASSESSMENT STATUS
    // ============================================
    window.updateAssessmentStatus = function(assessmentId, status) {
        Swal.fire({
            title: 'Update Status',
            text: `Mark this assessment as ${status}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            confirmButtonText: 'Yes, Update',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/mental_health_reports/update_status.php',
                    method: 'POST',
                    data: {
                        assessment_id: assessmentId,
                        status: status
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Status Updated',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                            $('#viewAssessmentModal').modal('hide');
                            loadAssessments();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Update Failed',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to update status',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    };

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function getSeverityBadge(severity) {
        const badges = {
            'Severe': '<span class="badge badge-severe">Severe</span>',
            'Moderately Severe': '<span class="badge badge-moderately-severe">Moderately Severe</span>',
            'Moderate': '<span class="badge badge-moderate">Moderate</span>',
            'Mild': '<span class="badge badge-mild">Mild</span>',
            'Minimal': '<span class="badge badge-minimal">Minimal</span>'
        };
        return badges[severity] || severity;
    }

    function getStatusBadge(status) {
        const badges = {
            'pending': '<span class="badge badge-pending">Pending</span>',
            'reviewed': '<span class="badge badge-reviewed">Reviewed</span>',
            'forwarded': '<span class="badge badge-forwarded">Forwarded</span>'
        };
        return badges[status] || status;
    }

    function getScoreLabel(score) {
        const labels = {
            0: '(Not at all)',
            1: '(Several days)',
            2: '(More than half the days)',
            3: '(Nearly every day)'
        };
        return labels[score] || '';
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }

    function formatDateTime(dateString) {
        const date = new Date(dateString);
        const options = {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('en-US', options);
    }

    function showError(message) {
        const html = `
            <div class="alert alert-danger m-4">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message}
            </div>
        `;
        $('#assessmentsTableContainer').html(html);
    }

});