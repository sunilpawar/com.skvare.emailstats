{* Email Statistics Settings Form Template *}
<div class="emailstats-settings-form">
  <div class="crm-submit-buttons">
    {include file="CRM/common/formButtons.tpl" location="top"}
  </div>

  <div class="crm-section">
    <div class="crm-block crm-form-block">

      {* General Settings *}
      <fieldset>
        <legend>{ts}General Settings{/ts}</legend>

        <div class="crm-section">
          <div class="label">{$form.dashboard_enabled.label}</div>
          <div class="content">
            {$form.dashboard_enabled.html}
            <div class="help">{ts}Enable or disable the entire email statistics dashboard{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.auto_refresh_enabled.label}</div>
          <div class="content">
            {$form.auto_refresh_enabled.html}
            <div class="help">{ts}Automatically refresh dashboard data at specified intervals{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.refresh_interval.label} <span class="required">*</span></div>
          <div class="content">
            {$form.refresh_interval.html} {ts}seconds{/ts}
            <div class="help">{ts}How often to refresh the dashboard (5-3600 seconds){/ts}</div>
          </div>
        </div>
      </fieldset>

      {* Performance Settings *}
      <fieldset>
        <legend>{ts}Performance Settings{/ts}</legend>

        <div class="crm-section">
          <div class="label">{$form.max_capacity.label} <span class="required">*</span></div>
          <div class="content">
            {$form.max_capacity.html} {ts}messages{/ts}
            <div class="help">{ts}Maximum email queue capacity for capacity calculations{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.cache_ttl.label} <span class="required">*</span></div>
          <div class="content">
            {$form.cache_ttl.html}
            <div class="help">{ts}How long to cache dashboard data before refreshing{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.stats_period.label}</div>
          <div class="content">
            {$form.stats_period.html}
            <div class="help">{ts}Default time period for statistics calculations{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="content">
            <button type="button" class="test-cache-btn button">
              <i class="crm-i fa-refresh"></i> {ts}Test Cache Performance{/ts}
            </button>
            <div class="help">{ts}Test the cache system and refresh dashboard data{/ts}</div>
          </div>
        </div>
      </fieldset>

      {* Alert Settings *}
      <fieldset>
        <legend>{ts}Alert Settings{/ts}</legend>

        <div class="crm-section">
          <div class="label">{$form.alert_bounce_threshold.label} <span class="required">*</span></div>
          <div class="content">
            {$form.alert_bounce_threshold.html} %
            <div class="help">{ts}Bounce rate percentage that triggers health warnings{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.alert_queue_threshold.label} <span class="required">*</span></div>
          <div class="content">
            {$form.alert_queue_threshold.html} {ts}messages{/ts}
            <div class="help">{ts}Queue size that triggers capacity warnings{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.email_alerts_enabled.label}</div>
          <div class="content">
            {$form.email_alerts_enabled.html}
            <div class="help">{ts}Send email notifications when thresholds are exceeded{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.alert_email_addresses.label}</div>
          <div class="content">
            {$form.alert_email_addresses.html}
            <div class="help">{ts}Email addresses to notify (one per line){/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.alert_frequency.label}</div>
          <div class="content">
            {$form.alert_frequency.html}
            <div class="help">{ts}How frequently to send alert notifications{/ts}</div>
          </div>
        </div>
      </fieldset>

      {* Advanced Settings *}
      <fieldset>
        <legend>{ts}Advanced Settings{/ts}</legend>

        <div class="crm-section">
          <div class="label">{$form.debug_mode.label}</div>
          <div class="content">
            {$form.debug_mode.html}
            <div class="help">{ts}Enable detailed logging for troubleshooting{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.api_access_enabled.label}</div>
          <div class="content">
            {$form.api_access_enabled.html}
            <div class="help">{ts}Allow external access to email statistics via API{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.chart_type.label}</div>
          <div class="content">
            {$form.chart_type.html}
            <div class="help">{ts}Default chart type for data visualization{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.date_format.label}</div>
          <div class="content">
            {$form.date_format.html}
            <div class="help">{ts}Date format for displaying timestamps{/ts}</div>
          </div>
        </div>

        <div class="crm-section">
          <div class="label">{$form.number_format.label}</div>
          <div class="content">
            {$form.number_format.html}
            <div class="help">{ts}Number formatting style for statistics{/ts}</div>
          </div>
        </div>
      </fieldset>

    </div>
  </div>

  <div class="crm-submit-buttons">
    {include file="CRM/common/formButtons.tpl" location="bottom"}
  </div>
</div>

{* JavaScript to enhance form behavior *}
<script type="text/javascript">
  {literal}
  CRM.$(function($) {
    // Show/hide email alert fields based on checkbox
    function toggleEmailAlerts() {
      var enabled = $("#email_alerts_enabled").is(":checked");
      $("#alert_email_addresses, #alert_frequency").closest(".crm-section").toggle(enabled);
    }

    $("#email_alerts_enabled").change(toggleEmailAlerts);
    toggleEmailAlerts(); // Initial state

    // Auto-refresh interval validation
    $("#refresh_interval").on("input", function() {
      var val = parseInt($(this).val());
      if (val < 5 || val > 3600) {
        $(this).addClass("error");
      } else {
        $(this).removeClass("error");
      }
    });

    // Test cache button
    $(".test-cache-btn").click(function() {
      CRM.api3("EmailStats", "getStats", {refresh: 1})
              .done(function(result) {
                CRM.alert("Cache test successful! Statistics refreshed.", "Success", "success");
              })
              .fail(function() {
                CRM.alert("Cache test failed. Please check your settings.", "Error", "error");
              });
    });
  });

  CRM.$(function($) {
    // Add visual feedback for required fields
    $('span.required').parent().prev('.label').addClass('required-field');

    // Add form validation feedback
    $('.emailstats-settings-form input[type="text"], .emailstats-settings-form select').on('change', function() {
      $(this).removeClass('error success');

      // Simple validation feedback
      if ($(this).val() && !$(this).hasClass('error')) {
        $(this).addClass('success');
      }
    });
  });
  {/literal}
</script>

<style>
  {literal}
  .required-field {
    font-weight: bold;
  }
  .success {
    border-color: #5cb85c !important;
  }
  .error {
    border-color: #d9534f !important;
  }
  .emailstats-settings-form .crm-section {
    margin-bottom: 20px;
    border-bottom: 1px solid #f0f0f0;
    padding-bottom: 15px;
  }
  .emailstats-settings-form .crm-section:last-child {
    border-bottom: none;
  }
  .emailstats-settings-form .help {
    font-style: italic;
    color: #666;
    margin-top: 5px;
    font-size: 0.9em;
  }
  .emailstats-settings-form fieldset {
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 20px;
  }
  .emailstats-settings-form legend {
    font-weight: bold;
    padding: 0 10px;
    color: #333;
  }
  .emailstats-settings-form .form-layout-compressed .crm-section {
    margin-bottom: 10px;
  }
  .emailstats-settings-form .required {
    color: #cf3458;
  }
  {/literal}
</style>