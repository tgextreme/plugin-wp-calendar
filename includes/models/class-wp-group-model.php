<?php

/**
 * Group Model for WordPress
 * 
 * Handles user groups for calendar organization
 */
class WP_Group_Model {
    
    private $wpdb;
    private $table_name;
    private $members_table;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $db = new WP_Calendar_Database();
        $this->table_name = $db->get_table_name('user_groups');
        $this->members_table = $db->get_table_name('group_members');
    }
    
    /**
     * Create a new group
     */
    public function create($name, $description, $color, $created_by) {
        $result = $this->wpdb->insert(
            $this->table_name,
            array(
                'name' => sanitize_text_field($name),
                'description' => sanitize_textarea_field($description),
                'color' => sanitize_hex_color($color),
                'created_by' => absint($created_by),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%d', '%s', '%s')
        );
        
        if ($result !== false) {
            $group_id = $this->wpdb->insert_id;
            
            // Add creator as admin
            $this->add_member($group_id, $created_by, 'admin');
            
            return $group_id;
        }
        
        return false;
    }
    
    /**
     * Add member to group
     */
    public function add_member($group_id, $user_id, $role = 'member') {
        return $this->wpdb->insert(
            $this->members_table,
            array(
                'group_id' => absint($group_id),
                'user_id' => absint($user_id),
                'role' => sanitize_text_field($role),
                'joined_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s')
        );
    }
    
    /**
     * Get user groups
     */
    public function get_user_groups($user_id) {
        $sql = $this->wpdb->prepare(
            "SELECT g.*, gm.role 
             FROM {$this->table_name} g
             JOIN {$this->members_table} gm ON g.id = gm.group_id
             WHERE gm.user_id = %d AND g.is_active = 1
             ORDER BY g.name ASC",
            $user_id
        );
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * Get all groups (admin only)
     */
    public function get_all_groups() {
        if (!current_user_can('manage_calendars')) {
            return array();
        }
        
        $sql = "SELECT g.*, 
                       u.display_name as created_by_name,
                       (SELECT COUNT(*) FROM {$this->members_table} gm WHERE gm.group_id = g.id) as members_count
                FROM {$this->table_name} g
                LEFT JOIN {$this->wpdb->users} u ON g.created_by = u.ID
                WHERE g.is_active = 1
                ORDER BY g.created_at DESC";
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
}