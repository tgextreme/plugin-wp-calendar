<?php
/**
 * Script para forzar reactivación del plugin y crear datos por defecto
 * Ejecutar una sola vez desde el navegador
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');

// Verificar permisos
if (!current_user_can('manage_options')) {
    wp_die('Acceso denegado - Se requieren permisos de administrador');
}

echo '<html><head><title>Reactivación WP Calendar Manager</title></head><body>';
echo '<h1>Forzar Reactivación y Setup</h1>';
echo '<style>body { font-family: Arial; margin: 20px; } .error { color: red; } .success { color: green; } .warning { color: orange; }</style>';

// Incluir las clases necesarias
require_once(dirname(__FILE__) . '/includes/class-wp-calendar-database.php');

try {
    echo '<h2>1. Verificando estado actual...</h2>';
    
    // Verificar si las tablas existen
    global $wpdb;
    $calendars_table = $wpdb->prefix . 'wcm_calendars';
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$calendars_table'") == $calendars_table;
    
    echo '<p>Tabla calendarios existe: ' . ($table_exists ? '<span class="success">Sí</span>' : '<span class="error">No</span>') . '</p>';
    
    if ($table_exists) {
        $calendar_count = $wpdb->get_var("SELECT COUNT(*) FROM $calendars_table");
        echo '<p>Calendarios existentes: <strong>' . $calendar_count . '</strong></p>';
    }
    
    echo '<h2>2. Recreando tablas...</h2>';
    
    // Instanciar la clase de base de datos
    $database = new WP_Calendar_Database();
    
    // Crear tablas (dbDelta las actualiza si existen)
    $database->create_tables();
    echo '<p class="success">✓ Tablas creadas/actualizadas correctamente</p>';
    
    echo '<h2>3. Verificando resultado...</h2>';
    
    // Verificar nuevamente
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$calendars_table'") == $calendars_table;
    echo '<p>Tabla calendarios existe: ' . ($table_exists ? '<span class="success">Sí</span>' : '<span class="error">No</span>') . '</p>';
    
    if ($table_exists) {
        $calendar_count = $wpdb->get_var("SELECT COUNT(*) FROM $calendars_table");
        echo '<p>Calendarios existentes: <strong>' . $calendar_count . '</strong></p>';
        
        if ($calendar_count > 0) {
            echo '<h3>Calendarios disponibles:</h3>';
            $calendars = $wpdb->get_results("SELECT * FROM $calendars_table");
            echo '<ul>';
            foreach ($calendars as $calendar) {
                echo '<li>ID: ' . $calendar->id . ' - ' . esc_html($calendar->name) . ' (Propietario: ' . $calendar->owner_id . ', Activo: ' . ($calendar->is_active ? 'Sí' : 'No') . ')</li>';
            }
            echo '</ul>';
        }
        
        // Test de consulta del admin
        $user_id = get_current_user_id();
        $user_calendars = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $calendars_table WHERE (owner_id = %d OR is_public = 1) AND is_active = 1 ORDER BY name",
                $user_id
            )
        );
        
        echo '<h3>Consulta del admin para usuario ' . $user_id . ':</h3>';
        echo '<p>Calendarios disponibles: <strong>' . count($user_calendars) . '</strong></p>';
        
        if (count($user_calendars) > 0) {
            echo '<p class="success">✓ El problema del dropdown debería estar resuelto</p>';
            echo '<p><strong>Calendarios disponibles para el usuario:</strong></p>';
            echo '<ul>';
            foreach ($user_calendars as $calendar) {
                echo '<li>' . esc_html($calendar->name) . ' (ID: ' . $calendar->id . ')</li>';
            }
            echo '</ul>';
        } else {
            echo '<p class="warning">⚠ Aún no hay calendarios disponibles para este usuario</p>';
            
            // Crear un calendario específico para este usuario
            $result = $wpdb->insert(
                $calendars_table,
                array(
                    'name' => 'Mi Calendario Principal',
                    'description' => 'Calendario principal del usuario',
                    'color' => '#007bff',
                    'owner_id' => $user_id,
                    'is_default' => 1,
                    'is_public' => 0,
                    'timezone' => get_option('timezone_string', 'UTC'),
                    'is_active' => 1
                ),
                array('%s', '%s', '%s', '%d', '%d', '%d', '%s', '%d')
            );
            
            if ($result) {
                echo '<p class="success">✓ Calendario personal creado para el usuario actual</p>';
            } else {
                echo '<p class="error">✗ Error al crear calendario: ' . $wpdb->last_error . '</p>';
            }
        }
    }
    
    echo '<h2>4. Resultado Final</h2>';
    echo '<p class="success">✓ Proceso completado. El dropdown de calendarios debería funcionar correctamente ahora.</p>';
    echo '<p><a href="/wordpress/wp-admin/admin.php?page=wp-calendar-manager">Ir al Calendar Manager</a></p>';
    
} catch (Exception $e) {
    echo '<p class="error">Error durante el proceso: ' . $e->getMessage() . '</p>';
    echo '<pre>' . $e->getTraceAsString() . '</pre>';
}

echo '</body></html>';
?>