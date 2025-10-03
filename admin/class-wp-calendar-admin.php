<?php

/**
 * Admin class for WP Calendar Manager
 * 
 * Handles all admin interface pages and functionality
 */
class WP_Calendar_Admin {
    
    private $calendar_model;
    private $event_model;
    private $group_model;
    
    public function __construct() {
        $this->calendar_model = new WP_Calendar_Model();
        $this->event_model = new WP_Event_Model();
        $this->group_model = new WP_Group_Model();
    }
    
    /**
     * Display main dashboard
     */
    public function display_dashboard() {
        $user_id = get_current_user_id();
        
        // Get calendars from database directly (simplified)
        global $wpdb;
        $table_name = $wpdb->prefix . 'wcm_calendars';
        $user_calendars = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name WHERE (owner_id = %d OR is_public = 1) AND is_active = 1 ORDER BY name",
                $user_id
            ), 
            ARRAY_A
        );
        
        // Debug calendarios disponibles (temporal)
        include_once plugin_dir_path(__FILE__) . '../debug-calendars.php';
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Calendar Manager', 'wp-calendar-manager'); ?></h1>
            
            <?php if (current_user_can('manage_calendars')): ?>
            <a href="<?php echo admin_url('admin.php?page=wp-calendar-add'); ?>" class="page-title-action">
                <?php _e('Add New Calendar', 'wp-calendar-manager'); ?>
            </a>
            <?php endif; ?>
            
            <hr class="wp-header-end">
            
            <div id="dashboard-widgets-wrap">
                <div id="dashboard-widgets" class="metabox-holder">
                    
                    <!-- Calendar View Widget -->
                    <div class="postbox-container" style="width: 70%;">
                        <div id="normal-sortables" class="meta-box-sortables ui-sortable">
                            <div class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle">
                                        <?php _e('Calendar View', 'wp-calendar-manager'); ?>
                                    </h2>
                                </div>
                                <div class="inside">
                                    <div id="wcm-admin-calendar" style="height: 600px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sidebar -->
                    <div class="postbox-container" style="width: 28%; margin-left: 2%;">
                        <div id="side-sortables" class="meta-box-sortables ui-sortable">
                            
                            <!-- My Calendars Widget -->
                            <div class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle">
                                        <?php _e('My Calendars', 'wp-calendar-manager'); ?>
                                    </h2>
                                </div>
                                <div class="inside">
                                    <div id="wcm-calendar-list">
                                        <?php if (!empty($user_calendars)): ?>
                                            <?php foreach ($user_calendars as $calendar): ?>
                                                <div class="wcm-calendar-item" data-calendar-id="<?php echo esc_attr($calendar['id']); ?>">
                                                    <label>
                                                        <input type="checkbox" class="wcm-calendar-toggle" 
                                                               value="<?php echo esc_attr($calendar['id']); ?>" checked>
                                                        <span class="wcm-calendar-color" 
                                                              style="background-color: <?php echo esc_attr($calendar['color']); ?>;"></span>
                                                        <?php echo esc_html($calendar['name']); ?>
                                                        <small>(owner)</small>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p><?php _e('No calendars found.', 'wp-calendar-manager'); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Quick Add Event Widget -->
                            <div class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle">
                                        <?php _e('Quick Add Event', 'wp-calendar-manager'); ?>
                                    </h2>
                                </div>
                                <div class="inside">
                                    <form id="wcm-quick-add-event">
                                        <p>
                                            <label for="wcm-event-title"><?php _e('Title', 'wp-calendar-manager'); ?></label>
                                            <input type="text" id="wcm-event-title" name="title" class="widefat" required>
                                        </p>
                                        <p>
                                            <label for="wcm-event-calendar"><?php _e('Calendar', 'wp-calendar-manager'); ?></label>
                                            <select id="wcm-event-calendar" name="calendar_id" class="widefat" required>
                                                <option value=""><?php _e('Select Calendar', 'wp-calendar-manager'); ?></option>
                                                <?php foreach ($user_calendars as $calendar): ?>
                                                    <option value="<?php echo esc_attr($calendar['id']); ?>" <?php selected($calendar['is_default'], 1); ?>>
                                                        <?php echo esc_html($calendar['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </p>
                                        <p>
                                            <label for="wcm-event-start"><?php _e('Start Date/Time', 'wp-calendar-manager'); ?></label>
                                            <input type="datetime-local" id="wcm-event-start" name="start_datetime" class="widefat" required>
                                        </p>
                                        <p>
                                            <label for="wcm-event-end"><?php _e('End Date/Time', 'wp-calendar-manager'); ?></label>
                                            <input type="datetime-local" id="wcm-event-end" name="end_datetime" class="widefat">
                                        </p>
                                        <p>
                                            <label>
                                                <input type="checkbox" id="wcm-event-all-day" name="is_all_day">
                                                <?php _e('All Day Event', 'wp-calendar-manager'); ?>
                                            </label>
                                        </p>
                                        <p>
                                            <label for="wcm-event-recurrence"><?php _e('Repeat', 'wp-calendar-manager'); ?></label>
                                            <select id="wcm-event-recurrence" name="recurrence_type" class="widefat">
                                                <option value="none"><?php _e('No repeat', 'wp-calendar-manager'); ?></option>
                                                <optgroup label="<?php _e('Daily', 'wp-calendar-manager'); ?>">
                                                    <option value="daily"><?php _e('Every day', 'wp-calendar-manager'); ?></option>
                                                    <option value="weekdays"><?php _e('Monday to Friday only', 'wp-calendar-manager'); ?></option>
                                                </optgroup>
                                                <optgroup label="<?php _e('Weekly', 'wp-calendar-manager'); ?>">
                                                    <option value="weekly"><?php _e('Same day every week', 'wp-calendar-manager'); ?></option>
                                                </optgroup>
                                                <optgroup label="<?php _e('Monthly', 'wp-calendar-manager'); ?>">
                                                    <option value="monthly"><?php _e('Same date every month', 'wp-calendar-manager'); ?></option>
                                                </optgroup>
                                            </select>
                                            <small class="description">
                                                <?php _e('Choose how often this event should repeat', 'wp-calendar-manager'); ?>
                                            </small>
                                        </p>
                                        <p id="wcm-recurrence-options" class="wcm-recurrence-end-field">
                                            <label for="wcm-event-end-date"><?php _e('Repeat until', 'wp-calendar-manager'); ?></label>
                                            <input type="date" id="wcm-event-end-date" name="recurrence_end_date" class="widefat">
                                            <small class="description"><?php _e('Leave empty to repeat indefinitely', 'wp-calendar-manager'); ?></small>
                                        </p>
                                        <p>
                                            <label for="wcm-event-description"><?php _e('Description', 'wp-calendar-manager'); ?></label>
                                            <textarea id="wcm-event-description" name="description" class="widefat" rows="3"></textarea>
                                        </p>
                                        <p>
                                            <button type="submit" class="button button-primary button-large">
                                                <?php _e('Add Event', 'wp-calendar-manager'); ?>
                                            </button>
                                        </p>
                                    </form>
                                </div>
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        
        <!-- Event Modal -->
        <div id="wcm-event-modal" style="display: none;">
            <div class="wcm-modal-content">
                <div class="wcm-modal-header">
                    <h3 id="wcm-modal-title"><?php _e('Event Details', 'wp-calendar-manager'); ?></h3>
                    <span class="wcm-modal-close">&times;</span>
                </div>
                <div class="wcm-modal-body">
                    <form id="wcm-event-form">
                        <input type="hidden" id="wcm-modal-event-id" name="id">
                        <p>
                            <label for="wcm-modal-event-title"><?php _e('Title', 'wp-calendar-manager'); ?></label>
                            <input type="text" id="wcm-modal-event-title" name="title" class="widefat" required>
                        </p>
                        <p>
                            <label for="wcm-modal-event-calendar"><?php _e('Calendar', 'wp-calendar-manager'); ?></label>
                            <select id="wcm-modal-event-calendar" name="calendar_id" class="widefat" required>
                                <option value=""><?php _e('Select Calendar', 'wp-calendar-manager'); ?></option>
                                <?php foreach ($user_calendars as $calendar): ?>
                                    <option value="<?php echo esc_attr($calendar['id']); ?>">
                                        <?php echo esc_html($calendar['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                        <p>
                            <label for="wcm-modal-event-start"><?php _e('Start Date/Time', 'wp-calendar-manager'); ?></label>
                            <input type="datetime-local" id="wcm-modal-event-start" name="start_datetime" class="widefat" required>
                        </p>
                        <p>
                            <label for="wcm-modal-event-end"><?php _e('End Date/Time', 'wp-calendar-manager'); ?></label>
                            <input type="datetime-local" id="wcm-modal-event-end" name="end_datetime" class="widefat">
                        </p>
                        <p>
                            <label>
                                <input type="checkbox" id="wcm-modal-event-all-day" name="is_all_day">
                                <?php _e('All Day Event', 'wp-calendar-manager'); ?>
                            </label>
                        </p>
                        <p>
                            <label for="wcm-modal-event-recurrence"><?php _e('Repeat', 'wp-calendar-manager'); ?></label>
                            <select id="wcm-modal-event-recurrence" name="recurrence_type" class="widefat">
                                <option value="none"><?php _e('No repeat', 'wp-calendar-manager'); ?></option>
                                <optgroup label="<?php _e('Daily', 'wp-calendar-manager'); ?>">
                                    <option value="daily"><?php _e('Every day', 'wp-calendar-manager'); ?></option>
                                    <option value="weekdays"><?php _e('Monday to Friday only', 'wp-calendar-manager'); ?></option>
                                </optgroup>
                                <optgroup label="<?php _e('Weekly', 'wp-calendar-manager'); ?>">
                                    <option value="weekly"><?php _e('Same day every week', 'wp-calendar-manager'); ?></option>
                                </optgroup>
                                <optgroup label="<?php _e('Monthly', 'wp-calendar-manager'); ?>">
                                    <option value="monthly"><?php _e('Same date every month', 'wp-calendar-manager'); ?></option>
                                </optgroup>
                            </select>
                            <small class="description">
                                <?php _e('Choose how often this event should repeat', 'wp-calendar-manager'); ?>
                            </small>
                        </p>
                        <p id="wcm-modal-recurrence-options" style="display: none;">
                            <label for="wcm-modal-event-end-date"><?php _e('Repeat until', 'wp-calendar-manager'); ?></label>
                            <input type="date" id="wcm-modal-event-end-date" name="recurrence_end_date" class="widefat">
                            <small class="description"><?php _e('Leave empty to repeat indefinitely', 'wp-calendar-manager'); ?></small>
                        </p>
                        <p>
                            <label for="wcm-modal-event-location"><?php _e('Location', 'wp-calendar-manager'); ?></label>
                            <input type="text" id="wcm-modal-event-location" name="location" class="widefat">
                        </p>
                        <p>
                            <label for="wcm-modal-event-description"><?php _e('Description', 'wp-calendar-manager'); ?></label>
                            <textarea id="wcm-modal-event-description" name="description" class="widefat" rows="4"></textarea>
                        </p>
                        <div class="wcm-modal-footer">
                            <button type="button" class="button" id="wcm-modal-delete">
                                <?php _e('Delete', 'wp-calendar-manager'); ?>
                            </button>
                            <button type="submit" class="button button-primary">
                                <?php _e('Save Changes', 'wp-calendar-manager'); ?>
                            </button>
                        </div>
                    </form>
                </div>
                            </div>
                            
                            <!-- Quick Add Event Widget -->
                            <div class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle">
                                        <?php _e('Quick Add Event', 'wp-calendar-manager'); ?>
                                    </h2>
                                </div>
                                <div class="inside">
                                    <form id="wcm-quick-add-event">
                                        <p>
                                            <label for="wcm-event-title"><?php _e('Title', 'wp-calendar-manager'); ?></label>
                                            <input type="text" id="wcm-event-title" name="title" class="widefat" required>
                                        </p>
                                        <p>
                                            <label for="wcm-event-calendar"><?php _e('Calendar', 'wp-calendar-manager'); ?></label>
                                            <select id="wcm-event-calendar" name="calendar_id" class="widefat" required>
                                                <option value=""><?php _e('Select Calendar', 'wp-calendar-manager'); ?></option>
                                                <?php foreach ($user_calendars as $calendar): ?>
                                                    <option value="<?php echo esc_attr($calendar['id']); ?>" <?php selected($calendar['is_default'], 1); ?>>
                                                        <?php echo esc_html($calendar['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </p>
                                        <p>
                                            <label for="wcm-event-start"><?php _e('Start Date/Time', 'wp-calendar-manager'); ?></label>
                                            <input type="datetime-local" id="wcm-event-start" name="start_datetime" class="widefat" required>
                                        </p>
                                        <p>
                                            <label for="wcm-event-end"><?php _e('End Date/Time', 'wp-calendar-manager'); ?></label>
                                            <input type="datetime-local" id="wcm-event-end" name="end_datetime" class="widefat">
                                        </p>
                                        <p>
                                            <label>
                                                <input type="checkbox" id="wcm-event-all-day" name="is_all_day">
                                                <?php _e('All Day Event', 'wp-calendar-manager'); ?>
                                            </label>
                                        </p>
                                        <p>
                                            <label for="wcm-event-recurrence"><?php _e('Repeat', 'wp-calendar-manager'); ?></label>
                                            <select id="wcm-event-recurrence" name="recurrence_type" class="widefat">
                                                <option value="none"><?php _e('No repeat', 'wp-calendar-manager'); ?></option>
                                                <optgroup label="<?php _e('Daily', 'wp-calendar-manager'); ?>">
                                                    <option value="daily"><?php _e('Every day', 'wp-calendar-manager'); ?></option>
                                                    <option value="weekdays"><?php _e('Monday to Friday only', 'wp-calendar-manager'); ?></option>
                                                </optgroup>
                                                <optgroup label="<?php _e('Weekly', 'wp-calendar-manager'); ?>">
                                                    <option value="weekly"><?php _e('Same day every week', 'wp-calendar-manager'); ?></option>
                                                </optgroup>
                                                <optgroup label="<?php _e('Monthly', 'wp-calendar-manager'); ?>">
                                                    <option value="monthly"><?php _e('Same date every month', 'wp-calendar-manager'); ?></option>
                                                </optgroup>
                                            </select>
                                        </p>
                                        <div id="wcm-recurrence-options" style="display: none;">
                                            <p>
                                                <label for="wcm-event-end-date"><?php _e('End Repeat', 'wp-calendar-manager'); ?></label>
                                                <input type="date" id="wcm-event-end-date" name="recurrence_until_date" class="widefat">
                                                <small class="description"><?php _e('Leave empty for no end date', 'wp-calendar-manager'); ?></small>
                                            </p>
                                        </div>
                                        <p>
                                            <button type="submit" class="button button-primary widefat">
                                                <?php _e('Add Event', 'wp-calendar-manager'); ?>
                                            </button>
                                        </p>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Event Modal -->
            <div id="wcm-event-modal" style="display: none;">
                <div class="wcm-modal-content">
                    <div class="wcm-modal-header">
                        <h3 id="wcm-modal-title"><?php _e('Event Details', 'wp-calendar-manager'); ?></h3>
                        <span class="wcm-modal-close">&times;</span>
                    </div>
                    <div class="wcm-modal-body">
                        <form id="wcm-event-form">
                            <input type="hidden" id="wcm-modal-event-id" name="id">
                            <p>
                                <label for="wcm-modal-event-title"><?php _e('Title', 'wp-calendar-manager'); ?></label>
                                <input type="text" id="wcm-modal-event-title" name="title" class="widefat" required>
                            </p>
                            <p>
                                <label for="wcm-modal-event-calendar"><?php _e('Calendar', 'wp-calendar-manager'); ?></label>
                                <select id="wcm-modal-event-calendar" name="calendar_id" class="widefat" required>
                                    <option value=""><?php _e('Select Calendar', 'wp-calendar-manager'); ?></option>
                                    <?php foreach ($user_calendars as $calendar): ?>
                                        <option value="<?php echo esc_attr($calendar['id']); ?>">
                                            <?php echo esc_html($calendar['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </p>
                            <p>
                                <label for="wcm-modal-event-start"><?php _e('Start Date/Time', 'wp-calendar-manager'); ?></label>
                                <input type="datetime-local" id="wcm-modal-event-start" name="start_datetime" class="widefat" required>
                            </p>
                            <p>
                                <label for="wcm-modal-event-end"><?php _e('End Date/Time', 'wp-calendar-manager'); ?></label>
                                <input type="datetime-local" id="wcm-modal-event-end" name="end_datetime" class="widefat">
                            </p>
                            <p>
                                <label>
                                    <input type="checkbox" id="wcm-modal-event-all-day" name="is_all_day">
                                    <?php _e('All Day Event', 'wp-calendar-manager'); ?>
                                </label>
                            </p>
                            <p>
                                <label for="wcm-modal-event-recurrence"><?php _e('Repeat', 'wp-calendar-manager'); ?></label>
                                <select id="wcm-modal-event-recurrence" name="recurrence_type" class="widefat">
                                    <option value="none"><?php _e('No repeat', 'wp-calendar-manager'); ?></option>
                                    <optgroup label="<?php _e('Daily', 'wp-calendar-manager'); ?>">
                                        <option value="daily"><?php _e('Every day', 'wp-calendar-manager'); ?></option>
                                        <option value="weekdays"><?php _e('Monday to Friday only', 'wp-calendar-manager'); ?></option>
                                    </optgroup>
                                    <optgroup label="<?php _e('Weekly', 'wp-calendar-manager'); ?>">
                                        <option value="weekly"><?php _e('Same day every week', 'wp-calendar-manager'); ?></option>
                                    </optgroup>
                                    <optgroup label="<?php _e('Monthly', 'wp-calendar-manager'); ?>">
                                        <option value="monthly"><?php _e('Same date every month', 'wp-calendar-manager'); ?></option>
                                    </optgroup>
                                </select>
                            </p>
                            <div id="wcm-modal-recurrence-options" style="display: none;">
                                <p>
                                    <label for="wcm-modal-event-end-date"><?php _e('End Repeat', 'wp-calendar-manager'); ?></label>
                                    <input type="date" id="wcm-modal-event-end-date" name="recurrence_until_date" class="widefat">
                                    <small class="description"><?php _e('Leave empty for no end date', 'wp-calendar-manager'); ?></small>
                                </p>
                            </div>
                            <p>
                                <label for="wcm-modal-event-location"><?php _e('Location', 'wp-calendar-manager'); ?></label>
                                <input type="text" id="wcm-modal-event-location" name="location" class="widefat">
                            </p>
                            <p>
                                <label for="wcm-modal-event-description"><?php _e('Description', 'wp-calendar-manager'); ?></label>
                                <textarea id="wcm-modal-event-description" name="description" class="widefat" rows="3"></textarea>
                            </p>
                        </form>
                    </div>
                    <div class="wcm-modal-footer">
                        <button type="button" class="button" id="wcm-modal-delete">
                            <?php _e('Delete', 'wp-calendar-manager'); ?>
                        </button>
                        <button type="submit" class="button button-primary">
                            <?php _e('Save Changes', 'wp-calendar-manager'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }    /**
     * Display add calendar page
     */
    public function display_add_calendar() {
        if (!current_user_can('manage_calendars')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        ?>
        <div class="wrap">
            <h1><?php _e('Add New Calendar', 'wp-calendar-manager'); ?></h1>
            
            <form method="post" id="wcm-add-calendar-form">
                <?php wp_nonce_field('wcm_add_calendar', 'wcm_nonce'); ?>
                
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="calendar-name"><?php _e('Calendar Name', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="calendar-name" name="name" class="regular-text" required>
                                <p class="description"><?php _e('Enter a name for this calendar', 'wp-calendar-manager'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="calendar-description"><?php _e('Description', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <textarea id="calendar-description" name="description" class="large-text" rows="3"></textarea>
                                <p class="description"><?php _e('Optional description for this calendar', 'wp-calendar-manager'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="calendar-color"><?php _e('Color', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <input type="color" id="calendar-color" name="color" value="#007bff">
                                <p class="description"><?php _e('Choose a color for this calendar', 'wp-calendar-manager'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="calendar-public"><?php _e('Visibility', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" id="calendar-public" name="is_public">
                                    <?php _e('Make this calendar public (visible to all users)', 'wp-calendar-manager'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="calendar-owner"><?php _e('Owner', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <?php
                                wp_dropdown_users(array(
                                    'name' => 'owner_id',
                                    'id' => 'calendar-owner',
                                    'selected' => get_current_user_id(),
                                    'show_option_none' => __('Select User', 'wp-calendar-manager')
                                ));
                                ?>
                                <p class="description"><?php _e('Select the owner of this calendar', 'wp-calendar-manager'); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" class="button button-primary" value="<?php esc_attr_e('Create Calendar', 'wp-calendar-manager'); ?>">
                    <a href="<?php echo admin_url('admin.php?page=wp-calendar-manager'); ?>" class="button">
                        <?php _e('Cancel', 'wp-calendar-manager'); ?>
                    </a>
                </p>
            </form>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#wcm-add-calendar-form').on('submit', function(e) {
                e.preventDefault();
                
                var formData = $(this).serialize();
                formData += '&action=wcm_create_calendar&nonce=' + wcm_ajax.nonce;
                
                $.post(wcm_ajax.ajax_url, formData, function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        window.location.href = '<?php echo admin_url('admin.php?page=wp-calendar-manager'); ?>';
                    } else {
                        alert(response.data || 'Error creating calendar');
                    }
                }).fail(function() {
                    alert('Network error. Please try again.');
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Display edit calendar page
     */
    public function display_edit_calendar() {
        if (!current_user_can('manage_calendars')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $user_id = get_current_user_id();
        
        // Get user calendars
        global $wpdb;
        $table_name = $wpdb->prefix . 'wcm_calendars';
        $user_calendars = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *, 
                 CASE WHEN owner_id = %d THEN 'owner' ELSE 'shared' END as user_role
                 FROM $table_name 
                 WHERE (owner_id = %d OR is_public = 1) AND is_active = 1 
                 ORDER BY is_default DESC, name",
                $user_id, $user_id
            ), 
            ARRAY_A
        );
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Modificar Calendario', 'wp-calendar-manager'); ?></h1>
            <hr class="wp-header-end">
            
            <!-- Notifications -->
            <div id="wcm-notifications"></div>
            
            <?php if (!empty($user_calendars)): ?>
            <!-- Calendars Management Table -->
            <table class="wp-list-table widefat fixed striped" style="margin-top: 15px;">
                <thead>
                    <tr>
                        <th style="width: 20px;"><span class="wcm-color-indicator">●</span></th>
                        <th><?php _e('Name', 'wp-calendar-manager'); ?></th>
                        <th><?php _e('Description', 'wp-calendar-manager'); ?></th>
                        <th style="text-align: center;"><?php _e('Public', 'wp-calendar-manager'); ?></th>
                        <th style="text-align: center;"><?php _e('Default', 'wp-calendar-manager'); ?></th>
                        <th style="text-align: center;"><?php _e('Events', 'wp-calendar-manager'); ?></th>
                        <th style="text-align: center;"><?php _e('Actions', 'wp-calendar-manager'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($user_calendars as $calendar): 
                        $events_count = $wpdb->get_var($wpdb->prepare(
                            "SELECT COUNT(*) FROM {$wpdb->prefix}wcm_events WHERE calendar_id = %d",
                            $calendar['id']
                        ));
                    ?>
                        <tr data-calendar-id="<?php echo esc_attr($calendar['id']); ?>" 
                            class="<?php echo $calendar['is_default'] ? 'wcm-default-calendar' : ''; ?>">
                            <td>
                                <span class="wcm-calendar-color" 
                                      style="display: inline-block; width: 16px; height: 16px; border-radius: 50%; background-color: <?php echo esc_attr($calendar['color']); ?>; border: 1px solid #ccc;"></span>
                            </td>
                            <td>
                                <strong>
                                    <span class="wcm-calendar-name" data-field="name">
                                        <?php echo esc_html($calendar['name']); ?>
                                    </span>
                                    <?php if ($calendar['is_default']): ?>
                                        <span class="wcm-default-badge"><?php _e('(Default)', 'wp-calendar-manager'); ?></span>
                                    <?php endif; ?>
                                </strong>
                                <div class="row-actions">
                                    <?php if ($calendar['user_role'] === 'owner'): ?>
                                        <span class="edit">
                                            <a href="#" class="wcm-edit-calendar" data-id="<?php echo esc_attr($calendar['id']); ?>">
                                                <?php _e('Edit', 'wp-calendar-manager'); ?>
                                            </a> |
                                        </span>
                                        <span class="delete">
                                            <a href="#" class="wcm-delete-calendar" data-id="<?php echo esc_attr($calendar['id']); ?>" 
                                               data-name="<?php echo esc_attr($calendar['name']); ?>">
                                                <?php _e('Delete', 'wp-calendar-manager'); ?>
                                            </a>
                                        </span>
                                    <?php else: ?>
                                        <span class="view"><?php _e('Shared Calendar', 'wp-calendar-manager'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="wcm-calendar-description" data-field="description">
                                    <?php echo esc_html($calendar['description'] ?: __('No description', 'wp-calendar-manager')); ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <span class="wcm-calendar-public" data-field="is_public">
                                    <?php if ($calendar['is_public']): ?>
                                        <span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span>
                                    <?php else: ?>
                                        <span class="dashicons dashicons-minus" style="color: #ddd;"></span>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($calendar['is_default']): ?>
                                    <span class="dashicons dashicons-star-filled" style="color: #ffb900;"></span>
                                <?php else: ?>
                                    <span class="dashicons dashicons-star-empty" style="color: #ddd;"></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <strong><?php echo intval($events_count); ?></strong>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($calendar['user_role'] === 'owner'): ?>
                                    <button type="button" class="button button-small wcm-edit-calendar" data-id="<?php echo esc_attr($calendar['id']); ?>">
                                        <?php _e('Edit', 'wp-calendar-manager'); ?>
                                    </button>
                                <?php else: ?>
                                    <em><?php _e('Read-only', 'wp-calendar-manager'); ?></em>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Edit Calendar Modal -->
            <div id="wcm-edit-calendar-modal" style="display: none;">
                <div class="wcm-modal-content">
                    <div class="wcm-modal-header">
                        <h3><?php _e('Edit Calendar', 'wp-calendar-manager'); ?></h3>
                        <span class="wcm-modal-close">&times;</span>
                    </div>
                    <div class="wcm-modal-body">
                        <form id="wcm-edit-calendar-form">
                            <input type="hidden" id="wcm-edit-calendar-id" name="id">
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="wcm-edit-calendar-name"><?php _e('Calendar Name', 'wp-calendar-manager'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" id="wcm-edit-calendar-name" name="name" class="regular-text" required>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="wcm-edit-calendar-description"><?php _e('Description', 'wp-calendar-manager'); ?></label>
                                    </th>
                                    <td>
                                        <textarea id="wcm-edit-calendar-description" name="description" class="large-text" rows="3"></textarea>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="wcm-edit-calendar-color"><?php _e('Color', 'wp-calendar-manager'); ?></label>
                                    </th>
                                    <td>
                                        <input type="color" id="wcm-edit-calendar-color" name="color" value="#007bff">
                                        <p class="description"><?php _e('Choose a color to identify this calendar.', 'wp-calendar-manager'); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="wcm-edit-calendar-public"><?php _e('Visibility', 'wp-calendar-manager'); ?></label>
                                    </th>
                                    <td>
                                        <label>
                                            <input type="checkbox" id="wcm-edit-calendar-public" name="is_public" value="1">
                                            <?php _e('Make this calendar public (visible to all users)', 'wp-calendar-manager'); ?>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="wcm-edit-calendar-default"><?php _e('Default Calendar', 'wp-calendar-manager'); ?></label>
                                    </th>
                                    <td>
                                        <label>
                                            <input type="checkbox" id="wcm-edit-calendar-default" name="is_default" value="1">
                                            <?php _e('Set as my default calendar', 'wp-calendar-manager'); ?>
                                        </label>
                                        <p class="description"><?php _e('New events will be added to your default calendar.', 'wp-calendar-manager'); ?></p>
                                    </td>
                                </tr>
                            </table>
                            
                            <div class="wcm-modal-footer">
                                <button type="button" class="button wcm-modal-close"><?php _e('Cancel', 'wp-calendar-manager'); ?></button>
                                <button type="submit" class="button button-primary">
                                    <?php _e('Update Calendar', 'wp-calendar-manager'); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
                <div class="notice notice-info">
                    <p><?php _e('No calendars found. Create your first calendar to get started!', 'wp-calendar-manager'); ?></p>
                    <p>
                        <a href="<?php echo admin_url('admin.php?page=wp-calendar-add'); ?>" class="button button-primary">
                            <?php _e('Create First Calendar', 'wp-calendar-manager'); ?>
                        </a>
                    </p>
                </div>
            <?php endif; ?>
            
        </div>
        <?php
    }
    
    /**
     * Display events page
     */
    public function display_events() {
        $events = $this->event_model->get_all_events(50, 0);
        $calendars = $this->calendar_model->get_all_calendars();
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Events', 'wp-calendar-manager'); ?></h1>
            <hr class="wp-header-end">
            
            <div class="tablenav top">
                <div class="alignleft actions">
                    <select id="wcm-filter-calendar">
                        <option value=""><?php _e('All Calendars', 'wp-calendar-manager'); ?></option>
                        <?php foreach ($calendars as $calendar): ?>
                            <option value="<?php echo esc_attr($calendar['id']); ?>">
                                <?php echo esc_html($calendar['name']); ?> (<?php echo esc_html($calendar['owner_name']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="button" id="wcm-apply-filter"><?php _e('Filter', 'wp-calendar-manager'); ?></button>
                </div>
            </div>
            
            <table class="wp-list-table widefat fixed striped events">
                <thead>
                    <tr>
                        <th class="manage-column"><?php _e('Title', 'wp-calendar-manager'); ?></th>
                        <th class="manage-column"><?php _e('Calendar', 'wp-calendar-manager'); ?></th>
                        <th class="manage-column"><?php _e('Start Date', 'wp-calendar-manager'); ?></th>
                        <th class="manage-column"><?php _e('End Date', 'wp-calendar-manager'); ?></th>
                        <th class="manage-column"><?php _e('Created By', 'wp-calendar-manager'); ?></th>
                        <th class="manage-column"><?php _e('Status', 'wp-calendar-manager'); ?></th>
                    </tr>
                </thead>
                <tbody id="wcm-events-tbody">
                    <?php if (!empty($events)): ?>
                        <?php foreach ($events as $event): ?>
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
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6"><?php _e('No events found.', 'wp-calendar-manager'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * Display settings page
     */
    public function display_settings() {
        if (!current_user_can('manage_calendars')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        // Handle form submission
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['wcm_settings_nonce'], 'wcm_settings')) {
            $default_view = sanitize_text_field($_POST['default_view']);
            $time_format = sanitize_text_field($_POST['time_format']);
            $week_starts = absint($_POST['week_starts']);
            $public_events = isset($_POST['public_events']) ? 1 : 0;
            
            update_option('wcm_default_view', $default_view);
            update_option('wcm_time_format', $time_format);
            update_option('wcm_week_starts', $week_starts);
            update_option('wcm_public_events', $public_events);
            
            echo '<div class="notice notice-success"><p>' . __('Settings saved.', 'wp-calendar-manager') . '</p></div>';
        }
        
        $default_view = get_option('wcm_default_view', 'month');
        $time_format = get_option('wcm_time_format', '24');
        $week_starts = get_option('wcm_week_starts', 1);
        $public_events = get_option('wcm_public_events', 0);
        
        ?>
        <div class="wrap">
            <h1><?php _e('Calendar Settings', 'wp-calendar-manager'); ?></h1>
            
            <form method="post">
                <?php wp_nonce_field('wcm_settings', 'wcm_settings_nonce'); ?>
                
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="default-view"><?php _e('Default View', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <select id="default-view" name="default_view">
                                    <option value="month" <?php selected($default_view, 'month'); ?>><?php _e('Month', 'wp-calendar-manager'); ?></option>
                                    <option value="week" <?php selected($default_view, 'week'); ?>><?php _e('Week', 'wp-calendar-manager'); ?></option>
                                    <option value="day" <?php selected($default_view, 'day'); ?>><?php _e('Day', 'wp-calendar-manager'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="time-format"><?php _e('Time Format', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <select id="time-format" name="time_format">
                                    <option value="12" <?php selected($time_format, '12'); ?>><?php _e('12 Hour (AM/PM)', 'wp-calendar-manager'); ?></option>
                                    <option value="24" <?php selected($time_format, '24'); ?>><?php _e('24 Hour', 'wp-calendar-manager'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="week-starts"><?php _e('Week Starts On', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <select id="week-starts" name="week_starts">
                                    <option value="0" <?php selected($week_starts, 0); ?>><?php _e('Sunday', 'wp-calendar-manager'); ?></option>
                                    <option value="1" <?php selected($week_starts, 1); ?>><?php _e('Monday', 'wp-calendar-manager'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="public-events"><?php _e('Public Events', 'wp-calendar-manager'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" id="public-events" name="public_events" <?php checked($public_events, 1); ?>>
                                    <?php _e('Allow public events to be displayed on frontend', 'wp-calendar-manager'); ?>
                                </label>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" class="button button-primary" value="<?php esc_attr_e('Save Settings', 'wp-calendar-manager'); ?>">
                </p>
            </form>
        </div>
        <?php
    }
}