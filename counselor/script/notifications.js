/**
 * SERENE Counselor - Notifications Script
 * Auto-refresh on search/filter changes
 */

$(document).ready(function() {

    // Load notifications on page load
    loadNotifications();

    // Search input - auto refresh on typing (debounced)
    let searchTimeout;
    $('#searchInput').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadNotifications();
        }, 500); // 500ms delay after user stops typing
    });

    // Filter changes - auto refresh immediately
    $('#filterType, #filterPriority, #filterStatus').on('change', function() {
        loadNotifications();
    });

    // Refresh button
    $('#refreshBtn').on('click', function() {
        $(this).find('i').addClass('fa-spin');
        loadNotifications();
        setTimeout(() => {
            $(this).find('i').removeClass('fa-spin');
        }, 1000);
    });

    // Mark all as read
    $('#markAllReadBtn').on('click', function() {
        markAllAsRead();
    });

    // Delete all read
    $('#deleteAllReadBtn').on('click', function() {
        deleteAllRead();
    });

    // Click notification item to view
    $(document).on('click', '.notification-item', function(e) {
        // Don't trigger if clicking action buttons
        if ($(e.target).closest('.notification-actions').length) {
            return;
        }
        
        const notificationId = $(this).data('id');
        viewNotificationDetails(notificationId);
    });

    // Mark as read/unread toggle
    $(document).on('click', '.btn-mark-read', function(e) {
        e.stopPropagation();
        const notificationId = $(this).data('id');
        const isRead = $(this).data('read');
        toggleReadStatus(notificationId, !isRead);
    });

    // Delete notification
    $(document).on('click', '.btn-delete-notification', function(e) {
        e.stopPropagation();
        const notificationId = $(this).data('id');
        deleteNotification(notificationId);
    });

    // Auto-refresh every 30 seconds
    setInterval(function() {
        loadNotifications(true); // Silent refresh
    }, 30000);

    // ============================================
    // LOAD NOTIFICATIONS FUNCTION
    // ============================================
    function loadNotifications(silent = false) {
        const filters = {
            search: $('#searchInput').val().trim(),
            type: $('#filterType').val(),
            priority: $('#filterPriority').val(),
            status: $('#filterStatus').val()
        };

        if (!silent) {
            $('#notificationsContainer').html(`
                <div class="text-center py-5">
                    <div class="spinner-border text-maroon" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-muted mt-2">Loading notifications...</p>
                </div>
            `);
        }

        $.ajax({
            url: 'ajax/notifications/get_notifications.php',
            method: 'POST',
            data: filters,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderNotifications(response.data);
                    updateCounts(response.counts);
                } else {
                    showError(response.message);
                }
            },
            error: function() {
                showError('Failed to load notifications');
            }
        });
    }

    // ============================================
    // RENDER NOTIFICATIONS
    // ============================================
    function renderNotifications(data) {
        if (data.length === 0) {
            const emptyHtml = `
                <div class="empty-state-notif">
                    <i class="fas fa-bell-slash"></i>
                    <h5>No Notifications Found</h5>
                    <p>You're all caught up! No notifications match your filters.</p>
                </div>
            `;
            $('#notificationsContainer').html(emptyHtml);
            return;
        }

        let html = '';
        
        data.forEach(item => {
            const isRead = item.is_read == 1;
            const readClass = isRead ? 'read' : 'unread';
            const iconType = getIconType(item.type, item.priority);
            const icon = getNotificationIcon(item.type);
            const priorityBadge = getPriorityBadge(item.priority);
            const timeAgo = getTimeAgo(item.created_at);

            html += `
                <div class="notification-item ${readClass}" data-id="${item.notification_id}">
                    <div class="notification-icon icon-${iconType}">
                        <i class="${icon}"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-header">
                            <h6 class="notification-title">${item.title}</h6>
                            <span class="notification-time">${timeAgo}</span>
                        </div>
                        <p class="notification-message">${truncateText(item.message, 120)}</p>
                        <div class="notification-footer">
                            ${priorityBadge}
                            <span class="notification-badge" style="background: #e9ecef; color: #495057;">
                                ${getTypeLabel(item.related_to)}
                            </span>
                        </div>
                    </div>
                    <div class="notification-actions">
                        <button class="btn-icon btn-mark-read" data-id="${item.notification_id}" data-read="${isRead}" title="${isRead ? 'Mark as unread' : 'Mark as read'}">
                            <i class="fas ${isRead ? 'fa-envelope' : 'fa-envelope-open'}"></i>
                        </button>
                        <button class="btn-icon btn-delete-notification" data-id="${item.notification_id}" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });

        $('#notificationsContainer').html(html);
    }

    // ============================================
    // UPDATE COUNTS
    // ============================================
    function updateCounts(counts) {
        $('#totalCount').text(counts.total || 0);
        $('#unreadCount').text(counts.unread || 0);
    }

    // ============================================
    // VIEW NOTIFICATION DETAILS
    // ============================================
    function viewNotificationDetails(notificationId) {
        $('#viewNotificationModal').modal('show');
        $('#notificationDetailsContent').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-maroon" role="status"></div>
                <p class="text-muted mt-2">Loading details...</p>
            </div>
        `);

        // Mark as read when viewing
        $.ajax({
            url: 'ajax/notifications/mark_as_read.php',
            method: 'POST',
            data: { notification_id: notificationId },
            dataType: 'json',
            success: function() {
                // Reload to update UI
                loadNotifications(true);
            }
        });

        // Load details
        $.ajax({
            url: 'ajax/notifications/get_notification_details.php',
            method: 'POST',
            data: { notification_id: notificationId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderNotificationDetails(response.data);
                } else {
                    $('#notificationDetailsContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${response.message}
                        </div>
                    `);
                }
            },
            error: function() {
                $('#notificationDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Failed to load notification details
                    </div>
                `);
            }
        });
    }

    // ============================================
    // RENDER NOTIFICATION DETAILS
    // ============================================
    function renderNotificationDetails(data) {
        const icon = getNotificationIcon(data.type);
        const priorityBadge = getPriorityBadge(data.priority);

        let html = `
            <div class="notification-detail-box">
                <h6><i class="${icon} me-2"></i>${data.title}</h6>
                <p>${data.message}</p>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <strong>Type:</strong><br>
                    <span class="badge bg-secondary">${getTypeLabel(data.related_to)}</span>
                </div>
                <div class="col-md-6 mb-3">
                    <strong>Priority:</strong><br>
                    ${priorityBadge}
                </div>
                <div class="col-md-6 mb-3">
                    <strong>Received:</strong><br>
                    <small>${formatDateTime(data.created_at)}</small>
                </div>
                <div class="col-md-6 mb-3">
                    <strong>Status:</strong><br>
                    <span class="badge ${data.is_read ? 'bg-success' : 'bg-warning'}">${data.is_read ? 'Read' : 'Unread'}</span>
                </div>
            </div>

            ${data.action_url ? `
                <div class="text-center mt-3">
                    <a href="${data.action_url}" class="btn btn-maroon">
                        <i class="fas fa-external-link-alt me-1"></i>View Related Item
                    </a>
                </div>
            ` : ''}
        `;

        $('#notificationDetailsContent').html(html);
    }

    // ============================================
    // TOGGLE READ STATUS
    // ============================================
    function toggleReadStatus(notificationId, markAsRead) {
        $.ajax({
            url: 'ajax/notifications/mark_as_read.php',
            method: 'POST',
            data: {
                notification_id: notificationId,
                mark_as_read: markAsRead
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    loadNotifications(true);
                }
            },
            error: function() {
                console.error('Failed to update notification status');
            }
        });
    }

    // ============================================
    // DELETE NOTIFICATION
    // ============================================
    function deleteNotification(notificationId) {
        Swal.fire({
            title: 'Delete Notification?',
            text: 'This notification will be permanently deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/notifications/delete_notification.php',
                    method: 'POST',
                    data: { notification_id: notificationId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted',
                                text: 'Notification deleted successfully',
                                confirmButtonColor: '#800000',
                                timer: 1500
                            });
                            loadNotifications();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message,
                                confirmButtonColor: '#800000'
                            });
                        }
                    }
                });
            }
        });
    }

    // ============================================
    // MARK ALL AS READ
    // ============================================
    function markAllAsRead() {
        Swal.fire({
            title: 'Mark All as Read?',
            text: 'All notifications will be marked as read.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            confirmButtonText: 'Yes, Mark All',
            cancelButtonText: 'Cancel'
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
                                title: 'Success',
                                text: `${response.count} notification(s) marked as read`,
                                confirmButtonColor: '#800000',
                                timer: 1500
                            });
                            loadNotifications();
                        }
                    }
                });
            }
        });
    }

    // ============================================
    // DELETE ALL READ
    // ============================================
    function deleteAllRead() {
        Swal.fire({
            title: 'Delete All Read Notifications?',
            text: 'All read notifications will be permanently deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Yes, Delete All',
            cancelButtonText: 'Cancel'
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
                                title: 'Deleted',
                                text: `${response.count} notification(s) deleted`,
                                confirmButtonColor: '#800000',
                                timer: 1500
                            });
                            loadNotifications();
                        }
                    }
                });
            }
        });
    }

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    function getIconType(type, priority) {
        if (priority === 'urgent') return 'urgent';
        
        const iconMap = {
            'danger': 'danger',
            'warning': 'warning',
            'success': 'success',
            'info': 'info',
            'primary': 'primary'
        };
        return iconMap[type] || 'info';
    }

    function getNotificationIcon(relatedTo) {
        const icons = {
            'assessment': 'fas fa-brain',
            'concern': 'fas fa-comment-dots',
            'appointment': 'fas fa-calendar-check',
            'incident': 'fas fa-file-alt',
            'case': 'fas fa-folder-open',
            'system': 'fas fa-cog',
            'account': 'fas fa-user'
        };
        return icons[relatedTo] || 'fas fa-bell';
    }

    function getPriorityBadge(priority) {
        const badges = {
            'urgent': '<span class="notification-badge badge-urgent">Urgent</span>',
            'high': '<span class="notification-badge badge-high">High</span>',
            'normal': '<span class="notification-badge badge-normal">Normal</span>',
            'low': '<span class="notification-badge badge-low">Low</span>'
        };
        return badges[priority] || badges['normal'];
    }

    function getTypeLabel(type) {
        const labels = {
            'assessment': 'Mental Health',
            'concern': 'Student Concern',
            'appointment': 'Appointment',
            'incident': 'Incident',
            'case': 'Active Case',
            'system': 'System',
            'account': 'Account'
        };
        return labels[type] || 'Notification';
    }

    function getTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);

        if (seconds < 60) return 'Just now';
        if (seconds < 3600) return Math.floor(seconds / 60) + ' min ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + ' hr ago';
        if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
        
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }

    function truncateText(text, maxLength) {
        if (text.length > maxLength) {
            return text.substring(0, maxLength) + '...';
        }
        return text;
    }

    function formatDateTime(dateString) {
        const date = new Date(dateString);
        const options = {
            year: 'numeric',
            month: 'long',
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
        $('#notificationsContainer').html(html);
    }

});