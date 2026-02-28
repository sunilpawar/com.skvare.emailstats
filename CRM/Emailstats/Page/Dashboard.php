<?php
use CRM_Emailstats_ExtensionUtil as E;

class CRM_Emailstats_Page_Dashboard extends CRM_Core_Page {

  public function run() {
    CRM_Utils_System::setTitle(ts('Email Statistics Dashboard'));

    // Get email statistics
    $stats = $this->getEmailStatistics();
    $this->assign('stats', $stats);

    // Get queue health data
    $queueHealth = $this->getQueueHealth();
    $this->assign('queueHealth', $queueHealth);

    // Get performance metrics
    $performance = $this->getPerformanceMetrics();
    $this->assign('performance', $performance);

    // Get email volume data
    $emailVolume = $this->getEmailVolumeData();
    $this->assign('emailVolume', $emailVolume);

    // Add CSS and JS
    CRM_Core_Resources::singleton()
      ->addStyleFile('com.skvare.emailstats', 'css/emailstats.css')
      ->addScriptFile('com.skvare.emailstats', 'js/emailstats.js');

    parent::run();
  }

  /**
   * Get email statistics from database
   */
  public function getEmailStatistics() {
    $stats = [];

    // Get total sent emails
    $sql = "SELECT COUNT(*) as total_sent FROM civicrm_mailing_event_delivered 
            WHERE DATE(time_stamp) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stats['total_sent'] = CRM_Core_DAO::singleValueQuery($sql);

    // Get total failed emails
    $sql = "SELECT COUNT(*) as total_failed FROM civicrm_mailing_event_bounce 
            WHERE DATE(time_stamp) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stats['total_failed'] = CRM_Core_DAO::singleValueQuery($sql);

    // Get pending emails
    $sql = "SELECT COUNT(*) as total_pending FROM civicrm_mailing_event_queue q
            LEFT JOIN civicrm_mailing_event_delivered d ON q.id = d.event_queue_id
            LEFT JOIN civicrm_mailing_event_bounce b ON q.id = b.event_queue_id
            WHERE d.id IS NULL AND b.id IS NULL";
    $stats['total_pending'] = CRM_Core_DAO::singleValueQuery($sql);

    // Calculate delivery rate
    $total_attempted = $stats['total_sent'] + $stats['total_failed'];
    $stats['delivery_rate'] = $total_attempted > 0 ? round(($stats['total_sent'] / $total_attempted) * 100, 2) : 0;

    // Calculate failure rate
    $stats['failure_rate'] = $total_attempted > 0 ? round(($stats['total_failed'] / $total_attempted) * 100, 2) : 0;

    return $stats;
  }

  /**
   * Get queue health data
   */
  public function getQueueHealth() {
    $health = [];

    // Get queue status
    $sql = "SELECT 
              COUNT(CASE WHEN d.id IS NOT NULL THEN 1 END) as delivered,
              COUNT(CASE WHEN b.id IS NOT NULL THEN 1 END) as bounced,
              COUNT(CASE WHEN d.id IS NULL AND b.id IS NULL THEN 1 END) as pending,
              COUNT(*) as total
            FROM civicrm_mailing_event_queue q
            LEFT JOIN civicrm_mailing_event_delivered d ON q.id = d.event_queue_id
            LEFT JOIN civicrm_mailing_event_bounce b ON q.id = b.event_queue_id";

    $dao = CRM_Core_DAO::executeQuery($sql);
    if ($dao->fetch()) {
      $health['delivered'] = $dao->delivered;
      $health['bounced'] = $dao->bounced;
      $health['pending'] = $dao->pending;
      $health['total'] = $dao->total;
    }

    // Determine health status
    $bounce_rate = $health['total'] > 0 ? ($health['bounced'] / $health['total']) * 100 : 0;
    if ($bounce_rate < 2) {
      $health['status'] = 'healthy';
      $health['status_text'] = 'System Healthy';
    }
    elseif ($bounce_rate < 5) {
      $health['status'] = 'warning';
      $health['status_text'] = 'System Warning';
    }
    else {
      $health['status'] = 'critical';
      $health['status_text'] = 'System Critical';
    }

    return $health;
  }

  /**
   * Get performance metrics
   */
  public function getPerformanceMetrics() {
    $performance = [];

    // Get average processing time (simulated)
    $performance['avg_processing_time'] = '847ms';

    // Get system capacity (simulated based on queue size)
    $sql = "SELECT COUNT(*) FROM civicrm_mailing_event_queue";
    $queue_size = CRM_Core_DAO::singleValueQuery($sql);
    $max_capacity = 25000; // Assume max capacity
    $performance['capacity_used'] = min(round(($queue_size / $max_capacity) * 100, 1), 100);

    // Get open rate
    $sql = "SELECT 
              COUNT(DISTINCT o.event_queue_id) as opens,
              COUNT(DISTINCT d.event_queue_id) as delivered
            FROM civicrm_mailing_event_delivered d
            LEFT JOIN civicrm_mailing_event_opened o ON d.event_queue_id = o.event_queue_id
            WHERE DATE(d.time_stamp) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";

    $dao = CRM_Core_DAO::executeQuery($sql);
    if ($dao->fetch()) {
      $performance['open_rate'] = $dao->delivered > 0 ? round(($dao->opens / $dao->delivered) * 100, 1) : 0;
    }

    // Get click rate
    $sql = "SELECT 
              COUNT(DISTINCT u.event_queue_id) as clicks,
              COUNT(DISTINCT d.event_queue_id) as delivered
            FROM civicrm_mailing_event_delivered d
            LEFT JOIN civicrm_mailing_event_trackable_url_open u ON d.event_queue_id = u.event_queue_id
            WHERE DATE(d.time_stamp) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";

    $dao = CRM_Core_DAO::executeQuery($sql);
    if ($dao->fetch()) {
      $performance['click_rate'] = $dao->delivered > 0 ? round(($dao->clicks / $dao->delivered) * 100, 1) : 0;
    }

    // Get unsubscribe rate
    $sql = "SELECT 
              COUNT(DISTINCT u.event_queue_id) as unsubscribes,
              COUNT(DISTINCT d.event_queue_id) as delivered
            FROM civicrm_mailing_event_delivered d
            LEFT JOIN civicrm_mailing_event_unsubscribe u ON d.event_queue_id = u.event_queue_id
            WHERE DATE(d.time_stamp) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";

    $dao = CRM_Core_DAO::executeQuery($sql);
    if ($dao->fetch()) {
      $performance['unsubscribe_rate'] = $dao->delivered > 0 ? round(($dao->unsubscribes / $dao->delivered) * 100, 1) : 0;
    }

    return $performance;
  }

  /**
   * Get email volume data for charts
   */
  public function getEmailVolumeData() {
    $volume = [];

    // Get hourly data for last 24 hours
    $sql = "SELECT 
              HOUR(time_stamp) as hour,
              COUNT(*) as count
            FROM civicrm_mailing_event_delivered 
            WHERE time_stamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            GROUP BY HOUR(time_stamp)
            ORDER BY hour";

    $dao = CRM_Core_DAO::executeQuery($sql);
    $hourly_data = [];
    while ($dao->fetch()) {
      $hourly_data[$dao->hour] = $dao->count;
    }

    // Fill missing hours with 0
    for ($i = 0; $i < 24; $i++) {
      $volume['hourly'][] = [
        'hour' => $i,
        'count' => isset($hourly_data[$i]) ? $hourly_data[$i] : 0
      ];
    }

    // Get daily data for last 7 days
    $sql = "SELECT 
              DATE(time_stamp) as date,
              COUNT(*) as count
            FROM civicrm_mailing_event_delivered 
            WHERE time_stamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(time_stamp)
            ORDER BY date";

    $dao = CRM_Core_DAO::executeQuery($sql);
    $volume['daily'] = [];
    while ($dao->fetch()) {
      $volume['daily'][] = [
        'date' => $dao->date,
        'count' => $dao->count
      ];
    }

    return $volume;
  }
}
