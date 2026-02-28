/**
 * Email Statistics Dashboard JavaScript
 * Extension: com.skvare.emailstats
 */

(function($, ts) {
  'use strict';

  var EmailStatsDashboard = {

    // Configuration
    config: {
      refreshInterval: 30000, // 30 seconds
      animationDuration: 300,
      chartColors: {
        primary: '#667eea',
        success: '#10b981',
        warning: '#f59e0b',
        error: '#ef4444',
        info: '#3b82f6'
      }
    },

    // Initialize the dashboard
    init: function() {
      this.bindEvents();
      this.initializeCharts();
      this.startAutoRefresh();
      this.animateCounters();
      console.log('Email Stats Dashboard initialized');
    },

    // Bind event handlers
    bindEvents: function() {
      var self = this;

      // Refresh button click
      $(document).on('click', '.refresh-stats', function(e) {
        e.preventDefault();
        self.refreshStats();
      });

      // Chart period filter buttons
      $(document).on('click', '.period-filter', function(e) {
        e.preventDefault();
        var period = $(this).data('period');
        $('.period-filter').removeClass('active');
        $(this).addClass('active');
        self.updateChartPeriod(period);
      });

      // Real-time toggle
      $(document).on('change', '.realtime-toggle', function() {
        if ($(this).is(':checked')) {
          self.startAutoRefresh();
        } else {
          self.stopAutoRefresh();
        }
      });

      // Export functionality
      $(document).on('click', '.export-data', function(e) {
        e.preventDefault();
        var format = $(this).data('format');
        self.exportData(format);
      });
    },

    // Initialize charts
    initializeCharts: function() {
      this.initVolumeChart();
      this.initPerformanceChart();
    },

    // Initialize email volume chart
    initVolumeChart: function() {
      var canvas = document.getElementById('emailVolumeChart');
      if (!canvas) return;

      var ctx = canvas.getContext('2d');

      // Sample data - in real implementation, this would come from emailVolumeData
      var data = {
        labels: [],
        datasets: [{
          label: 'Emails Sent',
          data: [],
          borderColor: this.config.chartColors.primary,
          backgroundColor: this.config.chartColors.primary + '20',
          borderWidth: 2,
          fill: true,
          tension: 0.4
        }]
      };

      // Generate sample hourly data for last 24 hours
      var now = new Date();
      for (var i = 23; i >= 0; i--) {
        var hour = new Date(now.getTime() - (i * 60 * 60 * 1000));
        data.labels.push(hour.getHours() + ':00');
        data.datasets[0].data.push(Math.floor(Math.random() * 1000) + 100);
      }

      // Create chart using simple canvas drawing (Chart.js alternative)
      this.drawLineChart(ctx, data);
    },

    // Simple line chart drawing function
    drawLineChart: function(ctx, data) {
      var canvas = ctx.canvas;
      var width = canvas.width;
      var height = canvas.height;
      var padding = 40;

      // Clear canvas
      ctx.clearRect(0, 0, width, height);

      // Set styles
      ctx.strokeStyle = this.config.chartColors.primary;
      ctx.lineWidth = 2;
      ctx.fillStyle = this.config.chartColors.primary + '20';

      // Calculate dimensions
      var chartWidth = width - (padding * 2);
      var chartHeight = height - (padding * 2);
      var maxValue = Math.max(...data.datasets[0].data);
      var stepX = chartWidth / (data.labels.length - 1);

      // Draw grid lines
      ctx.strokeStyle = '#e2e8f0';
      ctx.lineWidth = 1;
      for (var i = 0; i <= 5; i++) {
        var y = padding + (chartHeight / 5) * i;
        ctx.beginPath();
        ctx.moveTo(padding, y);
        ctx.lineTo(width - padding, y);
        ctx.stroke();
      }

      // Draw chart line
      ctx.strokeStyle = this.config.chartColors.primary;
      ctx.lineWidth = 3;
      ctx.beginPath();

      data.datasets[0].data.forEach(function(value, index) {
        var x = padding + (stepX * index);
        var y = padding + chartHeight - ((value / maxValue) * chartHeight);

        if (index === 0) {
          ctx.moveTo(x, y);
        } else {
          ctx.lineTo(x, y);
        }
      });

      ctx.stroke();

      // Draw data points
      ctx.fillStyle = this.config.chartColors.primary;
      data.datasets[0].data.forEach(function(value, index) {
        var x = padding + (stepX * index);
        var y = padding + chartHeight - ((value / maxValue) * chartHeight);

        ctx.beginPath();
        ctx.arc(x, y, 4, 0, 2 * Math.PI);
        ctx.fill();
      });

      // Draw labels
      ctx.fillStyle = '#64748b';
      ctx.font = '12px Arial';
      ctx.textAlign = 'center';

      data.labels.forEach(function(label, index) {
        if (index % 4 === 0) { // Show every 4th label
          var x = padding + (stepX * index);
          ctx.fillText(label, x, height - 10);
        }
      });
    },

    // Initialize performance chart
    initPerformanceChart: function() {
      // This would initialize a performance metrics chart
      // For now, we'll just add some visual enhancements
      this.animateProgressBars();
    },

    // Animate progress bars
    animateProgressBars: function() {
      $('.progress-fill').each(function() {
        var $this = $(this);
        var width = $this.css('width');
        $this.css('width', '0');

        setTimeout(function() {
          $this.animate({
            width: width
          }, 800, 'easeOutCubic');
        }, 200);
      });
    },

    // Animate counter numbers
    animateCounters: function() {
      $('.stat-value, .queue-number').each(function() {
        var $this = $(this);
        var text = $this.text().replace(/,/g, '');
        var num = parseInt(text);

        if (isNaN(num)) return;

        $this.text('0');
        $({countNum: 0}).animate({
          countNum: num
        }, {
          duration: 1500,
          easing: 'swing',
          step: function() {
            $this.text(Math.floor(this.countNum).toLocaleString());
          },
          complete: function() {
            $this.text(num.toLocaleString());
          }
        });
      });
    },

    // Refresh statistics
    refreshStats: function() {
      var self = this;

      // Show loading state
      $('.stat-card, .queue-health-section').addClass('loading');

      // Make AJAX call to get updated stats
      CRM.api3('EmailStats', 'getStats', {})
        .done(function(result) {
          if (result.is_error) {
            CRM.alert(ts('Error refreshing statistics'), ts('Error'), 'error');
            return;
          }

          self.updateStatistics(result.values);
          CRM.alert(ts('Statistics updated successfully'), ts('Success'), 'success');
        })
        .fail(function() {
          CRM.alert(ts('Failed to refresh statistics'), ts('Error'), 'error');
        })
        .always(function() {
          $('.stat-card, .queue-health-section').removeClass('loading');
        });
    },

    // Update statistics on the page
    updateStatistics: function(data) {
      // Update stat values
      if (data.stats) {
        this.updateElement('.total-sent .stat-value', data.stats.total_sent);
        this.updateElement('.total-failed .stat-value', data.stats.total_failed);
        this.updateElement('.total-pending .stat-value', data.stats.total_pending);
        this.updateElement('.delivery-rate', data.stats.delivery_rate + '%');
      }

      // Update queue health
      if (data.queueHealth) {
        this.updateElement('.queue-delivered .queue-number', data.queueHealth.delivered);
        this.updateElement('.queue-bounced .queue-number', data.queueHealth.bounced);
        this.updateElement('.queue-pending .queue-number', data.queueHealth.pending);
        this.updateElement('.queue-total .queue-number', data.queueHealth.total);

        // Update health status
        this.updateHealthStatus(data.queueHealth.status, data.queueHealth.status_text);
      }

      // Update performance metrics
      if (data.performance) {
        this.updateElement('.open-rate .metric-value', data.performance.open_rate + '%');
        this.updateElement('.click-rate .metric-value', data.performance.click_rate + '%');
        this.updateElement('.unsubscribe-rate .metric-value', data.performance.unsubscribe_rate + '%');
        this.updateElement('.capacity-used', data.performance.capacity_used + '%');

        // Update capacity meter
        $('.meter-fill').css('width', data.performance.capacity_used + '%');
      }

      // Re-animate updated values
      this.animateCounters();
    },

    // Helper function to update element text
    updateElement: function(selector, value) {
      var $element = $(selector);
      if ($element.length) {
        $element.text(typeof value === 'number' ? value.toLocaleString() : value);
      }
    },

    // Update health status indicator
    updateHealthStatus: function(status, statusText) {
      var $indicator = $('.status-indicator');
      var $text = $('.status-text');

      $indicator.removeClass('status-healthy status-warning status-critical')
        .addClass('status-' + status);
      $text.text(statusText);
    },

    // Start auto-refresh
    startAutoRefresh: function() {
      var self = this;

      if (this.refreshTimer) {
        clearInterval(this.refreshTimer);
      }

      this.refreshTimer = setInterval(function() {
        self.refreshStats();
      }, this.config.refreshInterval);

      console.log('Auto-refresh started');
    },

    // Stop auto-refresh
    stopAutoRefresh: function() {
      if (this.refreshTimer) {
        clearInterval(this.refreshTimer);
        this.refreshTimer = null;
      }

      console.log('Auto-refresh stopped');
    },

    // Update chart period
    updateChartPeriod: function(period) {
      console.log('Updating chart period to:', period);
      // In a real implementation, this would fetch new data and redraw charts

      // For demo, just show a message
      CRM.alert(ts('Chart updated for period: ') + period, ts('Info'), 'info');
    },

    // Export data functionality
    exportData: function(format) {
      console.log('Exporting data in format:', format);

      // In a real implementation, this would generate and download the export
      var exportUrl = CRM.url('civicrm/emailstats/export', {
        format: format,
        reset: 1
      });

      window.open(exportUrl, '_blank');
    },

    // Utility function for responsive chart resizing
    resizeCharts: function() {
      // Redraw charts when window is resized
      setTimeout(function() {
        this.initializeCharts();
      }.bind(this), 250);
    }
  };

  // Initialize when document is ready
  $(document).ready(function() {
    EmailStatsDashboard.init();

    // Handle window resize
    $(window).resize(function() {
      EmailStatsDashboard.resizeCharts();
    });
  });

  // Make dashboard available globally for debugging
  window.EmailStatsDashboard = EmailStatsDashboard;

  // Custom easing function
  $.easing.easeOutCubic = function(x) {
    return 1 - Math.pow(1 - x, 3);
  };

})(CRM.$, CRM.ts('com.skvare.emailstats'));