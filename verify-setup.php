<?php
/**
 * Script de verificación independiente para diagnosticar el problema de calendarios
 * Ejecutar desde: wp-content/plugins/plugin-wp-calendar/verify-setup.php
 */

// Definir rutas para cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');

if (!is_admin() && !defined('WP_CLI')) {
    // Verificar si es admin o CLI
    if (!current_user_can('manage_options')) {
        wp_die('Acceso denegado');
    }
}

global $wpdb;
$table_prefix = $wpdb->prefix . 'wcm_';

echo '<html><head><title>Verificación de Setup WP Calendar Manager</title></head><body>';
echo '<h1>Diagnóstico: WP Calendar Manager</h1>';
echo '<style>body { font-family: Arial; margin: 20px; } .error { color: red; } .success { color: green; } table { border-collapse: collapse; width: 100%; } td, th { border: 1px solid #ddd; padding: 8px; text-align: left; }</style>';

// 1. Verificar que las tablas existen
echo '<h2>1. Verificar Existencia de Tablas</h2>';
$tables_to_check = [
    'calendars', 'events', 'user_groups', 'group_members', 
    'calendar_permissions', 'event_participants', 'event_reminders'
];

foreach ($tables_to_check as $table) {
    $full_table = $table_prefix . $table;
    $exists = $wpdb->get_var("SHOW TABLES LIKE '$full_table'") == $full_table;
    echo '<p>Tabla <strong>' . $full_table . '</strong>: ' . 
         ($exists ? '<span class="success">✓ Existe</span>' : '<span class="error">✗ No existe</span>') . '</p>';
}

// 2. Verificar calendario por defecto
echo '<h2>2. Verificar Calendarios</h2>';
$calendars_table = $table_prefix . 'calendars';
$calendar_exists = $wpdb->get_var("SHOW TABLES LIKE '$calendars_table'") == $calendars_table;

if ($calendar_exists) {
    $total_calendars = $wpdb->get_var("SELECT COUNT(*) FROM $calendars_table");
    echo '<p>Total de calendarios en BD: <strong>' . $total_calendars . '</strong></p>';
    
    if ($total_calendars > 0) {
        echo '<h3>Calendarios existentes:</h3>';
        $all_calendars = $wpdb->get_results("SELECT * FROM $calendars_table");
        
        echo '<table>';
        echo '<tr><th>ID</th><th>Nombre</th><th>Propietario</th><th>Por Defecto</th><th>Público</th><th>Activo</th><th>Creado</th></tr>';
        foreach ($all_calendars as $calendar) {
            echo '<tr>';
            echo '<td>' . $calendar->id . '</td>';
            echo '<td>' . esc_html($calendar->name) . '</td>';
            echo '<td>' . $calendar->owner_id . '</td>';
            echo '<td>' . ($calendar->is_default ? 'Sí' : 'No') . '</td>';
            echo '<td>' . ($calendar->is_public ? 'Sí' : 'No') . '</td>';
            echo '<td>' . ($calendar->is_active ? 'Sí' : 'No') . '</td>';
            echo '<td>' . $calendar->created_at . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        
        // Test de la consulta que usa el admin
        $user_id = get_current_user_id();
        echo '<h3>Consulta del Admin para Usuario ' . $user_id . ':</h3>';
        
        $user_calendars = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $calendars_table WHERE (owner_id = %d OR is_public = 1) AND is_active = 1 ORDER BY name",
                $user_id
            )
        );
        
        echo '<p>Calendarios disponibles para el usuario: <strong>' . count($user_calendars) . '</strong></p>';
        
        if (!empty($user_calendars)) {
            echo '<table>';
            echo '<tr><th>ID</th><th>Nombre</th><th>Propietario</th><th>Público</th><th>Motivo de inclusión</th></tr>';
            foreach ($user_calendars as $calendar) {
                $reason = ($calendar->owner_id == $user_id) ? 'Propietario' : 'Público';
                echo '<tr>';
                echo '<td>' . $calendar->id . '</td>';
                echo '<td>' . esc_html($calendar->name) . '</td>';
                echo '<td>' . $calendar->owner_id . '</td>';
                echo '<td>' . ($calendar->is_public ? 'Sí' : 'No') . '</td>';
                echo '<td>' . $reason . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p class="error">No hay calendarios disponibles para este usuario.</p>';
            echo '<p><strong>Posibles causas:</strong></p>';
            echo '<ul>';
            echo '<li>El usuario no es propietario de ningún calendario</li>';
            echo '<li>No hay calendarios públicos activos</li>';
            echo '<li>Todos los calendarios están inactivos</li>';
            echo '</ul>';
        }
        
    } else {
        echo '<p class="error">No hay calendarios en la base de datos.</p>';
        echo '<p><strong>Solución:</strong> Ejecutar create_default_data() o crear calendarios manualmente.</p>';
    }
} else {
    echo '<p class="error">La tabla de calendarios no existe.</p>';
}

// 3. Verificar usuario actual
echo '<h2>3. Información del Usuario Actual</h2>';
$current_user = wp_get_current_user();
echo '<p>ID: <strong>' . $current_user->ID . '</strong></p>';
echo '<p>Username: <strong>' . $current_user->user_login . '</strong></p>';
echo '<p>Rol: <strong>' . implode(', ', $current_user->roles) . '</strong></p>';
echo '<p>Capacidades admin: <strong>' . (current_user_can('manage_options') ? 'Sí' : 'No') . '</strong></p>';

// 4. Crear calendario de prueba si no existe
echo '<h2>4. Crear Calendario de Prueba</h2>';
if (isset($_GET['create_test_calendar']) && $calendar_exists) {
    $result = $wpdb->insert(
        $calendars_table,
        array(
            'name' => 'Calendario de Prueba - ' . date('Y-m-d H:i:s'),
            'description' => 'Calendario creado para testing',
            'color' => '#FF6B6B',
            'owner_id' => get_current_user_id(),
            'is_default' => 0,
            'is_public' => 1,
            'timezone' => 'UTC',
            'is_active' => 1
        ),
        array('%s', '%s', '%s', '%d', '%d', '%d', '%s', '%d')
    );
    
    if ($result) {
        echo '<p class="success">✓ Calendario de prueba creado exitosamente (ID: ' . $wpdb->insert_id . ')</p>';
    } else {
        echo '<p class="error">✗ Error al crear calendario de prueba: ' . $wpdb->last_error . '</p>';
    }
}

if ($calendar_exists) {
    echo '<p><a href="?create_test_calendar=1">Crear Calendario de Prueba</a></p>';
}

echo '</body></html>';
?>