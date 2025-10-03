<?php

/**
 * Event Model for WordPress
 * 
 * Handles event operations using WordPress database conventions
 */
class WP_Event_Model {
    
    private $wpdb;
    private $table_name;
    private $calendars_table;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $db = new WP_Calendar_Database();
        $this->table_name = $db->get_table_name('events');
        $this->calendars_table = $db->get_table_name('calendars');
    }
    
    /**
     * Create a new event
     */
    public function create($calendar_id, $title, $description, $start_datetime, $end_datetime, $is_all_day, $location, $created_by, $recurrence_rule = null) {
        $result = $this->wpdb->insert(
            $this->table_name,
            array(
                'calendar_id' => absint($calendar_id),
                'title' => sanitize_text_field($title),
                'description' => sanitize_textarea_field($description),
                'start_datetime' => sanitize_text_field($start_datetime),
                'end_datetime' => sanitize_text_field($end_datetime),
                'is_all_day' => $is_all_day ? 1 : 0,
                'location' => sanitize_text_field($location),
                'created_by' => absint($created_by),
                'recurrence_rule' => sanitize_text_field($recurrence_rule),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ),
            array('%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s')
        );
        
        if ($result !== false) {
            return $this->wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Find event by ID
     */
    public function find_by_id($id) {
        $sql = $this->wpdb->prepare(
            "SELECT e.*, 
                    c.name as calendar_name, 
                    c.color as calendar_color,
                    u1.display_name as created_by_name, 
                    u2.display_name as updated_by_name
             FROM {$this->table_name} e 
             LEFT JOIN {$this->calendars_table} c ON e.calendar_id = c.id
             LEFT JOIN {$this->wpdb->users} u1 ON e.created_by = u1.ID
             LEFT JOIN {$this->wpdb->users} u2 ON e.updated_by = u2.ID
             WHERE e.id = %d",
            $id
        );
        
        return $this->wpdb->get_row($sql, ARRAY_A);
    }
    
    /**
     * Get events by date range for user
     */
    public function get_events_by_date_range($user_id, $start_date, $end_date, $calendar_ids = null) {
        $calendar_model = new WP_Calendar_Model();
        
        // Base SQL for events the user can see
        $sql = "SELECT e.*, 
                       c.name as calendar_name, 
                       c.color as calendar_color,
                       u.display_name as created_by_name
                FROM {$this->table_name} e 
                JOIN {$this->calendars_table} c ON e.calendar_id = c.id
                LEFT JOIN {$this->wpdb->users} u ON e.created_by = u.ID
                WHERE c.is_active = 1 AND (
                    c.owner_id = %d 
                    OR c.id IN (
                        SELECT cp.calendar_id 
                        FROM {$this->wpdb->prefix}wcm_calendar_permissions cp 
                        WHERE cp.user_id = %d
                    )
                    OR c.id IN (
                        SELECT cp.calendar_id 
                        FROM {$this->wpdb->prefix}wcm_calendar_permissions cp 
                        JOIN {$this->wpdb->prefix}wcm_group_members gm ON cp.group_id = gm.group_id 
                        WHERE gm.user_id = %d
                    )
                    OR c.is_public = 1
                )
                AND (
                    (e.start_datetime BETWEEN %s AND %s) 
                    OR (e.end_datetime BETWEEN %s AND %s)
                    OR (e.start_datetime <= %s AND e.end_datetime >= %s)
                )";
        
        $params = array($user_id, $user_id, $user_id, $start_date, $end_date, $start_date, $end_date, $start_date, $end_date);
        
        // Filter by specific calendars if provided
        if ($calendar_ids && !empty($calendar_ids)) {
            $placeholders = implode(',', array_fill(0, count($calendar_ids), '%d'));
            $sql .= " AND c.id IN ($placeholders)";
            $params = array_merge($params, array_map('absint', $calendar_ids));
        }
        
        $sql .= " ORDER BY e.start_datetime ASC";
        
        return $this->wpdb->get_results($this->wpdb->prepare($sql, $params), ARRAY_A);
    }
    
    /**
     * Get events for a specific calendar
     */
    public function get_events_for_calendar($calendar_id, $start_date, $end_date) {
        $sql = $this->wpdb->prepare(
            "SELECT e.*, 
                    c.name as calendar_name, 
                    c.color as calendar_color,
                    u.display_name as created_by_name
             FROM {$this->table_name} e 
             JOIN {$this->calendars_table} c ON e.calendar_id = c.id
             LEFT JOIN {$this->wpdb->users} u ON e.created_by = u.ID
             WHERE e.calendar_id = %d 
             AND (
                 (e.start_datetime BETWEEN %s AND %s) 
                 OR (e.end_datetime BETWEEN %s AND %s)
                 OR (e.start_datetime <= %s AND e.end_datetime >= %s)
             )
             ORDER BY e.start_datetime ASC",
            $calendar_id, $start_date, $end_date, $start_date, $end_date, $start_date, $end_date
        );
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * Update event
     */
    public function update($id, $data, $updated_by) {
        // Check if user can edit this event
        if (!$this->check_permission($id, $updated_by, 'write')) {
            return false;
        }
        
        $allowed_fields = ['title', 'description', 'start_datetime', 'end_datetime', 'is_all_day', 'location', 'status', 'priority'];
        $update_data = array();
        $format = array();
        
        foreach ($data as $field => $value) {
            if (in_array($field, $allowed_fields)) {
                switch ($field) {
                    case 'title':
                        $update_data[$field] = sanitize_text_field($value);
                        $format[] = '%s';
                        break;
                    case 'description':
                    case 'location':
                        $update_data[$field] = sanitize_textarea_field($value);
                        $format[] = '%s';
                        break;
                    case 'start_datetime':
                    case 'end_datetime':
                        $update_data[$field] = sanitize_text_field($value);
                        $format[] = '%s';
                        break;
                    case 'is_all_day':
                        $update_data[$field] = $value ? 1 : 0;
                        $format[] = '%d';
                        break;
                    case 'status':
                    case 'priority':
                        $update_data[$field] = sanitize_text_field($value);
                        $format[] = '%s';
                        break;
                }
            }
        }
        
        if (!empty($update_data)) {
            $update_data['updated_by'] = $updated_by;
            $update_data['updated_at'] = current_time('mysql');
            $format[] = '%d';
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
     * Delete event
     */
    public function delete($id) {
        $user_id = get_current_user_id();
        
        // Check permissions
        if (!$this->check_permission($id, $user_id, 'write')) {
            return false;
        }
        
        $result = $this->wpdb->delete(
            $this->table_name,
            array('id' => $id),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Check if user has permission on event
     */
    public function check_permission($event_id, $user_id, $required_permission = 'read') {
        $sql = $this->wpdb->prepare(
            "SELECT e.*, c.owner_id,
                    CASE 
                        WHEN c.owner_id = %d THEN 'admin'
                        WHEN cp_user.permission_level IS NOT NULL THEN cp_user.permission_level
                        WHEN cp_group.permission_level IS NOT NULL THEN cp_group.permission_level
                        WHEN c.is_public = 1 THEN 'read'
                        ELSE 'none'
                    END as user_permission
             FROM {$this->table_name} e
             JOIN {$this->calendars_table} c ON e.calendar_id = c.id
             LEFT JOIN {$this->wpdb->prefix}wcm_calendar_permissions cp_user ON c.id = cp_user.calendar_id AND cp_user.user_id = %d
             LEFT JOIN {$this->wpdb->prefix}wcm_calendar_permissions cp_group ON c.id = cp_group.calendar_id 
                 AND cp_group.group_id IN (
                     SELECT gm.group_id FROM {$this->wpdb->prefix}wcm_group_members gm WHERE gm.user_id = %d
                 )
             WHERE e.id = %d",
            $user_id, $user_id, $user_id, $event_id
        );
        
        $event = $this->wpdb->get_row($sql, ARRAY_A);
        
        if (!$event) {
            return false;
        }
        
        $permission = $event['user_permission'];
        
        // WordPress admin override
        if (current_user_can('manage_calendars')) {
            return true;
        }
        
        // Check permission level
        switch ($required_permission) {
            case 'admin':
                return $permission === 'admin';
            case 'write':
                return in_array($permission, ['admin', 'write']);
            case 'read':
                return in_array($permission, ['admin', 'write', 'read']);
            default:
                return false;
        }
    }
    
    /**
     * Get all events (admin only)
     */
    public function get_all_events($limit = 50, $offset = 0, $calendar_id = null) {
        if (!current_user_can('manage_calendar_events')) {
            return array();
        }
        
        $where_clause = '';
        $params = array();
        
        if ($calendar_id) {
            $where_clause = 'WHERE e.calendar_id = %d';
            $params[] = $calendar_id;
        }
        
        $sql = "SELECT e.*, 
                       c.name as calendar_name, 
                       c.color as calendar_color,
                       u1.display_name as created_by_name,
                       u2.display_name as owner_name
                FROM {$this->table_name} e 
                JOIN {$this->calendars_table} c ON e.calendar_id = c.id
                LEFT JOIN {$this->wpdb->users} u1 ON e.created_by = u1.ID
                LEFT JOIN {$this->wpdb->users} u2 ON c.owner_id = u2.ID
                $where_clause
                ORDER BY e.start_datetime DESC
                LIMIT %d OFFSET %d";
        
        $params = array_merge($params, array($limit, $offset));
        
        return $this->wpdb->get_results($this->wpdb->prepare($sql, $params), ARRAY_A);
    }
    
    // AJAX Methods
    
    /**
     * AJAX: Get events for current user
     */
    public function ajax_get_events() {
        $user_id = get_current_user_id();
        
        $start = sanitize_text_field($_GET['start'] ?? date('Y-m-01'));
        $end = sanitize_text_field($_GET['end'] ?? date('Y-m-t'));
        $calendar_ids = isset($_GET['calendar_ids']) ? array_map('absint', explode(',', $_GET['calendar_ids'])) : null;
        
        $events = $this->get_events_by_date_range($user_id, $start, $end, $calendar_ids);
        
        // Format events for FullCalendar
        $formatted_events = array();
        foreach ($events as $event) {
            $formatted_events[] = array(
                'id' => $event['id'],
                'title' => $event['title'],
                'start' => $event['start_datetime'],
                'end' => $event['end_datetime'],
                'allDay' => (bool)$event['is_all_day'],
                'backgroundColor' => $event['calendar_color'],
                'borderColor' => $event['calendar_color'],
                'description' => $event['description'],
                'location' => $event['location'],
                'calendar' => array(
                    'id' => $event['calendar_id'],
                    'name' => $event['calendar_name']
                ),
                'creator' => $event['created_by_name'],
                'status' => $event['status'],
                'priority' => $event['priority']
            );
        }
        
        wp_send_json_success($formatted_events);
    }
    
    /**
     * AJAX: Create new event
     */
    public function ajax_create_event() {
        $calendar_id = absint($_POST['calendar_id'] ?? 0);
        $title = sanitize_text_field($_POST['title'] ?? '');
        $description = sanitize_textarea_field($_POST['description'] ?? '');
        $start_datetime = sanitize_text_field($_POST['start_datetime'] ?? '');
        $end_datetime = sanitize_text_field($_POST['end_datetime'] ?? '');
        $is_all_day = isset($_POST['is_all_day']) ? (bool)$_POST['is_all_day'] : false;
        $location = sanitize_text_field($_POST['location'] ?? '');
        
        if (empty($title) || empty($start_datetime) || !$calendar_id) {
            wp_send_json_error(__('Title, start date and calendar are required', 'wp-calendar-manager'));
        }
        
        // Check calendar permission
        $calendar_model = new WP_Calendar_Model();
        $user_id = get_current_user_id();
        
        if (!$calendar_model->has_permission($calendar_id, $user_id, 'write')) {
            wp_send_json_error(__('You do not have permission to add events to this calendar', 'wp-calendar-manager'));
        }
        
        $event_id = $this->create($calendar_id, $title, $description, $start_datetime, $end_datetime, $is_all_day, $location, $user_id);
        
        if ($event_id) {
            $event = $this->find_by_id($event_id);
            wp_send_json_success(array(
                'message' => __('Event created successfully', 'wp-calendar-manager'),
                'event' => array(
                    'id' => $event['id'],
                    'title' => $event['title'],
                    'start' => $event['start_datetime'],
                    'end' => $event['end_datetime'],
                    'allDay' => (bool)$event['is_all_day'],
                    'backgroundColor' => $event['calendar_color'],
                    'borderColor' => $event['calendar_color']
                )
            ));
        } else {
            wp_send_json_error(__('Error creating event', 'wp-calendar-manager'));
        }
    }
    
    /**
     * AJAX: Update event
     */
    public function ajax_update_event() {
        $id = absint($_POST['id'] ?? 0);
        $data = array();
        
        if (isset($_POST['title'])) {
            $data['title'] = sanitize_text_field($_POST['title']);
        }
        if (isset($_POST['description'])) {
            $data['description'] = sanitize_textarea_field($_POST['description']);
        }
        if (isset($_POST['start_datetime'])) {
            $data['start_datetime'] = sanitize_text_field($_POST['start_datetime']);
        }
        if (isset($_POST['end_datetime'])) {
            $data['end_datetime'] = sanitize_text_field($_POST['end_datetime']);
        }
        if (isset($_POST['is_all_day'])) {
            $data['is_all_day'] = (bool)$_POST['is_all_day'];
        }
        if (isset($_POST['location'])) {
            $data['location'] = sanitize_text_field($_POST['location']);
        }
        
        if (!$id) {
            wp_send_json_error(__('Invalid event ID', 'wp-calendar-manager'));
        }
        
        $user_id = get_current_user_id();
        $event = $this->update($id, $data, $user_id);
        
        if ($event) {
            wp_send_json_success(array(
                'message' => __('Event updated successfully', 'wp-calendar-manager'),
                'event' => array(
                    'id' => $event['id'],
                    'title' => $event['title'],
                    'start' => $event['start_datetime'],
                    'end' => $event['end_datetime'],
                    'allDay' => (bool)$event['is_all_day'],
                    'backgroundColor' => $event['calendar_color'],
                    'borderColor' => $event['calendar_color']
                )
            ));
        } else {
            wp_send_json_error(__('Error updating event or insufficient permissions', 'wp-calendar-manager'));
        }
    }
    
    /**
     * AJAX: Delete event
     */
    public function ajax_delete_event() {
        $id = absint($_POST['id'] ?? 0);
        
        if (!$id) {
            wp_send_json_error(__('Invalid event ID', 'wp-calendar-manager'));
        }
        
        $result = $this->delete($id);
        
        if ($result) {
            wp_send_json_success(__('Event deleted successfully', 'wp-calendar-manager'));
        } else {
            wp_send_json_error(__('Error deleting event or insufficient permissions', 'wp-calendar-manager'));
        }
    }
    
    /**
     * AJAX: Get public events (for frontend display)
     */
    public function ajax_get_public_events() {
        $start = sanitize_text_field($_GET['start'] ?? date('Y-m-01'));
        $end = sanitize_text_field($_GET['end'] ?? date('Y-m-t'));
        $calendar_ids = isset($_GET['calendar_ids']) ? array_map('absint', explode(',', $_GET['calendar_ids'])) : null;
        
        // Only get events from public calendars
        $sql = "SELECT e.*, 
                       c.name as calendar_name, 
                       c.color as calendar_color
                FROM {$this->table_name} e 
                JOIN {$this->calendars_table} c ON e.calendar_id = c.id
                WHERE c.is_public = 1 AND c.is_active = 1
                AND e.visibility = 'public'
                AND (
                    (e.start_datetime BETWEEN %s AND %s) 
                    OR (e.end_datetime BETWEEN %s AND %s)
                    OR (e.start_datetime <= %s AND e.end_datetime >= %s)
                )";
        
        $params = array($start, $end, $start, $end, $start, $end);
        
        if ($calendar_ids && !empty($calendar_ids)) {
            $placeholders = implode(',', array_fill(0, count($calendar_ids), '%d'));
            $sql .= " AND c.id IN ($placeholders)";
            $params = array_merge($params, $calendar_ids);
        }
        
        $sql .= " ORDER BY e.start_datetime ASC";
        
        $events = $this->wpdb->get_results($this->wpdb->prepare($sql, $params), ARRAY_A);
        
        // Format events for FullCalendar (limited info for public)
        $formatted_events = array();
        foreach ($events as $event) {
            $formatted_events[] = array(
                'id' => $event['id'],
                'title' => $event['title'],
                'start' => $event['start_datetime'],
                'end' => $event['end_datetime'],
                'allDay' => (bool)$event['is_all_day'],
                'backgroundColor' => $event['calendar_color'],
                'borderColor' => $event['calendar_color'],
                'calendar' => array(
                    'id' => $event['calendar_id'],
                    'name' => $event['calendar_name']
                )
            );
        }
        
        wp_send_json_success($formatted_events);
    }
}