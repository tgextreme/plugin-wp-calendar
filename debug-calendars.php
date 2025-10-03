<?php
/**
 * Debug script para verificar calendarios disponibles
 * Acceso: wp-admin/admin.php?page=wp-calendar-manager&debug_calendars=1
 */

// Verificar si estamos en el admin y el parámetro debug está presente
if (is_admin() && isset($_GET['debug_calendars'])) {
    global $wpdb;
    
    $user_id = get_current_user_id();
    $table_name = $wpdb->prefix . 'wcm_calendars';
    
    echo '<div style="background: white; padding: 20px; margin: 20px; border: 1px solid #ccc;">';
    echo '<h2>Debug: Calendarios disponibles</h2>';
    
    // Verificar si la tabla existe
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;
    echo '<p><strong>Tabla ' . $table_name . ' existe:</strong> ' . ($table_exists ? 'Sí' : 'No') . '</p>';
    
    if ($table_exists) {
        // Contar calendarios totales
        $total_calendars = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        echo '<p><strong>Total de calendarios:</strong> ' . $total_calendars . '</p>';
        
        // Contar calendarios activos
        $active_calendars = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE is_active = 1");
        echo '<p><strong>Calendarios activos:</strong> ' . $active_calendars . '</p>';
        
        // Calendarios del usuario actual
        $user_calendars = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, name, owner_id, is_public, is_active FROM $table_name WHERE (owner_id = %d OR is_public = 1) AND is_active = 1 ORDER BY name",
                $user_id
            )
        );
        
        echo '<p><strong>Calendarios disponibles para el usuario ' . $user_id . ':</strong></p>';
        if (!empty($user_calendars)) {
            echo '<ul>';
            foreach ($user_calendars as $calendar) {
                echo '<li>ID: ' . $calendar->id . ' - Nombre: ' . $calendar->name . ' - Propietario: ' . $calendar->owner_id . ' - Público: ' . ($calendar->is_public ? 'Sí' : 'No') . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p style="color: red;">No hay calendarios disponibles para este usuario.</p>';
        }
        
        // Mostrar todos los calendarios para debug
        echo '<h3>Todos los calendarios (debug):</h3>';
        $all_calendars = $wpdb->get_results("SELECT * FROM $table_name");
        if (!empty($all_calendars)) {
            echo '<table border="1" cellpadding="5">';
            echo '<tr><th>ID</th><th>Nombre</th><th>Propietario</th><th>Público</th><th>Activo</th></tr>';
            foreach ($all_calendars as $calendar) {
                echo '<tr>';
                echo '<td>' . $calendar->id . '</td>';
                echo '<td>' . $calendar->name . '</td>';
                echo '<td>' . $calendar->owner_id . '</td>';
                echo '<td>' . ($calendar->is_public ? 'Sí' : 'No') . '</td>';
                echo '<td>' . ($calendar->is_active ? 'Sí' : 'No') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        
    } else {
        echo '<p style="color: red;">La tabla de calendarios no existe. ¿Se ejecutó la instalación correctamente?</p>';
    }
    
    echo '</div>';
}
?>