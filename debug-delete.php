<?php
/**
 * Debug script para verificar problemas con eliminación de eventos
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

echo "<h1>🔍 Debug - Eliminación de Eventos</h1>\n";

// Verificar si el plugin está activo
if (!function_exists('wp_calendar_manager_init')) {
    die('El plugin WP Calendar Manager no está activado.');
}

// 1. Verificar usuario actual y permisos
echo "<h2>👤 Usuario y Permisos</h2>\n";
$current_user = wp_get_current_user();
echo "<p><strong>Usuario actual:</strong> " . ($current_user->ID ? $current_user->user_login . " (ID: {$current_user->ID})" : "No logueado") . "</p>\n";

if ($current_user->ID) {
    echo "<p><strong>Rol:</strong> " . implode(', ', $current_user->roles) . "</p>\n";
    
    $capabilities = array(
        'manage_calendars',
        'manage_calendar_events',
        'edit_all_calendars',
        'delete_calendars'
    );
    
    echo "<h3>📋 Capacidades del usuario:</h3>\n";
    echo "<ul>\n";
    foreach ($capabilities as $cap) {
        $has_cap = current_user_can($cap);
        echo "<li><strong>$cap:</strong> " . ($has_cap ? "✅ SÍ" : "❌ NO") . "</li>\n";
    }
    echo "</ul>\n";
} else {
    echo "<p style='color: red;'><strong>⚠️ PROBLEMA:</strong> No hay usuario logueado. Necesitas estar logueado en WordPress para eliminar eventos.</p>\n";
    echo "<p><a href='" . wp_login_url(get_current_url()) . "'>🔑 Iniciar sesión en WordPress</a></p>\n";
}

// 2. Verificar eventos existentes
echo "<h2>📅 Eventos Disponibles</h2>\n";
global $wpdb;
$events_table = $wpdb->prefix . 'wcm_events';

$events = $wpdb->get_results("
    SELECT id, title, start_datetime, recurrence_pattern, created_by
    FROM $events_table 
    ORDER BY start_datetime DESC 
    LIMIT 10
");

if ($events) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>Título</th><th>Fecha</th><th>Patrón</th><th>Creador</th><th>Acciones</th>";
    echo "</tr>";
    
    foreach ($events as $event) {
        echo "<tr>";
        echo "<td>{$event->id}</td>";
        echo "<td>{$event->title}</td>";
        echo "<td>{$event->start_datetime}</td>";
        echo "<td>{$event->recurrence_pattern}</td>";
        echo "<td>{$event->created_by}</td>";
        echo "<td>";
        
        if ($current_user->ID) {
            echo "<button onclick='testDeleteEvent({$event->id})' style='background-color: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;'>🗑️ Test Delete</button>";
        } else {
            echo "<span style='color: #666;'>Login requerido</span>";
        }
        
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>📝 No hay eventos para mostrar.</p>\n";
}

// 3. Verificar AJAX endpoints
echo "<h2>🔌 Verificación AJAX</h2>\n";

if ($current_user->ID) {
    $nonce = wp_create_nonce('wcm_nonce');
    echo "<p><strong>Nonce generado:</strong> <code>$nonce</code></p>\n";
    echo "<p><strong>AJAX URL:</strong> <code>" . admin_url('admin-ajax.php') . "</code></p>\n";
    
    // Verificar si las acciones AJAX están registradas
    $ajax_actions = array(
        'wcm_delete_event',
        'wcm_create_event',
        'wcm_update_event',
        'wcm_get_events'
    );
    
    echo "<h3>📡 Acciones AJAX registradas:</h3>\n";
    echo "<ul>\n";
    global $wp_filter;
    foreach ($ajax_actions as $action) {
        $hook_name = "wp_ajax_$action";
        $is_registered = isset($wp_filter[$hook_name]) && !empty($wp_filter[$hook_name]->callbacks);
        echo "<li><strong>$action:</strong> " . ($is_registered ? "✅ Registrada" : "❌ No registrada") . "</li>\n";
    }
    echo "</ul>\n";
    
} else {
    echo "<p style='color: orange;'>⚠️ Necesitas estar logueado para probar AJAX</p>\n";
}

// 4. Script de prueba de eliminación
if ($current_user->ID && !empty($events)) {
    echo "<h2>🧪 Prueba de Eliminación</h2>\n";
    
    ?>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    function testDeleteEvent(eventId) {
        console.log('Testing delete for event ID:', eventId);
        
        if (!confirm('¿Estás seguro de que quieres eliminar el evento ID ' + eventId + '?')) {
            return;
        }
        
        var ajaxData = {
            action: 'wcm_delete_event',
            nonce: '<?php echo $nonce; ?>',
            event_id: eventId,
            delete_future: false
        };
        
        console.log('AJAX Data:', ajaxData);
        
        $.post('<?php echo admin_url('admin-ajax.php'); ?>', ajaxData)
        .done(function(response) {
            console.log('Response:', response);
            
            if (response.success) {
                alert('✅ Evento eliminado exitosamente');
                location.reload(); // Recargar página para ver cambios
            } else {
                alert('❌ Error: ' + (response.data || 'Error desconocido'));
            }
        })
        .fail(function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
            alert('❌ Error de red: ' + error + '\nRespuesta: ' + xhr.responseText);
        });
    }
    
    // Test de conectividad AJAX
    $(document).ready(function() {
        $('#test-ajax').click(function() {
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'wcm_get_events',
                nonce: '<?php echo $nonce; ?>'
            })
            .done(function(response) {
                console.log('AJAX Test Response:', response);
                alert('✅ Conexión AJAX funcionando correctamente');
            })
            .fail(function(xhr, status, error) {
                console.error('AJAX Test Error:', status, error, xhr.responseText);
                alert('❌ Error de conexión AJAX: ' + error);
            });
        });
    });
    </script>
    
    <div style="background-color: #e3f2fd; border-left: 4px solid #2196f3; padding: 15px; margin: 20px 0;">
        <h3>🎯 Instrucciones de prueba:</h3>
        <ol>
            <li>Haz clic en el botón "Test Delete" junto a cualquier evento</li>
            <li>Confirma la eliminación</li>
            <li>Observa la consola del navegador (F12) para ver detalles técnicos</li>
        </ol>
        
        <button id="test-ajax" style="background-color: #007cba; color: white; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer; margin-top: 10px;">
            🔧 Test Conexión AJAX
        </button>
    </div>
    
    <?php
} else if (!$current_user->ID) {
    echo "<div style='background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px;'>";
    echo "<p><strong>⚠️ Para probar la eliminación necesitas:</strong></p>";
    echo "<ol>";
    echo "<li>Estar logueado en WordPress como administrador</li>";
    echo "<li>Tener eventos creados para eliminar</li>";
    echo "</ol>";
    echo "</div>";
}

function get_current_url() {
    return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
}

echo "<hr>";
echo "<p><small>Debug realizado el: " . date('Y-m-d H:i:s') . "</small></p>\n";
?>