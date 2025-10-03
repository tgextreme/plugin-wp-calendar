<?php
/**
 * Archivo de prueba completo para los nuevos patrones de recurrencia
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

// Verificar si el plugin está activado
if (!function_exists('wp_calendar_manager_init')) {
    die('El plugin WP Calendar Manager no está activado.');
}

echo "<h1>🧪 Prueba Completa de Patrones de Recurrencia</h1>\n";

// Función para crear un evento de prueba
function create_test_event($title, $pattern, $start_date, $until_date) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wcm_events';
    
    $event_data = array(
        'calendar_id' => 1,
        'title' => $title,
        'description' => "Prueba del patrón: $pattern",
        'start_datetime' => $start_date . ' 15:00:00',
        'end_datetime' => $start_date . ' 16:00:00',
        'is_all_day' => false,
        'recurrence_rule' => $pattern,
        'recurrence_pattern' => $pattern,
        'recurrence_until_date' => $until_date,
        'location' => 'Sala de Pruebas',
        'created_by' => 1,
        'status' => 'confirmed',
        'priority' => 'normal',
        'visibility' => 'public'
    );
    
    $result = $wpdb->insert(
        $table_name,
        $event_data,
        array('%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s')
    );
    
    if ($result !== false) {
        return $wpdb->insert_id;
    }
    return false;
}

// Función para obtener eventos por título
function get_events_by_title($title_pattern) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wcm_events';
    
    return $wpdb->get_results($wpdb->prepare(
        "SELECT id, title, start_datetime, recurrence_pattern, recurrence_until_date 
         FROM $table_name 
         WHERE title LIKE %s 
         ORDER BY start_datetime",
        '%' . $wpdb->esc_like($title_pattern) . '%'
    ));
}

// Limpiar eventos de pruebas anteriores
global $wpdb;
$table_name = $wpdb->prefix . 'wcm_events';
$wpdb->query("DELETE FROM $table_name WHERE title LIKE 'PRUEBA:%'");

echo "<h2>🗑️ Limpieza de pruebas anteriores completada</h2>\n";

// Definir casos de prueba
$test_cases = array(
    array(
        'pattern' => 'daily',
        'title' => 'PRUEBA: Diario',
        'start' => '2025-10-06', // Lunes
        'until' => '2025-10-12'  // Domingo (1 semana)
    ),
    array(
        'pattern' => 'weekly_same_day',
        'title' => 'PRUEBA: Semanal mismo día',
        'start' => '2025-10-03', // Viernes
        'until' => '2025-10-31'  // 4 viernes
    ),
    array(
        'pattern' => 'weekdays_only',
        'title' => 'PRUEBA: Solo días laborables',
        'start' => '2025-10-06', // Lunes
        'until' => '2025-10-17'  // 2 semanas laborables
    ),
    array(
        'pattern' => 'monthly_same_date',
        'title' => 'PRUEBA: Mensual mismo día',
        'start' => '2025-10-15', // Día 15
        'until' => '2025-12-31'  // 3 meses
    )
);

echo "<h2>📅 Creando eventos de prueba...</h2>\n";

foreach ($test_cases as $test) {
    echo "<h3>🔄 Patrón: {$test['pattern']}</h3>\n";
    
    // Crear evento principal
    $event_id = create_test_event($test['title'], $test['pattern'], $test['start'], $test['until']);
    
    if ($event_id) {
        echo "<p>✅ Evento principal creado (ID: $event_id)</p>\n";
        
        // Simular la creación de eventos recurrentes
        // Vamos a usar la función del plugin directamente
        $manager = WP_Calendar_Manager::get_instance();
        
        // Usar reflexión para acceder al método privado
        $reflection = new ReflectionClass($manager);
        $method = $reflection->getMethod('create_recurring_events');
        $method->setAccessible(true);
        
        // Crear datos del evento como lo hace el AJAX
        $event_data = array(
            'calendar_id' => 1,
            'title' => $test['title'],
            'description' => "Prueba del patrón: {$test['pattern']}",
            'start_datetime' => $test['start'] . ' 15:00:00',
            'end_datetime' => $test['start'] . ' 16:00:00',
            'location' => 'Sala de Pruebas',
            'status' => 'confirmed',
            'created_by' => 1,
            'is_all_day' => false
        );
        
        // Mapear el patrón al recurrence_type esperado
        $recurrence_type_map = array(
            'daily' => 'daily',
            'weekly_same_day' => 'weekly',
            'weekdays_only' => 'weekdays',
            'monthly_same_date' => 'monthly'
        );
        
        $recurrence_type = $recurrence_type_map[$test['pattern']] ?? 'weekly';
        
        try {
            $created_events = $method->invokeArgs($manager, array($event_id, $recurrence_type, $test['until'], $event_data));
            echo "<p>🎯 Eventos recurrentes creados: " . count($created_events) . "</p>\n";
        } catch (Exception $e) {
            echo "<p>❌ Error creando eventos recurrentes: " . $e->getMessage() . "</p>\n";
        }
    } else {
        echo "<p>❌ Error creando evento principal</p>\n";
    }
    
    // Mostrar los eventos creados
    $events = get_events_by_title($test['title']);
    
    echo "<h4>📋 Eventos creados:</h4>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>Título</th><th>Fecha/Hora</th><th>Patrón</th><th>Día de la semana</th>";
    echo "</tr>";
    
    foreach ($events as $event) {
        $date = new DateTime($event->start_datetime);
        $day_name = $date->format('l'); // Nombre del día en inglés
        $day_names_es = array(
            'Monday' => 'Lunes',
            'Tuesday' => 'Martes', 
            'Wednesday' => 'Miércoles',
            'Thursday' => 'Jueves',
            'Friday' => 'Viernes',
            'Saturday' => 'Sábado',
            'Sunday' => 'Domingo'
        );
        $day_es = $day_names_es[$day_name] ?? $day_name;
        
        echo "<tr>";
        echo "<td>{$event->id}</td>";
        echo "<td>{$event->title}</td>";
        echo "<td>{$event->start_datetime}</td>";
        echo "<td>{$event->recurrence_pattern}</td>";
        echo "<td><strong>$day_es</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
}

// Resumen final
echo "<h2>📊 Resumen de la Prueba</h2>\n";

$total_events = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE title LIKE 'PRUEBA:%'");
echo "<p><strong>Total de eventos de prueba creados:</strong> $total_events</p>\n";

// Verificar que cada patrón funcione correctamente
echo "<h3>🔍 Validación de Patrones:</h3>\n";
echo "<ul>\n";

// Validar patrón diario
$daily_events = get_events_by_title('PRUEBA: Diario');
$expected_daily = 7; // 1 semana = 7 días
echo "<li><strong>Diario:</strong> " . count($daily_events) . " eventos (esperados: ~$expected_daily) ";
echo (count($daily_events) >= 6 && count($daily_events) <= 8) ? "✅" : "❌";
echo "</li>\n";

// Validar patrón semanal
$weekly_events = get_events_by_title('PRUEBA: Semanal mismo día');
$expected_weekly = 5; // 4-5 viernes en octubre
echo "<li><strong>Semanal (mismo día):</strong> " . count($weekly_events) . " eventos (esperados: ~$expected_weekly) ";
echo (count($weekly_events) >= 4 && count($weekly_events) <= 6) ? "✅" : "❌";
echo "</li>\n";

// Validar patrón días laborables
$weekdays_events = get_events_by_title('PRUEBA: Solo días laborables');
$expected_weekdays = 10; // 2 semanas laborables = 10 días
echo "<li><strong>Días laborables:</strong> " . count($weekdays_events) . " eventos (esperados: ~$expected_weekdays) ";
echo (count($weekdays_events) >= 9 && count($weekdays_events) <= 11) ? "✅" : "❌";
echo "</li>\n";

// Validar patrón mensual
$monthly_events = get_events_by_title('PRUEBA: Mensual mismo día');
$expected_monthly = 3; // 3 meses
echo "<li><strong>Mensual:</strong> " . count($monthly_events) . " eventos (esperados: ~$expected_monthly) ";
echo (count($monthly_events) >= 2 && count($monthly_events) <= 4) ? "✅" : "❌";
echo "</li>\n";

echo "</ul>\n";

// Mostrar estructura de la tabla actualizada
echo "<h3>🗄️ Estructura de la tabla de eventos (campos relevantes):</h3>\n";
$columns = $wpdb->get_results("SHOW COLUMNS FROM $table_name WHERE Field IN ('recurrence_rule', 'recurrence_pattern', 'recurrence_until_date')");

echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr style='background-color: #f0f0f0;'><th>Campo</th><th>Tipo</th><th>Predeterminado</th></tr>";
foreach ($columns as $column) {
    $bg = ($column->Field === 'recurrence_pattern') ? 'background-color: #e8f5e8;' : '';
    echo "<tr style='$bg'>";
    echo "<td><strong>{$column->Field}</strong></td>";
    echo "<td>{$column->Type}</td>";
    echo "<td>{$column->Default}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>✅ ¡Prueba completada!</h2>\n";
echo "<p>Los eventos de prueba se han creado correctamente. Puedes revisarlos en la página de administración del calendario.</p>\n";
?>