<?php
/**
 * Script para forzar actualización de permisos del plugin
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

echo "<h1>🔧 Reparar Permisos - WP Calendar Manager</h1>\n";

// Verificar si el plugin está activo
if (!function_exists('wp_calendar_manager_init')) {
    die('El plugin WP Calendar Manager no está activado.');
}

// Forzar agregar capacidades
function force_add_capabilities() {
    $capabilities = array(
        'manage_calendars',
        'edit_all_calendars', 
        'delete_calendars',
        'manage_calendar_events'
    );
    
    // Administrador
    $admin_role = get_role('administrator');
    if ($admin_role) {
        echo "<h3>👨‍💼 Actualizando permisos para Administrador...</h3>\n";
        foreach ($capabilities as $cap) {
            $had_cap = $admin_role->has_cap($cap);
            $admin_role->add_cap($cap);
            echo "<p>• <strong>$cap:</strong> " . ($had_cap ? "ya tenía" : "✅ agregado") . "</p>\n";
        }
    }
    
    // Editor (solo eventos)
    $editor_role = get_role('editor');
    if ($editor_role) {
        echo "<h3>✏️ Actualizando permisos para Editor...</h3>\n";
        $had_cap = $editor_role->has_cap('manage_calendar_events');
        $editor_role->add_cap('manage_calendar_events');
        echo "<p>• <strong>manage_calendar_events:</strong> " . ($had_cap ? "ya tenía" : "✅ agregado") . "</p>\n";
    }
}

// Ejecutar actualización de permisos
echo "<h2>🔄 Actualizando permisos...</h2>\n";
force_add_capabilities();

// Verificar permisos del usuario actual
echo "<h2>👤 Verificación del Usuario Actual</h2>\n";
$current_user = wp_get_current_user();

if ($current_user->ID) {
    echo "<p><strong>Usuario:</strong> {$current_user->user_login} (ID: {$current_user->ID})</p>\n";
    echo "<p><strong>Roles:</strong> " . implode(', ', $current_user->roles) . "</p>\n";
    
    $capabilities_to_check = array(
        'manage_options' => 'Administrar WordPress',
        'manage_calendars' => 'Gestionar calendarios',
        'manage_calendar_events' => 'Gestionar eventos del calendario',
        'edit_all_calendars' => 'Editar todos los calendarios',
        'delete_calendars' => 'Eliminar calendarios'
    );
    
    echo "<h3>📋 Capacidades actuales:</h3>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'><th>Capacidad</th><th>Estado</th><th>Descripción</th></tr>";
    
    foreach ($capabilities_to_check as $cap => $description) {
        $has_cap = current_user_can($cap);
        $status_color = $has_cap ? '#d4edda' : '#f8d7da';
        $status_text = $has_cap ? '✅ SÍ' : '❌ NO';
        
        echo "<tr style='background-color: $status_color;'>";
        echo "<td><strong>$cap</strong></td>";
        echo "<td><strong>$status_text</strong></td>";
        echo "<td>$description</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Si no tiene permisos de eventos, intentar forzar
    if (!current_user_can('manage_calendar_events') && in_array('administrator', $current_user->roles)) {
        echo "<div style='background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3>⚠️ Detectado problema de permisos</h3>";
        echo "<p>Eres administrador pero no tienes permisos para gestionar eventos. Forzando actualización...</p>";
        
        // Recargar usuario y verificar nuevamente
        wp_cache_delete($current_user->ID, 'users');
        wp_cache_delete($current_user->user_login, 'userlogins');
        $current_user = new WP_User($current_user->ID);
        
        if (current_user_can('manage_calendar_events')) {
            echo "<p>✅ ¡Permisos actualizados correctamente!</p>";
        } else {
            echo "<p>❌ Aún hay problemas. Puede necesitar logout/login.</p>";
        }
        echo "</div>";
    }
    
} else {
    echo "<p style='color: red;'><strong>⚠️ No hay usuario logueado</strong></p>\n";
    echo "<p>Para probar la eliminación debes estar logueado en WordPress.</p>\n";
    echo "<p><a href='" . wp_login_url() . "'>🔑 Iniciar sesión</a></p>\n";
}

// Test de función de eliminación
if ($current_user->ID && (current_user_can('manage_calendar_events') || current_user_can('manage_options'))) {
    echo "<h2>🧪 Test de Función de Eliminación</h2>\n";
    
    // Crear un evento de prueba
    global $wpdb;
    $table_name = $wpdb->prefix . 'wcm_events';
    
    // Insertar evento de prueba
    $test_event_data = array(
        'calendar_id' => 1,
        'title' => 'EVENTO DE PRUEBA - ELIMINAR',
        'description' => 'Este evento es solo para probar la eliminación',
        'start_datetime' => date('Y-m-d H:i:s', strtotime('+1 hour')),
        'end_datetime' => date('Y-m-d H:i:s', strtotime('+2 hours')),
        'created_by' => $current_user->ID,
        'recurrence_pattern' => 'none',
        'status' => 'confirmed'
    );
    
    $insert_result = $wpdb->insert($table_name, $test_event_data);
    
    if ($insert_result) {
        $test_event_id = $wpdb->insert_id;
        echo "<p>✅ Evento de prueba creado con ID: <strong>$test_event_id</strong></p>\n";
        
        // Intentar eliminar inmediatamente
        echo "<div id='delete-test-result'>";
        echo "<button onclick='testDelete($test_event_id)' style='background-color: #dc3545; color: white; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer;'>🗑️ Probar Eliminación</button>";
        echo "</div>";
        
    } else {
        echo "<p>❌ No se pudo crear evento de prueba: " . $wpdb->last_error . "</p>\n";
    }
}

// JavaScript para probar eliminación
if ($current_user->ID) {
    $nonce = wp_create_nonce('wcm_nonce');
    ?>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    function testDelete(eventId) {
        console.log('Probando eliminación del evento ID:', eventId);
        
        var ajaxData = {
            action: 'wcm_delete_event',
            nonce: '<?php echo $nonce; ?>',
            event_id: eventId,
            delete_future: false
        };
        
        console.log('Datos AJAX:', ajaxData);
        
        $('#delete-test-result').html('<p style="color: orange;">🔄 Eliminando evento...</p>');
        
        $.post('<?php echo admin_url('admin-ajax.php'); ?>', ajaxData)
        .done(function(response) {
            console.log('Respuesta del servidor:', response);
            
            if (response.success) {
                $('#delete-test-result').html('<div style="background-color: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px;"><h4 style="color: #155724; margin: 0;">✅ ¡Eliminación exitosa!</h4><p style="margin: 5px 0 0;">El evento fue eliminado correctamente.</p></div>');
            } else {
                $('#delete-test-result').html('<div style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px;"><h4 style="color: #721c24; margin: 0;">❌ Error en eliminación</h4><p style="margin: 5px 0 0;">Error: ' + (response.data || 'Error desconocido') + '</p></div>');
            }
        })
        .fail(function(xhr, status, error) {
            console.error('Error AJAX:', status, error, xhr.responseText);
            $('#delete-test-result').html('<div style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px;"><h4 style="color: #721c24; margin: 0;">❌ Error de conexión</h4><p style="margin: 5px 0 0;">Error: ' + error + '</p><p><small>Respuesta del servidor: ' + xhr.responseText + '</small></p></div>');
        });
    }
    </script>
    
    <?php
}

echo "<hr>";
echo "<div style='background-color: #e3f2fd; border-left: 4px solid #2196f3; padding: 15px;'>";
echo "<h3>🎯 Resumen de la reparación:</h3>";
echo "<ul>";
echo "<li>✅ Permisos actualizados para roles de usuario</li>";
echo "<li>✅ Función de eliminación corregida con mejor logging</li>";
echo "<li>✅ Verificación de permisos más permisiva</li>";
echo "<li>✅ Test de eliminación disponible (si estás logueado)</li>";
echo "</ul>";

if ($current_user->ID) {
    echo "<p><strong>Siguiente paso:</strong> Prueba eliminar un evento desde el <a href='" . admin_url('admin.php?page=wp-calendar-manager') . "'>Dashboard del Calendar Manager</a></p>";
} else {
    echo "<p><strong>Siguiente paso:</strong> <a href='" . wp_login_url() . "'>Inicia sesión</a> y luego prueba la eliminación</p>";
}

echo "</div>";

echo "<p><small>Reparación completada el: " . date('Y-m-d H:i:s') . "</small></p>\n";
?>