<?php
// Test específico de eventos recurrentes semanales
require_once '../../../wp-load.php';

if (!current_user_can('manage_options')) {
    die('Acceso denegado');
}

echo "<h1>Test de Eventos Recurrentes Semanales</h1>";

// Ejemplo: Evento todos los viernes de 10:00 a 11:00
$start_date = '2025-10-03 10:00:00'; // Viernes 3 de octubre
$end_date = '2025-10-03 11:00:00';
$recurrence_until = '2025-11-01'; // Hasta 1 de noviembre

echo "<h2>Configuración del test:</h2>";
echo "Evento original: $start_date<br>";
echo "Recurrencia: weekly (semanal)<br>";
echo "Hasta: $recurrence_until<br>";

$original_start = new DateTime($start_date);
$until_date = new DateTime($recurrence_until . ' 23:59:59');

echo "<h2>Fechas que se deberían generar:</h2>";
echo "<ul>";

$current_date = clone $original_start;
$count = 0;

// Evento original
echo "<li>Original: " . $original_start->format('Y-m-d H:i:s (l)') . "</li>";

// Generar recurrencias
while ($count < 10) {
    $current_date->add(new DateInterval('P7D')); // +7 días
    
    if ($current_date > $until_date) {
        break;
    }
    
    $count++;
    echo "<li>Recurrencia $count: " . $current_date->format('Y-m-d H:i:s (l)') . "</li>";
}

echo "</ul>";

$total_events = $count + 1; // +1 por el evento original
echo "<p><strong>Total de eventos que se deberían crear: $total_events</strong></p>";

echo "<h2>Verificación de días de la semana:</h2>";
$test_date = new DateTime('2025-10-03'); // Viernes
echo "Fecha test: " . $test_date->format('Y-m-d (l)') . "<br>";
echo "Día de la semana (N): " . $test_date->format('N') . " (1=Lunes, 7=Domingo)<br>";

for ($i = 1; $i <= 4; $i++) {
    $test_date->add(new DateInterval('P7D'));
    echo "Semana $i después: " . $test_date->format('Y-m-d (l)') . "<br>";
}

// Verificar eventos en la base de datos
global $wpdb;
$table = $wpdb->prefix . 'wcm_events';

echo "<h2>Eventos actuales en la base de datos:</h2>";
$events = $wpdb->get_results("SELECT id, title, start_datetime, recurrence_rule FROM $table WHERE DATE(start_datetime) BETWEEN '2025-10-01' AND '2025-11-30' ORDER BY start_datetime");

if ($events) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Título</th><th>Fecha/Hora</th><th>Recurrence Rule</th></tr>";
    foreach ($events as $event) {
        $event_date = new DateTime($event->start_datetime);
        echo "<tr>";
        echo "<td>{$event->id}</td>";
        echo "<td>" . htmlspecialchars($event->title) . "</td>";
        echo "<td>{$event->start_datetime} ({$event_date->format('l')})</td>";
        echo "<td>{$event->recurrence_rule}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No hay eventos en este rango de fechas.";
}
?>

<style>
table { width: 100%; margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f0f0f0; }
</style>