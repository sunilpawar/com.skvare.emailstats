<?php

class CRM_Emailstats_BAO_Settings {

  // Default settings
  const DEFAULT_SETTINGS = [
    'emailstats_refresh_interval' => 30,
    'emailstats_max_capacity' => 25000,
    'emailstats_alert_bounce_threshold' => 5.0,
    'emailstats_alert_queue_threshold' => 10000,
    'emailstats_dashboard_enabled' => 1,
    'emailstats_cache_ttl' => 300, // 5 minutes
    'emailstats_auto_refresh_enabled' => 1,
  ];

  /**
   * Get all extension settings
   */
  public static function getAll() {
    $settings = [];
    foreach (self::DEFAULT_SETTINGS as $key => $defaultValue) {
      $settings[str_replace('emailstats_', '', $key)] = self::getValue($key, $defaultValue);
    }
    return $settings;
  }

  /**
   * Get a specific setting value using CiviCRM's setting system
   */
  public static function getValue($name, $default = NULL) {
    // Ensure setting name has prefix
    $settingName = strpos($name, 'emailstats_') === 0 ? $name : 'emailstats_' . $name;

    try {
      return Civi::settings()->get($settingName) ?? $default;
    }
    catch (Exception $e) {
      return $default;
    }
  }

  /**
   * Set a setting value using CiviCRM's setting system
   */
  public static function setValue($name, $value) {
    // Ensure setting name has prefix
    $settingName = strpos($name, 'emailstats_') === 0 ? $name : 'emailstats_' . $name;

    try {
      Civi::settings()->set($settingName, $value);
      return TRUE;
    }
    catch (Exception $e) {
      Civi::log()->error('EmailStats: Failed to set setting ' . $settingName . ': ' . $e->getMessage());
      return FALSE;
    }
  }

  /**
   * Delete a setting using CiviCRM's setting system
   */
  public static function deleteSetting($name) {
    // Ensure setting name has prefix
    $settingName = strpos($name, 'emailstats_') === 0 ? $name : 'emailstats_' . $name;

    try {
      Civi::settings()->revert($settingName);
      return TRUE;
    }
    catch (Exception $e) {
      Civi::log()->error('EmailStats: Failed to delete setting ' . $settingName . ': ' . $e->getMessage());
      return FALSE;
    }
  }

  /**
   * Initialize default settings
   */
  public static function initializeDefaults() {
    foreach (self::DEFAULT_SETTINGS as $key => $value) {
      if (Civi::settings()->get($key) === NULL) {
        Civi::settings()->set($key, $value);
      }
    }
  }

  /**
   * Get refresh interval in seconds
   */
  public static function getRefreshInterval() {
    return (int)self::getValue('refresh_interval', 30);
  }

  /**
   * Get maximum capacity
   */
  public static function getMaxCapacity() {
    return (int)self::getValue('max_capacity', 25000);
  }

  /**
   * Get bounce threshold percentage
   */
  public static function getBounceThreshold() {
    return (float)self::getValue('alert_bounce_threshold', 5.0);
  }

  /**
   * Get queue size threshold
   */
  public static function getQueueThreshold() {
    return (int)self::getValue('alert_queue_threshold', 10000);
  }

  /**
   * Check if dashboard is enabled
   */
  public static function isDashboardEnabled() {
    return (bool)self::getValue('dashboard_enabled', TRUE);
  }

  /**
   * Get cache TTL in seconds
   */
  public static function getCacheTTL() {
    return (int)self::getValue('cache_ttl', 300);
  }
}