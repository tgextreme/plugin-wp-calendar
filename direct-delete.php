<?php
/**
 * Script de eliminación directa para debugging
 */

// Solo procesar si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Cargar WordPress
    define('WP_USE_THEMES', false);
    require_once('../../../wp-config.php');
    
    // Verificar si el plugin está activo
    if (!function_exists('wp_calendar_manager_init')) {
        die(json_encode(['success' => false, 'message' => 'Plugin no activado']));
    }
    
    header('Content-Type: application/json');
    
    try {
        // Verificar usuario logueado
        if (!is_user_logged_in()) {
            echo json_encode(['success' => false, 'message' => 'Usuario no logueado']);
            exit;
        }
        
        // Obtener event_id
        $event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
        
        if ($event_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID de evento inválido']);
            exit;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'wcm_events';
        
        // Verificar que existe
        $event = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $event_id));
        
        if (!$event) {
            echo json_encode(['success' => false, 'message' => 'Evento no encontrado']);
            exit;
        }
        
        // Eliminar directamente
        $result = $wpdb->delete($table_name, array('id' => $event_id), array('%d'));
        
        if ($result) {
            // También eliminar eventos hijos si existen
            $wpdb->delete($table_name, array('recurrence_rule' => 'child_of_' . $event_id), array('%s'));
            
            echo json_encode([
                'success' => true, 
                'message' => 'Evento eliminado correctamente',
                'deleted_id' => $event_id
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Error al eliminar: ' . $wpdb->last_error
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Excepción: ' . $e->getMessage()]);
    }
    
    exit;
}

// Si no es POST, mostrar interfaz de prueba
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

if (!function_exists('wp_calendar_manager_init')) {
    die('El plugin WP Calendar Manager no está activado.');
}

echo "<h1>🗑️ Eliminación Directa de Eventos - DEBUG</h1>\n";

$current_user = wp_get_current_user();

if (!$current_user->ID) {
    echo "<p style='color: red;'>❌ Necesitas estar logueado para usar esta herramienta</p>";
    echo "<p><a href='" . wp_login_url() . "'>🔑 Iniciar sesión</a></p>";
    exit;
}

echo "<p>👤 <strong>Usuario logueado:</strong> {$current_user->user_login}</p>";

// Mostrar eventos disponibles
global $wpdb;
$table_name = $wpdb->prefix . 'wcm_events';

$events = $wpdb->get_results("
    SELECT id, title, start_datetime, recurrence_pattern 
    FROM $table_name 
    ORDER BY start_datetime DESC 
    LIMIT 15
");

if (empty($events)) {
    echo "<p>📝 No hay eventos para eliminar</p>";
    echo "<p><a href='" . admin_url('admin.php?page=wp-calendar-manager') . "'>➕ Crear algunos eventos primero</a></p>";
    exit;
}

echo "<h2>📋 Eventos Disponibles</h2>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background-color: #f0f0f0;'>";
echo "<th>ID</th><th>Título</th><th>Fecha</th><th>Patrón</th><th>Acción</th>";
echo "</tr>";

foreach ($events as $event) {
    echo "<tr>";
    echo "<td><strong>{$event->id}</strong></td>";
    echo "<td>{$event->title}</td>";
    echo "<td>{$event->start_datetime}</td>";
    echo "<td>{$event->recurrence_pattern}</td>";
    echo "<td>";
    echo "<button onclick='deleteEventDirect({$event->id})' style='background-color: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;'>🗑️ Eliminar</button>";
    echo "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<div id='result' style='margin-top: 20px;'></div>";

?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function deleteEventDirect(eventId) {
    if (!confirm('¿Seguro que quieres eliminar el evento ID ' + eventId + '?')) {
        return;
    }
    
    console.log('Eliminando evento ID:', eventId);
    
    $('#result').html('<p style="color: orange;">🔄 Eliminando evento...</p>');
    
    $.post(window.location.href, {
        event_id: eventId
    })
    .done(function(response) {
        console.log('Respuesta:', response);
        
        if (response.success) {
            $('#result').html('<div style="background-color: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px;"><strong>✅ ' + response.message + '</strong><br>ID eliminado: ' + response.deleted_id + '</div>');
            
            // Quitar la fila de la tabla
            $('button[onclick="deleteEventDirect(' + eventId + ')"]').closest('tr').fadeOut();
        } else {
            $('#result').html('<div style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px;"><strong>❌ Error:</strong> ' + response.message + '</div>');
        }
    })
    .fail(function(xhr, status, error) {
        console.error('Error AJAX:', status, error, xhr.responseText);
        $('#result').html('<div style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px;"><strong>❌ Error de conexión:</strong> ' + error + '</div>');
    });
}
</script>

<style>
body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    line-height: 1.6;
    color: #333;
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px;
}

table {
    font-size: 14px;
}

th, td {
    padding: 8px 12px;
    text-align: left;
}

button:hover {
    transform: scale(1.05);
}
</style>

<div style="background-color: #e3f2fd; border-left: 4px solid #2196f3; padding: 15px; margin: 20px 0;">
    <h3>🎯 Instrucciones</h3>
    <ol>
        <li>Esta herramienta elimina eventos <strong>directamente</strong> de la base de datos</li>
        <li>Bypassa el sistema AJAX normal de WordPress</li>
        <li>Útil para debugging cuando el sistema normal falla</li>
        <li>Haz clic en "🗑️ Eliminar" junto al evento que quieras eliminar</li>
    </ol>
    
    <p><strong>Nota:</strong> Si esto funciona, significa que el problema está en el código AJAX de WordPress, no en los permisos de la base de datos.</p>
</div>