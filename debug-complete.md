# DEBUG: Por qué no funciona la repetición

## 🔍 DEBUG COMPLETO ACTIVADO

### Logs Agregados:
1. ✅ Al recibir datos del formulario
2. ✅ Al llamar `create_recurring_events()`
3. ✅ En cada iteración del bucle
4. ✅ Al insertar cada evento en DB
5. ✅ TEST FORZADO para títulos con "test"

### 🧪 PRUEBA GARANTIZADA:

**Crear evento con título: "Test Semanal"**
- Esto forzará la creación de eventos recurrentes independientemente del formulario
- Creará eventos por 2 meses automáticamente

### 📋 Pasos para Debuggear:

#### 1. Activar Debug de WordPress
En `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

#### 2. Crear Evento de Prueba
- Título: **"Test Semanal"** (obligatorio para test forzado)
- Fecha: Cualquier día/hora
- Repetir: Cualquier opción (se forzará a weekly)

#### 3. Revisar Logs
En `/wp-content/debug.log` buscar:
```
WCM DEBUG: recurrence_type = [valor]
WCM DEBUG: recurrence_end_date = [valor]
WCM DEBUG: Creating recurring events - Type: [tipo]
WCM DEBUG: FORCED TEST - Creating weekly events
WCM DEBUG: Starting loop - Original: [fecha]
WCM DEBUG: Loop iteration 1 - Next date: [fecha]
WCM DEBUG: About to insert event for [fecha]
WCM DEBUG: Successfully created event with ID [id]
```

#### 4. Verificar Base de Datos
```sql
SELECT id, title, start_datetime, recurrence_rule 
FROM wp_wcm_events 
WHERE title LIKE '%Test%' 
ORDER BY start_datetime;
```

## 🎯 Posibles Problemas y Soluciones:

### Problema 1: No aparece "recurrence_type" en logs
**Causa**: El formulario no envía los datos
**Solución**: Campo oculto o JavaScript no funciona

### Problema 2: Aparece "NOT creating recurring events"
**Causa**: `recurrence_type` llega vacío o "none"
**Solución**: Verificar HTML del formulario

### Problema 3: Se llama función pero no crea eventos
**Causa**: Error en bucle o inserción DB
**Solución**: Los logs mostrarán dónde falla

### Problema 4: No aparecen logs
**Causa**: Debug no activado
**Solución**: Verificar `wp-config.php`

## ✅ Campo Forzado Visible

Los campos de recurrencia ahora son visibles por defecto para testing.

**¡Prueba ahora con "Test Semanal" y comparte qué logs aparecen!** 🚀