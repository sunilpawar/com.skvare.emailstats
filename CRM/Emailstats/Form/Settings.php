<?php
/**
 * ====================
 * CRM/Emailstats/Form/Settings.php
 * Complete Settings Form for Email Statistics Extension
 * ====================
 */

use CRM_Emailstats_ExtensionUtil as E;

class CRM_Emailstats_Form_Settings extends CRM_Core_Form {

  /**
   * Build the form object
   */
  public function buildQuickForm() {
    // Set page title
    $this->setTitle(E::ts('Email Statistics Dashboard Settings'));

    // Add form description

    // Build form sections
    $this->buildGeneralSettings();
    $this->buildPerformanceSettings();
    $this->buildAlertSettings();
    $this->buildAdvancedSettings();
    $this->addButtons([
      [
        'type' => 'submit',
        'name' => E::ts('Save Settings'),
        'isDefault' => TRUE,
        'icon' => 'fa-save',
      ],
      [
        'type' => 'cancel',
        'name' => E::ts('Cancel'),
        'icon' => 'fa-times',
      ],
      [
        'type' => 'refresh',
        'name' => E::ts('Reset to Defaults'),
        'icon' => 'fa-refresh',
        'js' => [
          'onclick' => 'return confirm("' . E::ts('Are you sure you want to reset all settings to defaults?') . '");'
        ],
      ],
    ]);
    $this->assign('elementNames', $this->getRenderableElementNames());

    parent::buildQuickForm();
  }

  /**
   * Build general settings section
   */
  private function buildGeneralSettings() {
    // Dashboard enabled/disabled
    $this->add('checkbox', 'dashboard_enabled',
      E::ts('Enable Dashboard'),
      [],
      FALSE,
      ['class' => 'crm-form-checkbox']
    );

    // Auto refresh enabled
    $this->add('checkbox', 'auto_refresh_enabled',
      E::ts('Enable Auto Refresh'),
      [],
      FALSE,
      ['class' => 'crm-form-checkbox']
    );

    // Refresh interval
    $this->add('text', 'refresh_interval',
      E::ts('Auto Refresh Interval'),
      [
        'class' => 'crm-form-text',
        'placeholder' => '30',
        'size' => 10
      ],
      TRUE
    );

    // Add validation rules
    $this->addRule('refresh_interval',
      E::ts('Refresh interval must be a number between 5 and 3600 seconds'),
      'rangelength', [1, 4]
    );
  }

  /**
   * Build performance settings section
   */
  private function buildPerformanceSettings() {
    // Maximum queue capacity
    $this->add('text', 'max_capacity',
      E::ts('Maximum Queue Capacity'),
      [
        'class' => 'crm-form-text',
        'placeholder' => '25000',
        'size' => 10
      ],
      TRUE
    );

    // Cache TTL
    $this->add('select', 'cache_ttl',
      E::ts('Cache Duration'),
      $this->getCacheTTLOptions(),
      TRUE,
      ['class' => 'crm-form-select']
    );

    // Statistics calculation period
    $this->add('select', 'stats_period',
      E::ts('Statistics Period'),
      $this->getStatsPeriodOptions(),
      FALSE,
      ['class' => 'crm-form-select']
    );

    // Add validation
    $this->addRule('max_capacity',
      E::ts('Maximum capacity must be a positive number'),
      'positiveInteger'
    );
  }

  /**
   * Build alert settings section
   */
  private function buildAlertSettings() {
    // Bounce rate threshold
    $this->add('text', 'alert_bounce_threshold',
      E::ts('Bounce Rate Alert Threshold'),
      [
        'class' => 'crm-form-text',
        'placeholder' => '5.0',
        'size' => 10
      ],
      TRUE
    );

    // Queue size threshold
    $this->add('text', 'alert_queue_threshold',
      E::ts('Queue Size Alert Threshold'),
      [
        'class' => 'crm-form-text',
        'placeholder' => '10000',
        'size' => 10
      ],
      TRUE
    );

    // Enable email alerts
    $this->add('checkbox', 'email_alerts_enabled',
      E::ts('Send Email Alerts'),
      [],
      FALSE,
      ['class' => 'crm-form-checkbox']
    );

    // Alert email addresses
    $this->add('textarea', 'alert_email_addresses',
      E::ts('Alert Email Addresses'),
      [
        'class' => 'crm-form-textarea',
        'rows' => 3,
        'cols' => 50,
        'placeholder' => 'admin@example.com' . "\n" . 'alerts@example.com'
      ],
      FALSE
    );

    // Alert frequency
    $this->add('select', 'alert_frequency',
      E::ts('Alert Frequency'),
      $this->getAlertFrequencyOptions(),
      FALSE,
      ['class' => 'crm-form-select']
    );

    // Add validation
    $this->addRule('alert_bounce_threshold',
      E::ts('Bounce threshold must be between 0 and 100'),
      'numeric'
    );
    $this->addRule('alert_queue_threshold',
      E::ts('Queue threshold must be a positive number'),
      'positiveInteger'
    );
  }

  /**
   * Build advanced settings section
   */
  private function buildAdvancedSettings() {
    // Debug mode
    $this->add('checkbox', 'debug_mode',
      E::ts('Enable Debug Logging'),
      [],
      FALSE,
      ['class' => 'crm-form-checkbox']
    );

    // API access
    $this->add('checkbox', 'api_access_enabled',
      E::ts('Enable API Access'),
      [],
      FALSE,
      ['class' => 'crm-form-checkbox']
    );

    // Chart type preference
    $this->add('select', 'chart_type',
      E::ts('Default Chart Type'),
      $this->getChartTypeOptions(),
      FALSE,
      ['class' => 'crm-form-select']
    );

    // Date format
    $this->add('select', 'date_format',
      E::ts('Date Format'),
      $this->getDateFormatOptions(),
      FALSE,
      ['class' => 'crm-form-select']
    );

    // Number format
    $this->add('select', 'number_format',
      E::ts('Number Format'),
      $this->getNumberFormatOptions(),
      FALSE,
      ['class' => 'crm-form-select']
    );
  }

  /**
   * Set default values for form elements
   */
  public function setDefaultValues() {
    $defaults = [];

    // Get current settings from CiviCRM settings
    $settings = CRM_Emailstats_BAO_Settings::getAll();

    foreach ($settings as $key => $value) {
      $defaults[$key] = $value;
    }

    // Set default values for new settings that might not exist
    $defaultMappings = [
      'dashboard_enabled' => 1,
      'auto_refresh_enabled' => 1,
      'refresh_interval' => 30,
      'max_capacity' => 25000,
      'cache_ttl' => 300,
      'stats_period' => 7,
      'alert_bounce_threshold' => 5.0,
      'alert_queue_threshold' => 10000,
      'email_alerts_enabled' => 0,
      'alert_email_addresses' => '',
      'alert_frequency' => 'hourly',
      'debug_mode' => 0,
      'api_access_enabled' => 1,
      'chart_type' => 'line',
      'date_format' => 'Y-m-d H:i:s',
      'number_format' => 'en_US'
    ];

    foreach ($defaultMappings as $key => $defaultValue) {
      if (!isset($defaults[$key])) {
        $defaults[$key] = $defaultValue;
      }
    }

    return $defaults;
  }

  /**
   * Process form submission
   */
  public function postProcess() {
    $values = $this->exportValues();

    // Handle reset to defaults
    if ($this->_submitValues['_qf_Settings_refresh']) {
      $this->resetToDefaults();
      return;
    }

    // Define all settings that can be saved
    $settingsToSave = [
      'dashboard_enabled',
      'auto_refresh_enabled',
      'refresh_interval',
      'max_capacity',
      'cache_ttl',
      'stats_period',
      'alert_bounce_threshold',
      'alert_queue_threshold',
      'email_alerts_enabled',
      'alert_email_addresses',
      'alert_frequency',
      'debug_mode',
      'api_access_enabled',
      'chart_type',
      'date_format',
      'number_format'
    ];

    $saved = 0;
    $errors = [];

    foreach ($settingsToSave as $setting) {
      if (array_key_exists($setting, $values)) {
        // Special handling for checkbox values
        if (in_array($setting, ['dashboard_enabled', 'auto_refresh_enabled', 'email_alerts_enabled', 'debug_mode', 'api_access_enabled'])) {
          $value = !empty($values[$setting]) ? 1 : 0;
        } else {
          $value = $values[$setting];
        }

        // Validate and save
        if ($this->validateSetting($setting, $value)) {
          if (CRM_Emailstats_BAO_Settings::setValue($setting, $value)) {
            $saved++;
          } else {
            $errors[] = E::ts('Failed to save setting: %1', [1 => $setting]);
          }
        }
      }
    }

    // Clear cache after settings change
    CRM_Emailstats_BAO_Cache::clear();

    // Log settings change
    if ($saved > 0) {
      Civi::log()->info('EmailStats: Settings updated by user ' . CRM_Core_Session::getLoggedInContactID() . '. Changed: ' . $saved . ' settings.');
    }

    // Show appropriate message
    if (!empty($errors)) {
      foreach ($errors as $error) {
        CRM_Core_Session::setStatus($error, E::ts('Error'), 'error');
      }
    }

    if ($saved > 0) {
      CRM_Core_Session::setStatus(
        E::ts('Settings saved successfully. %1 setting(s) updated.', [1 => $saved]),
        E::ts('Settings Saved'),
        'success'
      );

      // Warm up cache with new settings
      CRM_Emailstats_BAO_Cache::warmUp();

    } elseif (empty($errors)) {
      CRM_Core_Session::setStatus(
        E::ts('No settings were changed.'),
        E::ts('No Changes'),
        'info'
      );
    }

    parent::postProcess();
  }

  /**
   * Add custom validation for the form
   */
  public function validate() {
    $errors = parent::validate();
    $values = $this->exportValues();

    // Validate refresh interval
    if (!empty($values['refresh_interval'])) {
      $interval = (int) $values['refresh_interval'];
      if ($interval < 5 || $interval > 3600) {
        $errors['refresh_interval'] = E::ts('Refresh interval must be between 5 and 3600 seconds.');
      }
    }

    // Validate bounce threshold
    if (!empty($values['alert_bounce_threshold'])) {
      $threshold = (float) $values['alert_bounce_threshold'];
      if ($threshold < 0 || $threshold > 100) {
        $errors['alert_bounce_threshold'] = E::ts('Bounce threshold must be between 0 and 100 percent.');
      }
    }

    // Validate cache TTL
    if (!empty($values['cache_ttl'])) {
      $ttl = (int) $values['cache_ttl'];
      if ($ttl < 60 || $ttl > 86400) {
        $errors['cache_ttl'] = E::ts('Cache duration must be between 60 and 86400 seconds.');
      }
    }

    // Validate email addresses if alerts are enabled
    if (!empty($values['email_alerts_enabled']) && !empty($values['alert_email_addresses'])) {
      $emails = preg_split('/[\r\n,;]+/', $values['alert_email_addresses']);
      foreach ($emails as $email) {
        $email = trim($email);
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
          $errors['alert_email_addresses'] = E::ts('Please enter valid email addresses.');
          break;
        }
      }
    }

    return $errors;
  }

  /**
   * Validate individual setting
   */
  private function validateSetting($setting, $value) {
    switch ($setting) {
      case 'refresh_interval':
        return is_numeric($value) && $value >= 5 && $value <= 3600;

      case 'max_capacity':
        return is_numeric($value) && $value > 0;

      case 'alert_bounce_threshold':
        return is_numeric($value) && $value >= 0 && $value <= 100;

      case 'alert_queue_threshold':
        return is_numeric($value) && $value > 0;

      case 'cache_ttl':
        return is_numeric($value) && $value >= 60 && $value <= 86400;

      default:
        return TRUE;
    }
  }

  /**
   * Reset all settings to defaults
   */
  private function resetToDefaults() {
    $defaults = CRM_Emailstats_BAO_Settings::DEFAULT_SETTINGS;
    $reset = 0;

    foreach ($defaults as $key => $value) {
      $settingKey = str_replace('emailstats_', '', $key);
      if (CRM_Emailstats_BAO_Settings::setValue($settingKey, $value)) {
        $reset++;
      }
    }

    // Clear cache
    CRM_Emailstats_BAO_Cache::clear();

    CRM_Core_Session::setStatus(
      E::ts('All settings have been reset to defaults. %1 setting(s) reset.', [1 => $reset]),
      E::ts('Settings Reset'),
      'success'
    );
  }

  /**
   * Get cache TTL options
   */
  private function getCacheTTLOptions() {
    return [
      60 => E::ts('1 minute'),
      300 => E::ts('5 minutes'),
      600 => E::ts('10 minutes'),
      900 => E::ts('15 minutes'),
      1800 => E::ts('30 minutes'),
      3600 => E::ts('1 hour'),
      7200 => E::ts('2 hours'),
      14400 => E::ts('4 hours'),
      28800 => E::ts('8 hours'),
      86400 => E::ts('24 hours'),
    ];
  }

  /**
   * Get statistics period options
   */
  private function getStatsPeriodOptions() {
    return [
      1 => E::ts('Last 24 hours'),
      3 => E::ts('Last 3 days'),
      7 => E::ts('Last 7 days'),
      14 => E::ts('Last 14 days'),
      30 => E::ts('Last 30 days'),
      90 => E::ts('Last 90 days'),
    ];
  }

  /**
   * Get alert frequency options
   */
  private function getAlertFrequencyOptions() {
    return [
      'immediate' => E::ts('Immediate'),
      'hourly' => E::ts('Hourly'),
      'daily' => E::ts('Daily'),
      'weekly' => E::ts('Weekly'),
    ];
  }

  /**
   * Get chart type options
   */
  private function getChartTypeOptions() {
    return [
      'line' => E::ts('Line Chart'),
      'bar' => E::ts('Bar Chart'),
      'area' => E::ts('Area Chart'),
      'pie' => E::ts('Pie Chart'),
    ];
  }

  /**
   * Get date format options
   */
  private function getDateFormatOptions() {
    return [
      'Y-m-d H:i:s' => E::ts('YYYY-MM-DD HH:MM:SS'),
      'Y-m-d' => E::ts('YYYY-MM-DD'),
      'm/d/Y' => E::ts('MM/DD/YYYY'),
      'd/m/Y' => E::ts('DD/MM/YYYY'),
      'M j, Y' => E::ts('Month DD, YYYY'),
    ];
  }

  /**
   * Get number format options
   */
  private function getNumberFormatOptions() {
    return [
      'en_US' => E::ts('US (1,234.56)'),
      'en_EU' => E::ts('European (1.234,56)'),
      'en_IN' => E::ts('Indian (1,23,456.78)'),
      'none' => E::ts('No formatting'),
    ];
  }

  /**
   * Get renderable element names for template
   */
  public function getRenderableElementNames() {
    $elementNames = [];
    foreach ($this->_elements as $element) {
      $label = $element->getLabel();
      if (!empty($label)) {
        $elementNames[] = $element->getName();
      }
    }
    return $elementNames;
  }

}