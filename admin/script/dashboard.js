/**
 * Admin Dashboard JavaScript
 * SERENE System - Chart Initialization & AJAX
 */

$(document).ready(function() {
    
    console.log('📊 Dashboard loaded');

    // ============================================
    // INITIALIZE CHARTS
    // ============================================
    
    // Concerns Status Chart (Doughnut)
    if ($('#concernsStatusChart').length && typeof concernsStatusData !== 'undefined') {
        initConcernsStatusChart();
    }

    // Mental Health Severity Chart (Bar)
    if ($('#mhSeverityChart').length && typeof mhSeverityData !== 'undefined') {
        initMHSeverityChart();
    }

    // ============================================
    // CONCERNS STATUS CHART
    // ============================================
    function initConcernsStatusChart() {
        const ctx = document.getElementById('concernsStatusChart').getContext('2d');
        
        const labels = concernsStatusData.map(item => item.status);
        const data = concernsStatusData.map(item => item.count);
        
        const backgroundColors = labels.map(status => {
            switch(status) {
                case 'Pending': return '#ffc107';
                case 'In Progress': return '#17a2b8';
                case 'Resolved': return '#28a745';
                case 'Closed': return '#6c757d';
                case 'Cancelled': return '#dc3545';
                default: return '#800000';
            }
        });

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Concerns',
                    data: data,
                    backgroundColor: backgroundColors,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    // ============================================
    // MENTAL HEALTH SEVERITY CHART
    // ============================================
    function initMHSeverityChart() {
        const ctx = document.getElementById('mhSeverityChart').getContext('2d');
        
        const labels = mhSeverityData.map(item => item.severity_level);
        const data = mhSeverityData.map(item => item.count);
        
        const backgroundColors = labels.map(severity => {
            switch(severity) {
                case 'Minimal': return '#28a745';
                case 'Mild': return '#5bc0de';
                case 'Moderate': return '#ffc107';
                case 'Moderately Severe': return '#fd7e14';
                case 'Severe': return '#dc3545';
                default: return '#6c757d';
            }
        });

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Number of Students',
                    data: data,
                    backgroundColor: backgroundColors,
                    borderWidth: 0,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Students: ${context.parsed.y}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        },
                        grid: {
                            display: true,
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // ============================================
    // VIEW CRITICAL CASES BUTTON
    // ============================================
    window.viewCriticalCases = function() {
        // Trigger menu click to load mental health page
        $('.menu-item[data-page="mental-health"]').trigger('click');
    };

    // ============================================
    // AUTO-REFRESH DASHBOARD (Optional - Every 5 minutes)
    // ============================================
    let autoRefreshEnabled = false; // Set to true if you want auto-refresh

    if (autoRefreshEnabled) {
        setInterval(function() {
            console.log('🔄 Auto-refreshing dashboard...');
            refreshDashboardStats();
        }, 300000); // 5 minutes
    }

    // ============================================
    // REFRESH DASHBOARD STATISTICS
    // ============================================
    function refreshDashboardStats() {
        $.ajax({
            url: 'ajax/dashboard_stats.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    updateDashboardStats(response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error refreshing dashboard:', error);
            }
        });
    }

    // ============================================
    // UPDATE DASHBOARD STATS (AJAX Response)
    // ============================================
    function updateDashboardStats(data) {
        // Update stat cards
        $('.stat-card-primary .stat-number').text(data.total_users.toLocaleString());
        $('.stat-card-warning .stat-number').text(data.total_incidents.toLocaleString());
        $('.stat-card-info .stat-number').text(data.total_concerns.toLocaleString());
        $('.stat-card-success .stat-number').text(data.total_active_cases.toLocaleString());

        // Update badges if exists
        if (data.pending_concerns > 0) {
            $('.stat-card-info .stat-detail').text(data.pending_concerns + ' Pending');
        }

        console.log('✅ Dashboard stats updated');
    }

    // ============================================
    // QUICK ACTION BUTTONS
    // ============================================
    $(document).on('click', '.quick-action-btn', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page) {
            $(`.menu-item[data-page="${page}"]`).trigger('click');
        }
    });

    console.log('✅ Dashboard script initialized');
});