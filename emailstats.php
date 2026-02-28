<?php

require_once 'emailstats.civix.php';

use CRM_Emailstats_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function emailstats_civicrm_config(&$config): void {
  _emailstats_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function emailstats_civicrm_install(): void {
  _emailstats_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function emailstats_civicrm_enable(): void {
  _emailstats_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_navigationMenu().
 */
function emailstats_civicrm_navigationMenu(&$menu) {
  _emailstats_civix_insert_navigation_menu($menu, 'Mailings', [
    'label' => E::ts('Email Statistics Dashboard'),
    'name' => 'email_stats_dashboard',
    'url' => 'civicrm/emailstats/dashboard',
    'permission' => 'access CiviMail',
    'operator' => 'OR',
    'separator' => 0,
    'icon' => 'crm-i fa-chart-bar',
  ]);

  _emailstats_civix_insert_navigation_menu($menu, 'Administer/CiviMail', [
    'label' => E::ts('Email Statistics Settings'),
    'name' => 'email_stats_settings',
    'url' => 'civicrm/admin/emailstats',
    'permission' => 'administer CiviCRM',
    'operator' => 'OR',
    'separator' => 0,
    'icon' => 'crm-i fa-cog',
  ]);
  _emailstats_civix_navigationMenu($menu);
}

/**
 * Check for alert conditions and send notifications
 */
function emailstats_check_alerts() {
  // Only check if email alerts are enabled
  if (!CRM_Emailstats_BAO_Settings::getValue('email_alerts_enabled', FALSE)) {
    return;
  }

  $dashboard = new CRM_Emailstats_Page_Dashboard();
  $queueHealth = $dashboard->getQueueHealth();

  $alertsToSend = [];

  // Check bounce rate threshold
  $bounceThreshold = CRM_Emailstats_BAO_Settings::getBounceThreshold();
  if ($queueHealth['bounce_rate'] >= $bounceThreshold) {
    $alertsToSend[] = [
      'type' => 'bounce_rate',
      'message' => E::ts('Bounce rate alert: Current rate is %1% (threshold: %2%)', [
        1 => $queueHealth['bounce_rate'],
        2 => $bounceThreshold
      ]),
      'severity' => $queueHealth['bounce_rate'] >= ($bounceThreshold * 2) ? 'critical' : 'warning'
    ];
  }

  // Check queue size threshold
  $queueThreshold = CRM_Emailstats_BAO_Settings::getQueueThreshold();
  if ($queueHealth['pending'] >= $queueThreshold) {
    $alertsToSend[] = [
      'type' => 'queue_size',
      'message' => E::ts('Queue size alert: %1 messages pending (threshold: %2)', [
        1 => number_format($queueHealth['pending']),
        2 => number_format($queueThreshold)
      ]),
      'severity' => $queueHealth['pending'] >= ($queueThreshold * 2) ? 'critical' : 'warning'
    ];
  }

  // Send alerts if any conditions are met
  if (!empty($alertsToSend)) {
    emailstats_send_alert_emails($alertsToSend, $queueHealth);
  }
}

/**
 * Send alert emails
 */
function emailstats_send_alert_emails($alerts, $queueHealth) {
  $emailAddresses = CRM_Emailstats_BAO_Settings::getValue('alert_email_addresses', '');
  if (empty($emailAddresses)) {
    return;
  }

  $emails = preg_split('/[\r\n,;]+/', $emailAddresses);
  $emails = array_filter(array_map('trim', $emails));

  if (empty($emails)) {
    return;
  }

  // Check alert frequency to avoid spam
  $frequency = CRM_Emailstats_BAO_Settings::getValue('alert_frequency', 'hourly');
  $lastAlertKey = 'last_alert_sent';
  $lastAlert = CRM_Emailstats_BAO_Cache::get($lastAlertKey);

  $frequencySeconds = [
    'immediate' => 0,
    'hourly' => 3600,
    'daily' => 86400,
    'weekly' => 604800
  ];

  $minInterval = $frequencySeconds[$frequency] ?? 3600;

  if ($lastAlert && (time() - $lastAlert) < $minInterval) {
    return; // Too soon to send another alert
  }

  // Prepare email content
  $subject = E::ts('Email Statistics Alert - %1', [1 => CRM_Core_BAO_Domain::getDomain()->name]);

  $criticalAlerts = array_filter($alerts, function ($alert) {
    return $alert['severity'] === 'critical';
  });

  $warningAlerts = array_filter($alerts, function ($alert) {
    return $alert['severity'] === 'warning';
  });

  $messageBody = E::ts('Email Statistics Alert Report') . "\n\n";

  if (!empty($criticalAlerts)) {
    $messageBody .= E::ts('CRITICAL ALERTS:') . "\n";
    foreach ($criticalAlerts as $alert) {
      $messageBody .= "- " . $alert['message'] . "\n";
    }
    $messageBody .= "\n";
  }

  if (!empty($warningAlerts)) {
    $messageBody .= E::ts('WARNING ALERTS:') . "\n";
    foreach ($warningAlerts as $alert) {
      $messageBody .= "- " . $alert['message'] . "\n";
    }
    $messageBody .= "\n";
  }

  $messageBody .= E::ts('Current Queue Status:') . "\n";
  $messageBody .= E::ts('- Total Messages: %1', [1 => number_format($queueHealth['total'])]) . "\n";
  $messageBody .= E::ts('- Delivered: %1', [1 => number_format($queueHealth['delivered'])]) . "\n";
  $messageBody .= E::ts('- Bounced: %1', [1 => number_format($queueHealth['bounced'])]) . "\n";
  $messageBody .= E::ts('- Pending: %1', [1 => number_format($queueHealth['pending'])]) . "\n";
  $messageBody .= E::ts('- Bounce Rate: %1%', [1 => $queueHealth['bounce_rate']]) . "\n\n";

  $messageBody .= E::ts('Dashboard URL: %1', [1 => CRM_Utils_System::url('civicrm/emailstats/dashboard', 'reset=1', TRUE)]) . "\n";
  $messageBody .= E::ts('Settings URL: %1', [1 => CRM_Utils_System::url('civicrm/admin/emailstats/settings', 'reset=1', TRUE)]) . "\n\n";

  $messageBody .= E::ts('This alert was sent at %1', [1 => date('Y-m-d H:i:s')]) . "\n";

  // Send emails
  foreach ($emails as $email) {
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $mailParams = [
        'from' => CRM_Core_BAO_Domain::getNameAndEmail(FALSE, TRUE),
        'toEmail' => $email,
        'subject' => $subject,
        'text' => $messageBody,
      ];

      CRM_Utils_Mail::send($mailParams);
    }
  }

  // Record that we sent alerts
  CRM_Emailstats_BAO_Cache::set($lastAlertKey, time(), 86400); // Cache for 24 hours

  // Log the alert
  Civi::log()->info('EmailStats: Alert emails sent to ' . count($emails) . ' recipients. Alerts: ' . count($alerts));
}