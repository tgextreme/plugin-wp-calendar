<?php
/**
 * Script para agregar el campo recurrence_pattern a la tabla existente
 * Ejecutar una sola vez para actualizar la base de datos
 */

// Solo ejecutar si se accede directamente
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    // Cargar WordPress
    require_once('../../../wp-config.php');
    
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'wcm_events';
    
    echo "🔧 Actualizando estructura de la tabla de eventos...\n\n";
    
    // Verificar si la columna recurrence_pattern ya existe
    $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $table_name LIKE 'recurrence_pattern'");
    
    if (empty($column_exists)) {
        // Agregar la nueva columna recurrence_pattern después de recurrence_rule
        $sql = "ALTER TABLE $table_name ADD COLUMN recurrence_pattern enum('none', 'daily', 'weekly_same_day', 'weekdays_only', 'weekly_all_days', 'monthly_same_date', 'monthly_same_weekday') DEFAULT 'none' AFTER recurrence_rule";
        $result = $wpdb->query($sql);
        
        if ($result !== false) {
            echo "✅ Campo 'recurrence_pattern' agregado exitosamente a la tabla $table_name\n";
        } else {
            echo "❌ Error al agregar el campo recurrence_pattern: " . $wpdb->last_error . "\n";
        }
        
        // Agregar índice para el nuevo campo
        $index_sql = "ALTER TABLE $table_name ADD INDEX idx_recurrence_pattern (recurrence_pattern)";
        $index_result = $wpdb->query($index_sql);
        
        if ($index_result !== false) {
            echo "✅ Índice agregado para 'recurrence_pattern'\n";
        } else {
            echo "❌ Error al agregar índice: " . $wpdb->last_error . "\n";
        }
        
    } else {
        echo "ℹ️ El campo 'recurrence_pattern' ya existe en la tabla $table_name\n";
    }
    
    // Migrar datos existentes: convertir recurrence_rule a recurrence_pattern
    echo "\n🔄 Migrando datos existentes...\n";
    
    // Obtener eventos con recurrence_rule pero sin recurrence_pattern definido
    $events_to_migrate = $wpdb->get_results("SELECT id, recurrence_rule FROM $table_name WHERE recurrence_rule IS NOT NULL AND recurrence_rule != '' AND recurrence_rule != 'none' AND (recurrence_pattern IS NULL OR recurrence_pattern = 'none')");
    
    $migrated_count = 0;
    
    foreach ($events_to_migrate as $event) {
        $new_pattern = 'none';
        
        // Mapear recurrence_rule a recurrence_pattern
        switch (strtolower(trim($event->recurrence_rule))) {
            case 'daily':
                $new_pattern = 'daily';
                break;
            case 'weekly':
                $new_pattern = 'weekly_same_day';
                break;
            case 'weekdays':
                $new_pattern = 'weekdays_only';
                break;
            case 'monthly':
                $new_pattern = 'monthly_same_date';
                break;
        }
        
        if ($new_pattern != 'none') {
            $update_result = $wpdb->update(
                $table_name,
                array('recurrence_pattern' => $new_pattern),
                array('id' => $event->id),
                array('%s'),
                array('%d')
            );
            
            if ($update_result !== false) {
                $migrated_count++;
                echo "  ✓ Evento ID {$event->id}: '{$event->recurrence_rule}' → '{$new_pattern}'\n";
            }
        }
    }
    
    echo "\n📊 Eventos migrados: $migrated_count\n";
    
    // Mostrar estructura actual de la tabla
    echo "\n📋 Estructura actual de la tabla:\n";
    $columns = $wpdb->get_results("SHOW COLUMNS FROM $table_name");
    
    echo "<table border='1' style='border-collapse: collapse; margin-top: 10px;'>\n";
    echo "<tr style='background-color: #f0f0f0;'><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Predeterminado</th></tr>\n";
    
    foreach ($columns as $column) {
        $bg_color = ($column->Field == 'recurrence_pattern') ? 'background-color: #e8f5e8;' : '';
        echo "<tr style='$bg_color'>";
        echo "<td><strong>{$column->Field}</strong></td>";
        echo "<td>{$column->Type}</td>";
        echo "<td>{$column->Null}</td>";
        echo "<td>{$column->Key}</td>";
        echo "<td>{$column->Default}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    // Mostrar los patrones de recurrencia disponibles
    echo "\n🔄 Patrones de recurrencia disponibles:\n";
    echo "<ul>\n";
    echo "<li><strong>none</strong> - Sin recurrencia</li>\n";
    echo "<li><strong>daily</strong> - Todos los días</li>\n";
    echo "<li><strong>weekly_same_day</strong> - Mismo día de la semana (ej: todos los viernes)</li>\n";
    echo "<li><strong>weekdays_only</strong> - Solo días de semana (lunes a viernes)</li>\n";
    echo "<li><strong>weekly_all_days</strong> - Todos los días de la semana</li>\n";
    echo "<li><strong>monthly_same_date</strong> - Mismo día del mes (ej: día 15 de cada mes)</li>\n";
    echo "<li><strong>monthly_same_weekday</strong> - Mismo día de la semana del mes (ej: primer viernes de cada mes)</li>\n";
    echo "</ul>\n";
    
    echo "\n✅ ¡Actualización completada!\n";
}
?>