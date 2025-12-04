# Instalación del Botón de Reportes en SuiteCRM 8

Este proyecto implementa un botón personalizado en el Home de SuiteCRM 8 que redirige a diferentes enlaces de reportes según el grupo de seguridad del usuario.

## Archivos Incluidos

1. **`config_reportes.php`** - Configuración de enlaces por grupo de seguridad
2. **`ReportesButtonHook.php`** - Clase principal que maneja la lógica del botón
3. **`logic_hooks.php`** - Configuración de hooks para SuiteCRM
4. **`views/view.home_reportes_button.php`** - Vista del botón (opcional)

## Instalación en SuiteCRM 8

### Paso 1: Copiar archivos al directorio custom

```bash
# Crear directorio personalizado en SuiteCRM
mkdir -p /path/to/suitecrm/custom/modules/Home/

# Copiar archivos
cp config_reportes.php /path/to/suitecrm/custom/modules/Home/
cp ReportesButtonHook.php /path/to/suitecrm/custom/modules/Home/
```

### Paso 2: Configurar logic hooks

Editar el archivo `/path/to/suitecrm/custom/modules/Home/logic_hooks.php`:

```php
<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

// Hook para incluir el botón de reportes en el Home
$hook_array['after_ui_frame'] = array();
$hook_array['after_ui_frame'][] = array(
    1, // Prioridad
    'Incluir botón de reportes en Home', // Descripción
    'custom/modules/Home/ReportesButtonHook.php', // Archivo a ejecutar
    'ReportesButtonHook', // Clase
    'includeReportesButton' // Método
);
?>
```

### Paso 3: Configurar enlaces por grupo de seguridad

Editar `config_reportes.php` para definir los enlaces según los grupos:

```php
$config_reportes = array(
    'admin' => 'https://tu-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=admin',
    'vendedores' => 'https://tu-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=vendedores',
    'gerentes' => 'https://tu-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=gerentes',
    'default' => 'https://tu-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=default'
);
```

### Paso 4: Limpiar caché

```bash
# En SuiteCRM, ir a Admin > Repair > Quick Repair and Rebuild
# O ejecutar desde línea de comandos:
php /path/to/suitecrm/repair.php
```

## Configuración de Grupos de Seguridad

### Opción 1: Usar Security Groups (Recomendado)

1. Ir a Admin > Security Suite > Security Groups
2. Crear grupos según tus necesidades (admin, vendedores, gerentes, etc.)
3. Asignar usuarios a los grupos correspondientes

### Opción 2: Usar Roles de Usuario

1. Ir a Admin > User Management > Roles
2. Crear roles según tus necesidades
3. Asignar usuarios a los roles correspondientes

## Personalización del Botón

### Cambiar Estilos

Editar el método `getReportesButtonHTML()` en `ReportesButtonHook.php` para modificar la apariencia.

### Cambiar Posición

El botón se inserta después del frame de UI. Para cambiar la posición, modificar el hook en `logic_hooks.php`.

### Agregar Más Funcionalidades

Extender la clase `ReportesButtonHook` para agregar más métodos y funcionalidades.

## Troubleshooting

### El botón no aparece

1. Verificar que los archivos estén en la ubicación correcta
2. Verificar que el logic hook esté configurado correctamente
3. Limpiar caché de SuiteCRM
4. Verificar logs de error en `/path/to/suitecrm/logs/`

### Error de permisos

1. Verificar permisos de archivos (644 para archivos, 755 para directorios)
2. Verificar que el usuario web tenga acceso a los archivos

### Error de grupo de seguridad

1. Verificar que el usuario tenga grupos de seguridad asignados
2. Verificar que los nombres de grupos coincidan con la configuración
3. Usar el enlace por defecto si no hay coincidencias

## Soporte

Para problemas o preguntas, revisar:
1. Logs de SuiteCRM
2. Configuración de grupos de seguridad
3. Permisos de archivos
4. Caché del sistema

## Notas Importantes

- Este código es compatible con SuiteCRM 8
- Utiliza la estructura de legacy para compatibilidad
- El botón se abre en una nueva ventana por seguridad
- Los enlaces se generan dinámicamente según el usuario
- Se incluye validación de seguridad básica
