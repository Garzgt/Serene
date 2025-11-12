/**
 * Notifications JavaScript
 * SERENE System - Admin
 */

$(document).ready(function() {
    
    console.log('🔔 Notifications Loaded');

    let currentPage = 1;
    let currentFilters = {
        search: '',
        type: '',
        status: '',
        priority: '',
        related: ''
    };
    let currentNotificationId = null;

    // ============================================
    // LOAD NOTIFICATIONS ON PAGE LOAD
    // ============================================
    loadNotifications();

    // ============================================
    // SEARCH & FILTER AUTO-REFRESH
    // ============================================
    let searchTimeout;
    $('#searchNotif').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentFilters.search = $('#searchNotif').val();
            currentPage = 1;
            loadNotifications();
        }, 500);
    });

    $('#filterTypeNotif, #filterStatusNotif, #filterPriorityNotif, #filterRelatedNotif').on('change', function() {
        currentFilters.type = $('#filterTypeNotif').val();
        currentFilters.status = $('#filterStatusNotif').val();
        currentFilters.priority = $('#filterPriorityNotif').val();
        currentFilters.related = $('#filterRelatedNotif').val();
        currentPage = 1;
        loadNotifications();
    });

    // Reset Filters
    $('#btnResetFilterNotif').on('click', function() {
        $('#searchNotif').val('');
        $('#filterTypeNotif').val('');
        $('#filterStatusNotif').val('');
        $('#filterPriorityNotif').val('');
        $('#filterRelatedNotif').val('');
        currentFilters = { search: '', type: '', status: '', priority: '', related: '' };
        currentPage = 1;
        loadNotifications();
    });

    // ============================================
    // LOAD NOTIFICATIONS FUNCTION
    // ============================================
    function loadNotifications() {
        $.ajax({
            url: 'ajax/notifications/get_notifications.php',
            method: 'GET',
            data: {
                page: currentPage,
                search: currentFilters.search,
                type: currentFilters.type,
                status: currentFilters.status,
                priority: currentFilters.priority,
                related: currentFilters.related
            },
            dataType: 'json',
            beforeSend: function() {
                $('#notifListContainer').html(`
                    <div class="text-center py-5">
                        <div class="spinner-border text-maroon" role="status"></div>
                        <p class="mt-3 text-muted">Loading notifications...</p>
                    </div>
                `);
            },
            success: function(response) {
                if (response.success) {
                    displayNotifications(response.data, response.pagination);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load notifications. Please try again.');
            }
        });
    }

    // ============================================
    // DISPLAY NOTIFICATIONS
    // ============================================
    function displayNotifications(notifications, pagination) {
        let html = '';

        if (notifications.length === 0) {
            html = `
                <div class="empty-state-notif">
                    <i class="fas fa-bell-slash"></i>
                    <h5>No Notifications Found</h5>
                    <p>You don't have any notifications at the moment</p>
                </div>
            `;
        } else {
            notifications.forEach(notif => {
                const typeClass = notif.type.toLowerCase();
                const priorityClass = notif.priority.toLowerCase();
                const isUnread = notif.is_read == 0 ? 'unread' : '';
                const timeAgo = notif.time_ago || 'Just now';

                html += `
                    <div class="notification-item ${isUnread}" data-id="${notif.notification_id}">
                        <div class="notif-icon-wrapper">
                            <div class="notif-icon type-${typeClass}">
                                ${getNotificationIcon(notif.type, notif.related_to)}
                            </div>
                        </div>
                        <div class="notif-content" onclick="viewNotification(${notif.notification_id})">
                            <div class="notif-title">
                                ${notif.title}
                                ${notif.is_read == 0 ? '<i class="fas fa-circle" style="font-size: 0.5rem; color: #ffc107;"></i>' : ''}
                            </div>
                            <div class="notif-message">${notif.message}</div>
                            <div class="notif-meta">
                                <span class="notif-time">
                                    <i class="far fa-clock"></i>
                                    ${timeAgo}
                                </span>
                                ${notif.priority !== 'normal' ? `<span class="priority-badge priority-${priorityClass}">${notif.priority.charAt(0).toUpperCase() + notif.priority.slice(1)}</span>` : ''}
                                ${notif.related_to ? `<span class="category-badge">${notif.related_to.charAt(0).toUpperCase() + notif.related_to.slice(1)}</span>` : ''}
                            </div>
                        </div>
                        <div class="notif-actions">
                            ${notif.is_read == 0 ? `
                            <button class="btn-notif-action" onclick="markAsRead(${notif.notification_id}, event)" title="Mark as read">
                                <i class="fas fa-check"></i>
                            </button>` : ''}
                            <button class="btn-notif-action btn-delete" onclick="deleteNotification(${notif.notification_id}, event)" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
        }

        $('#notifListContainer').html(html);
        displayPagination(pagination);
        updateNotificationBadge();
    }

    // ============================================
    // GET NOTIFICATION ICON
    // ============================================
    function getNotificationIcon(type, relatedTo) {
        const icons = {
            'concern': '<i class="fas fa-comment-dots"></i>',
            'appointment': '<i class="fas fa-calendar-check"></i>',
            'incident': '<i class="fas fa-file-alt"></i>',
            'assessment': '<i class="fas fa-brain"></i>',
            'case': '<i class="fas fa-folder-open"></i>',
            'system': '<i class="fas fa-cog"></i>',
            'account': '<i class="fas fa-user"></i>'
        };

        return icons[relatedTo] || '<i class="fas fa-bell"></i>';
    }

    // ============================================
    // DISPLAY PAGINATION
    // ============================================
    function displayPagination(pagination) {
        if (!pagination) return;

        let html = `
            <div class="pagination-info-notif">
                Showing ${pagination.from} to ${pagination.to} of ${pagination.total} notifications
            </div>
            <div class="pagination-buttons-notif">
                <button class="pagination-btn-notif" ${pagination.current_page === 1 ? 'disabled' : ''} 
                        onclick="changePageNotif(${pagination.current_page - 1})">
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
                    <button class="pagination-btn-notif ${i === pagination.current_page ? 'active' : ''}" 
                            onclick="changePageNotif(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                html += `<span class="pagination-btn-notif" disabled>...</span>`;
            }
        }

        html += `
                <button class="pagination-btn-notif" ${pagination.current_page === pagination.total_pages ? 'disabled' : ''} 
                        onclick="changePageNotif(${pagination.current_page + 1})">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        `;

        $('#paginationContainerNotif').html(html);
    }

    // ============================================
    // CHANGE PAGE
    // ============================================
    window.changePageNotif = function(page) {
        currentPage = page;
        loadNotifications();
        $('.content-wrapper').scrollTop(0);
    };

    // ============================================
    // VIEW NOTIFICATION
    // ============================================
    window.viewNotification = function(notificationId) {
        currentNotificationId = notificationId;

        $.ajax({
            url: 'ajax/notifications/get_notification.php',
            method: 'GET',
            data: { notification_id: notificationId },
            dataType: 'json',
            beforeSend: function() {
                $('#notificationDetailContent').html('<div class="text-center py-4"><div class="spinner-border text-maroon"></div></div>');
                $('#notificationDetailModal').modal('show');
            },
            success: function(response) {
                if (response.success) {
                    displayNotificationDetails(response.data);
                    
                    // Mark as read automatically
                    if (response.data.is_read == 0) {
                        markAsReadSilent(notificationId);
                    }
                } else {
                    $('#notificationDetailContent').html('<div class="alert alert-danger">Failed to load notification details</div>');
                }
            },
            error: function() {
                $('#notificationDetailContent').html('<div class="alert alert-danger">Error loading notification details</div>');
            }
        });
    };

    // ============================================
    // DISPLAY NOTIFICATION DETAILS
    // ============================================
    function displayNotificationDetails(notif) {
        const typeClass = notif.type.toLowerCase();
        const priorityClass = notif.priority.toLowerCase();

        let html = `
            <div class="notification-detail">
                <div class="notification-detail-header">
                    <div class="detail-icon-large notif-icon type-${typeClass}">
                        ${getNotificationIcon(notif.type, notif.related_to)}
                    </div>
                    <div class="detail-header-content">
                        <h4>${notif.title}</h4>
                        <div class="detail-meta">
                            <span><i class="far fa-clock me-1"></i>${notif.created_at_formatted}</span>
                            ${notif.priority !== 'normal' ? `<span class="priority-badge priority-${priorityClass}">${notif.priority.charAt(0).toUpperCase() + notif.priority.slice(1)}</span>` : ''}
                            ${notif.related_to ? `<span class="category-badge">${notif.related_to.charAt(0).toUpperCase() + notif.related_to.slice(1)}</span>` : ''}
                        </div>
                    </div>
                </div>

                <div class="notification-detail-body">
                    <h6><i class="fas fa-envelope-open-text me-2"></i>Message</h6>
                    <p>${notif.message}</p>
                </div>

                <div class="notification-detail-footer">
                    <div class="detail-info-row">
                        <span class="detail-label">Type:</span>
                        <span class="detail-value">${notif.type.charAt(0).toUpperCase() + notif.type.slice(1)}</span>
                    </div>
                    <div class="detail-info-row">
                        <span class="detail-label">Priority:</span>
                        <span class="detail-value">${notif.priority.charAt(0).toUpperCase() + notif.priority.slice(1)}</span>
                    </div>
                    ${notif.related_to ? `
                    <div class="detail-info-row">
                        <span class="detail-label">Category:</span>
                        <span class="detail-value">${notif.related_to.charAt(0).toUpperCase() + notif.related_to.slice(1)}</span>
                    </div>` : ''}
                    <div class="detail-info-row">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value">${notif.is_read == 1 ? '<span class="badge bg-success">Read</span>' : '<span class="badge bg-warning">Unread</span>'}</span>
                    </div>
                    ${notif.read_at_formatted ? `
                    <div class="detail-info-row">
                        <span class="detail-label">Read At:</span>
                        <span class="detail-value">${notif.read_at_formatted}</span>
                    </div>` : ''}
                    ${notif.action_url ? `
                    <div class="detail-info-row">
                        <span class="detail-label">Action:</span>
                        <span class="detail-value"><a href="${notif.action_url}" class="btn btn-sm btn-primary">View Related Item</a></span>
                    </div>` : ''}
                </div>
            </div>
        `;

        $('#notificationDetailContent').html(html);
    }

    // ============================================
    // MARK AS READ
    // ============================================
    window.markAsRead = function(notificationId, event) {
        if (event) event.stopPropagation();

        $.ajax({
            url: 'ajax/notifications/mark_as_read.php',
            method: 'POST',
            data: { notification_id: notificationId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    loadNotifications();
                    showToast('success', 'Notification marked as read');
                }
            }
        });
    };

    // Mark as read without notification (when viewing)
    function markAsReadSilent(notificationId) {
        $.ajax({
            url: 'ajax/notifications/mark_as_read.php',
            method: 'POST',
            data: { notification_id: notificationId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    loadNotifications();
                }
            }
        });
    }

    // ============================================
    // MARK ALL AS READ
    // ============================================
    $('#btnMarkAllRead').on('click', function() {
        Swal.fire({
            title: 'Mark All as Read?',
            text: 'This will mark all your notifications as read.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, mark all'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/notifications/mark_all_read.php',
                    method: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                            loadNotifications();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        }
                    }
                });
            }
        });
    });

    // ============================================
    // DELETE NOTIFICATION
    // ============================================
    window.deleteNotification = function(notificationId, event) {
        if (event) event.stopPropagation();

        Swal.fire({
            title: 'Delete Notification?',
            text: 'This notification will be permanently deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/notifications/delete_notification.php',
                    method: 'POST',
                    data: { notification_id: notificationId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showToast('success', 'Notification deleted');
                            loadNotifications();
                        } else {
                            showToast('error', response.message);
                        }
                    }
                });
            }
        });
    };

    // Delete from modal
    $('#btnDeleteNotification').on('click', function() {
        if (currentNotificationId) {
            $('#notificationDetailModal').modal('hide');
            deleteNotification(currentNotificationId, null);
        }
    });

    // ============================================
    // DELETE ALL READ
    // ============================================
    $('#btnDeleteAll').on('click', function() {
        Swal.fire({
            title: 'Delete All Read?',
            text: 'This will permanently delete all read notifications.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete all read'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/notifications/delete_all_read.php',
                    method: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                            loadNotifications();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        }
                    }
                });
            }
        });
    });

    // ============================================
    // UPDATE NOTIFICATION BADGE IN NAVBAR
    // ============================================
    function updateNotificationBadge() {
        $.ajax({
            url: 'ajax/notifications/get_unread_count.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const count = response.count;
                    const $badge = $('.notification-badge');
                    const $menuBadge = $('.menu-item[data-page="notifications"] .badge-notification');
                    
                    if (count > 0) {
                        $badge.text(count).show();
                        $menuBadge.text(count).show();
                    } else {
                        $badge.hide();
                        $menuBadge.hide();
                    }
                }
            }
        });
    }

    // ============================================
    // SHOW TOAST NOTIFICATION
    // ============================================
    function showToast(icon, message) {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        Toast.fire({
            icon: icon,
            title: message
        });
    }

    // ============================================
    // SHOW ERROR
    // ============================================
    function showError(message) {
        $('#notifListContainer').html(`
            <div class="empty-state-notif">
                <i class="fas fa-exclamation-triangle"></i>
                <h5>Error Loading Notifications</h5>
                <p>${message}</p>
            </div>
        `);
    }

    // ============================================
    // AUTO-REFRESH (Every 30 seconds)
    // ============================================
    setInterval(function() {
        updateNotificationBadge();
    }, 30000);

    console.log('✅ Notifications script initialized');
});