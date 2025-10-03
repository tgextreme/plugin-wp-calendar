# Prueba de Repetición de Eventos - Debug

## Problema Reportado
"no funciona lo de repetir dias hasta"

## Debug Steps Agregados

### 1. Logs en PHP (`wp-calendar-manager.php`)
```php
// En ajax_create_event():
error_log('WCM Debug: recurrence_type = ' . $recurrence_type);
error_log('WCM Debug: recurrence_end_date = ' . $recurrence_end_date);
error_log('WCM Debug: POST data = ' . print_r($_POST, true));

// En create_recurring_events():
error_log('WCM Debug: Creating recurring events from ' . $start_datetime->format('Y-m-d H:i:s') . ' to ' . $recurrence_end->format('Y-m-d H:i:s'));
error_log('WCM Debug: Creating recurring event for ' . $current_date->format('Y-m-d H:i:s'));
error_log('WCM Debug: Successfully created recurring event with ID ' . $wpdb->insert_id);
error_log('WCM Debug: Finished creating ' . count($created_events) . ' recurring events');
```

### 2. Logs en JavaScript (`admin.js`)
```javascript
console.log('Recurrence changed to:', $this.val());
console.log('Showing/Hiding recurrence end date field');
```

### 3. Mejoras Implementadas

#### Manejo de Fecha Final Vacía
- **Antes**: Si `end_date` estaba vacío, no se creaban eventos
- **Ahora**: Si está vacío, se crean eventos por 1 año automáticamente

#### Campo de Fecha Visible
- **Antes**: El campo podía no mostrarse correctamente
- **Ahora**: Se agregó trigger en carga de página para estado inicial

#### Límite de Seguridad
- Se agregó límite de 100 eventos para evitar bucles infinitos

## Cómo Probar

### 1. Ver Logs del Servidor
Activar logs de WordPress en `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

### 2. Probar Creación de Evento Recurrente
1. Ir a WP Admin > Calendars
2. Abrir consola del navegador (F12)
3. Crear evento con:
   - Título: "Test Recurrencia"
   - Repetir: "Todas las semanas"
   - Con fecha final Y sin fecha final
4. Verificar logs en consola y servidor

### 3. Verificar en Base de Datos
```sql
SELECT id, title, start_datetime, recurrence_rule, created_at 
FROM wp_wcm_events 
WHERE title LIKE '%Test%' 
ORDER BY start_datetime;
```

## Posibles Causas del Problema

1. **Campo oculto**: El campo de fecha final no se muestra
2. **JavaScript no se ejecuta**: El campo no envía datos
3. **Validación PHP**: La lógica no acepta fechas vacías
4. **Error en bucle**: La generación de eventos falla silenciosamente

## Verificación Rápida

Revisar logs de WordPress en `/wp-content/debug.log` para ver si aparecen los mensajes de debug que agregamos.

## Estado: 🔍 EN DEBUG

Con los logs agregados podemos identificar exactamente dónde está fallando el proceso.