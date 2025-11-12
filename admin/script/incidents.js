/**
 * Incident Management JavaScript
 * SERENE System - Admin
 */

$(document).ready(function() {
    
    console.log('📋 Incidents Management Loaded');

    let currentPage = 1;
    let currentFilters = {
        search: '',
        status: '',
        type: '',
        category: ''
    };

    // ============================================
    // LOAD INCIDENTS ON PAGE LOAD
    // ============================================
    loadIncidents();

    // ============================================
    // SEARCH & FILTER AUTO-REFRESH
    // ============================================
    let searchTimeout;
    $('#searchIncidents').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentFilters.search = $('#searchIncidents').val();
            currentPage = 1;
            loadIncidents();
        }, 500); // 500ms delay for auto-search
    });

    $('#filterStatus, #filterType, #filterCategory').on('change', function() {
        currentFilters.status = $('#filterStatus').val();
        currentFilters.type = $('#filterType').val();
        currentFilters.category = $('#filterCategory').val();
        currentPage = 1;
        loadIncidents();
    });

    // Reset Filters
    $('#btnResetFilter').on('click', function() {
        $('#searchIncidents').val('');
        $('#filterStatus').val('');
        $('#filterType').val('');
        $('#filterCategory').val('');
        currentFilters = { search: '', status: '', type: '', category: '' };
        currentPage = 1;
        loadIncidents();
    });

    // ============================================
    // LOAD INCIDENTS FUNCTION
    // ============================================
    function loadIncidents() {
        $.ajax({
            url: 'ajax/incidents/get_incidents.php',
            method: 'GET',
            data: {
                page: currentPage,
                search: currentFilters.search,
                status: currentFilters.status,
                type: currentFilters.type,
                category: currentFilters.category
            },
            dataType: 'json',
            beforeSend: function() {
                $('#incidentsTableBody').html(`
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <div class="spinner-border text-maroon" role="status"></div>
                            <p class="mt-2 text-muted">Loading...</p>
                        </td>
                    </tr>
                `);
            },
            success: function(response) {
                if (response.success) {
                    displayIncidents(response.data, response.pagination);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load incidents. Please try again.');
            }
        });
    }

    // ============================================
    // DISPLAY INCIDENTS IN TABLE
    // ============================================
    function displayIncidents(incidents, pagination) {
        let html = '';

        if (incidents.length === 0) {
            html = `
                <tr>
                    <td colspan="8">
                        <div class="empty-state-incident">
                            <i class="fas fa-inbox"></i>
                            <p>No incidents found</p>
                        </div>
                    </td>
                </tr>
            `;
        } else {
            incidents.forEach(incident => {
                const statusClass = incident.status.toLowerCase().replace(/ /g, '-');
                const categoryClass = incident.incident_category.toLowerCase();

                html += `
                    <tr>
                        <td><strong>#${incident.incident_id}</strong></td>
                        <td>
                            <div class="student-info-incident">
                                <span class="student-name-incident">${incident.student_name}</span>
                                <span class="student-number-incident">${incident.student_number}</span>
                            </div>
                        </td>
                        <td>${incident.counselor_name}</td>
                        <td>${incident.incident_type}</td>
                        <td>
                            <span class="category-badge-incident category-${categoryClass}">
                                ${incident.incident_category}
                            </span>
                        </td>
                        <td>${incident.incident_date_formatted}</td>
                        <td>
                            <span class="status-badge-incident status-${statusClass}">
                                ${incident.status}
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons-incident">
                                <button class="btn-action-incident btn-view" onclick="viewIncident(${incident.incident_id})">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button class="btn-action-incident btn-edit" onclick="editIncident(${incident.incident_id})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn-action-incident btn-delete" onclick="deleteIncident(${incident.incident_id})">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        $('#incidentsTableBody').html(html);
        displayPagination(pagination);
    }

    // ============================================
    // DISPLAY PAGINATION
    // ============================================
    function displayPagination(pagination) {
        if (!pagination) return;

        let html = `
            <div class="pagination-info">
                Showing ${pagination.from} to ${pagination.to} of ${pagination.total} entries
            </div>
            <div class="pagination-buttons">
                <button class="pagination-btn" ${pagination.current_page === 1 ? 'disabled' : ''} 
                        onclick="changePage(${pagination.current_page - 1})">
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
        `;

        for (let i = 1; i <= pagination.total_pages; i++) {
            if (
                i === 1 || 
                i === pagination.total_pages || 
                (i >= pagination.current_page - 1 && i <= pagination.current_page + 1)
            ) {
                html += `
                    <button class="pagination-btn ${i === pagination.current_page ? 'active' : ''}" 
                            onclick="changePage(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                html += `<span class="pagination-btn" disabled>...</span>`;
            }
        }

        html += `
                <button class="pagination-btn" ${pagination.current_page === pagination.total_pages ? 'disabled' : ''} 
                        onclick="changePage(${pagination.current_page + 1})">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        `;

        $('#paginationContainer').html(html);
    }

    // ============================================
    // CHANGE PAGE
    // ============================================
    window.changePage = function(page) {
        currentPage = page;
        loadIncidents();
        $('.content-wrapper').scrollTop(0);
    };

    // ============================================
    // CREATE INCIDENT BUTTON
    // ============================================
    $('#btnCreateIncident').on('click', function() {
        resetForm();
        $('#incidentModalTitle').html('<i class="fas fa-file-alt me-2"></i>Create New Incident');
        $('#incidentId').val('');
        loadStudents();
        loadCounselors();
        $('#incidentModal').modal('show');
    });

    // ============================================
    // LOAD STUDENTS FOR DROPDOWN
    // ============================================
    function loadStudents() {
        $.ajax({
            url: 'ajax/incidents/get_students.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let options = '<option value="">Select Student</option>';
                    response.data.forEach(student => {
                        options += `<option value="${student.student_id}">${student.name} (${student.student_number})</option>`;
                    });
                    $('#studentId').html(options);
                }
            }
        });
    }

    // ============================================
    // LOAD COUNSELORS FOR DROPDOWN
    // ============================================
    function loadCounselors() {
        $.ajax({
            url: 'ajax/incidents/get_counselors.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    let options = '<option value="">Select Counselor</option>';
                    response.data.forEach(counselor => {
                        options += `<option value="${counselor.counselor_id}">${counselor.name} (${counselor.position})</option>`;
                    });
                    $('#counselorId').html(options);
                }
            }
        });
    }

    // ============================================
    // ADD PERSON INVOLVED
    // ============================================
    let personCounter = 0;

    $('#btnAddPerson').on('click', function() {
        personCounter++;
        const html = `
            <div class="person-item" id="person-${personCounter}">
                <button type="button" class="btn-remove-person" onclick="removePerson(${personCounter})">
                    <i class="fas fa-times"></i>
                </button>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Person Name</label>
                        <input type="text" class="form-control" name="person_name[]" placeholder="Full Name">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Type</label>
                        <select class="form-select" name="person_type[]">
                            <option value="Student">Student</option>
                            <option value="Faculty">Faculty</option>
                            <option value="Staff">Staff</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Role in Incident</label>
                        <select class="form-select" name="person_role[]">
                            <option value="Victim">Victim</option>
                            <option value="Offender">Offender</option>
                            <option value="Witness">Witness</option>
                            <option value="Reporter">Reporter</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Year & Section</label>
                        <input type="text" class="form-control" name="person_year_section[]" placeholder="e.g., 4-A">
                    </div>
                </div>
            </div>
        `;
        $('#personsContainer').append(html);
    });

    window.removePerson = function(id) {
        $(`#person-${id}`).remove();
    };

    // ============================================
    // SAVE INCIDENT
    // ============================================
    $('#btnSaveIncident').on('click', function() {
        if (!$('#incidentForm')[0].checkValidity()) {
            $('#incidentForm')[0].reportValidity();
            return;
        }

        const formData = new FormData($('#incidentForm')[0]);
        const incidentId = $('#incidentId').val();
        const url = incidentId ? 'ajax/incidents/update_incident.php' : 'ajax/incidents/create_incident.php';

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            beforeSend: function() {
                $('#btnSaveIncident').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                    $('#incidentModal').modal('hide');
                    loadIncidents();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message,
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Failed to save incident. Please try again.',
                    confirmButtonColor: '#800000'
                });
            },
            complete: function() {
                $('#btnSaveIncident').prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save Incident');
            }
        });
    });

    // ============================================
    // VIEW INCIDENT
    // ============================================
    window.viewIncident = function(incidentId) {
        $.ajax({
            url: 'ajax/incidents/get_incident.php',
            method: 'GET',
            data: { incident_id: incidentId },
            dataType: 'json',
            beforeSend: function() {
                $('#viewIncidentContent').html('<div class="text-center py-4"><div class="spinner-border text-maroon"></div></div>');
                $('#viewIncidentModal').modal('show');
            },
            success: function(response) {
                if (response.success) {
                    displayIncidentDetails(response.data);
                } else {
                    $('#viewIncidentContent').html('<div class="alert alert-danger">Failed to load incident details</div>');
                }
            },
            error: function() {
                $('#viewIncidentContent').html('<div class="alert alert-danger">Error loading incident details</div>');
            }
        });
    };

    // ============================================
    // DISPLAY INCIDENT DETAILS
    // ============================================
    function displayIncidentDetails(incident) {
        const statusClass = incident.status.toLowerCase().replace(/ /g, '-');
        const categoryClass = incident.incident_category.toLowerCase();

        let html = `
            <div class="incident-detail-section">
                <h6><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                <div class="detail-row">
                    <span class="detail-label">Incident ID:</span>
                    <span class="detail-value">#${incident.incident_id}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Student:</span>
                    <span class="detail-value">${incident.student_name} (${incident.student_number})</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Counselor:</span>
                    <span class="detail-value">${incident.counselor_name}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Type:</span>
                    <span class="detail-value">${incident.incident_type}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Category:</span>
                    <span class="detail-value">
                        <span class="category-badge-incident category-${categoryClass}">${incident.incident_category}</span>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Date:</span>
                    <span class="detail-value">${incident.incident_date_formatted}</span>
                </div>
                ${incident.incident_time ? `
                <div class="detail-row">
                    <span class="detail-label">Time:</span>
                    <span class="detail-value">${incident.incident_time}</span>
                </div>` : ''}
                ${incident.incident_location ? `
                <div class="detail-row">
                    <span class="detail-label">Location:</span>
                    <span class="detail-value">${incident.incident_location}</span>
                </div>` : ''}
                <div class="detail-row">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value">
                        <span class="status-badge-incident status-${statusClass}">${incident.status}</span>
                    </span>
                </div>
            </div>

            <div class="incident-detail-section">
                <h6><i class="fas fa-align-left me-2"></i>Description</h6>
                <p>${incident.description || 'N/A'}</p>
            </div>

            ${incident.action_taken ? `
            <div class="incident-detail-section">
                <h6><i class="fas fa-check-circle me-2"></i>Action Taken</h6>
                <p>${incident.action_taken}</p>
            </div>` : ''}

            ${incident.witnesses ? `
            <div class="incident-detail-section">
                <h6><i class="fas fa-user-friends me-2"></i>Witnesses</h6>
                <p>${incident.witnesses}</p>
            </div>` : ''}

            ${incident.remarks ? `
            <div class="incident-detail-section">
                <h6><i class="fas fa-comment me-2"></i>Remarks</h6>
                <p>${incident.remarks}</p>
            </div>` : ''}

            ${incident.persons_involved && incident.persons_involved.length > 0 ? `
            <div class="incident-detail-section">
                <h6><i class="fas fa-users me-2"></i>Persons Involved</h6>
                <ul class="list-unstyled">
                    ${incident.persons_involved.map(person => `
                        <li class="mb-2">
                            <strong>${person.person_name}</strong> 
                            (${person.person_type}) - ${person.role_in_incident}
                            ${person.year_section ? ` - ${person.year_section}` : ''}
                        </li>
                    `).join('')}
                </ul>
            </div>` : ''}

            <div class="incident-detail-section">
                <h6><i class="fas fa-user-tie me-2"></i>Prepared By</h6>
                <p>${incident.prepared_by}</p>
                <small class="text-muted">Created: ${incident.created_at_formatted}</small>
            </div>
        `;

        $('#viewIncidentContent').html(html);
    }

    // ============================================
    // EDIT INCIDENT
    // ============================================
    window.editIncident = function(incidentId) {
        $.ajax({
            url: 'ajax/incidents/get_incident.php',
            method: 'GET',
            data: { incident_id: incidentId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    populateEditForm(response.data);
                    $('#incidentModalTitle').html('<i class="fas fa-edit me-2"></i>Edit Incident');
                    loadStudents();
                    loadCounselors();
                    $('#incidentModal').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to load incident data',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    };

    function populateEditForm(incident) {
        $('#incidentId').val(incident.incident_id);
        $('#studentId').val(incident.student_id);
        $('#counselorId').val(incident.counselor_id);
        $('#incidentType').val(incident.incident_type);
        $('#incidentCategory').val(incident.incident_category);
        $('#incidentDate').val(incident.incident_date);
        $('#incidentTime').val(incident.incident_time);
        $('#incidentLocation').val(incident.incident_location);
        $('#incidentDescription').val(incident.description);
        $('#actionTaken').val(incident.action_taken);
        $('#witnesses').val(incident.witnesses);
        $('#remarks').val(incident.remarks);
        $('#incidentStatus').val(incident.status);

        // Populate persons involved
        $('#personsContainer').html('');
        if (incident.persons_involved && incident.persons_involved.length > 0) {
            incident.persons_involved.forEach((person, index) => {
                personCounter = index;
                const html = `
                    <div class="person-item" id="person-${personCounter}">
                        <button type="button" class="btn-remove-person" onclick="removePerson(${personCounter})">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Person Name</label>
                                <input type="text" class="form-control" name="person_name[]" value="${person.person_name}">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Type</label>
                                <select class="form-select" name="person_type[]">
                                    <option value="Student" ${person.person_type === 'Student' ? 'selected' : ''}>Student</option>
                                    <option value="Faculty" ${person.person_type === 'Faculty' ? 'selected' : ''}>Faculty</option>
                                    <option value="Staff" ${person.person_type === 'Staff' ? 'selected' : ''}>Staff</option>
                                    <option value="Other" ${person.person_type === 'Other' ? 'selected' : ''}>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Role in Incident</label>
                                <select class="form-select" name="person_role[]">
                                    <option value="Victim" ${person.role_in_incident === 'Victim' ? 'selected' : ''}>Victim</option>
                                    <option value="Offender" ${person.role_in_incident === 'Offender' ? 'selected' : ''}>Offender</option>
                                    <option value="Witness" ${person.role_in_incident === 'Witness' ? 'selected' : ''}>Witness</option>
                                    <option value="Reporter" ${person.role_in_incident === 'Reporter' ? 'selected' : ''}>Reporter</option>
                                    <option value="Other" ${person.role_in_incident === 'Other' ? 'selected' : ''}>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Year & Section</label>
                                <input type="text" class="form-control" name="person_year_section[]" value="${person.year_section || ''}">
                            </div>
                        </div>
                    </div>
                `;
                $('#personsContainer').append(html);
            });
        }
    }

    // ============================================
    // DELETE INCIDENT
    // ============================================
    window.deleteIncident = function(incidentId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This incident will be permanently deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/incidents/delete_incident.php',
                    method: 'POST',
                    data: { incident_id: incidentId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                            loadIncidents();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Failed to delete incident',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    };

    // ============================================
    // RESET FORM
    // ============================================
    function resetForm() {
        $('#incidentForm')[0].reset();
        $('#personsContainer').html('');
        personCounter = 0;
    }

    // ============================================
    // SHOW ERROR
    // ============================================
    function showError(message) {
        $('#incidentsTableBody').html(`
            <tr>
                <td colspan="8">
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>${message}
                    </div>
                </td>
            </tr>
        `);
    }

    // ============================================
    // PRINT INCIDENT
    // ============================================
    $('#btnPrintIncident').on('click', function() {
        window.print();
    });

    console.log('✅ Incidents script initialized');
});