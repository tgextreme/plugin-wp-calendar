<?php
/**
 * Uninstall script for WP Calendar Manager
 * 
 * This file is called when the plugin is uninstalled (deleted) from WordPress.
 * It removes all plugin data including database tables and options.
 */

// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load WordPress database class
global $wpdb;

// Define table names
$table_prefix = $wpdb->prefix . 'wcm_';
$tables = array(
    $table_prefix . 'event_reminders',
    $table_prefix . 'event_participants', 
    $table_prefix . 'calendar_permissions',
    $table_prefix . 'events',
    $table_prefix . 'group_members',
    $table_prefix . 'user_groups',
    $table_prefix . 'calendars'
);

// Drop all plugin tables
foreach ($tables as $table) {
    // Sanitize table name (only allow alphanumeric and underscore)
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if (!empty($table)) {
        $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
    }
}

// Remove options
$options_to_delete = array(
    'wp_calendar_manager_db_version',
    'wcm_default_view',
    'wcm_time_format', 
    'wcm_week_starts',
    'wcm_public_events'
);

foreach ($options_to_delete as $option) {
    delete_option($option);
}

// Remove capabilities from all roles
$roles = wp_roles();
$capabilities = array(
    'manage_calendars',
    'edit_all_calendars', 
    'delete_calendars',
    'manage_calendar_events'
);

foreach ($roles->roles as $role_name => $role_info) {
    $role = get_role($role_name);
    if ($role) {
        foreach ($capabilities as $cap) {
            $role->remove_cap($cap);
        }
    }
}

// Clear any cached data
wp_cache_flush();