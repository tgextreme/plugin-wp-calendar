<?php
// Limpieza de emergencia de eventos duplicados
require_once '../../../wp-load.php';

if (!current_user_can('manage_options')) {
    die('Acceso denegado');
}

global $wpdb;
$table = $wpdb->prefix . 'wcm_events';

if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'delete_all_evento1':
            $deleted = $wpdb->query("DELETE FROM $table WHERE title LIKE '%evento 1%'");
            echo "<div style='background: green; color: white; padding: 10px;'>Eliminados $deleted eventos con 'evento 1'</div>";
            break;
            
        case 'delete_all_prueba':
            $deleted = $wpdb->query("DELETE FROM $table WHERE title LIKE '%PRUEBA%'");
            echo "<div style='background: green; color: white; padding: 10px;'>Eliminados $deleted eventos con 'PRUEBA'</div>";
            break;
            
        case 'delete_all_recurrent':
            $deleted = $wpdb->query("DELETE FROM $table WHERE recurrence_rule LIKE 'child_of_%'");
            echo "<div style='background: green; color: white; padding: 10px;'>Eliminados $deleted eventos recurrentes hijos</div>";
            break;
            
        case 'reset_all':
            $deleted = $wpdb->query("DELETE FROM $table");
            echo "<div style='background: red; color: white; padding: 10px;'>¡TABLA LIMPIADA! Eliminados $deleted eventos</div>";
            break;
    }
}

echo "<h1>Limpieza de Eventos</h1>";

// Mostrar estadísticas actuales
$total = $wpdb->get_var("SELECT COUNT(*) FROM $table");
$evento1 = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE title LIKE '%evento 1%'");
$prueba = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE title LIKE '%PRUEBA%'");
$children = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE recurrence_rule LIKE 'child_of_%'");

echo "<h2>Estadísticas actuales:</h2>";
echo "Total eventos: $total<br>";
echo "Eventos 'evento 1': $evento1<br>";
echo "Eventos 'PRUEBA': $prueba<br>";
echo "Eventos recurrentes (hijos): $children<br><br>";

echo "<h2>Acciones de limpieza:</h2>";
echo "<a href='?action=delete_all_evento1' style='background: orange; color: white; padding: 10px; margin: 5px; display: inline-block; text-decoration: none;'>Eliminar todos los 'evento 1'</a><br>";
echo "<a href='?action=delete_all_prueba' style='background: orange; color: white; padding: 10px; margin: 5px; display: inline-block; text-decoration: none;'>Eliminar todos los 'PRUEBA'</a><br>";
echo "<a href='?action=delete_all_recurrent' style='background: orange; color: white; padding: 10px; margin: 5px; display: inline-block; text-decoration: none;'>Eliminar eventos recurrentes hijos</a><br>";
echo "<a href='?action=reset_all' onclick='return confirm(\"¿Estás seguro? Esto eliminará TODOS los eventos\")' style='background: red; color: white; padding: 10px; margin: 5px; display: inline-block; text-decoration: none;'>RESET COMPLETO (eliminar todos)</a><br>";

echo "<h2>Eventos actuales:</h2>";
$events = $wpdb->get_results("SELECT id, title, start_datetime, recurrence_rule FROM $table ORDER BY start_datetime LIMIT 20");

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Título</th><th>Inicio</th><th>Recurrence Rule</th></tr>";
foreach ($events as $event) {
    echo "<tr>";
    echo "<td>{$event->id}</td>";
    echo "<td>" . htmlspecialchars($event->title) . "</td>";
    echo "<td>{$event->start_datetime}</td>";
    echo "<td>{$event->recurrence_rule}</td>";
    echo "</tr>";
}
echo "</table>";

if ($total > 20) {
    echo "<p>Mostrando solo los primeros 20 de $total eventos totales.</p>";
}
?>