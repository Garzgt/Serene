/**
 * Admin Dashboard JavaScript
 * SERENE System - Chart Initialization & AJAX
 * WITH EXTENSIVE DEBUGGING
 */

console.log('════════════════════════════════════════════════');
console.log('🚀 DASHBOARD.JS STARTING...');
console.log('════════════════════════════════════════════════');

$(document).ready(function() {
    
    console.log('📊 Dashboard jQuery ready event fired');
    console.log('🔍 Environment check:');
    console.log('  - jQuery version:', $.fn.jquery);
    console.log('  - Chart.js available:', typeof Chart !== 'undefined');
    console.log('  - Canvas element exists:', $('#concernsStatusChart').length > 0);
    console.log('  - Concerns data defined:', typeof concernsStatusData !== 'undefined');
    
    if (typeof concernsStatusData !== 'undefined') {
        console.log('  - Concerns data:', concernsStatusData);
    }

    // ============================================
    // INITIALIZE CHARTS
    // ============================================
    
    console.log('─────────────────────────────────────────────');
    console.log('📈 Attempting to initialize chart...');
    
    // Check all prerequisites
    const canvasExists = $('#concernsStatusChart').length > 0;
    const dataExists = typeof concernsStatusData !== 'undefined';
    const chartJsLoaded = typeof Chart !== 'undefined';
    
    console.log('Prerequisites check:');
    console.log('  ✓ Canvas element:', canvasExists ? '✅ PASS' : '❌ FAIL');
    console.log('  ✓ Data available:', dataExists ? '✅ PASS' : '❌ FAIL');
    console.log('  ✓ Chart.js loaded:', chartJsLoaded ? '✅ PASS' : '❌ FAIL');
    
    if (canvasExists && dataExists && chartJsLoaded) {
        console.log('✅ All prerequisites met. Initializing chart...');
        try {
            initConcernsStatusChart();
            console.log('✅ Chart initialization completed successfully');
        } catch (error) {
            console.error('❌ Chart initialization failed:', error);
            console.error('Error stack:', error.stack);
        }
    } else {
        console.error('❌ Cannot initialize chart. Missing prerequisites:');
        if (!canvasExists) console.error('  - Canvas element not found');
        if (!dataExists) console.error('  - Concerns data not defined');
        if (!chartJsLoaded) console.error('  - Chart.js library not loaded');
        
        // Retry after delay
        console.log('⏳ Will retry in 1 second...');
        setTimeout(function() {
            console.log('🔄 Retry attempt...');
            if ($('#concernsStatusChart').length && typeof concernsStatusData !== 'undefined' && typeof Chart !== 'undefined') {
                console.log('✅ Prerequisites now available. Initializing chart...');
                initConcernsStatusChart();
            } else {
                console.error('❌ Retry failed. Chart will not render.');
            }
        }, 1000);
    }

    // ============================================
    // CONCERNS STATUS CHART
    // ============================================
    function initConcernsStatusChart() {
        console.log('─────────────────────────────────────────────');
        console.log('🎨 initConcernsStatusChart() called');
        
        const canvas = document.getElementById('concernsStatusChart');
        if (!canvas) {
            console.error('❌ Canvas element not found!');
            return;
        }
        
        console.log('✅ Canvas element found:', canvas);
        
        const ctx = canvas.getContext('2d');
        console.log('✅ Canvas context obtained:', ctx);
        
        // Process data
        console.log('📊 Processing chart data...');
        const labels = concernsStatusData.map(item => item.status);
        const data = concernsStatusData.map(item => item.count);
        
        console.log('  - Labels:', labels);
        console.log('  - Data:', data);
        
        const backgroundColors = labels.map(status => {
            let color;
            switch(status) {
                case 'Pending': color = '#ffc107'; break;
                case 'In Progress': color = '#17a2b8'; break;
                case 'On Hold': color = '#6c757d'; break;
                case 'Resolved': color = '#28a745'; break;
                case 'Closed': color = '#343a40'; break;
                case 'Cancelled': color = '#dc3545'; break;
                default: color = '#800000';
            }
            console.log(`  - Color for "${status}":`, color);
            return color;
        });

        console.log('🎨 Creating Chart.js instance...');
        
        try {
            const chart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Concerns',
                        data: data,
                        backgroundColor: backgroundColors,
                        borderWidth: 3,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    aspectRatio: 1.2,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 12,
                                    family: "'Segoe UI', sans-serif"
                                },
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.8)',
                            padding: 12,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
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
            
            console.log('✅ Chart instance created:', chart);
            console.log('✅ Chart rendered successfully!');
            
        } catch (error) {
            console.error('❌ Error creating Chart instance:', error);
            console.error('Error details:', error.message);
            console.error('Stack trace:', error.stack);
        }
    }

    // ============================================
    // AUTO-REFRESH DASHBOARD (Optional - Every 5 minutes)
    // ============================================
    let autoRefreshEnabled = false; // Set to true if you want auto-refresh

    if (autoRefreshEnabled) {
        console.log('🔄 Auto-refresh enabled (5 min interval)');
        setInterval(function() {
            console.log('🔄 Auto-refreshing dashboard...');
            refreshDashboardStats();
        }, 300000); // 5 minutes
    } else {
        console.log('ℹ️ Auto-refresh disabled');
    }

    // ============================================
    // REFRESH DASHBOARD STATISTICS
    // ============================================
    function refreshDashboardStats() {
        console.log('🔄 Fetching updated dashboard stats...');
        $.ajax({
            url: 'ajax/dashboard_stats.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log('✅ Dashboard stats received:', response);
                if (response.success) {
                    updateDashboardStats(response.data);
                } else {
                    console.error('❌ Response indicates failure:', response);
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Error refreshing dashboard:', error);
                console.error('  - Status:', status);
                console.error('  - XHR:', xhr);
            }
        });
    }

    // ============================================
    // UPDATE DASHBOARD STATS (AJAX Response)
    // ============================================
    function updateDashboardStats(data) {
        console.log('📊 Updating dashboard stats with:', data);
        
        try {
            // Update stat cards
            $('.stat-card-primary .stat-number').text(data.total_users.toLocaleString());
            $('.stat-card-warning .stat-number').text(data.total_incidents.toLocaleString());
            $('.stat-card-info .stat-number').text(data.total_concerns.toLocaleString());
            $('.stat-card-success .stat-number').text(data.total_active_cases.toLocaleString());

            // Update badges if exists
            if (data.pending_concerns > 0) {
                $('.stat-card-info .stat-detail').text(data.pending_concerns + ' Pending');
            }

            console.log('✅ Dashboard stats updated successfully');
        } catch (error) {
            console.error('❌ Error updating stats:', error);
        }
    }

    // ============================================
    // QUICK ACTION BUTTONS
    // ============================================
    $(document).on('click', '.quick-action-btn', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        console.log('🔗 Quick action clicked:', page);
        if (page) {
            $(`.menu-item[data-page="${page}"]`).trigger('click');
            console.log('✅ Menu item triggered');
        } else {
            console.warn('⚠️ No page data attribute found');
        }
    });

    console.log('════════════════════════════════════════════════');
    console.log('✅ DASHBOARD.JS INITIALIZATION COMPLETE');
    console.log('════════════════════════════════════════════════');
});