<?php
/**
 * Script de verificación del estado del plugin
 */

// Cargar WordPress
define('WP_USE_THEMES', false);
require_once('../../../wp-config.php');

echo "<h1>🔍 Verificación del Estado del Plugin WP Calendar Manager</h1>\n";

// 1. Verificar si WordPress está funcionando
echo "<h2>1. ✅ WordPress Status</h2>\n";
echo "<p>✅ WordPress cargado correctamente</p>\n";
echo "<p>📍 Versión de WordPress: " . get_bloginfo('version') . "</p>\n";
echo "<p>📍 URL del sitio: " . home_url() . "</p>\n";

// 2. Verificar si el plugin está instalado
echo "<h2>2. 📁 Plugin Installation Check</h2>\n";
$plugin_file = 'plugin-wp-calendar/wp-calendar-manager.php';
$plugin_path = WP_PLUGIN_DIR . '/' . $plugin_file;

echo "<p>📂 Plugin path: $plugin_path</p>\n";
echo "<p>📁 Plugin file exists: " . (file_exists($plugin_path) ? "✅ Yes" : "❌ No") . "</p>\n";

// 3. Verificar plugins activos
echo "<h2>3. 🔌 Active Plugins</h2>\n";
$active_plugins = get_option('active_plugins', array());
echo "<p>🔍 Checking if plugin is active...</p>\n";
echo "<p>📋 Plugin key to find: <code>$plugin_file</code></p>\n";

$is_active = in_array($plugin_file, $active_plugins);
echo "<p>🎯 Plugin status: " . ($is_active ? "✅ ACTIVE" : "❌ NOT ACTIVE") . "</p>\n";

echo "<h3>📜 All Active Plugins:</h3>\n";
echo "<ul>\n";
foreach ($active_plugins as $plugin) {
    $highlight = ($plugin === $plugin_file) ? " style='background-color: yellow; font-weight: bold;'" : "";
    echo "<li$highlight>$plugin</li>\n";
}
echo "</ul>\n";

// 4. Verificar función del plugin
echo "<h2>4. 🔧 Plugin Function Check</h2>\n";
if (function_exists('wp_calendar_manager_init')) {
    echo "<p>✅ Función 'wp_calendar_manager_init' existe</p>\n";
} else {
    echo "<p>❌ Función 'wp_calendar_manager_init' NO existe</p>\n";
}

if (class_exists('WP_Calendar_Manager')) {
    echo "<p>✅ Clase 'WP_Calendar_Manager' existe</p>\n";
} else {
    echo "<p>❌ Clase 'WP_Calendar_Manager' NO existe</p>\n";
}

// 5. Verificar base de datos
echo "<h2>5. 🗄️ Database Check</h2>\n";
global $wpdb;

$tables_to_check = array(
    'wcm_calendars',
    'wcm_events',
    'wcm_user_groups',
    'wcm_group_members'
);

foreach ($tables_to_check as $table_suffix) {
    $table_name = $wpdb->prefix . $table_suffix;
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
    
    echo "<p>📊 Tabla '$table_name': " . ($table_exists ? "✅ EXISTS" : "❌ MISSING") . "</p>\n";
    
    if ($table_exists && $table_suffix === 'wcm_events') {
        // Verificar estructura de la tabla de eventos
        $columns = $wpdb->get_results("SHOW COLUMNS FROM $table_name");
        $has_recurrence_pattern = false;
        $has_recurrence_until = false;
        
        foreach ($columns as $column) {
            if ($column->Field === 'recurrence_pattern') {
                $has_recurrence_pattern = true;
            }
            if ($column->Field === 'recurrence_until_date') {
                $has_recurrence_until = true;
            }
        }
        
        echo "<p>  └─ Campo 'recurrence_pattern': " . ($has_recurrence_pattern ? "✅" : "❌") . "</p>\n";
        echo "<p>  └─ Campo 'recurrence_until_date': " . ($has_recurrence_until ? "✅" : "❌") . "</p>\n";
    }
}

// 6. Intentar activar el plugin si no está activo
echo "<h2>6. 🚀 Plugin Activation</h2>\n";

if (!$is_active) {
    echo "<p>🔄 Intentando activar el plugin...</p>\n";
    
    // Verificar que el archivo existe y es válido
    if (file_exists($plugin_path)) {
        // Activar el plugin
        $result = activate_plugin($plugin_file);
        
        if (is_wp_error($result)) {
            echo "<p>❌ Error activando plugin: " . $result->get_error_message() . "</p>\n";
        } else {
            echo "<p>✅ Plugin activado exitosamente</p>\n";
            
            // Verificar nuevamente si está activo
            $active_plugins = get_option('active_plugins', array());
            $is_active_now = in_array($plugin_file, $active_plugins);
            echo "<p>🎯 Estado después de activación: " . ($is_active_now ? "✅ ACTIVE" : "❌ STILL NOT ACTIVE") . "</p>\n";
        }
    } else {
        echo "<p>❌ No se puede activar: archivo del plugin no encontrado</p>\n";
    }
} else {
    echo "<p>✅ Plugin ya está activo</p>\n";
}

// 7. Verificación final
echo "<h2>7. 🏁 Final Status</h2>\n";

$final_active_plugins = get_option('active_plugins', array());
$final_is_active = in_array($plugin_file, $final_active_plugins);

if ($final_is_active && function_exists('wp_calendar_manager_init')) {
    echo "<div style='background-color: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin: 0;'>🎉 TODO ESTÁ CORRECTO</h3>";
    echo "<p style='color: #155724; margin: 5px 0 0 0;'>El plugin está activo y funcionando correctamente.</p>";
    echo "</div>";
    
    // Mostrar enlace al admin
    $admin_url = admin_url('admin.php?page=wp-calendar-manager');
    echo "<p><a href='$admin_url' style='background-color: #007cba; color: white; padding: 10px 15px; text-decoration: none; border-radius: 3px;'>🚀 Ir al Calendar Manager</a></p>\n";
    
} else {
    echo "<div style='background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin: 0;'>⚠️ PROBLEMA DETECTADO</h3>";
    echo "<p style='color: #721c24; margin: 5px 0 0 0;'>El plugin no está funcionando correctamente.</p>";
    echo "</div>";
}

echo "\n<hr>\n";
echo "<p><small>📅 Verificación realizada el: " . date('Y-m-d H:i:s') . "</small></p>\n";
?>