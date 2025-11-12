/**
 * STUDENT NOTIFICATIONS - JavaScript (FINAL FIXED VERSION)
 * Handles notification listing, filtering, and actions
 */

console.log('🔔 Notifications.js loaded successfully!');

// Execute immediately
(function() {
    
    console.log('✅ Notifications page initializing...');
    
    let notifications = [];
    let filteredNotifications = [];
    let refreshInterval;
    
    // Wait for DOM to be ready
    setTimeout(function() {
        initNotifications();
    }, 100);
    
    function initNotifications() {
        console.log('🚀 Starting notification initialization...');
        
        // Load notifications on page load
        loadNotifications();
        
        // Auto-refresh every 30 seconds
        startAutoRefresh();
        
        // ========================================
        // SEARCH INPUT - USING EVENT DELEGATION (FIXED)
        // ========================================
        console.log('🔍 Setting up search event delegation...');
        
        // Remove any existing listeners first
        $(document).off('input keyup change paste', '#searchInput');
        
        // Attach using document delegation
        $(document).on('input keyup change paste', '#searchInput', function() {
            const searchValue = $(this).val();
            
            console.log('═══════════════════════════════════════');
            console.log('🔍 SEARCH EVENT TRIGGERED');
            console.log('Search Value:', searchValue);
            console.log('Total Notifications:', notifications.length);
            console.log('Current Filtered:', filteredNotifications.length);
            console.log('═══════════════════════════════════════');
            
            if (notifications.length === 0) {
                console.warn('⚠️ No notifications loaded yet!');
                return;
            }
            
            console.log('🔄 Calling filterNotifications() with value:', searchValue);
            
            // ✅ PASS THE SEARCH VALUE DIRECTLY
            filterNotifications(searchValue);
            
            console.log('✅ filterNotifications() completed');
            console.log('New Filtered Count:', filteredNotifications.length);
            console.log('═══════════════════════════════════════');
            
            // Show/hide clear button
            if (searchValue) {
                if (!$('#clearSearchBtn').length) {
                    $(this).parent().css('position', 'relative');
                    $(this).after('<button class="sn-clear-search" id="clearSearchBtn" title="Clear search"><i class="fas fa-times-circle"></i></button>');
                }
            } else {
                $('#clearSearchBtn').remove();
            }
        });
        
        console.log('✅ Search delegation attached to document');
        
        // Verify search input exists after a delay
        setTimeout(function() {
            if ($('#searchInput').length) {
                console.log('✅ VERIFIED: #searchInput exists in DOM');
            } else {
                console.error('❌ WARNING: #searchInput still not in DOM!');
            }
        }, 500);
        
        // Clear search button
        $(document).on('click', '#clearSearchBtn', function() {
            console.log('🗑️ Clear search button clicked');
            $('#searchInput').val('');
            
            // ✅ Call filter with empty string
            filterNotifications('');
            
            $(this).remove();
        });
        
        // Filter changes
        $(document).on('change', '#typeFilter, #statusFilter', function() {
            console.log('🔽 Filter changed:', $(this).attr('id'), '=', $(this).val());
            
            // ✅ Call filter without parameter (will read from input)
            filterNotifications();
        });
        
        // Refresh button
        $(document).on('click', '#refreshBtn', function() {
            console.log('🔄 Refresh button clicked');
            const $btn = $(this);
            const $icon = $btn.find('i');
            
            $icon.addClass('fa-spin');
            
            loadNotifications().then(() => {
                setTimeout(() => {
                    $icon.removeClass('fa-spin');
                    console.log('✅ Refresh completed');
                }, 500);
            });
        });
        
        // Mark all as read
        $(document).on('click', '#markAllReadBtn', function() {
            console.log('📬 Mark all as read clicked');
            markAllAsRead();
        });
        
        // Delete all read notifications
        $(document).on('click', '#deleteAllReadBtn', function() {
            console.log('🗑️ Delete all read clicked');
            deleteAllRead();
        });
        
        // Click notification item to view details
        $(document).on('click', '.sn-item', function(e) {
            if ($(e.target).closest('.sn-item-actions').length) {
                return;
            }
            
            const notificationId = $(this).data('id');
            console.log('👁️ View notification:', notificationId);
            viewNotificationDetails(notificationId);
        });
        
        // Mark as read button
        $(document).on('click', '.sn-btn-mark-read', function(e) {
            e.stopPropagation();
            const notificationId = $(this).closest('.sn-item').data('id');
            console.log('✅ Mark as read:', notificationId);
            markAsRead(notificationId);
        });
        
        // Delete notification button
        $(document).on('click', '.sn-btn-delete', function(e) {
            e.stopPropagation();
            const notificationId = $(this).closest('.sn-item').data('id');
            console.log('🗑️ Delete notification:', notificationId);
            deleteNotification(notificationId);
        });
        
        // Close modal
        $(document).on('click', '#closeModalBtn, .sn-modal', function(e) {
            if (e.target === this) {
                console.log('❌ Modal closed');
                $('#viewNotificationModal').removeClass('show');
            }
        });
        
        // Prevent modal content click from closing modal
        $('.sn-modal-content').on('click', function(e) {
            e.stopPropagation();
        });
        
        console.log('✅ All event listeners attached using delegation');
    }
    
    /**
     * Load notifications from server
     */
    function loadNotifications() {
        console.log('📡 AJAX: Requesting notifications from server...');
        
        return new Promise((resolve, reject) => {
            $.ajax({
                url: 'ajax/notifications/get_notifications.php',
                method: 'GET',
                dataType: 'json',
                beforeSend: function() {
                    console.log('⏳ AJAX: Request sent to ajax/notifications/get_notifications.php');
                },
                success: function(response) {
                    console.log('✅ AJAX: Response received:', response);
                    
                    if (response.success) {
                        notifications = response.notifications;
                        filteredNotifications = notifications;
                        
                        console.log(`📊 Loaded ${notifications.length} notifications`);
                        console.log('First notification sample:', notifications[0]);
                        
                        renderNotifications();
                        updateRecordCount();
                        updateStats(response.stats);
                    } else {
                        console.error('❌ Server returned error:', response.message);
                        showError(response.message || 'Failed to load notifications');
                    }
                    resolve();
                },
                error: function(xhr, status, error) {
                    console.error('❌ AJAX Error:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        statusCode: xhr.status
                    });
                    showError('Connection error. Please try again.');
                    reject();
                }
            });
        });
    }
    
    /**
     * Filter notifications - WITH SEARCH VALUE PARAMETER
     */
    function filterNotifications(searchQueryParam = null) {
        console.log('🔎 ═══ FILTER FUNCTION STARTED ═══');
        
        // ✅ Use parameter if provided, otherwise read from input
        const searchQuery = searchQueryParam !== null ? searchQueryParam : ($('#searchInput').val() || '');
        const typeFilter = $('#typeFilter').val() || '';
        const statusFilter = $('#statusFilter').val() || '';
        
        console.log('Filter Parameters:');
        console.log('  - Search Query:', searchQuery);
        console.log('  - Type Filter:', typeFilter);
        console.log('  - Status Filter:', statusFilter);
        console.log('  - Total Notifications:', notifications.length);
        
        // Check if notifications array exists and has data
        if (!notifications || notifications.length === 0) {
            console.error('❌ Notifications array is empty or undefined!');
            console.log('Notifications value:', notifications);
            return;
        }
        
        console.log('✅ Notifications array is valid');
        
        // Perform filtering
        filteredNotifications = notifications.filter(notif => {
            // Search filter - case insensitive
            const matchesSearch = !searchQuery || 
                (notif.title && notif.title.toLowerCase().includes(searchQuery.toLowerCase())) ||
                (notif.message && notif.message.toLowerCase().includes(searchQuery.toLowerCase()));
            
            // Type filter
            const matchesType = !typeFilter || (notif.type && notif.type.toLowerCase() === typeFilter.toLowerCase());
            
            // Status filter
            const matchesStatus = !statusFilter || 
                (statusFilter === 'unread' && notif.is_read == 0) ||
                (statusFilter === 'read' && notif.is_read == 1);
            
            const result = matchesSearch && matchesType && matchesStatus;
            
            // Debug first few items
            if (notifications.indexOf(notif) < 3) {
                console.log(`Item ${notifications.indexOf(notif)}:`, {
                    title: notif.title,
                    searchQuery: searchQuery,
                    matchesSearch: matchesSearch,
                    matchesType: matchesType,
                    matchesStatus: matchesStatus,
                    result: result
                });
            }
            
            return result;
        });
        
        console.log(`✅ Filtering complete: ${filteredNotifications.length} of ${notifications.length} notifications matched`);
        
        console.log('🎨 Calling renderNotifications()...');
        renderNotifications();
        
        console.log('📊 Calling updateRecordCount()...');
        updateRecordCount();
        
        console.log('🔎 ═══ FILTER FUNCTION COMPLETED ═══');
    }
    
    /**
     * Render notifications list
     */
    function renderNotifications() {
        console.log('🎨 ═══ RENDER FUNCTION STARTED ═══');
        console.log('Items to render:', filteredNotifications.length);
        
        const $list = $('#notificationsList');
        
        if (!$list.length) {
            console.error('❌ #notificationsList element not found!');
            return;
        }
        
        console.log('✅ Target element found:', $list);
        
        if (filteredNotifications.length === 0) {
            console.log('📭 No notifications to display - showing empty state');
            $list.html(`
                <div class="sn-no-data">
                    <i class="fas fa-bell-slash"></i>
                    <p>No notifications found</p>
                </div>
            `);
            return;
        }
        
        console.log('✅ Building HTML for', filteredNotifications.length, 'notifications');
        
        let html = '';
        
        filteredNotifications.forEach((notif, index) => {
            const unreadClass = notif.is_read == 0 ? 'unread' : '';
            const iconClass = `type-${notif.type}`;
            const priorityClass = `priority-${notif.priority}`;
            
            if (index === 0) {
                console.log('First notification being rendered:', {
                    id: notif.notification_id,
                    title: notif.title,
                    message: notif.message,
                    type: notif.type,
                    priority: notif.priority
                });
            }
            
            html += `
                <div class="sn-item ${unreadClass}" data-id="${notif.notification_id}">
                    <div class="sn-item-icon ${iconClass}">
                        <i class="fas ${getNotificationIcon(notif.type)}"></i>
                    </div>
                    <div class="sn-item-content">
                        <div class="sn-item-title">${escapeHtml(notif.title)}</div>
                        <div class="sn-item-message">${escapeHtml(notif.message)}</div>
                        <div class="sn-item-meta">
                            <span class="sn-item-time">
                                <i class="far fa-clock"></i>
                                ${formatRelativeTime(notif.created_at)}
                            </span>
                            <span class="sn-item-badge ${priorityClass}">${notif.priority}</span>
                        </div>
                    </div>
                    <div class="sn-item-actions">
                        ${notif.is_read == 0 ? `
                            <button class="sn-btn-mark-read" title="Mark as read">
                                <i class="fas fa-check"></i>
                            </button>
                        ` : ''}
                        <button class="sn-btn-delete" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        
        console.log('✅ HTML built, length:', html.length, 'characters');
        console.log('🔄 Updating DOM...');
        
        $list.html(html);
        
        console.log('✅ DOM updated');
        console.log('🎨 ═══ RENDER FUNCTION COMPLETED ═══');
    }
    
    /**
     * Update record count
     */
    function updateRecordCount() {
        const total = notifications.length;
        const showing = filteredNotifications.length;
        
        // ✅ Read search value for display purposes
        const searchQuery = $('#searchInput').val() || '';
        
        let text = '';
        
        if (searchQuery && searchQuery.trim() !== '') {
            text = `🔍 Found ${showing} of ${total} notification${total !== 1 ? 's' : ''}`;
        } else if (total === showing) {
            text = `${total} notification${total !== 1 ? 's' : ''}`;
        } else {
            text = `Showing ${showing} of ${total}`;
        }
        
        $('#recordCount').text(text);
        
        console.log('📊 Record count updated:', text);
    }
    
    /**
     * Update statistics
     */
    function updateStats(stats) {
        if (!stats) return;
        
        $('.sn-header-stats .sn-stat-value').eq(0).text(stats.total || 0);
        $('.sn-header-stats .sn-stat-value').eq(1).text(stats.unread || 0);
        $('.sn-header-stats .sn-stat-value').eq(2).text(stats.read || 0);
    }
    
    /**
     * View notification details
     */
    function viewNotificationDetails(notificationId) {
        $.ajax({
            url: 'ajax/notifications/get_notification.php',
            method: 'POST',
            data: { notification_id: notificationId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    displayNotificationDetails(response.notification);
                    
                    if (response.notification.is_read == 0) {
                        markAsRead(notificationId, true);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to load notification details',
                        confirmButtonColor: '#800000'
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to load notification details',
                    confirmButtonColor: '#800000'
                });
            }
        });
    }
    
    /**
     * Display notification details in modal
     */
    function displayNotificationDetails(notif) {
        let html = `
            <div class="sn-detail-row">
                <div class="sn-detail-label">Type</div>
                <div class="sn-detail-value">
                    <span class="sn-item-badge type-${notif.type}">${notif.type.toUpperCase()}</span>
                </div>
            </div>
            
            <div class="sn-detail-row">
                <div class="sn-detail-label">Priority</div>
                <div class="sn-detail-value">
                    <span class="sn-item-badge priority-${notif.priority}">${notif.priority.toUpperCase()}</span>
                </div>
            </div>
            
            <div class="sn-detail-row">
                <div class="sn-detail-label">Title</div>
                <div class="sn-detail-value">${escapeHtml(notif.title)}</div>
            </div>
            
            <div class="sn-detail-row">
                <div class="sn-detail-label">Message</div>
                <div class="sn-detail-value">${escapeHtml(notif.message)}</div>
            </div>
            
            ${notif.related_to ? `
                <div class="sn-detail-row">
                    <div class="sn-detail-label">Related To</div>
                    <div class="sn-detail-value">${escapeHtml(notif.related_to)}</div>
                </div>
            ` : ''}
            
            <div class="sn-detail-row">
                <div class="sn-detail-label">Received At</div>
                <div class="sn-detail-value">${formatDateTime(notif.created_at)}</div>
            </div>
            
            ${notif.read_at ? `
                <div class="sn-detail-row">
                    <div class="sn-detail-label">Read At</div>
                    <div class="sn-detail-value">${formatDateTime(notif.read_at)}</div>
                </div>
            ` : ''}
        `;
        
        $('#notificationDetailsContent').html(html);
        $('#viewNotificationModal').addClass('show');
    }
    
    /**
     * Mark notification as read
     */
    function markAsRead(notificationId, silent = false) {
        $.ajax({
            url: 'ajax/notifications/mark_as_read.php',
            method: 'POST',
            data: { notification_id: notificationId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    if (!silent) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Marked as Read',
                            text: 'Notification marked as read',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                    loadNotifications();
                }
            },
            error: function(xhr, status, error) {
                if (!silent) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to mark as read',
                        confirmButtonColor: '#800000'
                    });
                }
            }
        });
    }
    
    /**
     * Mark all as read
     */
    function markAllAsRead() {
        const unreadCount = notifications.filter(n => n.is_read == 0).length;
        
        if (unreadCount === 0) {
            Swal.fire({
                icon: 'info',
                title: 'No Unread Notifications',
                text: 'All notifications are already read',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        Swal.fire({
            title: 'Mark All as Read?',
            text: `Mark all ${unreadCount} unread notification${unreadCount !== 1 ? 's' : ''} as read?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, mark all',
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
                                text: 'All notifications marked as read',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            loadNotifications();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Failed to mark all as read',
                                confirmButtonColor: '#800000'
                            });
                        }
                    },
                    error: function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Connection Error',
                            text: 'Unable to mark all as read',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    }
    
    /**
     * Delete notification
     */
    function deleteNotification(notificationId) {
        Swal.fire({
            title: 'Delete Notification?',
            text: 'Are you sure you want to delete this notification?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it',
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
                                timer: 1500,
                                showConfirmButton: false
                            });
                            loadNotifications();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Failed to delete notification',
                                confirmButtonColor: '#800000'
                            });
                        }
                    },
                    error: function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Connection Error',
                            text: 'Unable to delete notification',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    }
    
    /**
     * Delete all read notifications
     */
    function deleteAllRead() {
        const readCount = notifications.filter(n => n.is_read == 1).length;
        
        if (readCount === 0) {
            Swal.fire({
                icon: 'info',
                title: 'No Read Notifications',
                text: 'There are no read notifications to delete',
                confirmButtonColor: '#800000'
            });
            return;
        }
        
        Swal.fire({
            title: 'Delete All Read?',
            text: `Delete all ${readCount} read notification${readCount !== 1 ? 's' : ''}? This cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete all',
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
                                text: `${response.deleted_count} notification${response.deleted_count !== 1 ? 's' : ''} deleted`,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            loadNotifications();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Failed to delete notifications',
                                confirmButtonColor: '#800000'
                            });
                        }
                    },
                    error: function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Connection Error',
                            text: 'Unable to delete notifications',
                            confirmButtonColor: '#800000'
                        });
                    }
                });
            }
        });
    }
    
    /**
     * Auto-refresh notifications
     */
    function startAutoRefresh() {
        refreshInterval = setInterval(() => {
            loadNotifications();
        }, 30000); // 30 seconds
    }
    
    /**
     * Helper: Get notification icon
     */
    function getNotificationIcon(type) {
        const icons = {
            'info': 'fa-info-circle',
            'warning': 'fa-exclamation-triangle',
            'success': 'fa-check-circle',
            'danger': 'fa-exclamation-circle',
            'primary': 'fa-bell'
        };
        return icons[type] || 'fa-bell';
    }
    
    /**
     * Helper: Format relative time
     */
    function formatRelativeTime(dateStr) {
        const date = new Date(dateStr);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);
        
        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return `${diffMins} minute${diffMins !== 1 ? 's' : ''} ago`;
        if (diffHours < 24) return `${diffHours} hour${diffHours !== 1 ? 's' : ''} ago`;
        if (diffDays < 7) return `${diffDays} day${diffDays !== 1 ? 's' : ''} ago`;
        
        return formatDate(dateStr);
    }
    
    /**
     * Helper: Format date
     */
    function formatDate(dateStr) {
        const date = new Date(dateStr);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
    }
    
    /**
     * Helper: Format datetime
     */
    function formatDateTime(datetimeStr) {
        const date = new Date(datetimeStr);
        const options = { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('en-US', options);
    }
    
    /**
     * Helper: Escape HTML
     */
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, m => map[m]);
    }
    
    /**
     * Show error message
     */
    function showError(message) {
        $('#notificationsList').html(`
            <div class="sn-no-data">
                <i class="fas fa-exclamation-triangle text-danger"></i>
                <p>${escapeHtml(message)}</p>
            </div>
        `);
    }
    
})();

console.log('✅ Notifications.js fully loaded');