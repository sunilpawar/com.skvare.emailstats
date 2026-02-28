<?php
// Managed entities for automatic cleanup
return [
  [
    'name' => 'EmailStats:SettingsGroup',
    'entity' => 'OptionGroup',
    'params' => [
      'version' => 3,
      'name' => 'emailstats_settings',
      'title' => ts('Email Statistics Settings'),
      'description' => ts('Settings for the Email Statistics Dashboard extension'),
      'is_reserved' => 1,
      'is_active' => 1,
    ],
  ],
];