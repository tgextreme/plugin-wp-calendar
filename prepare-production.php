<?php
/**
 * Script para preparar el plugin para producción
 * Ejecutar antes de subir a producción
 */

// Buscar y comentar logs de debug en PHP
function disable_debug_logs() {
    $files = [
        'wp-calendar-manager.php',
        'admin/class-wp-calendar-admin.php',
        'includes/class-wp-calendar-database.php'
    ];
    
    foreach ($files as $file) {
        if (file_exists($file)) {
            $content = file_get_contents($file);
            // Comentar error_log
            $content = preg_replace('/^(\s*)error_log\(/m', '$1// error_log(', $content);
            file_put_contents($file, $content);
            echo "✅ Debug logs desactivados en: $file\n";
        }
    }
}

// Buscar y comentar logs de debug en JS
function disable_js_logs() {
    $js_files = [
        'admin/js/admin.js',
        'public/js/calendar.js'
    ];
    
    foreach ($js_files as $file) {
        if (file_exists($file)) {
            $content = file_get_contents($file);
            // Comentar console.log
            $content = preg_replace('/^(\s*)console\.log\(/m', '$1// console.log(', $content);
            file_put_contents($file, $content);
            echo "✅ Console logs desactivados en: $file\n";
        }
    }
}

echo "🚀 PREPARANDO PLUGIN PARA PRODUCCIÓN...\n\n";
disable_debug_logs();
disable_js_logs();
echo "\n✅ PLUGIN LISTO PARA PRODUCCIÓN\n";
echo "📋 Recuerda:\n";
echo "   - Hacer backup de la base de datos\n";
echo "   - Probar en staging primero\n";
echo "   - Configurar WP_DEBUG=false en wp-config.php\n";
?>