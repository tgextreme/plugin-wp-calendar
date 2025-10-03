<?php

/**
 * Calendar Model for WordPress
 * 
 * Handles calendar operations using WordPress database conventions
 */
class WP_Calendar_Model {
    
    private $wpdb;
    private $table_name;
    private $permissions_table;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $db = new WP_Calendar_Database();
        $this->table_name = $db->get_table_name('calendars');
        $this->permissions_table = $db->get_table_name('calendar_permissions');
    }
    
    /**
     * Create a new calendar
     */
    public function create($name, $description, $color, $owner_id, $is_default = false, $is_public = false, $timezone = 'UTC') {
        $result = $this->wpdb->insert(
            $this->table_name,
            array(
                'name' => sanitize_text_field($name),
                'description' => sanitize_textarea_field($description),
                'color' => sanitize_hex_color($color),
                'owner_id' => absint($owner_id),
                'is_default' => $is_default ? 1 : 0,
                'is_public' => $is_public ? 1 : 0,
                'timezone' => sanitize_text_field($timezone),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s')
        );
        
        if ($result !== false) {
            return $this->wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Find calendar by ID
     */
    public function find_by_id($id) {
        $sql = $this->wpdb->prepare(
            "SELECT c.*, u.display_name as owner_name 
             FROM {$this->table_name} c 
             LEFT JOIN {$this->wpdb->users} u ON c.owner_id = u.ID 
             WHERE c.id = %d AND c.is_active = 1",
            $id
        );
        
        return $this->wpdb->get_row($sql, ARRAY_A);
    }
    
    /**
     * Get calendars accessible by user (owned + shared)
     */
    public function get_user_calendars($user_id) {
        $sql = $this->wpdb->prepare(
            "SELECT DISTINCT c.*, 
                    u.display_name as owner_name,
                    CASE 
                        WHEN c.owner_id = %d THEN 'owner'
                        WHEN cp_user.permission_level IS NOT NULL THEN cp_user.permission_level
                        WHEN cp_group.permission_level IS NOT NULL THEN cp_group.permission_level
                        WHEN c.is_public = 1 THEN 'read'
                        ELSE 'none'
                    END as user_permission
             FROM {$this->table_name} c 
             LEFT JOIN {$this->wpdb->users} u ON c.owner_id = u.ID
             LEFT JOIN {$this->permissions_table} cp_user ON c.id = cp_user.calendar_id AND cp_user.user_id = %d
             LEFT JOIN {$this->permissions_table} cp_group ON c.id = cp_group.calendar_id 
                 AND cp_group.group_id IN (
                     SELECT gm.group_id FROM {$this->wpdb->prefix}wcm_group_members gm WHERE gm.user_id = %d
                 )
             WHERE (
                 c.owner_id = %d 
                 OR cp_user.user_id = %d
                 OR cp_group.group_id IN (
                     SELECT gm.group_id FROM {$this->wpdb->prefix}wcm_group_members gm WHERE gm.user_id = %d
                 )
                 OR c.is_public = 1
             ) AND c.is_active = 1
             ORDER BY c.is_default DESC, c.name ASC",
            $user_id, $user_id, $user_id, $user_id, $user_id, $user_id
        );
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * Get calendars owned by user
     */
    public function get_owned_calendars($user_id) {
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$this->table_name} 
             WHERE owner_id = %d AND is_active = 1 
             ORDER BY is_default DESC, name ASC",
            $user_id
        );
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * Check if user has permission on calendar
     */
    public function has_permission($calendar_id, $user_id, $required_permission = 'read') {
        $sql = $this->wpdb->prepare(
            "SELECT c.owner_id,
                    CASE 
                        WHEN c.owner_id = %d THEN 'admin'
                        WHEN cp_user.permission_level IS NOT NULL THEN cp_user.permission_level
                        WHEN cp_group.permission_level IS NOT NULL THEN cp_group.permission_level
                        WHEN c.is_public = 1 THEN 'read'
                        ELSE 'none'
                    END as user_permission
             FROM {$this->table_name} c
             LEFT JOIN {$this->permissions_table} cp_user ON c.id = cp_user.calendar_id AND cp_user.user_id = %d
             LEFT JOIN {$this->permissions_table} cp_group ON c.id = cp_group.calendar_id 
                 AND cp_group.group_id IN (
                     SELECT gm.group_id FROM {$this->wpdb->prefix}wcm_group_members gm WHERE gm.user_id = %d
                 )
             WHERE c.id = %d",
            $user_id, $user_id, $user_id, $calendar_id
        );
        
        $result = $this->wpdb->get_row($sql, ARRAY_A);
        
        if (!$result) {
            return false;
        }
        
        $permission = $result['user_permission'];
        
        // Check permission level
        switch ($required_permission) {
            case 'admin':
                return $permission === 'admin' || current_user_can('manage_calendars');
            case 'write':
                return in_array($permission, ['admin', 'write']) || current_user_can('manage_calendars');
            case 'read':
                return in_array($permission, ['admin', 'write', 'read']) || current_user_can('manage_calendars');
            default:
                return false;
        }
    }
    
    /**
     * Update calendar
     */
    public function update($id, $data, $user_id) {
        // Check permissions
        if (!$this->has_permission($id, $user_id, 'admin')) {
            return false;
        }
        
        $allowed_fields = ['name', 'description', 'color', 'is_public', 'timezone'];
        $update_data = array();
        $format = array();
        
        foreach ($data as $field => $value) {
            if (in_array($field, $allowed_fields)) {
                switch ($field) {
                    case 'name':
                        $update_data[$field] = sanitize_text_field($value);
                        $format[] = '%s';
                        break;
                    case 'description':
                        $update_data[$field] = sanitize_textarea_field($value);
                        $format[] = '%s';
                        break;
                    case 'color':
                        $update_data[$field] = sanitize_hex_color($value);
                        $format[] = '%s';
                        break;
                    case 'is_public':
                        $update_data[$field] = $value ? 1 : 0;
                        $format[] = '%d';
                        break;
                    case 'timezone':
                        $update_data[$field] = sanitize_text_field($value);
                        $format[] = '%s';
                        break;
                }
            }
        }
        
        if (!empty($update_data)) {
            $update_data['updated_at'] = current_time('mysql');
            $format[] = '%s';
            
            $result = $this->wpdb->update(
                $this->table_name,
                $update_data,
                array('id' => $id),
                $format,
                array('%d')
            );
            
            if ($result !== false) {
                return $this->find_by_id($id);
            }
        }
        
        return false;
    }
    
    /**
     * Delete calendar (soft delete)
     */
    public function delete($id, $user_id) {
        // Only owner can delete (unless user is admin)
        $calendar = $this->find_by_id($id);
        if (!$calendar || ($calendar['owner_id'] != $user_id && !current_user_can('delete_calendars'))) {
            return false;
        }
        
        $result = $this->wpdb->update(
            $this->table_name,
            array('is_active' => 0, 'updated_at' => current_time('mysql')),
            array('id' => $id),
            array('%d', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Share calendar with user
     */
    public function share_with_user($calendar_id, $user_id, $permission_level, $granted_by) {
        // Check permissions
        if (!$this->has_permission($calendar_id, $granted_by, 'admin')) {
            return false;
        }
        
        $result = $this->wpdb->replace(
            $this->permissions_table,
            array(
                'calendar_id' => $calendar_id,
                'user_id' => $user_id,
                'permission_level' => $permission_level,
                'granted_by' => $granted_by,
                'granted_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%d', '%s')
        );
        
        return $result !== false;
    }
    
    /**
     * Get all calendars (admin only)
     */
    public function get_all_calendars($limit = 50, $offset = 0) {
        if (!current_user_can('manage_calendars')) {
            return array();
        }
        
        $sql = $this->wpdb->prepare(
            "SELECT c.*, u.display_name as owner_name, 
                    (SELECT COUNT(*) FROM {$this->wpdb->prefix}wcm_events e WHERE e.calendar_id = c.id) as events_count
             FROM {$this->table_name} c 
             LEFT JOIN {$this->wpdb->users} u ON c.owner_id = u.ID 
             WHERE c.is_active = 1
             ORDER BY c.created_at DESC
             LIMIT %d OFFSET %d",
            $limit, $offset
        );
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * Create default calendar for user
     */
    public function create_default_calendar($user_id, $user_name) {
        return $this->create(
            sprintf(__('Calendar - %s', 'wp-calendar-manager'), $user_name),
            __('Default personal calendar', 'wp-calendar-manager'),
            '#007bff',
            $user_id,
            true,  // is_default
            false, // is_public
            get_option('timezone_string', 'UTC')
        );
    }
    
    // AJAX Methods
    
    /**
     * AJAX: Get calendars for current user
     */
    public function ajax_get_calendars() {
        $user_id = get_current_user_id();
        $calendars = $this->get_user_calendars($user_id);
        
        wp_send_json_success($calendars);
    }
    
    /**
     * AJAX: Create new calendar
     */
    public function ajax_create_calendar() {
        $name = sanitize_text_field($_POST['name'] ?? '');
        $description = sanitize_textarea_field($_POST['description'] ?? '');
        $color = sanitize_hex_color($_POST['color'] ?? '#007bff');
        $is_public = isset($_POST['is_public']) ? (bool)$_POST['is_public'] : false;
        $is_default = isset($_POST['is_default']) ? (bool)$_POST['is_default'] : false;
        
        if (empty($name)) {
            wp_send_json_error(__('Calendar name is required', 'wp-calendar-manager'));
        }
        
        $user_id = get_current_user_id();
        $calendar_id = $this->create($name, $description, $color, $user_id, $is_default, $is_public);
        
        if ($calendar_id) {
            $calendar = $this->find_by_id($calendar_id);
            wp_send_json_success(array(
                'message' => __('Calendar created successfully', 'wp-calendar-manager'),
                'calendar' => $calendar
            ));
        } else {
            wp_send_json_error(__('Error creating calendar', 'wp-calendar-manager'));
        }
    }
    
    /**
     * AJAX: Update calendar
     */
    public function ajax_update_calendar() {
        $id = absint($_POST['id'] ?? 0);
        $data = array();
        
        if (isset($_POST['name'])) {
            $data['name'] = sanitize_text_field($_POST['name']);
        }
        if (isset($_POST['description'])) {
            $data['description'] = sanitize_textarea_field($_POST['description']);
        }
        if (isset($_POST['color'])) {
            $data['color'] = sanitize_hex_color($_POST['color']);
        }
        if (isset($_POST['is_public'])) {
            $data['is_public'] = (bool)$_POST['is_public'];
        }
        if (isset($_POST['is_default'])) {
            $data['is_default'] = (bool)$_POST['is_default'];
        }
        
        if (!$id) {
            wp_send_json_error(__('Invalid calendar ID', 'wp-calendar-manager'));
        }
        
        $user_id = get_current_user_id();
        $calendar = $this->update($id, $data, $user_id);
        
        if ($calendar) {
            wp_send_json_success(array(
                'message' => __('Calendar updated successfully', 'wp-calendar-manager'),
                'calendar' => $calendar
            ));
        } else {
            wp_send_json_error(__('Error updating calendar or insufficient permissions', 'wp-calendar-manager'));
        }
    }
    
    /**
     * AJAX: Delete calendar
     */
    public function ajax_delete_calendar() {
        $id = absint($_POST['id'] ?? 0);
        
        if (!$id) {
            wp_send_json_error(__('Invalid calendar ID', 'wp-calendar-manager'));
        }
        
        $user_id = get_current_user_id();
        $result = $this->delete($id, $user_id);
        
        if ($result) {
            wp_send_json_success(__('Calendar deleted successfully', 'wp-calendar-manager'));
        } else {
            wp_send_json_error(__('Error deleting calendar or insufficient permissions', 'wp-calendar-manager'));
        }
    }
}