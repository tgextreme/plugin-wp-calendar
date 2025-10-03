<?php
// Diagnóstico rápido de eventos en la base de datos
require_once '../../../wp-load.php';

if (!current_user_can('manage_options')) {
    die('Acceso denegado');
}

global $wpdb;
$table = $wpdb->prefix . 'wcm_events';

echo "<h1>Diagnóstico de Eventos</h1>";

echo "<h2>Todos los eventos actuales:</h2>";
$events = $wpdb->get_results("SELECT * FROM $table ORDER BY start_datetime");

echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>Título</th><th>Inicio</th><th>Recurrence Rule</th><th>Recurrence Pattern</th></tr>";

foreach ($events as $event) {
    echo "<tr>";
    echo "<td>{$event->id}</td>";
    echo "<td>{$event->title}</td>";
    echo "<td>{$event->start_datetime}</td>";
    echo "<td>{$event->recurrence_rule}</td>";
    echo "<td>{$event->recurrence_pattern}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Eventos con 'evento 1' en el título:</h2>";
$evento1_count = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE title LIKE '%evento 1%'");
echo "Total eventos con 'evento 1': $evento1_count<br>";

echo "<h2>Eventos padre vs hijos:</h2>";
$parent_events = $wpdb->get_results("SELECT * FROM $table WHERE recurrence_rule NOT LIKE 'child_of_%' AND recurrence_rule != '' AND recurrence_rule IS NOT NULL");
$child_events = $wpdb->get_results("SELECT * FROM $table WHERE recurrence_rule LIKE 'child_of_%'");

echo "Eventos padre: " . count($parent_events) . "<br>";
echo "Eventos hijos: " . count($child_events) . "<br>";

if (isset($_GET['cleanup'])) {
    echo "<h2>LIMPIANDO BASE DE DATOS...</h2>";
    $deleted = $wpdb->query("DELETE FROM $table WHERE title LIKE '%evento 1%' OR title LIKE '%PRUEBA%'");
    echo "Eventos eliminados: $deleted<br>";
    echo "<a href='?'>Recargar página</a>";
}

echo "<br><br>";
echo "<a href='?cleanup=1' style='background: red; color: white; padding: 10px; text-decoration: none;'>LIMPIAR EVENTOS DE PRUEBA</a>";
?>