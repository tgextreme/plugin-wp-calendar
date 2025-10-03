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
        // Load required files
        $this->load_dependencies();
        
        // Initialize hooks
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Admin hooks
        if (is_admin()) {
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
        
        // Load admin classes
        if (is_admin()) {
            require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'admin/class-wp-calendar-admin.php';
        }
        
        // Load public classes
        require_once WP_CALENDAR_MANAGER_PLUGIN_PATH . 'public/class-wp-calendar-public.php';
    }
    
    /**
     * Load text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain('wp-calendar-manager', false, dirname(WP_CALENDAR_MANAGER_BASENAME) . '/languages');
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        $database = new WP_Calendar_Database();
        $database->create_tables();
        
        // Add capabilities to administrator role
        $this->add_capabilities();
        
        // Flush rewrite rules
        flush_rewrite_rules();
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
                'error_generic' => __('An error occurred. Please try again.', 'wp-calendar-manager'),
            )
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
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendar_events')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        // Implementation will be in the Event model
        $event_model = new WP_Event_Model();
        $event_model->ajax_get_events();
    }
    
    public function ajax_create_event() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendar_events')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $event_model = new WP_Event_Model();
        $event_model->ajax_create_event();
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
        
        $event_model = new WP_Event_Model();
        $event_model->ajax_delete_event();
    }
    
    public function ajax_get_calendars() {
        check_ajax_referer('wcm_nonce', 'nonce');
        
        if (!current_user_can('manage_calendar_events')) {
            wp_die(__('You do not have sufficient permissions.', 'wp-calendar-manager'));
        }
        
        $calendar_model = new WP_Calendar_Model();
        $calendar_model->ajax_get_calendars();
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

// Initialize the plugin
add_action('init', function() {
    WP_Calendar_Manager::get_instance();
});