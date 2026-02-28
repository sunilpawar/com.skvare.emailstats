<?php

class CRM_Emailstats_BAO_Cache {

  // Cache group for this extension
  const CACHE_GROUP = 'emailstats';

  // Cache key prefixes
  const CACHE_PREFIX = 'emailstats_';

  /**
   * Get cached data using CiviCRM cache
   */
  public static function get($key) {
    $cacheKey = self::CACHE_PREFIX . $key;

    try {
      $cache = Civi::cache(self::CACHE_GROUP);
      $data = $cache->get($cacheKey);

      if ($data !== NULL) {
        Civi::log()->debug('EmailStats: Cache hit for key: ' . $cacheKey);
        return $data;
      }

      Civi::log()->debug('EmailStats: Cache miss for key: ' . $cacheKey);
      return NULL;
    }
    catch (Exception $e) {
      Civi::log()->error('EmailStats: Cache get error for key ' . $cacheKey . ': ' . $e->getMessage());
      return NULL;
    }
  }

  /**
   * Set cached data using CiviCRM cache
   */
  public static function set($key, $data, $ttl = NULL) {
    $cacheKey = self::CACHE_PREFIX . $key;

    if ($ttl === NULL) {
      $ttl = CRM_Emailstats_BAO_Settings::getCacheTTL();
    }

    try {
      $cache = Civi::cache(self::CACHE_GROUP);
      $cache->set($cacheKey, $data, $ttl);

      Civi::log()->debug('EmailStats: Cached data for key: ' . $cacheKey . ' with TTL: ' . $ttl);
      return TRUE;
    }
    catch (Exception $e) {
      Civi::log()->error('EmailStats: Cache set error for key ' . $cacheKey . ': ' . $e->getMessage());
      return FALSE;
    }
  }

  /**
   * Clear cached data
   */
  public static function clear($key = NULL) {
    try {
      $cache = Civi::cache(self::CACHE_GROUP);

      if ($key) {
        $cacheKey = self::CACHE_PREFIX . $key;
        $cache->delete($cacheKey);
        Civi::log()->debug('EmailStats: Cleared cache for key: ' . $cacheKey);
      }
      else {
        // Clear all extension cache
        $cache->flush();
        Civi::log()->debug('EmailStats: Cleared all cache for group: ' . self::CACHE_GROUP);
      }

      return TRUE;
    }
    catch (Exception $e) {
      Civi::log()->error('EmailStats: Cache clear error: ' . $e->getMessage());
      return FALSE;
    }
  }

  /**
   * Get or set cached data with callback
   */
  public static function getOrSet($key, $callback, $ttl = NULL) {
    $data = self::get($key);

    if ($data === NULL) {
      $data = call_user_func($callback);
      if ($data !== NULL) {
        self::set($key, $data, $ttl);
      }
    }

    return $data;
  }

  /**
   * Get cache statistics
   */
  public static function getStats() {
    try {
      $cache = Civi::cache(self::CACHE_GROUP);

      // Note: Not all cache backends support statistics
      // This is a basic implementation
      return [
        'group' => self::CACHE_GROUP,
        'prefix' => self::CACHE_PREFIX,
        'backend' => get_class($cache),
        'status' => 'active'
      ];
    }
    catch (Exception $e) {
      return [
        'group' => self::CACHE_GROUP,
        'status' => 'error',
        'error' => $e->getMessage()
      ];
    }
  }

  /**
   * Warm up cache with common queries
   */
  public static function warmUp() {
    $dashboard = new CRM_Emailstats_Page_Dashboard();

    // Pre-cache common statistics
    self::getOrSet('stats_7days', function () use ($dashboard) {
      return $dashboard->getEmailStatistics();
    });

    self::getOrSet('queue_health', function () use ($dashboard) {
      return $dashboard->getQueueHealth();
    });

    self::getOrSet('performance_metrics', function () use ($dashboard) {
      return $dashboard->getPerformanceMetrics();
    });

    Civi::log()->info('EmailStats: Cache warmed up successfully');
  }
}