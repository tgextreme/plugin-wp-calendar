<?php
/**
 * Script para agregar el campo recurrence_until_date a la tabla existente
 * Ejecutar una sola vez para actualizar la base de datos
 */

// Solo ejecutar si se accede directamente
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    // Cargar WordPress
    require_once('../../../wp-config.php');
    
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'wcm_events';
    
    // Verificar si la columna ya existe
    $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $table_name LIKE 'recurrence_until_date'");
    
    if (empty($column_exists)) {
        // Agregar la nueva columna
        $sql = "ALTER TABLE $table_name ADD COLUMN recurrence_until_date date AFTER recurrence_rule";
        $result = $wpdb->query($sql);
        
        if ($result !== false) {
            echo "✅ Campo 'recurrence_until_date' agregado exitosamente a la tabla $table_name\n";
        } else {
            echo "❌ Error al agregar el campo: " . $wpdb->last_error . "\n";
        }
        
        // Agregar índice para el nuevo campo
        $index_sql = "ALTER TABLE $table_name ADD INDEX idx_recurrence_until (recurrence_until_date)";
        $index_result = $wpdb->query($index_sql);
        
        if ($index_result !== false) {
            echo "✅ Índice agregado para 'recurrence_until_date'\n";
        } else {
            echo "❌ Error al agregar índice: " . $wpdb->last_error . "\n";
        }
        
    } else {
        echo "ℹ️ El campo 'recurrence_until_date' ya existe en la tabla $table_name\n";
    }
    
    // Mostrar estructura actual de la tabla
    echo "\n📋 Estructura actual de la tabla:\n";
    $columns = $wpdb->get_results("SHOW COLUMNS FROM $table_name");
    foreach ($columns as $column) {
        echo "- " . $column->Field . " (" . $column->Type . ")\n";
    }
}
?>