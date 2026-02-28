<?php

class CRM_Emailstats_API_EmailStats {

  /**
   * Get real-time email statistics via API
   */
  public static function getStats($params) {
    $dashboard = new CRM_Emailstats_Page_Dashboard();

    $result = [
      'stats' => $dashboard->getEmailStatistics(),
      'queueHealth' => $dashboard->getQueueHealth(),
      'performance' => $dashboard->getPerformanceMetrics(),
      'emailVolume' => $dashboard->getEmailVolumeData(),
    ];

    return $result;
  }

  /**
   * Get queue health status
   */
  public static function getQueueHealth($params) {
    $dashboard = new CRM_Emailstats_Page_Dashboard();
    return $dashboard->getQueueHealth();
  }
}