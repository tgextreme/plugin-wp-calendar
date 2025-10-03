<?php
/**
 * Mostrar logs de debug del plugin
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

echo "<h1>📋 Logs de Debug - WP Calendar Manager</h1>\n";

// Verificar si el plugin está activo
if (!function_exists('wp_calendar_manager_init')) {
    die('El plugin WP Calendar Manager no está activado.');
}

// Función para leer los últimos logs
function get_plugin_logs($lines = 50) {
    $log_file = WP_CONTENT_DIR . '/debug.log';
    
    if (!file_exists($log_file)) {
        return "No se encontró archivo debug.log en " . $log_file;
    }
    
    $log_content = file_get_contents($log_file);
    $log_lines = explode("\n", $log_content);
    
    // Filtrar solo líneas que contengan "WCM"
    $wcm_lines = array_filter($log_lines, function($line) {
        return strpos($line, 'WCM') !== false;
    });
    
    // Obtener las últimas líneas
    $recent_lines = array_slice($wcm_lines, -$lines);
    
    return array_reverse($recent_lines); // Mostrar las más recientes primero
}

echo "<div style='background-color: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; border-radius: 5px;'>";
echo "<h3>🔍 Últimos logs del plugin (últimas 30 entradas)</h3>";

$logs = get_plugin_logs(30);

if (is_array($logs) && !empty($logs)) {
    echo "<div style='background-color: #1e1e1e; color: #ffffff; padding: 15px; border-radius: 5px; font-family: monospace; font-size: 12px; max-height: 400px; overflow-y: auto;'>";
    
    foreach ($logs as $log_line) {
        $log_line = htmlspecialchars($log_line);
        
        // Colorear diferentes tipos de log
        if (strpos($log_line, 'ERROR') !== false || strpos($log_line, 'FATAL') !== false) {
            $color = '#ff6b6b'; // Rojo para errores
        } elseif (strpos($log_line, 'WARNING') !== false) {
            $color = '#ffa726'; // Naranja para warnings  
        } elseif (strpos($log_line, 'WCM:') !== false) {
            $color = '#66bb6a'; // Verde para nuestros logs
        } else {
            $color = '#ffffff'; // Blanco por defecto
        }
        
        echo "<div style='color: $color; margin-bottom: 2px;'>$log_line</div>";
    }
    
    echo "</div>";
} else {
    echo "<p>$logs</p>";
}

echo "</div>";

// Información sobre debug
echo "<h2>⚙️ Configuración de Debug</h2>\n";

$debug_enabled = defined('WP_DEBUG') && WP_DEBUG;
$debug_log_enabled = defined('WP_DEBUG_LOG') && WP_DEBUG_LOG;

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background-color: #f0f0f0;'><th>Setting</th><th>Value</th><th>Status</th></tr>";

echo "<tr>";
echo "<td><strong>WP_DEBUG</strong></td>";
echo "<td>" . ($debug_enabled ? 'true' : 'false') . "</td>";
echo "<td>" . ($debug_enabled ? '✅ Habilitado' : '❌ Deshabilitado') . "</td>";
echo "</tr>";

echo "<tr>";
echo "<td><strong>WP_DEBUG_LOG</strong></td>";
echo "<td>" . ($debug_log_enabled ? 'true' : 'false') . "</td>";
echo "<td>" . ($debug_log_enabled ? '✅ Habilitado' : '❌ Deshabilitado') . "</td>";
echo "</tr>";

$log_file = WP_CONTENT_DIR . '/debug.log';
$log_exists = file_exists($log_file);
$log_size = $log_exists ? filesize($log_file) : 0;

echo "<tr>";
echo "<td><strong>Archivo debug.log</strong></td>";
echo "<td>$log_file</td>";
echo "<td>" . ($log_exists ? "✅ Existe (" . round($log_size/1024, 2) . " KB)" : '❌ No existe') . "</td>";
echo "</tr>";

echo "</table>";

if (!$debug_enabled || !$debug_log_enabled) {
    echo "<div style='background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>⚠️ Debug no está completamente habilitado</h3>";
    echo "<p>Para ver logs detallados, agrega estas líneas a tu archivo <code>wp-config.php</code>:</p>";
    echo "<pre style='background-color: #f8f9fa; padding: 10px; border-radius: 3px;'>";
    echo "define('WP_DEBUG', true);\n";
    echo "define('WP_DEBUG_LOG', true);\n";
    echo "define('WP_DEBUG_DISPLAY', false);";
    echo "</pre>";
    echo "</div>";
}

// Botón para probar eliminación y generar logs
echo "<h2>🧪 Test para Generar Logs</h2>\n";

$current_user = wp_get_current_user();
if ($current_user->ID) {
    // Crear evento de prueba para eliminar
    global $wpdb;
    $table_name = $wpdb->prefix . 'wcm_events';
    
    $test_event_id = $wpdb->get_var("SELECT id FROM $table_name WHERE title LIKE 'EVENTO DE PRUEBA%' LIMIT 1");
    
    if (!$test_event_id) {
        // Crear evento de prueba
        $test_event_data = array(
            'calendar_id' => 1,
            'title' => 'EVENTO DE PRUEBA - LOG TEST',
            'description' => 'Evento para generar logs de debug',
            'start_datetime' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'end_datetime' => date('Y-m-d H:i:s', strtotime('+1 day +1 hour')),
            'created_by' => $current_user->ID,
            'recurrence_pattern' => 'none',
            'status' => 'confirmed'
        );
        
        $wpdb->insert($table_name, $test_event_data);
        $test_event_id = $wpdb->insert_id;
    }
    
    if ($test_event_id) {
        $nonce = wp_create_nonce('wcm_nonce');
        
        echo "<div style='background-color: #e3f2fd; border-left: 4px solid #2196f3; padding: 15px;'>";
        echo "<h3>🎯 Test de Eliminación con Logs</h3>";
        echo "<p>Evento de prueba ID: <strong>$test_event_id</strong></p>";
        echo "<div id='test-result'>";
        echo "<button onclick='testDeleteWithLogs($test_event_id)' style='background-color: #dc3545; color: white; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer;'>🗑️ Eliminar y Ver Logs</button>";
        echo "</div>";
        echo "</div>";
        
        ?>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script>
        function testDeleteWithLogs(eventId) {
            console.log('Iniciando test de eliminación con logs...');
            
            $('#test-result').html('<p style="color: orange;">🔄 Eliminando evento y generando logs...</p>');
            
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'wcm_delete_event',
                nonce: '<?php echo $nonce; ?>',
                event_id: eventId,
                delete_future: false
            })
            .done(function(response) {
                console.log('Respuesta:', response);
                
                var resultHtml = '<div style="background-color: ' + (response.success ? '#d4edda' : '#f8d7da') + '; border: 1px solid ' + (response.success ? '#c3e6cb' : '#f5c6cb') + '; padding: 10px; border-radius: 5px;">';
                resultHtml += '<h4 style="color: ' + (response.success ? '#155724' : '#721c24') + '; margin: 0;">' + (response.success ? '✅ Éxito' : '❌ Error') + '</h4>';
                resultHtml += '<p style="margin: 5px 0 0;">Mensaje: ' + (response.data || response.message || 'Sin mensaje') + '</p>';
                resultHtml += '<p style="margin: 5px 0 0;"><small><a href="javascript:location.reload()">🔄 Recargar página para ver logs actualizados</a></small></p>';
                resultHtml += '</div>';
                
                $('#test-result').html(resultHtml);
            })
            .fail(function(xhr, status, error) {
                console.error('Error AJAX:', status, error, xhr.responseText);
                
                $('#test-result').html('<div style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px;"><h4 style="color: #721c24; margin: 0;">❌ Error de conexión</h4><p style="margin: 5px 0 0;">Error: ' + error + '</p><p><small>Respuesta: ' + xhr.responseText + '</small></p><p><small><a href="javascript:location.reload()">🔄 Recargar para ver logs</a></small></p></div>');
            });
        }
        </script>
        <?php
    }
} else {
    echo "<p style='color: red;'>⚠️ Necesitas estar logueado para hacer pruebas</p>";
}

echo "<hr>";
echo "<div style='text-align: center; color: #666;'>";
echo "<p><small>Logs revisados el: " . date('Y-m-d H:i:s') . "</small></p>";
echo "<p><small><a href='javascript:location.reload()'>🔄 Recargar logs</a></small></p>";
echo "</div>";
?>