-- Crear calendario por defecto directamente en MySQL
-- Ejecutar en phpMyAdmin o línea de comandos MySQL

USE wordpress; -- Cambiar por el nombre de tu base de datos

-- Verificar si la tabla existe
SHOW TABLES LIKE 'wp_wcm_calendars';

-- Ver calendarios existentes
SELECT * FROM wp_wcm_calendars;

-- Crear calendario por defecto si no existe
INSERT INTO wp_wcm_calendars (
    name, 
    description, 
    color, 
    owner_id, 
    is_default, 
    is_public, 
    timezone, 
    is_active,
    created_at,
    updated_at
) VALUES (
    'Calendario Principal',
    'Calendario principal para eventos generales',
    '#007bff',
    1, -- ID del usuario admin (verificar con SELECT * FROM wp_users)
    1,
    1,
    'UTC',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE name = name; -- No duplicar si ya existe

-- Verificar que se creó
SELECT * FROM wp_wcm_calendars;

-- Ver usuarios disponibles (para verificar owner_id)
SELECT ID, user_login, display_name FROM wp_users WHERE ID IN (
    SELECT DISTINCT meta_value FROM wp_usermeta 
    WHERE meta_key = 'wp_capabilities' 
    AND meta_value LIKE '%administrator%'
) LIMIT 5;