<?php
/**
 * Resumen final del estado del sistema
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

echo "<h1>🎯 Resumen Final - WP Calendar Manager</h1>\n";

// Verificar estado del plugin
$plugin_file = 'plugin-wp-calendar/wp-calendar-manager.php';
$active_plugins = get_option('active_plugins', array());
$is_active = in_array($plugin_file, $active_plugins);

echo "<div style='background-color: " . ($is_active ? "#d4edda" : "#f8d7da") . "; border: 1px solid " . ($is_active ? "#c3e6cb" : "#f5c6cb") . "; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<h2 style='margin: 0; color: " . ($is_active ? "#155724" : "#721c24") . ";'>";
echo ($is_active ? "✅ Plugin ACTIVO y Funcionando" : "❌ Plugin INACTIVO");
echo "</h2>";
echo "</div>";

if ($is_active) {
    
    // Verificar base de datos
    echo "<h2>🗄️ Estado de la Base de Datos</h2>\n";
    global $wpdb;
    
    $events_table = $wpdb->prefix . 'wcm_events';
    $calendars_table = $wpdb->prefix . 'wcm_calendars';
    
    // Contar eventos
    $total_events = $wpdb->get_var("SELECT COUNT(*) FROM $events_table");
    $recurring_events = $wpdb->get_var("SELECT COUNT(*) FROM $events_table WHERE recurrence_pattern != 'none' AND recurrence_pattern IS NOT NULL");
    $test_events = $wpdb->get_var("SELECT COUNT(*) FROM $events_table WHERE title LIKE 'PRUEBA:%'");
    
    // Contar calendarios
    $total_calendars = $wpdb->get_var("SELECT COUNT(*) FROM $calendars_table");
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr style='background-color: #f8f9fa;'><th>Elemento</th><th>Cantidad</th><th>Estado</th></tr>";
    echo "<tr><td>📅 Calendarios totales</td><td><strong>$total_calendars</strong></td><td>" . ($total_calendars > 0 ? "✅" : "⚠️") . "</td></tr>";
    echo "<tr><td>📝 Eventos totales</td><td><strong>$total_events</strong></td><td>" . ($total_events >= 0 ? "✅" : "❌") . "</td></tr>";
    echo "<tr><td>🔄 Eventos recurrentes</td><td><strong>$recurring_events</strong></td><td>" . ($recurring_events >= 0 ? "✅" : "❌") . "</td></tr>";
    echo "<tr><td>🧪 Eventos de prueba</td><td><strong>$test_events</strong></td><td>" . ($test_events >= 0 ? "✅" : "❌") . "</td></tr>";
    echo "</table>";
    
    // Mostrar patrones de recurrencia disponibles
    echo "<h2>🔄 Patrones de Recurrencia Implementados</h2>\n";
    
    $pattern_counts = $wpdb->get_results("
        SELECT recurrence_pattern, COUNT(*) as count 
        FROM $events_table 
        WHERE recurrence_pattern IS NOT NULL 
        GROUP BY recurrence_pattern
        ORDER BY count DESC
    ");
    
    if ($pattern_counts) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background-color: #f8f9fa;'><th>Patrón de Recurrencia</th><th>Eventos</th><th>Descripción</th></tr>";
        
        $pattern_descriptions = array(
            'none' => 'Sin recurrencia',
            'daily' => 'Todos los días',
            'weekly_same_day' => 'Mismo día de la semana',
            'weekdays_only' => 'Solo días laborables (L-V)',
            'weekly_all_days' => 'Todos los días de la semana',
            'monthly_same_date' => 'Mismo día del mes',
            'monthly_same_weekday' => 'Mismo día de la semana del mes'
        );
        
        foreach ($pattern_counts as $pattern) {
            $description = $pattern_descriptions[$pattern->recurrence_pattern] ?? 'Patrón desconocido';
            $icon = ($pattern->recurrence_pattern === 'none') ? '⭕' : '🔄';
            
            echo "<tr>";
            echo "<td>$icon <strong>{$pattern->recurrence_pattern}</strong></td>";
            echo "<td><span style='background-color: #007cba; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;'>{$pattern->count}</span></td>";
            echo "<td>{$description}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>📝 No hay eventos con patrones de recurrencia definidos aún.</p>";
    }
    
    // Enlaces de administración
    echo "<h2>🔗 Enlaces del Sistema</h2>\n";
    echo "<div style='display: flex; gap: 10px; flex-wrap: wrap;'>";
    
    $admin_url = admin_url('admin.php?page=wp-calendar-manager');
    echo "<a href='$admin_url' style='background-color: #007cba; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; display: inline-block;'>📊 Dashboard Principal</a>";
    
    $events_url = admin_url('admin.php?page=wp-calendar-events');
    echo "<a href='$events_url' style='background-color: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; display: inline-block;'>📅 Gestionar Eventos</a>";
    
    echo "<a href='check-status.php' style='background-color: #6c757d; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; display: inline-block;'>🔍 Verificar Estado</a>";
    
    echo "<a href='test-all-patterns.php' style='background-color: #fd7e14; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; display: inline-block;'>🧪 Probar Patrones</a>";
    
    echo "</div>";
    
    // Mostrar últimos eventos creados
    echo "<h2>📋 Últimos Eventos Creados</h2>\n";
    
    $recent_events = $wpdb->get_results("
        SELECT id, title, start_datetime, recurrence_pattern, created_at
        FROM $events_table 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    
    if ($recent_events) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background-color: #f8f9fa;'><th>ID</th><th>Título</th><th>Fecha</th><th>Patrón</th><th>Creado</th></tr>";
        
        foreach ($recent_events as $event) {
            $date = new DateTime($event->start_datetime);
            $created = new DateTime($event->created_at);
            
            echo "<tr>";
            echo "<td>{$event->id}</td>";
            echo "<td><strong>{$event->title}</strong></td>";
            echo "<td>{$date->format('d/m/Y H:i')}</td>";
            echo "<td>{$event->recurrence_pattern}</td>";
            echo "<td>{$created->format('d/m/Y H:i')}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>📝 No hay eventos creados aún.</p>";
    }
    
    // Instrucciones de uso
    echo "<h2>📖 Cómo Usar el Sistema</h2>\n";
    echo "<div style='background-color: #e3f2fd; border-left: 4px solid #2196f3; padding: 15px; margin: 10px 0;'>";
    echo "<h3 style='margin-top: 0;'>🚀 Crear Eventos Recurrentes</h3>";
    echo "<ol>";
    echo "<li>Ve al <strong>Dashboard del Calendar Manager</strong></li>";
    echo "<li>Completa el formulario de <strong>Agregar Evento Rápido</strong></li>";
    echo "<li>En el campo <strong>'Repeat'</strong>, selecciona el patrón deseado:</li>";
    echo "<ul>";
    echo "<li><strong>Every day</strong> - Repetir todos los días</li>";
    echo "<li><strong>Monday to Friday only</strong> - Solo días laborables</li>";
    echo "<li><strong>Same day every week</strong> - Mismo día de la semana</li>";
    echo "<li><strong>Same date every month</strong> - Mismo día del mes</li>";
    echo "</ul>";
    echo "<li>Establece la fecha límite en <strong>'Repeat until'</strong></li>";
    echo "<li>Haz clic en <strong>'Add Event'</strong></li>";
    echo "</ol>";
    echo "</div>";
    
} else {
    echo "<div style='background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<p><strong>⚠️ El plugin no está activo.</strong></p>";
    echo "<p>Ejecuta el script <a href='check-status.php'>check-status.php</a> para activarlo automáticamente.</p>";
    echo "</div>";
}

echo "<hr style='margin: 30px 0;'>";
echo "<div style='text-align: center; color: #666; font-size: 12px;'>";
echo "<p>📅 WP Calendar Manager v1.0.0 - Verificación realizada el " . date('d/m/Y H:i:s') . "</p>";
echo "</div>";

?>

<style>
body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    line-height: 1.6;
    color: #333;
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    background-color: #f8f9fa;
}

table {
    font-size: 14px;
}

th, td {
    padding: 8px 12px;
    text-align: left;
}

th {
    font-weight: 600;
}

a {
    transition: all 0.3s ease;
}

a:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
</style>