<?php
/**
 * Plugin Name: WP Calendar Manager
 * Description: Plugin de gestión de calendarios para WordPress basado en el sistema calendar_raw
 * Version: 1.0.0
 * Author: Tu Nombre
 * Text Domain: wp-calendar-manager
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * Network: false
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WP_CALENDAR_MANAGER_VERSION', '1.0.0');
define('WP_CALENDAR_MANAGER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_CALENDAR_MANAGER_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WP_CALENDAR_MANAGER_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
class WP_Calendar_Manager {
    
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init();
    }
    
    /**
     * Initialize the plugin
     */
    private function init() {
        // Load text domain FIRST - before anything else
        add_action('plugins_loaded', array($this, 'load_textdomain'), 1);
        
        // Load required files
        $this->load_dependencies();
        
        // Initialize hooks
        add_action('init', array($this, 'setup_language_detection'), 5);
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Admin hooks
        if (is_admin()) {
            add_action('admin_init', array($this, 'ensure_capabilities'));
            add_action('admin_menu', array($this, 'add_admin_menu'));
            add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        }
        
        // Frontend hooks
        add_action('wp_enqueue_scripts', array($this, 'frontend_enqueue_scripts'));
        add_shortcode('wp_calendar', array($this, 'calendar_shortcode'));
        
        // AJAX hooks
        add_action('wp_ajax_wcm_get_events', array($this, 'ajax_get_events'));
        add_action('wp_ajax_wcm_create_event', array($this, 'ajax_create_event'));
        add_action('wp_ajax_wcm_update_event', array($this, 'ajax_update_event'));
        add_action('wp_ajax_wcm_delete_event', array($this, 'ajax_delete_event'));
        add_action('wp_ajax_wcm_get_calendars', array($this, 'ajax_get_calendars'));
        add_action('wp_ajax_wcm_create_calendar', array($this, 'ajax_create_calendar'));
        add_action('wp_ajax_wcm_update_calendar', array($this, 'ajax_update_calendar'));
        add_action('wp_ajax_wcm_delete_calendar', array($this, 'ajax_delete_calendar'));
        
        // Frontend AJAX (for logged users only)
        add_action('wp_ajax_nopriv_wcm_get_events_public', array($this, 'ajax_get_events_public'));
        
        // Additional admin AJAX endpoints
        add_action('wp_ajax_wcm_get_event', array($this, 'ajax_get_event'));
        add_action('wp_ajax_wcm_get_events_list', array($this, 'ajax_get_events_list'));
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // Load database class
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'includes/class-wp-calendar-database.php';
        
        // Load models
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'includes/models/class-wp-calendar-model.php';
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'includes/models/class-wp-event-model.php';
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'includes/models/class-wp-group-model.php';
        
        // Load language detector
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'includes/class-wp-calendar-language.php';
        
        // Load admin classes
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'admin/class-wp-calendar-admin.php';
        
        // Load public classes
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'public/class-wp-calendar-public.php';
    }
    
    /**
     * Load text domain for translations
     */
    public function load_textdomain() {
        $domain = 'wp-calendar-manager';
        $locale = get_locale();
        
        // Load from plugin directory using standard WordPress function
        $loaded = load_plugin_textdomain(
            $domain,
            false,
            dirname(WP_CALENDAR_MANAGER_BASENAME) . '/languages'
        );
        
        // If standard loading failed, try direct MO file loading
        if (!$loaded) {
            $mo_file = WP_CALENDAR_MANAGER_PLUGIN_PATH . 'languages/' . $domain . '-' . $locale . '.mo';
            if (file_exists($mo_file)) {
                load_textdomain($domain, $mo_file);
            }
        }
        
        // Fallback: Use PHP array for Spanish translations (since MO seems corrupted)
        $this->force_spanish_translations();
    }
    
    /**
     * Force Spanish translations using PHP array fallback
     */
    public function force_spanish_translations() {
        $locale = get_locale();
        if ($locale === 'es_ES' || strpos($locale, 'es_') === 0) {
            $php_file = WP_CALENDAR_MANAGER_PLUGIN_PATH . 'languages/wp-calendar-manager-es_ES.php';
            if (file_exists($php_file)) {
                $translations = include $php_file;
                if (is_array($translations)) {
                    add_filter('gettext', function($translation, $text, $domain) use ($translations) {
                        if ($domain === 'wp-calendar-manager' && isset($translations[$text])) {
                            return $translations[$text];
                        }
                        return $translation;
                    }, 10, 3);
                    
                    add_filter('gettext_with_context', function($translation, $text, $context, $domain) use ($translations) {
                        if ($domain === 'wp-calendar-manager') {
                            $key = $text . "\x04" . $context;
                            if (isset($translations[$key])) {
                                return $translations[$key];
                            }
                            if (isset($translations[$text])) {
                                return $translations[$text];
                            }
                        }
                        return $translation;
                    }, 10, 4);
                }
            }
        }
    }
    

    
    /**
     * Setup automatic language detection
     */
    public function setup_language_detection() {
        $locale = get_locale();
        
        // Log the detected locale for debugging
        error_log('WCM: Detected locale: ' . $locale);
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Log activation start
        error_log('WP Calendar Manager: Plugin activation started');
        
        try {
            // Create database tables
            $database = new WP_Calendar_Database();
            $database->create_tables();
            error_log('WP Calendar Manager: Database tables created successfully');
            
            // Add capabilities to administrator role
            $this->add_capabilities();
            error_log('WP Calendar Manager: Capabilities added successfully');
            
            // Flush rewrite rules
            flush_rewrite_rules();
            
            // Log successful activation
            error_log('WP Calendar Manager: Plugin activation completed successfully');
            
        } catch (Exception $e) {
            error_log('WP Calendar Manager: Activation failed - ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up (but don't remove data)
        flush_rewrite_rules();
    }
    
    /**
     * Add capabilities for calendar management
     */
    private function add_capabilities() {
        $role = get_role('administrator');
        if ($role) {
            $role->add_cap('manage_calendars');
            $role->add_cap('edit_all_calendars');
            $role->add_cap('delete_calendars');
            $role->add_cap('manage_calendar_events');
        }
        
        // Add capabilities to editor role (limited)
        $editor_role = get_role('editor');
        if ($editor_role) {
            $editor_role->add_cap('manage_calendar_events');
        }
    }
    
    /**
     * Ensure capabilities are present (run on admin_init)
     */
    public function ensure_capabilities() {
        // Check if capabilities need to be added
        if (!current_user_can('manage_calendars') && current_user_can('administrator')) {
            $this->add_capabilities();
        }
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Only users with manage_calendars capability can access
        if (!current_user_can('manage_calendars') && !current_user_can('manage_calendar_events')) {
            return;
        }
        
        add_menu_page(
            __('Calendar Manager', 'wp-calendar-manager'),
            __('Calendars', 'wp-calendar-manager'),
            'manage_calendar_events',
            'wp-calendar-manager',
            array($this, 'admin_dashboard'),
            'dashicons-calendar-alt',
            30
        );
        
        add_submenu_page(
            'wp-calendar-manager',
            __('All Calendars', 'wp-calendar-manager'),
            __('All Calendars', 'wp-calendar-manager'),
            'manage_calendar_events',
            'wp-calendar-manager',
            array($this, 'admin_dashboard')
        );
        
        add_submenu_page(
            'wp-calendar-manager',
            __('Add New Calendar', 'wp-calendar-manager'),
            __('Add New', 'wp-calendar-manager'),
            'manage_calendars',
            'wp-calendar-add',
            array($this, 'admin_add_calendar')
        );
        
        add_submenu_page(
            'wp-calendar-manager',
            __('Events', 'wp-calendar-manager'),
            __('Events', 'wp-calendar-manager'),
            'manage_calendar_events',
            'wp-calendar-events',
            array($this, 'admin_events')
        );
        
        add_submenu_page(
            'wp-calendar-manager',
            __('Settings', 'wp-calendar-manager'),
            __('Settings', 'wp-calendar-manager'),
            'manage_calendars',
            'wp-calendar-settings',
            array($this, 'admin_settings')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'wp-calendar') === false) {
            return;
        }
        
        // Enqueue FullCalendar
        wp_enqueue_script('fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js', array(), '6.1.8', true);
        
        // Enqueue our admin scripts
        wp_enqueue_script(
            'wp-calendar-admin',
            WP_CALENDAR_MANAGER_PLUGIN_URL . 'admin/js/admin.js',
            array('jquery', 'fullcalendar'),
            WP_CALENDAR_MANAGER_VERSION,
            true
        );
        
        // Enqueue admin styles
        wp_enqueue_style(
            'wp-calendar-admin',
            WP_CALENDAR_MANAGER_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            WP_CALENDAR_MANAGER_VERSION
        );
        
        // Localize script for AJAX
        wp_localize_script('wp-calendar-admin', 'wcm_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcm_nonce'),
            'strings' => array(
                'confirm_delete' => __('Are you sure you want to delete this item?', 'wp-calendar-manager'),
                'delete_recurring_confirmation' => __('This is a recurring event. Do you want to delete all future occurrences?', 'wp-calendar-manager'),
                'delete_only_this' => __('Delete only this event', 'wp-calendar-manager'),
                'delete_all_future' => __('Delete this and all future events', 'wp-calendar-manager'),
                'event_deleted' => __('Event deleted successfully', 'wp-calendar-manager'),
                'error_generic' => __('An error occurred. Please try again.', 'wp-calendar-manager'),
                'network_error' => __('Network error. Please try again.', 'wp-calendar-manager')
            )
        ));
        
        // Localize script for translations
        wp_localize_script('wp-calendar-admin', 'wcm_i18n', array(
            'confirm_delete' => __('Are you sure you want to delete this item?', 'wp-calendar-manager'),
            'error_generic' => __('An error occurred. Please try again.', 'wp-calendar-manager'),
            'event_created' => __('Event created successfully', 'wp-calendar-manager'),
            'event_updated' => __('Event updated successfully', 'wp-calendar-manager'),
            'event_deleted' => __('Event deleted successfully', 'wp-calendar-manager'),
            'network_error' => __('Network error. Please try again.', 'wp-calendar-manager'),
            'title_required' => __('Title is required', 'wp-calendar-manager'),
            'calendar_required' => __('Calendar selection is required', 'wp-calendar-manager'),
            'start_date_required' => __('Start date is required', 'wp-calendar-manager'),
        ));
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function frontend_enqueue_scripts() {
        // Only enqueue if shortcode is present on the page
        global $post;
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'wp_calendar')) {
            // Enqueue FullCalendar
            wp_enqueue_script('fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js', array(), '6.1.8', true);
            
            // Enqueue our frontend scripts
            wp_enqueue_script(
                'wp-calendar-public',
                WP_CALENDAR_MANAGER_PLUGIN_URL . 'public/js/calendar.js',
                array('jquery', 'fullcalendar'),
                WP_CALENDAR_MANAGER_VERSION,
                true
            );
            
            // Enqueue frontend styles
            wp_enqueue_style(
                'wp-calendar-public',
                WP_CALENDAR_MANAGER_PLUGIN_URL . 'public/css/calendar.css',
                array(),
                WP_CALENDAR_MANAGER_VERSION
            );
            
            // Localize script for AJAX
            wp_localize_script('wp-calendar-public', 'wcm_public', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wcm_public_nonce'),
            ));
        }
    }
    
    // Admin page methods (will be implemented in admin class)
    public function admin_dashboard() {
        $admin = new WP_Calendar_Admin();
        $admin->display_dashboard();
    }
    
    public function admin_add_calendar() {
        $admin = new WP_Calendar_Admin();
        $admin->display_add_calendar();
    }
    
    public function admin_events() {
        $admin = new WP_Calendar_Admin();
        $admin->display_events();
    }
    
    public function admin_settings() {
        $admin = new WP_Calendar_Admin();
        $admin->display_settings();
    }
    
    // AJAX methods (will be implemented)
    public function ajax_get_events() {
        // Verify nonce for security
        check_ajax_referer('wcm_nonce', 'nonce');
        
        header('Content-Type: application/json');
        
        $start = sanitize_text_field($_GET['start'] ?? date('Y-m-01'));
        $end = sanitize_text_field($_GET['end'] ?? date('Y-m-t'));
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'wcm_events';
        $calendars_table = $wpdb->prefix . 'wcm_calendars';
        
        // Get events from database
        $sql = $wpdb->prepare(
            "SELECT e.*, c.name as calendar_name, c.color as calendar_color 
             FROM $table_name e 
             LEFT JOIN $calendars_table c ON e.calendar_id = c.id 
             WHERE e.start_datetime >= %s AND e.start_datetime <= %s
             ORDER BY e.start_datetime",
            $start, $end
        );
        
        $events = $wpdb->get_results($sql, ARRAY_A);
        
        $formatted_events = array();
        if ($events) {
            foreach ($events as $event) {
                $formatted_events[] = array(
                    'id' => $event['id'],
                    'title' => $event['title'],
                    'start' => $event['start_datetime'],
                    'end' => $event['end_datetime'],
                    'allDay' => (bool)$event['is_all_day'],
                    'backgroundColor' => $event['calendar_color'] ?: '#007bff',
                    'borderColor' => $event['calendar_color'] ?: '#007bff',
                    'description' => $event['description'],
                    'location' => $event['location']
                );
            }
        }
        
        echo json_encode($formatted_events);
        wp_die();
    }
    
    public function ajax_create_event() {
        // Verify nonce for security
        check_ajax_referer('wcm_nonce', 'nonce');
        
        // Debug logging
        error_log('WCM: ajax_create_event called');
        error_log('WCM: POST data: ' . print_r($_POST, true));
        
        header('Content-Type: application/json');
        
        // Get and validate data
        $calendar_id = absint($_POST['calendar_id'] ?? 1);
        $title = sanitize_text_field($_POST['title'] ?? '');
        $start = sanitize_text_field($_POST['start_datetime'] ?? '');
        $end = sanitize_text_field($_POST['end_datetime'] ?? '');
        $description = sanitize_textarea_field($_POST['description'] ?? '');
        $location = sanitize_text_field($_POST['location'] ?? '');
        $is_all_day = absint($_POST['is_all_day'] ?? 0);
        $recurrence_type = sanitize_text_field($_POST['recurrence_type'] ?? 'none');
        $recurrence_end_date = sanitize_text_field($_POST['recurrence_end_date'] ?? '');
        
        // Debug logs
        error_log('WCM DEBUG: recurrence_type = "' . $recurrence_type . '"');
        error_log('WCM DEBUG: recurrence_end_date = "' . $recurrence_end_date . '"');
        error_log('WCM DEBUG: POST data = ' . print_r($_POST, true));
        
        // FORCE TEST: For any event with "repetir" in title, force weekly
        if (stripos($title, 'repetir') !== false || stripos($title, 'semanal') !== false) {
            error_log('WCM DEBUG: FORCING weekly recurrence for title containing repetir/semanal');
            $recurrence_type = 'weekly';
            if (empty($recurrence_end_date)) {
                $recurrence_end_date = date('Y-m-d', strtotime('+1 month'));
            }
        }
        
        // Validation
        if (empty($title)) {
            echo json_encode(array('success' => false, 'data' => __('Title is required', 'wp-calendar-manager')));
            wp_die();
        }
        
        if (empty($start)) {
            echo json_encode(array('success' => false, 'data' => __('Start date is required', 'wp-calendar-manager')));
            wp_die();
        }
        
        if (!$calendar_id) {
            echo json_encode(array('success' => false, 'data' => __('Calendar selection is required', 'wp-calendar-manager')));
            wp_die();
        }
        
        // Convert datetime format if needed
        if ($start && !$is_all_day) {
            // Convert from datetime-local format to MySQL datetime
            $start = str_replace('T', ' ', $start) . ':00';
            if ($end) {
                $end = str_replace('T', ' ', $end) . ':00';
            }
        } else if ($start && $is_all_day) {
            // For all-day events, set time to start of day
            $start = $start . ' 00:00:00';
            $end = $end ? $end . ' 23:59:59' : $start;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'wcm_events';
        
        // Create recurrence rule if specified
        $recurrence_rule = '';
        if ($recurrence_type !== 'none') {
            $recurrence_rule = $recurrence_type;
        }
        
        $event_data = array(
            'calendar_id' => $calendar_id,
            'title' => $title,
            'description' => $description,
            'start_datetime' => $start,
            'end_datetime' => $end,
            'is_all_day' => $is_all_day,
            'location' => $location,
            'created_by' => get_current_user_id(),
            'status' => 'confirmed',
            'priority' => 'normal',
            'visibility' => 'public',
            'recurrence_rule' => $recurrence_rule,
            'recurrence_until_date' => $recurrence_end_date ?: null
        );
        
        error_log('WCM: Inserting event data: ' . print_r($event_data, true));
        
        $result = $wpdb->insert(
            $table_name,
            $event_data,
            array('%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result !== false) {
            $event_id = $wpdb->insert_id;
            error_log('WCM: Event created with ID: ' . $event_id);
            
            // Create recurring events if specified
            if ($recurrence_type !== 'none' && !empty($recurrence_type)) {
                error_log('WCM DEBUG: Creating recurring events - Type: ' . $recurrence_type . ', End Date: ' . $recurrence_end_date);
                $created_events = $this->create_recurring_events($event_id, $recurrence_type, $recurrence_end_date, $event_data);
                error_log('WCM DEBUG: Successfully created ' . count($created_events) . ' recurring events');
            } else {
                error_log('WCM DEBUG: NOT creating recurring events - Type: "' . $recurrence_type . '"');
            }
            
            echo json_encode(array('success' => true, 'data' => array('message' => __('Event created successfully', 'wp-calendar-manager'), 'event_id' => $event_id)));
        } else {
            error_log('WCM: Failed to create event: ' . $wpdb->last_error);
            echo json_encode(array('success' => false, 'data' => __('Error creating event', 'wp-calendar-manager') . ': ' . $wpdb->last_error));
        }
        
        wp_die();
    }
    
    public function ajax_update_event() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendar_events')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $event_model = new WP_Event_Model();
        $event_model->ajax_update_event();
    }
    
    public function ajax_delete_event() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendar_events')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        global $wpdb;
        
        $event_id = intval($_POST['event_id']);
        $delete_future = isset($_POST['delete_future']) ? $_POST['delete_future'] === 'true' : false;
        
        if (empty($event_id)) {
            wp_send_json_error(__('Invalid event ID.', 'wp-calendar-manager'));
            return;
        }
        
        // Get event details first
        $event = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}wcm_events WHERE id = %d",
            $event_id
        ));
        
        if (!$event) {
            wp_send_json_error(__('Event not found.', 'wp-calendar-manager'));
            return;
        }
        
        // Check if this is a recurring event
        $is_recurring = !empty($event->recurrence_rule) && $event->recurrence_rule !== 'none';
        $is_child_event = strpos($event->recurrence_rule, 'child_of_') === 0;
        
        if ($is_recurring || $is_child_event) {
            if ($delete_future) {
                // Delete this event and all future occurrences
                if ($is_child_event) {
                    // Get parent event ID
                    $parent_id = str_replace('child_of_', '', $event->recurrence_rule);
                    
                    // Delete all child events from this date forward
                    $wpdb->query($wpdb->prepare(
                        "DELETE FROM {$wpdb->prefix}wcm_events 
                         WHERE recurrence_rule = %s 
                         AND start_datetime >= %s",
                        'child_of_' . $parent_id,
                        $event->start_datetime
                    ));
                } else {
                    // This is the parent event, delete it and all children
                    $wpdb->delete(
                        $wpdb->prefix . 'wcm_events',
                        array('recurrence_rule' => 'child_of_' . $event_id),
                        array('%s')
                    );
                }
            }
            
            // Delete the current event
            $result = $wpdb->delete(
                $wpdb->prefix . 'wcm_events',
                array('id' => $event_id),
                array('%d')
            );
        } else {
            // Regular event deletion
            $result = $wpdb->delete(
                $wpdb->prefix . 'wcm_events',
                array('id' => $event_id),
                array('%d')
            );
        }
        
        if ($result !== false) {
            wp_send_json_success(__('Event deleted successfully.', 'wp-calendar-manager'));
        } else {
            wp_send_json_error(__('Failed to delete event.', 'wp-calendar-manager'));
        }
    }
    
    public function ajax_get_calendars() {
        // Clean output buffer to prevent HTML contamination
        ob_clean();
        
        // Check nonce
        check_ajax_referer('wcm_nonce', 'nonce');
        
        // Check permissions
        if (!current_user_can('manage_calendar_events')) {
            wp_send_json_error(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        try {
            global $wpdb;
            $table_name = $wpdb->prefix . 'wcm_calendars';
            
            $calendars = $wpdb->get_results(
                "SELECT * FROM $table_name WHERE is_active = 1 ORDER BY name",
                ARRAY_A
            );
            
            wp_send_json_success($calendars);
            
        } catch (Exception $e) {
            wp_send_json_error('Error loading calendars: ' . $e->getMessage());
        }
    }
    
    public function ajax_create_calendar() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendars')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $calendar_model = new WP_Calendar_Model();
        $calendar_model->ajax_create_calendar();
    }
    
    public function ajax_update_calendar() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendars')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $calendar_model = new WP_Calendar_Model();
        $calendar_model->ajax_update_calendar();
    }
    
    public function ajax_delete_calendar() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendars')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $calendar_model = new WP_Calendar_Model();
        $calendar_model->ajax_delete_calendar();
    }
    
    public function ajax_get_events_public() {
        check_ajax_referer('wcm_public_nonce', 'nonce');
        
        // Public events (read-only)
        $event_model = new WP_Event_Model();
        $event_model->ajax_get_public_events();
    }
    
    /**
     * Get single event (admin only)
     */
    public function ajax_get_event() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendar_events')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $event_id = absint($_GET['id'] ?? 0);
        if (!$event_id) {
            wp_send_json_error(__('Invalid event ID', 'wp-calendar-manager'));
        }
        
        $event_model = new WP_Event_Model();
        $event = $event_model->find_by_id($event_id);
        
        if ($event) {
            wp_send_json_success(array('event' => $event));
        } else {
            wp_send_json_error(__('Event not found', 'wp-calendar-manager'));
        }
    }
    
    /**
     * Get events list for admin table
     */
    public function ajax_get_events_list() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendar_events')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $calendar_id = isset($_GET['calendar_id']) ? absint($_GET['calendar_id']) : null;
        
        $event_model = new WP_Event_Model();
        $events = $event_model->get_all_events(50, 0, $calendar_id);
        
        ob_start();
        if (!empty($events)):
            foreach ($events as $event): ?>
                <tr data-event-id="<?php echo esc_attr($event['id']); ?>">
                    <td>
                        <strong><?php echo esc_html($event['title']); ?></strong>
                        <div class="row-actions">
                            <span class="edit">
                                <a href="#" class="wcm-edit-event"><?php _e('Edit', 'wp-calendar-manager'); ?></a> |
                            </span>
                            <span class="delete">
                                <a href="#" class="wcm-delete-event" style="color: #a00;"><?php _e('Delete', 'wp-calendar-manager'); ?></a>
                            </span>
                        </div>
                    </td>
                    <td>
                        <span class="wcm-calendar-color" style="background-color: <?php echo esc_attr($event['calendar_color']); ?>;"></span>
                        <?php echo esc_html($event['calendar_name']); ?>
                    </td>
                    <td><?php echo esc_html(date('Y-m-d H:i', strtotime($event['start_datetime']))); ?></td>
                    <td><?php echo $event['end_datetime'] ? esc_html(date('Y-m-d H:i', strtotime($event['end_datetime']))) : '-'; ?></td>
                    <td><?php echo esc_html($event['created_by_name']); ?></td>
                    <td>
                        <span class="wcm-status wcm-status-<?php echo esc_attr($event['status']); ?>">
                            <?php echo esc_html(ucfirst($event['status'])); ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach;
        else: ?>
            <tr>
                <td colspan="6"><?php _e('No events found.', 'wp-calendar-manager'); ?></td>
            </tr>
        <?php endif;
        
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html));
    }
    
    /**
     * Create recurring events - SIMPLE with until_date
     * Repite el evento hasta la fecha especificada en recurrence_until_date
     */
    private function create_recurring_events($event_id, $recurrence_type, $end_date, $event_data) {
        global $wpdb;
        
        if (empty($recurrence_type) || $recurrence_type === 'none') {
            return array();
        }
        
        // Si no hay fecha final, usar 2 meses por defecto
        if (empty($end_date)) {
            $end_date = date('Y-m-d', strtotime('+2 months'));
        }
        
        // Actualizar el evento original con la fecha hasta
        $wpdb->update(
            $wpdb->prefix . 'wcm_events',
            array('recurrence_until_date' => $end_date),
            array('id' => $event_id),
            array('%s'),
            array('%d')
        );
        
        // Obtener fecha del evento original
        $original_start = new DateTime($event_data['start_datetime']);
        $original_end = $event_data['end_datetime'] ? new DateTime($event_data['end_datetime']) : null;
        $until_date = new DateTime($end_date);
        
        $created_events = array();
        $current_date = clone $original_start;
        
        // Crear eventos hasta la fecha límite
        while (true) {
            // Avanzar según el tipo de recurrencia
            if ($recurrence_type === 'weekly') {
                $current_date->add(new DateInterval('P1W')); // +1 semana
            } elseif ($recurrence_type === 'weekdays') {
                // Avanzar al siguiente día laborable
                do {
                    $current_date->add(new DateInterval('P1D'));
                } while ($current_date->format('N') > 5); // Solo L-V
            }
            
            // Si pasamos la fecha límite, parar
            if ($current_date > $until_date) {
                break;
            }
            
            // Calcular fecha de fin para esta ocurrencia
            $current_end = null;
            if ($original_end) {
                $duration = $original_start->diff($original_end);
                $current_end = clone $current_date;
                $current_end->add($duration);
            }
            
            // Crear el evento recurrente
            $result = $wpdb->insert(
                $wpdb->prefix . 'wcm_events',
                array(
                    'calendar_id' => $event_data['calendar_id'],
                    'title' => $event_data['title'],
                    'description' => $event_data['description'],
                    'start_datetime' => $current_date->format('Y-m-d H:i:s'),
                    'end_datetime' => $current_end ? $current_end->format('Y-m-d H:i:s') : null,
                    'location' => $event_data['location'],
                    'status' => $event_data['status'],
                    'created_by' => $event_data['created_by'],
                    'created_at' => current_time('mysql'),
                    'recurrence_rule' => 'child_of_' . $event_id,
                    'recurrence_until_date' => $end_date,
                    'is_all_day' => $event_data['is_all_day']
                ),
                array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d')
            );
            
            if ($result !== false) {
                $created_events[] = $wpdb->insert_id;
            }
        }
        
        return $created_events;
    }
    
    /**
     * Calendar shortcode
     */
    public function calendar_shortcode($atts) {
        $atts = shortcode_atts(array(
            'calendars' => 'all',
            'height' => '600',
            'view' => 'month',
            'readonly' => 'false'
        ), $atts, 'wp_calendar');
        
        $public = new WP_Calendar_Public();
        return $public->display_calendar($atts);
    }
}

// Initialize the plugin immediately
WP_Calendar_Manager::get_instance();