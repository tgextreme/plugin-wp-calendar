<?php
// Test simple de la función create_recurring_events
// Coloca este archivo en el directorio del plugin y accede vía navegador

// Simular datos de evento
$event_data = array(
    'calendar_id' => 1,
    'title' => 'Test Event',
    'description' => 'Test Description',
    'start_datetime' => '2025-10-10 15:00:00', // Próximo viernes
    'end_datetime' => '2025-10-10 16:00:00',
    'location' => '',
    'status' => 'confirmed',
    'created_by' => 1,
    'all_day' => 0
);

echo "<h1>Test de Recurrencia Semanal</h1>";

// Test 1: Crear eventos semanales por 4 semanas
echo "<h2>Test 1: Recurrencia Weekly</h2>";
echo "<p>Evento original: " . $event_data['start_datetime'] . "</p>";
echo "<p>Tipo: weekly</p>";
echo "<p>Hasta: 2025-11-10</p>";

// Simular la lógica de create_recurring_events
$start_datetime = new DateTime($event_data['start_datetime']);
$recurrence_end = new DateTime('2025-11-10 23:59:59');
$current_date = clone $start_datetime;

echo "<p>Fechas que se generarían:</p>";
echo "<ul>";

// Primera ocurrencia (evento original)
echo "<li>Original: " . $start_datetime->format('Y-m-d H:i:s') . "</li>";

// Generar recurrencias
$count = 0;
$current_date->add(new DateInterval('P7D')); // Primera recurrencia

while ($current_date <= $recurrence_end && $count < 10) {
    echo "<li>Recurrencia " . ($count + 1) . ": " . $current_date->format('Y-m-d H:i:s') . "</li>";
    $current_date->add(new DateInterval('P7D')); // Siguiente semana
    $count++;
}

echo "</ul>";

echo "<p>Total eventos que se crearían: " . ($count + 1) . " (incluyendo el original)</p>";

// Test 2: Verificar días de la semana
echo "<h2>Test 2: Verificación de Día de la Semana</h2>";
$test_date = new DateTime('2025-10-10'); // Viernes
echo "<p>Fecha: " . $test_date->format('Y-m-d') . "</p>";
echo "<p>Día de la semana (N): " . $test_date->format('N') . " (1=Lunes, 7=Domingo)</p>";
echo "<p>Día de la semana (texto): " . $test_date->format('l') . "</p>";

?>