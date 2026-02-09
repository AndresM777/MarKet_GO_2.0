# 📦 Guía de Transferencia y Continuación del Proyecto

## Información del Proyecto
- **Nombre**: Sistema de Ventas
- **Framework**: Laravel 12 con PostgreSQL
- **Fecha**: 19 Enero 2026
- **Última actualización**: Correcciones en módulos de productos, facturas, recepciones y entregas

---

## 1. Cómo Exportar la Base de Datos

### Usando pgAdmin (Recomendado)
1. Abre **pgAdmin**
2. Click derecho en tu base de datos → **Backup**
3. Configura:
   - **Filename**: `sistema_ventas_backup.sql`
   - **Format**: Plain
   - **Data/Objects**: Todo seleccionado
4. Click en **Backup**

### Usando línea de comandos
```bash
# En PowerShell o CMD (asegúrate que pg_dump esté en el PATH)
pg_dump -U postgres -h localhost -d sistema_ventas -F p -f "C:\backup\sistema_ventas_backup.sql"
```

---

## 2. Archivos a Copiar

### ✅ COPIAR (carpeta completa del proyecto):
```
sistema-venta/
├── app/                    # Código PHP (Controllers, Models)
├── config/                 # Configuración Laravel
├── database/               # Migraciones y seeders
├── public/                 # Assets públicos (imágenes productos)
├── resources/              # Vistas Blade, CSS, JS
├── routes/                 # Rutas web.php, api.php
├── storage/                # Logs y cache
├── .env                    # ⚠️ IMPORTANTE: Configuración DB
├── composer.json           # Dependencias PHP
└── package.json            # Dependencias Node
```

### ❌ NO COPIAR (se regeneran):
- `vendor/` - Se regenera con `composer install`
- `node_modules/` - Se regenera con `npm install`

---

## 3. Configuración en Nueva Computadora

### Requisitos previos:
- PHP 8.2+
- Composer
- Node.js 18+
- PostgreSQL 15+
- Git (opcional)

### Pasos de instalación:
```bash
# 1. Copiar proyecto a nueva ubicación
# 2. Abrir terminal en la carpeta del proyecto

# 3. Instalar dependencias PHP
composer install

# 4. Instalar dependencias Node
npm install

# 5. Crear base de datos en PostgreSQL
# (usar pgAdmin o psql)

# 6. Importar backup de base de datos
psql -U postgres -d sistema_ventas -f sistema_ventas_backup.sql

# 7. Configurar .env
# Editar .env con los datos de la nueva conexión:
# DB_HOST=localhost
# DB_PORT=5432
# DB_DATABASE=sistema_ventas
# DB_USERNAME=postgres
# DB_PASSWORD=tu_password

# 8. Generar key de aplicación (si es necesario)
php artisan key:generate

# 9. Limpiar cachés
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# 10. Iniciar servidor
php artisan serve
```

---

## 4. Estado Actual del Proyecto

### ✅ Módulos Funcionando:
- **Proveedores**: CRUD completo
- **Productos**: CRUD con stock en proxbod (múltiples bodegas)
- **Clientes**: CRUD completo
- **Facturas**: Creación con generación automática de entregas
- **Compras**: CRUD con generación automática de recepciones al aprobar
- **Recepciones**: Listado y detalle funcionando
- **Entregas**: Listado y detalle funcionando

### 📋 Arquitectura de Seguridad:
- Acceso a datos mediante **vistas PostgreSQL** (v_productos, v_clientes, etc.)
- Operaciones mediante **stored procedures** (p_crear_factura, p_aprobar_compra, etc.)
- No hay acceso directo a tablas desde los controladores

### 🔧 Correcciones Recientes:
1. Stock de productos se maneja en `proxbod` (no en tabla productos)
2. Vista de edición de productos muestra stock por bodega
3. Generación automática de entregas al crear facturas
4. Generación automática de recepciones al aprobar compras
5. Mejor manejo de errores al subir imágenes

---

## 5. Procedures y Vistas Importantes

### Stored Procedures:
| Procedure | Descripción |
|-----------|-------------|
| `p_crear_factura` | Crea factura y genera entrega automáticamente |
| `p_aprobar_compra` | Aprueba compra y genera recepción automáticamente |
| `p_crear_producto` | Crea nuevo producto |
| `p_listar_facturas` | Lista facturas con filtros |
| `p_listar_recepciones` | Lista recepciones |
| `p_listar_entregas` | Lista entregas |

### Vistas SQL:
| Vista | Descripción |
|-------|-------------|
| `v_productos` | Productos con stock de BOD0001 |
| `v_inventario_bodega` | Stock por producto y bodega |
| `v_facturas` | Facturas con datos de cliente |
| `v_recepciones` | Recepciones con detalle |
| `v_entregas` | Entregas con detalle |
| `v_alertas_stock` | Productos con stock bajo/alto |

---

## 6. Pendientes por Resolver

### Conocidos:
1. **Imágenes de productos**: Algunas no se guardaron correctamente (PRO0012, PRO0013)
2. **PDF de facturas**: Error con `fac_fecha_hora` (visto en logs)

### Posibles mejoras:
- Dashboard con gráficos
- Reportes de ventas
- Gestión de usuarios y roles
- Auditoría de cambios

---

## 7. Contacto y Continuidad

Para continuar con el desarrollo, comparte este documento con el nuevo asistente y proporciona:
1. El backup de la base de datos
2. La carpeta completa del proyecto
3. Este archivo de documentación

**Tip**: Si usas el mismo archivo `.env`, solo necesitas cambiar los datos de conexión a la base de datos.
