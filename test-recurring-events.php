<?php
/**
 * Archivo de prueba para verificar los eventos recurrentes
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

// Verificar si el plugin está activado
if (!function_exists('wp_calendar_manager_init')) {
    die('El plugin WP Calendar Manager no está activado.');
}

// Crear datos de prueba para un evento recurrente
$test_event_data = array(
    'calendar_id' => 1, // Asumiendo que existe un calendario con ID 1
    'title' => 'Evento de Prueba Semanal - ' . date('Y-m-d H:i:s'),
    'description' => 'Este es un evento de prueba que se repite semanalmente',
    'start_datetime' => '2024-01-12 15:00:00', // Viernes 15:00
    'end_datetime' => '2024-01-12 16:00:00',   // Viernes 16:00
    'is_all_day' => false,
    'recurrence_rule' => 'weekly',
    'recurrence_until_date' => '2024-02-29', // Hasta finales de febrero
    'location' => 'Sala de Reuniones',
    'created_by' => 1,
    'status' => 'confirmed',
    'priority' => 'normal',
    'visibility' => 'public'
);

echo "<h2>🧪 Prueba del Sistema de Eventos Recurrentes Simplificado</h2>\n";
echo "<h3>📅 Datos del evento de prueba:</h3>\n";
echo "<pre>";
print_r($test_event_data);
echo "</pre>";

// Llamar a la función de creación de eventos recurrentes
if (function_exists('create_recurring_events')) {
    echo "<h3>🔄 Creando eventos recurrentes...</h3>\n";
    
    try {
        $result = create_recurring_events($test_event_data);
        echo "<p>✅ <strong>Resultado:</strong> " . ($result ? 'Éxito' : 'Error') . "</p>\n";
        
        if ($result) {
            // Verificar cuántos eventos se crearon
            global $wpdb;
            $table_name = $wpdb->prefix . 'wcm_events';
            
            $count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE title LIKE %s AND created_at >= NOW() - INTERVAL 1 MINUTE",
                '%' . $wpdb->esc_like($test_event_data['title']) . '%'
            ));
            
            echo "<p>📊 <strong>Eventos creados:</strong> $count</p>\n";
            
            // Mostrar los eventos creados
            $events = $wpdb->get_results($wpdb->prepare(
                "SELECT id, title, start_datetime, recurrence_rule, recurrence_until_date FROM $table_name WHERE title LIKE %s AND created_at >= NOW() - INTERVAL 1 MINUTE ORDER BY start_datetime",
                '%' . $wpdb->esc_like($test_event_data['title']) . '%'
            ));
            
            echo "<h3>📋 Eventos creados:</h3>\n";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Título</th><th>Fecha/Hora</th><th>Regla</th><th>Hasta</th></tr>";
            
            foreach ($events as $event) {
                echo "<tr>";
                echo "<td>{$event->id}</td>";
                echo "<td>{$event->title}</td>";
                echo "<td>{$event->start_datetime}</td>";
                echo "<td>{$event->recurrence_rule}</td>";
                echo "<td>{$event->recurrence_until_date}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (Exception $e) {
        echo "<p>❌ <strong>Error:</strong> " . $e->getMessage() . "</p>\n";
    }
    
} else {
    echo "<p>❌ <strong>Error:</strong> La función create_recurring_events no existe</p>\n";
}

// Verificar estructura de la tabla
global $wpdb;
$table_name = $wpdb->prefix . 'wcm_events';
$columns = $wpdb->get_results("SHOW COLUMNS FROM $table_name");

echo "<h3>🗄️ Estructura de la tabla de eventos:</h3>\n";
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th></tr>";
foreach ($columns as $column) {
    echo "<tr>";
    echo "<td>{$column->Field}</td>";
    echo "<td>{$column->Type}</td>";
    echo "<td>{$column->Null}</td>";
    echo "<td>{$column->Key}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";
echo "<p><strong>💡 Nota:</strong> Si todo funciona correctamente, deberías ver varios eventos creados con fechas semanales consecutivas hasta la fecha límite especificada.</p>";
?>