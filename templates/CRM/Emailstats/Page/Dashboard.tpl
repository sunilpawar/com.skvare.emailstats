<div class="emailstats-dashboard">
    <div class="crm-submit-buttons">
        <a href="{crmURL p='civicrm/mailing' q='reset=1'}" class="button">
            <span><i class="crm-i fa-arrow-left"></i> {ts}Back to Mailings{/ts}</span>
        </a>
    </div>

    <div class="header">
        <h1><i class="crm-i fa-chart-bar"></i> {ts}Email Statistics Dashboard{/ts}</h1>
        <p>{ts}Real-time monitoring of email delivery performance and queue statistics{/ts}</p>
    </div>

    <!-- Queue Health Section -->
    <div class="queue-health-section">
        <div class="chart-title">
            <i class="crm-i fa-heartbeat"></i> {ts}Queue Health Overview{/ts}
            <div class="health-status">
                <div class="status-indicator status-{$queueHealth.status}"></div>
                <span class="status-text">{$queueHealth.status_text}</span>
            </div>
        </div>
        <div class="queue-items">
            <div class="queue-item">
                <div class="queue-number" style="color: #10b981;">{$queueHealth.delivered|number_format}</div>
                <div class="queue-label">{ts}Total Delivered{/ts}</div>
            </div>
            <div class="queue-item">
                <div class="queue-number" style="color: #ef4444;">{$queueHealth.bounced|number_format}</div>
                <div class="queue-label">{ts}Failed Deliveries{/ts}</div>
            </div>
            <div class="queue-item">
                <div class="queue-number" style="color: #f59e0b;">{$queueHealth.pending|number_format}</div>
                <div class="queue-label">{ts}Pending in Queue{/ts}</div>
            </div>
            <div class="queue-item">
                <div class="queue-number" style="color: #3b82f6;">{$queueHealth.total|number_format}</div>
                <div class="queue-label">{ts}Total Messages{/ts}</div>
            </div>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{ts}Messages Sent{/ts}</div>
                <div class="stat-icon icon-sent"><i class="crm-i fa-paper-plane"></i></div>
            </div>
            <div class="stat-value">{$stats.total_sent|number_format}</div>
            <div class="stat-subtitle">{$stats.delivery_rate}% {ts}delivery rate{/ts}</div>
            <div class="progress-bar">
                <div class="progress-fill progress-success" style="width: {$stats.delivery_rate}%"></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{ts}Failed Messages{/ts}</div>
                <div class="stat-icon icon-failed"><i class="crm-i fa-exclamation-triangle"></i></div>
            </div>
            <div class="stat-value">{$stats.total_failed|number_format}</div>
            <div class="stat-subtitle">{$stats.failure_rate}% {ts}failure rate{/ts}</div>
            <div class="progress-bar">
                <div class="progress-fill progress-error" style="width: {$stats.failure_rate}%"></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{ts}Pending Queue{/ts}</div>
                <div class="stat-icon icon-pending"><i class="crm-i fa-clock-o"></i></div>
            </div>
            <div class="stat-value">{$stats.total_pending|number_format}</div>
            <div class="stat-subtitle">{ts}awaiting processing{/ts}</div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{ts}System Capacity{/ts}</div>
                <div class="stat-icon icon-capacity"><i class="crm-i fa-tachometer"></i></div>
            </div>
            <div class="stat-value">{$performance.capacity_used}%</div>
            <div class="stat-subtitle">{ts}current utilization{/ts}</div>
            <div class="capacity-meter">
                <div class="meter">
                    <div class="meter-fill" style="width: {$performance.capacity_used}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Metrics -->
    <div class="chart-section">
        <div class="chart-card">
            <div class="chart-title">
                <i class="crm-i fa-line-chart"></i> {ts}Email Volume - Last 7 Days{/ts}
            </div>
            <div class="chart-placeholder" id="volumeChart">
                <canvas id="emailVolumeChart" width="400" height="200"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-title">
                <i class="crm-i fa-pie-chart"></i> {ts}Delivery Statistics{/ts}
            </div>
            <div style="padding: 20px 0;">
                <div class="metric-row">
                    <span class="metric-label">{ts}Open Rate{/ts}</span>
                    <span class="metric-value">{$performance.open_rate}%</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">{ts}Click Rate{/ts}</span>
                    <span class="metric-value">{$performance.click_rate}%</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">{ts}Unsubscribe Rate{/ts}</span>
                    <span class="metric-value">{$performance.unsubscribe_rate}%</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">{ts}Avg Processing Time{/ts}</span>
                    <span class="metric-value">{$performance.avg_processing_time}</span>
                </div>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript">
    {literal}
    // Pass data to JavaScript
    var emailVolumeData = {/literal}{$emailVolume|@json_encode}{literal};
    var statsData = {/literal}{$stats|@json_encode}{literal};
    {/literal}
</script>