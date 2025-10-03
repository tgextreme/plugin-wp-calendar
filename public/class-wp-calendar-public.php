<?php

/**
 * Public class for WP Calendar Manager
 * 
 * Handles frontend display and shortcode functionality
 */
class WP_Calendar_Public {
    
    private $calendar_model;
    private $event_model;
    
    public function __construct() {
        $this->calendar_model = new WP_Calendar_Model();
        $this->event_model = new WP_Event_Model();
    }
    
    /**
     * Display calendar shortcode
     */
    public function display_calendar($atts) {
        $atts = shortcode_atts(array(
            'calendars' => 'all',
            'height' => '600',
            'view' => 'month',
            'readonly' => 'false'
        ), $atts);
        
        // Generate unique ID for this calendar instance
        $calendar_id = 'wcm-calendar-' . uniqid();
        
        // Get default settings
        $default_view = get_option('wcm_default_view', 'dayGridMonth');
        $time_format = get_option('wcm_time_format', '24');
        $week_starts = get_option('wcm_week_starts', 1);
        
        // Map view parameter
        $view_map = array(
            'month' => 'dayGridMonth',
            'week' => 'timeGridWeek',
            'day' => 'timeGridDay'
        );
        $initial_view = isset($view_map[$atts['view']]) ? $view_map[$atts['view']] : $default_view;
        
        // Get available calendars for the user
        $available_calendars = array();
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            $available_calendars = $this->calendar_model->get_user_calendars($user_id);
        } else {
            // Only public calendars for non-logged users
            if (get_option('wcm_public_events', 0)) {
                global $wpdb;
                $db = new WP_Calendar_Database();
                $table_name = $db->get_table_name('calendars');
                
                $available_calendars = $wpdb->get_results(
                    "SELECT * FROM {$table_name} WHERE is_public = 1 AND is_active = 1 ORDER BY name ASC",
                    ARRAY_A
                );
            }
        }
        
        // Filter calendars if specific ones are requested
        $display_calendars = $available_calendars;
        if ($atts['calendars'] !== 'all') {
            $requested_ids = array_map('trim', explode(',', $atts['calendars']));
            $display_calendars = array_filter($available_calendars, function($cal) use ($requested_ids) {
                return in_array($cal['id'], $requested_ids);
            });
        }
        
        ob_start();
        ?>
        <div class="wp-calendar-manager-frontend">
            
            <?php if (!empty($display_calendars)): ?>
                <!-- Calendar Controls -->
                <div class="wcm-calendar-controls">
                    <div class="wcm-calendar-list">
                        <h4><?php _e('Calendars', 'wp-calendar-manager'); ?></h4>
                        <?php foreach ($display_calendars as $calendar): ?>
                            <div class="wcm-calendar-item">
                                <label>
                                    <input type="checkbox" class="wcm-calendar-toggle" 
                                           value="<?php echo esc_attr($calendar['id']); ?>" 
                                           data-calendar-id="<?php echo esc_attr($calendar_id); ?>" checked>
                                    <span class="wcm-calendar-color" 
                                          style="background-color: <?php echo esc_attr($calendar['color']); ?>;"></span>
                                    <?php echo esc_html($calendar['name']); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Calendar Display -->
            <div id="<?php echo esc_attr($calendar_id); ?>" 
                 class="wcm-calendar-display" 
                 style="height: <?php echo esc_attr($atts['height']); ?>px;"
                 data-readonly="<?php echo esc_attr($atts['readonly']); ?>"
                 data-view="<?php echo esc_attr($initial_view); ?>"
                 data-time-format="<?php echo esc_attr($time_format); ?>"
                 data-week-starts="<?php echo esc_attr($week_starts); ?>">
            </div>
            
            <?php if (empty($display_calendars)): ?>
                <div class="wcm-no-calendars">
                    <?php if (!is_user_logged_in()): ?>
                        <p><?php _e('Please log in to view calendars.', 'wp-calendar-manager'); ?></p>
                    <?php else: ?>
                        <p><?php _e('No calendars available.', 'wp-calendar-manager'); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            WCMPublic.initCalendar('<?php echo esc_js($calendar_id); ?>');
        });
        </script>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Get events data for AJAX request
     */
    public function get_events_data($calendar_ids = null, $start = null, $end = null) {
        $events = array();
        
        if (is_user_logged_in()) {
            // Get events for logged-in users
            $user_id = get_current_user_id();
            $events = $this->event_model->get_events_by_date_range($user_id, $start, $end, $calendar_ids);
        } else {
            // Get public events only
            if (get_option('wcm_public_events', 0)) {
                global $wpdb;
                $db = new WP_Calendar_Database();
                $events_table = $db->get_table_name('events');
                $calendars_table = $db->get_table_name('calendars');
                
                $sql = "SELECT e.*, c.name as calendar_name, c.color as calendar_color
                        FROM {$events_table} e 
                        JOIN {$calendars_table} c ON e.calendar_id = c.id
                        WHERE c.is_public = 1 AND c.is_active = 1
                        AND e.visibility = 'public'";
                
                $params = array();
                
                if ($start && $end) {
                    $sql .= " AND (
                        (e.start_datetime BETWEEN %s AND %s) 
                        OR (e.end_datetime BETWEEN %s AND %s)
                        OR (e.start_datetime <= %s AND e.end_datetime >= %s)
                    )";
                    $params = array($start, $end, $start, $end, $start, $end);
                }
                
                if ($calendar_ids && !empty($calendar_ids)) {
                    $placeholders = implode(',', array_fill(0, count($calendar_ids), '%d'));
                    $sql .= " AND c.id IN ($placeholders)";
                    $params = array_merge($params, array_map('absint', $calendar_ids));
                }
                
                $sql .= " ORDER BY e.start_datetime ASC";
                
                if (!empty($params)) {
                    $events = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
                } else {
                    $events = $wpdb->get_results($sql, ARRAY_A);
                }
            }
        }
        
        // Format events for FullCalendar
        $formatted_events = array();
        foreach ($events as $event) {
            $formatted_event = array(
                'id' => $event['id'],
                'title' => $event['title'],
                'start' => $event['start_datetime'],
                'allDay' => (bool)$event['is_all_day'],
                'backgroundColor' => $event['calendar_color'],
                'borderColor' => $event['calendar_color'],
                'calendar' => array(
                    'id' => $event['calendar_id'],
                    'name' => $event['calendar_name']
                )
            );
            
            // Add end date if not all-day
            if (!$event['is_all_day'] && $event['end_datetime']) {
                $formatted_event['end'] = $event['end_datetime'];
            }
            
            // Add additional info only for logged-in users or if event is public
            if (is_user_logged_in() || (!is_user_logged_in() && $event['visibility'] === 'public')) {
                $formatted_event['description'] = $event['description'] ?? '';
                $formatted_event['location'] = $event['location'] ?? '';
            }
            
            $formatted_events[] = $formatted_event;
        }
        
        return $formatted_events;
    }
}