# WP Calendar Manager

Un plugin completo de gestión de calendarios para WordPress basado en la funcionalidad de calendar_raw.

## Características

### 🗓️ Gestión Completa de Calendarios
- Crear, editar y eliminar calendarios desde el wp-admin
- Asignar colores personalizados a cada calendario
- Calendarios públicos y privados
- Sistema de permisos granular

### 📅 Gestión de Eventos
- Crear eventos con fechas de inicio y fin
- Eventos de día completo
- Descripción, ubicación y configuraciones adicionales
- Arrastrar y soltar para mover eventos
- Redimensionar eventos para cambiar duración

### 👥 Sistema de Permisos
- Solo administradores pueden crear/eliminar calendarios
- Editores pueden gestionar eventos
- Sistema de roles personalizable
- Calendarios compartidos con permisos específicos

### 🖥️ Interfaz Moderna
- Integración con FullCalendar 6.x
- Vista de mes, semana y día
- Interfaz responsive para móviles
- Shortcode para mostrar calendarios en frontend

## Instalación

1. **Copia los archivos del plugin:**
   ```
   wp-content/plugins/calendar/
   ```

2. **Activa el plugin:**
   - Ve a wp-admin → Plugins
   - Busca "WP Calendar Manager"
   - Haz clic en "Activar"

3. **Configuración inicial:**
   - El plugin creará automáticamente las tablas de base de datos
   - Se agregará un calendario por defecto para el administrador
   - Se configurarán los permisos de usuario automáticamente

## Uso

### Panel de Administración

**Acceso:** `wp-admin → Calendars`

#### Dashboard Principal
- Vista de calendario interactiva
- Lista de calendarios personales
- Formulario de creación rápida de eventos
- Filtros por calendario

#### Gestión de Calendarios
- **Agregar Nuevo:** `wp-admin → Calendars → Add New`
- **Configurar:** Nombre, descripción, color, visibilidad
- **Asignar Propietario:** Solo administradores

#### Gestión de Eventos
- **Ver Todos los Eventos:** `wp-admin → Calendars → Events`
- **Crear Eventos:** Desde el dashboard o formulario rápido
- **Editar/Eliminar:** Clic en eventos del calendario

#### Configuraciones
- **Acceso:** `wp-admin → Calendars → Settings`
- Vista por defecto (mes/semana/día)
- Formato de hora (12h/24h)
- Día de inicio de semana
- Eventos públicos habilitados/deshabilitados

### Frontend (Shortcode)

#### Uso Básico
```php
[wp_calendar]
```

#### Parámetros Disponibles
```php
[wp_calendar calendars="1,2,3" height="600" view="month" readonly="false"]
```

**Parámetros:**
- `calendars` - IDs de calendarios a mostrar (default: "all")
- `height` - Altura del calendario en px (default: "600")
- `view` - Vista inicial: month/week/day (default: "month")
- `readonly` - Solo lectura: true/false (default: "false")

#### Ejemplos
```php
// Calendario completo con todos los calendarios del usuario
[wp_calendar]

// Solo calendarios específicos
[wp_calendar calendars="1,3,5"]

// Calendario de solo lectura para visitantes
[wp_calendar readonly="true" calendars="public"]

// Vista semanal por defecto
[wp_calendar view="week" height="700"]
```

## Permisos y Roles

### Capabilities Agregados
- `manage_calendars` - Crear, editar, eliminar calendarios
- `edit_all_calendars` - Editar todos los calendarios
- `delete_calendars` - Eliminar calendarios
- `manage_calendar_events` - Gestionar eventos

### Roles por Defecto
- **Administrador:** Todos los permisos
- **Editor:** `manage_calendar_events`
- **Otros roles:** Sin permisos por defecto

### Personalizar Permisos
```php
// Agregar permisos a un rol
$role = get_role('author');
$role->add_cap('manage_calendar_events');

// Remover permisos
$role->remove_cap('manage_calendar_events');
```

## API y Hooks

### Hooks Disponibles

#### Actions
```php
// Después de crear un calendario
do_action('wcm_calendar_created', $calendar_id, $calendar_data);

// Después de crear un evento  
do_action('wcm_event_created', $event_id, $event_data);

// Antes de eliminar un calendario
do_action('wcm_before_calendar_delete', $calendar_id);
```

#### Filters
```php
// Modificar configuración de FullCalendar
add_filter('wcm_fullcalendar_config', function($config) {
    $config['locale'] = 'es';
    return $config;
});

// Modificar eventos antes de mostrar
add_filter('wcm_events_output', function($events, $user_id) {
    // Modificar eventos
    return $events;
}, 10, 2);
```

### Endpoints AJAX

#### Administración
- `wcm_get_events` - Obtener eventos
- `wcm_create_event` - Crear evento
- `wcm_update_event` - Actualizar evento
- `wcm_delete_event` - Eliminar evento
- `wcm_get_calendars` - Obtener calendarios
- `wcm_create_calendar` - Crear calendario

#### Frontend
- `wcm_get_events_public` - Eventos públicos (sin login)

## Personalización CSS

### Selectores Principales
```css
/* Contenedor principal del frontend */
.wp-calendar-manager-frontend { }

/* Controles de calendario */
.wcm-calendar-controls { }

/* Lista de calendarios */
.wcm-calendar-item { }

/* Contenedor del calendario */
.wcm-calendar-display { }

/* Eventos */
.wcm-calendar-display .fc-event { }
```

### Ejemplo de Personalización
```css
/* Cambiar colores del tema */
.wcm-calendar-display .fc-button-primary {
    background-color: #your-color;
    border-color: #your-color;
}

/* Personalizar eventos */
.wcm-calendar-display .fc-event {
    border-radius: 8px;
    border: none;
}
```

## Desarrollo y Extensión

### Estructura de Archivos
```
wp-calendar-manager.php          # Archivo principal
includes/
├── class-wp-calendar-database.php   # Gestión de BD
└── models/
    ├── class-wp-calendar-model.php  # Modelo de calendarios
    ├── class-wp-event-model.php     # Modelo de eventos
    └── class-wp-group-model.php     # Modelo de grupos
admin/
├── class-wp-calendar-admin.php     # Páginas de admin
├── css/admin.css                   # Estilos admin
└── js/admin.js                     # JavaScript admin
public/
├── class-wp-calendar-public.php    # Frontend
├── css/calendar.css                # Estilos frontend
└── js/calendar.js                  # JavaScript frontend
```

### Extender Modelos
```php
// Ejemplo: Extender modelo de eventos
class Custom_Event_Model extends WP_Event_Model {
    public function create_recurring_event($data) {
        // Implementar eventos recurrentes
    }
}
```

## Troubleshooting

### Problemas Comunes

**1. FullCalendar no se carga**
- Verificar que jQuery esté disponible
- Comprobar conflictos con otros plugins
- Revisar errores de JavaScript en consola

**2. Eventos no aparecen**
- Verificar permisos del usuario
- Comprobar configuración de calendarios públicos
- Revisar filtros de fechas

**3. Errores de base de datos**
- Desactivar y reactivar el plugin
- Verificar permisos de MySQL
- Comprobar prefijo de tablas WordPress

**4. Shortcode no funciona**
- Verificar sintaxis del shortcode
- Comprobar que el plugin esté activado
- Revisar permisos del usuario actual

### Debug
```php
// Habilitar debug en wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// Ver logs en wp-content/debug.log
```

## Compatibilidad

- **WordPress:** 5.0+
- **PHP:** 7.4+
- **MySQL:** 5.6+
- **Navegadores:** Chrome, Firefox, Safari, Edge

## Licencia

GPL v2 o posterior

## Soporte

Para soporte y reportar bugs:
1. Revisar la sección de Troubleshooting
2. Verificar logs de error
3. Comprobar compatibilidad de plugins
4. Contactar al desarrollador con información detallada del error

---

**Desarrollado basándose en calendar_raw - Sistema completo de gestión de calendarios para WordPress**