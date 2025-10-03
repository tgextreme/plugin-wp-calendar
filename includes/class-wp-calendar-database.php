<?php

/**
 * Database management class for WP Calendar Manager
 * 
 * Handles table creation, upgrades and database operations
 * Uses WordPress database conventions and global $wpdb
 */
class WP_Calendar_Database {
    
    private $wpdb;
    private $table_prefix;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_prefix = $wpdb->prefix . 'wcm_';
    }
    
    /**
     * Create all plugin tables
     */
    public function create_tables() {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        $charset_collate = $this->wpdb->get_charset_collate();
        
        // Create calendars table
        $sql = "CREATE TABLE {$this->table_prefix}calendars (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            description text,
            color varchar(7) DEFAULT '#007bff',
            owner_id bigint(20) unsigned NOT NULL,
            is_default tinyint(1) DEFAULT 0,
            is_public tinyint(1) DEFAULT 0,
            timezone varchar(50) DEFAULT 'UTC',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            is_active tinyint(1) DEFAULT 1,
            PRIMARY KEY (id),
            FOREIGN KEY (owner_id) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE,
            INDEX idx_owner (owner_id),
            INDEX idx_active (is_active)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create events table
        $sql = "CREATE TABLE {$this->table_prefix}events (
            id int(11) NOT NULL AUTO_INCREMENT,
            calendar_id int(11) NOT NULL,
            title varchar(200) NOT NULL,
            description text,
            start_datetime datetime NOT NULL,
            end_datetime datetime,
            is_all_day tinyint(1) DEFAULT 0,
            location varchar(255),
            created_by bigint(20) unsigned NOT NULL,
            updated_by bigint(20) unsigned,
            recurrence_rule varchar(500),
            parent_event_id int(11),
            status enum('confirmed', 'tentative', 'cancelled') DEFAULT 'confirmed',
            priority enum('low', 'normal', 'high') DEFAULT 'normal',
            visibility enum('public', 'private', 'confidential') DEFAULT 'public',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (calendar_id) REFERENCES {$this->table_prefix}calendars(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE,
            FOREIGN KEY (updated_by) REFERENCES {$this->wpdb->users}(ID) ON DELETE SET NULL,
            FOREIGN KEY (parent_event_id) REFERENCES {$this->table_prefix}events(id) ON DELETE CASCADE,
            INDEX idx_calendar_datetime (calendar_id, start_datetime),
            INDEX idx_datetime_range (start_datetime, end_datetime)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create user groups table (for organizing calendars)
        $sql = "CREATE TABLE {$this->table_prefix}user_groups (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            description text,
            color varchar(7) DEFAULT '#007bff',
            created_by bigint(20) unsigned NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            is_active tinyint(1) DEFAULT 1,
            PRIMARY KEY (id),
            FOREIGN KEY (created_by) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create group members table
        $sql = "CREATE TABLE {$this->table_prefix}group_members (
            id int(11) NOT NULL AUTO_INCREMENT,
            group_id int(11) NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            role enum('admin', 'moderator', 'member') DEFAULT 'member',
            joined_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (group_id) REFERENCES {$this->table_prefix}user_groups(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE,
            UNIQUE KEY unique_group_user (group_id, user_id)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create calendar permissions table
        $sql = "CREATE TABLE {$this->table_prefix}calendar_permissions (
            id int(11) NOT NULL AUTO_INCREMENT,
            calendar_id int(11) NOT NULL,
            user_id bigint(20) unsigned,
            group_id int(11),
            permission_level enum('read', 'write', 'admin') DEFAULT 'read',
            granted_by bigint(20) unsigned NOT NULL,
            granted_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (calendar_id) REFERENCES {$this->table_prefix}calendars(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE,
            FOREIGN KEY (group_id) REFERENCES {$this->table_prefix}user_groups(id) ON DELETE CASCADE,
            FOREIGN KEY (granted_by) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE,
            UNIQUE KEY unique_calendar_permission (calendar_id, user_id, group_id)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create event participants table
        $sql = "CREATE TABLE {$this->table_prefix}event_participants (
            id int(11) NOT NULL AUTO_INCREMENT,
            event_id int(11) NOT NULL,
            user_id bigint(20) unsigned,
            group_id int(11),
            status enum('pending', 'accepted', 'declined', 'tentative') DEFAULT 'pending',
            response_datetime datetime NULL,
            added_by bigint(20) unsigned NOT NULL,
            added_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (event_id) REFERENCES {$this->table_prefix}events(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE,
            FOREIGN KEY (group_id) REFERENCES {$this->table_prefix}user_groups(id) ON DELETE CASCADE,
            FOREIGN KEY (added_by) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE,
            UNIQUE KEY unique_event_participant (event_id, user_id, group_id)
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Create event reminders table
        $sql = "CREATE TABLE {$this->table_prefix}event_reminders (
            id int(11) NOT NULL AUTO_INCREMENT,
            event_id int(11) NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            remind_before_minutes int(11) NOT NULL,
            method enum('email', 'notification', 'popup') DEFAULT 'notification',
            is_sent tinyint(1) DEFAULT 0,
            sent_at datetime NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (event_id) REFERENCES {$this->table_prefix}events(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES {$this->wpdb->users}(ID) ON DELETE CASCADE
        ) $charset_collate;";
        
        dbDelta($sql);
        
        // Update version in options
        update_option('wp_calendar_manager_db_version', WP_CALENDAR_MANAGER_VERSION);
        
        // Create default data
        $this->create_default_data();
    }
    
    /**
     * Create default data after table creation
     */
    private function create_default_data() {
        // Check if we already have data
        $existing_calendars = $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_prefix}calendars");
        
        if ($existing_calendars > 0) {
            return; // Data already exists
        }
        
        // Get the first admin user
        $admin_users = get_users(array(
            'role' => 'administrator',
            'number' => 1
        ));
        
        if (empty($admin_users)) {
            return; // No admin user found
        }
        
        $admin_id = $admin_users[0]->ID;
        $admin_name = $admin_users[0]->display_name;
        
        // Create default calendar for admin
        $this->wpdb->insert(
            $this->table_prefix . 'calendars',
            array(
                'name' => sprintf(__('Default Calendar - %s', 'wp-calendar-manager'), $admin_name),
                'description' => __('Default calendar created during plugin activation', 'wp-calendar-manager'),
                'color' => '#007bff',
                'owner_id' => $admin_id,
                'is_default' => 1,
                'is_public' => 0,
                'timezone' => get_option('timezone_string', 'UTC'),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s')
        );
        
        // Create some sample groups
        $groups = array(
            array(
                'name' => __('Company Events', 'wp-calendar-manager'),
                'description' => __('Corporate events and meetings', 'wp-calendar-manager'),
                'color' => '#28a745'
            ),
            array(
                'name' => __('Personal', 'wp-calendar-manager'),
                'description' => __('Personal appointments and reminders', 'wp-calendar-manager'),
                'color' => '#17a2b8'
            ),
            array(
                'name' => __('Holidays', 'wp-calendar-manager'),
                'description' => __('Public holidays and vacation days', 'wp-calendar-manager'),
                'color' => '#ffc107'
            )
        );
        
        foreach ($groups as $group) {
            $this->wpdb->insert(
                $this->table_prefix . 'user_groups',
                array(
                    'name' => $group['name'],
                    'description' => $group['description'],
                    'color' => $group['color'],
                    'created_by' => $admin_id,
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s', '%d', '%s', '%s')
            );
            
            $group_id = $this->wpdb->insert_id;
            
            // Add admin as group admin
            $this->wpdb->insert(
                $this->table_prefix . 'group_members',
                array(
                    'group_id' => $group_id,
                    'user_id' => $admin_id,
                    'role' => 'admin',
                    'joined_at' => current_time('mysql')
                ),
                array('%d', '%d', '%s', '%s')
            );
        }
    }
    
    /**
     * Drop all plugin tables (for uninstall)
     */
    public function drop_tables() {
        $tables = array(
            $this->table_prefix . 'event_reminders',
            $this->table_prefix . 'event_participants',
            $this->table_prefix . 'calendar_permissions',
            $this->table_prefix . 'events',
            $this->table_prefix . 'group_members',
            $this->table_prefix . 'user_groups',
            $this->table_prefix . 'calendars'
        );
        
        foreach ($tables as $table) {
            $this->wpdb->query("DROP TABLE IF EXISTS $table");
        }
        
        // Remove version option
        delete_option('wp_calendar_manager_db_version');
    }
    
    /**
     * Check if database needs upgrade
     */
    public function needs_upgrade() {
        $installed_version = get_option('wp_calendar_manager_db_version', '0.0.0');
        return version_compare($installed_version, WP_CALENDAR_MANAGER_VERSION, '<');
    }
    
    /**
     * Get table name with prefix
     */
    public function get_table_name($table) {
        return $this->table_prefix . $table;
    }
    
    /**
     * Get WordPress database instance
     */
    public function get_wpdb() {
        return $this->wpdb;
    }
}