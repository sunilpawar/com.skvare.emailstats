<?php

/**
 * EmailStats.GetStats API
 *
 * @param array $params
 *   API parameters.
 * @return array
 *   API result descriptor
 * @see civicrm_api3_create_success
 * @see civicrm_api3_create_error
 * @throws API_Exception
 */
function civicrm_api3_email_stats_get_stats($params) {
  try {
    // Check if refresh is requested
    $forceRefresh = !empty($params['refresh']);

    if ($forceRefresh) {
      // Clear cache to get fresh data
      CRM_Emailstats_BAO_Cache::clear();
    }

    $dashboard = new CRM_Emailstats_Page_Dashboard();

    $result = [
      'stats' => CRM_Emailstats_BAO_Cache::getOrSet('stats_7days',
        [$dashboard, 'getEmailStatistics'],
        CRM_Emailstats_BAO_Settings::getCacheTTL()
      ),
      'queueHealth' => CRM_Emailstats_BAO_Cache::getOrSet('queue_health',
        [$dashboard, 'getQueueHealth'],
        60 // 1 minute cache for real-time data
      ),
      'performance' => CRM_Emailstats_BAO_Cache::getOrSet('performance_metrics',
        [$dashboard, 'getPerformanceMetrics'],
        CRM_Emailstats_BAO_Settings::getCacheTTL()
      ),
      'emailVolume' => CRM_Emailstats_BAO_Cache::getOrSet('email_volume_24h',
        [$dashboard, 'getEmailVolumeData'],
        300 // 5 minute cache
      ),
      'settings' => CRM_Emailstats_BAO_Settings::getAll(),
      'cache_info' => CRM_Emailstats_BAO_Cache::getStats(),
      'timestamp' => date('Y-m-d H:i:s'),
      'from_cache' => !$forceRefresh
    ];

    return civicrm_api3_create_success($result, $params, 'EmailStats', 'GetStats');

  }
  catch (Exception $e) {
    return civicrm_api3_create_error('Failed to get email statistics: ' . $e->getMessage());
  }
}

/**
 * EmailStats.GetStats API specification
 * This is used for documentation and validation
 */
function _civicrm_api3_email_stats_get_stats_spec(&$spec) {
  $spec['refresh'] = [
    'name' => 'refresh',
    'title' => 'Force Refresh',
    'description' => 'Force refresh of cached data',
    'type' => CRM_Utils_Type::T_BOOLEAN,
    'api.default' => FALSE,
  ];
  $spec['period'] = [
    'name' => 'period',
    'title' => 'Statistics Period',
    'description' => 'Period for statistics calculation (days)',
    'type' => CRM_Utils_Type::T_INT,
    'api.default' => 7,
  ];
}

/**
 * EmailStats.GetQueueHealth API
 *
 * @param array $params
 *   API parameters.
 * @return array
 *   API result descriptor
 */
function civicrm_api3_email_stats_get_queue_health($params) {
  try {
    $forceRefresh = !empty($params['refresh']);

    if ($forceRefresh) {
      CRM_Emailstats_BAO_Cache::clear('queue_health');
    }

    $dashboard = new CRM_Emailstats_Page_Dashboard();
    $result = CRM_Emailstats_BAO_Cache::getOrSet('queue_health',
      [$dashboard, 'getQueueHealth'],
      60
    );

    return civicrm_api3_create_success($result, $params, 'EmailStats', 'GetQueueHealth');

  }
  catch (Exception $e) {
    return civicrm_api3_create_error('Failed to get queue health: ' . $e->getMessage());
  }
}

/**
 * EmailStats.GetQueueHealth API specification
 */
function _civicrm_api3_email_stats_get_queue_health_spec(&$spec) {
  $spec['refresh'] = [
    'name' => 'refresh',
    'title' => 'Force Refresh',
    'description' => 'Force refresh of cached data',
    'type' => CRM_Utils_Type::T_BOOLEAN,
    'api.default' => FALSE,
  ];
}

/**
 * EmailStats.ClearCache API
 *
 * @param array $params
 *   API parameters.
 * @return array
 *   API result descriptor
 */
function civicrm_api3_email_stats_clear_cache($params) {
  try {
    $key = !empty($params['key']) ? $params['key'] : NULL;

    if (CRM_Emailstats_BAO_Cache::clear($key)) {
      $message = $key ? "Cache cleared for key: $key" : "All email statistics cache cleared";

      // Log the cache clear action
      if (CRM_Emailstats_BAO_Settings::getValue('debug_mode', FALSE)) {
        Civi::log()->info('EmailStats API: ' . $message . ' by user ' . CRM_Core_Session::getLoggedInContactID());
      }

      return civicrm_api3_create_success([], $params, 'EmailStats', 'ClearCache', $message);
    }
    else {
      return civicrm_api3_create_error('Failed to clear cache');
    }

  }
  catch (Exception $e) {
    return civicrm_api3_create_error('Cache clear error: ' . $e->getMessage());
  }
}

/**
 * EmailStats.ClearCache API specification
 */
function _civicrm_api3_email_stats_clear_cache_spec(&$spec) {
  $spec['key'] = [
    'name' => 'key',
    'title' => 'Cache Key',
    'description' => 'Specific cache key to clear (optional, clears all if not specified)',
    'type' => CRM_Utils_Type::T_STRING,
    'api.required' => FALSE,
  ];
}

/**
 * EmailStats.WarmUpCache API
 *
 * @param array $params
 *   API parameters.
 * @return array
 *   API result descriptor
 */
function civicrm_api3_email_stats_warm_up_cache($params) {
  try {
    $startTime = microtime(TRUE);

    // Clear existing cache first if requested
    if (!empty($params['clear_first'])) {
      CRM_Emailstats_BAO_Cache::clear();
    }

    // Warm up cache
    CRM_Emailstats_BAO_Cache::warmUp();

    $endTime = microtime(TRUE);
    $duration = round(($endTime - $startTime) * 1000, 2); // Convert to milliseconds

    $message = "Cache warmed up successfully in {$duration}ms";

    // Log the warm up action
    if (CRM_Emailstats_BAO_Settings::getValue('debug_mode', FALSE)) {
      Civi::log()->info('EmailStats API: ' . $message . ' by user ' . CRM_Core_Session::getLoggedInContactID());
    }

    $result = [
      'duration_ms' => $duration,
      'cache_keys_warmed' => ['stats_7days', 'queue_health', 'performance_metrics', 'email_volume_24h'],
      'timestamp' => date('Y-m-d H:i:s')
    ];

    return civicrm_api3_create_success($result, $params, 'EmailStats', 'WarmUpCache', $message);

  }
  catch (Exception $e) {
    return civicrm_api3_create_error('Cache warm up error: ' . $e->getMessage());
  }
}

/**
 * EmailStats.WarmUpCache API specification
 */
function _civicrm_api3_email_stats_warm_up_cache_spec(&$spec) {
  $spec['clear_first'] = [
    'name' => 'clear_first',
    'title' => 'Clear Cache First',
    'description' => 'Clear existing cache before warming up',
    'type' => CRM_Utils_Type::T_BOOLEAN,
    'api.default' => FALSE,
  ];
}

/**
 * EmailStats.GetSettings API
 *
 * @param array $params
 *   API parameters.
 * @return array
 *   API result descriptor
 */
function civicrm_api3_email_stats_get_settings($params) {
  try {
    $settings = CRM_Emailstats_BAO_Settings::getAll();

    // Add metadata about settings
    $metadata = [
      'total_settings' => count($settings),
      'timestamp' => date('Y-m-d H:i:s'),
      'extension_version' => '1.0.0', // You can make this dynamic
    ];

    // If specific setting requested
    if (!empty($params['name'])) {
      $settingName = $params['name'];
      if (array_key_exists($settingName, $settings)) {
        $result = [
          'name' => $settingName,
          'value' => $settings[$settingName],
          'metadata' => $metadata
        ];
      }
      else {
        return civicrm_api3_create_error("Setting '{$settingName}' not found");
      }
    }
    else {
      $result = [
        'settings' => $settings,
        'metadata' => $metadata
      ];
    }

    return civicrm_api3_create_success($result, $params, 'EmailStats', 'GetSettings');

  }
  catch (Exception $e) {
    return civicrm_api3_create_error('Failed to get settings: ' . $e->getMessage());
  }
}

/**
 * EmailStats.GetSettings API specification
 */
function _civicrm_api3_email_stats_get_settings_spec(&$spec) {
  $spec['name'] = [
    'name' => 'name',
    'title' => 'Setting Name',
    'description' => 'Get specific setting by name (optional)',
    'type' => CRM_Utils_Type::T_STRING,
    'api.required' => FALSE,
  ];
}

/**
 * EmailStats.UpdateSettings API
 *
 * @param array $params
 *   API parameters.
 * @return array
 *   API result descriptor
 */
function civicrm_api3_email_stats_update_settings($params) {
  try {
    $updated = 0;
    $errors = [];
    $allowedSettings = array_keys(CRM_Emailstats_BAO_Settings::DEFAULT_SETTINGS);

    // Remove API system parameters
    $systemParams = ['version', 'debug', 'sequential', 'options'];
    foreach ($systemParams as $systemParam) {
      unset($params[$systemParam]);
    }

    foreach ($params as $key => $value) {
      $settingKey = 'emailstats_' . $key;

      if (in_array($settingKey, $allowedSettings)) {
        // Validate setting value
        if (_emailstats_validate_setting($key, $value)) {
          if (CRM_Emailstats_BAO_Settings::setValue($key, $value)) {
            $updated++;
          }
          else {
            $errors[] = "Failed to update setting: $key";
          }
        }
        else {
          $errors[] = "Invalid value for setting: $key";
        }
      }
      else {
        $errors[] = "Unknown setting: $key";
      }
    }

    if ($updated > 0) {
      // Clear cache after settings change
      CRM_Emailstats_BAO_Cache::clear();

      // Log settings change
      if (CRM_Emailstats_BAO_Settings::getValue('debug_mode', FALSE)) {
        Civi::log()->info('EmailStats API: Settings updated by user ' . CRM_Core_Session::getLoggedInContactID() . '. Changed: ' . $updated . ' settings.');
      }
    }

    $result = [
      'updated_count' => $updated,
      'errors' => $errors,
      'timestamp' => date('Y-m-d H:i:s')
    ];

    if (!empty($errors)) {
      $message = "$updated setting(s) updated with " . count($errors) . " error(s)";
    }
    else {
      $message = $updated > 0 ? "$updated setting(s) updated successfully" : "No settings were updated";
    }

    return civicrm_api3_create_success($result, $params, 'EmailStats', 'UpdateSettings', $message);

  }
  catch (Exception $e) {
    return civicrm_api3_create_error('Failed to update settings: ' . $e->getMessage());
  }
}

/**
 * EmailStats.UpdateSettings API specification
 */
function _civicrm_api3_email_stats_update_settings_spec(&$spec) {
  $defaults = CRM_Emailstats_BAO_Settings::DEFAULT_SETTINGS;

  foreach ($defaults as $key => $defaultValue) {
    $cleanKey = str_replace('emailstats_', '', $key);
    $spec[$cleanKey] = [
      'name' => $cleanKey,
      'title' => ucwords(str_replace('_', ' ', $cleanKey)),
      'description' => "Setting: $cleanKey",
      'type' => is_numeric($defaultValue) ? CRM_Utils_Type::T_INT : CRM_Utils_Type::T_STRING,
      'api.required' => FALSE,
    ];
  }
}

/**
 * Helper function to validate setting values
 */
function _emailstats_validate_setting($setting, $value) {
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

    case 'dashboard_enabled':
    case 'auto_refresh_enabled':
    case 'email_alerts_enabled':
    case 'debug_mode':
    case 'api_access_enabled':
      return is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false']);

    case 'alert_frequency':
      return in_array($value, ['immediate', 'hourly', 'daily', 'weekly']);

    case 'chart_type':
      return in_array($value, ['line', 'bar', 'area', 'pie']);

    default:
      return TRUE; // Allow other settings through
  }
}

/**
 * EmailStats.create API - Not applicable for this extension
 */
function civicrm_api3_email_stats_create($params) {
  return civicrm_api3_create_error('EmailStats entity does not support create operations. Use specific actions like GetStats, UpdateSettings, etc.');
}

/**
 * EmailStats.get API - Alias for GetStats
 */
function civicrm_api3_email_stats_get($params) {
  return civicrm_api3_email_stats_get_stats($params);
}

/**
 * EmailStats.delete API - Not applicable for this extension
 */
function civicrm_api3_email_stats_delete($params) {
  return civicrm_api3_create_error('EmailStats entity does not support delete operations.');
}