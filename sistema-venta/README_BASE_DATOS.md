# 📦 PAQUETE DE BASE DE DATOS - SISTEMA COMERCIAL

## 🎯 Contenido del Paquete

Este paquete contiene todo lo necesario para instalar y configurar la base de datos del sistema comercial.

---

## 📋 Archivos Incluidos

### 1. Scripts de Estructura
- **SQL_Maestro_Completo.sql** (58 KB)
  - 40+ tablas
  - Validaciones robustas (RUC, Cédula, Stocks)
  - Triggers esenciales
  - PostGIS configurado

### 2. Scripts de Corrección
- **SQL_Correccion_VARCHAR.sql**
  - Corrige longitud de campos id_cuenta

### 3. Scripts de Datos y Configuración
- **SQL_Final_Limpio.sql** (24 KB)
  - Datos auxiliares (ciudades, unidades, departamentos)
  - 13 índices de performance
  - 8 vistas de reporting
  - 3 stored procedures de aprobación
  - 12 roles PostgreSQL
  - 9 usuarios de prueba

### 4. Scripts de Procedures CRUD
- **SQL_Procedures_CRUD.sql**
  - 9 stored procedures para operaciones desde Laravel
  - Validaciones exhaustivas
  - Transacciones ACID

### 5. Documentación
- **guia_ejecucion_sql.md** - Guía paso a paso
- **guia_uso_procedures.md** - Cómo usar los procedures desde Laravel
- **documentacion_triggers.md** - Explicación de triggers
- **sistema_completo_documentacion.md** - Documentación ejecutiva

---

## 🚀 Instalación Rápida

### Requisitos Previos
1. PostgreSQL 17 instalado
2. PostGIS habilitado
3. pgAdmin 4 (opcional pero recomendado)

### Pasos de Instalación

#### 1. Crear la Base de Datos
```sql
CREATE DATABASE comercial
    WITH 
    OWNER = postgres
    ENCODING = 'UTF8'
    LC_COLLATE = 'Spanish_Ecuador.1252'
    LC_CTYPE = 'Spanish_Ecuador.1252'
    TABLESPACE = pg_default
    CONNECTION LIMIT = -1;
```

#### 2. Habilitar PostGIS
```sql
\c comercial
CREATE EXTENSION postgis;
```

#### 3. Ejecutar Scripts en Orden

**En pgAdmin, ejecuta los scripts en este orden exacto**:

```
1. SQL_Maestro_Completo.sql        ← Estructura de tablas
2. SQL_Correccion_VARCHAR.sql      ← Correcciones
3. SQL_Final_Limpio.sql            ← Datos + Vistas + Roles
4. SQL_Procedures_CRUD.sql         ← Procedures CRUD
```

#### 4. Verificar Instalación

```sql
-- Verificar tablas
SELECT COUNT(*) FROM information_schema.tables 
WHERE table_schema = 'public';
-- Debe retornar: 40+

-- Verificar datos
SELECT COUNT(*) FROM ciudades;        -- Debe retornar: 10
SELECT COUNT(*) FROM unidades_medidas; -- Debe retornar: 15
SELECT COUNT(*) FROM categorias;       -- Debe retornar: 8

-- Verificar vistas
SELECT COUNT(*) FROM information_schema.views 
WHERE table_schema = 'public' AND table_name LIKE 'v_%';
-- Debe retornar: 8

-- Verificar procedures
SELECT COUNT(*) FROM information_schema.routines 
WHERE routine_schema = 'public' AND routine_type = 'FUNCTION' AND routine_name LIKE 'p_%';
-- Debe retornar: 12

-- Verificar roles
SELECT rolname FROM pg_roles 
WHERE rolname LIKE 'rol_%' OR rolname LIKE '%_comercial' OR rolname LIKE '%_inventario';
-- Debe retornar: 12 roles
```

---

## 🔐 Usuarios de Prueba

| Usuario | Password | Rol | Permisos |
|---------|----------|-----|----------|
| **jefe_comercial** | 123qwe | Jefe Comercial | Aprobar compras/facturas |
| **aux_comercial** | 123qwe | Auxiliar Comercial | Crear compras/facturas |
| **oper_comercial** | 123qwe | Operativo Comercial | Solo consultar |
| **jefe_inventario** | 123qwe | Jefe Inventario | Aprobar ajustes |
| **aux_inventario** | 123qwe | Auxiliar Inventario | Crear productos/ajustes |
| **oper_inventario** | 123qwe | Operativo Inventario | Solo consultar |
| **jefe_contable** | 123qwe | Jefe Contable | Mayorizar asientos |
| **aux_contable** | 123qwe | Auxiliar Contable | Crear asientos |
| **oper_contable** | 123qwe | Operativo Contable | Solo consultar |

### Conexión de Prueba
```
Host: localhost
Port: 5432
Database: comercial
User: aux_comercial
Password: 123qwe
```

---

## 📊 Estructura de la Base de Datos

### Módulos Implementados

1. **COMERCIAL**
   - Clientes
   - Proveedores
   - Asesores Comerciales

2. **INVENTARIO**
   - Productos
   - Categorías
   - Unidades de Medida
   - Perchas (ubicaciones)
   - KARDEX (movimientos)

3. **COMPRAS**
   - Órdenes de Compra
   - Recepciones
   - Detalle de Compras

4. **VENTAS**
   - Facturas
   - Detalle de Facturas
   - Entregas
   - Descuentos

5. **CONTABILIDAD**
   - Plan de Cuentas
   - Asientos Contables
   - Libro Diario

6. **TALENTO HUMANO**
   - Empleados
   - Departamentos
   - Roles (cargos)
   - Nómina
   - Bonificaciones
   - Descuentos

7. **AUDITORÍA**
   - Logs de cambios
   - Auditoría general

---

## 🔄 Workflow del Sistema

### Flujo de Compras
```
1. Auxiliar crea orden de compra (estado: ABI)
   ↓
2. Jefe aprueba compra (p_aprobar_compra)
   ↓
3. Sistema automáticamente:
   - Genera recepción (APR)
   - Actualiza stock
   - Registra en KARDEX
   - Crea asiento contable (ABI)
   ↓
4. Contador mayoriza asiento (p_aprobar_asiento)
```

### Flujo de Ventas
```
1. Cajero crea factura (p_crear_factura)
   ↓
2. Sistema automáticamente:
   - Valida stock
   - Descuenta stock
   - Registra en KARDEX
   - Calcula IVA
   - Calcula vuelto
   ↓
3. Factura emitida (EMI)
```

### Flujo de Ajustes
```
1. Auxiliar crea ajuste de inventario (estado: ABI)
   ↓
2. Jefe aprueba ajuste (p_aprobar_ajuste)
   ↓
3. Sistema automáticamente:
   - Actualiza stock
   - Registra en KARDEX
   - Crea asiento contable
```

---

## 🎯 Triggers Implementados

### 1. Actualización Automática de Totales
- **tr_actualizar_totales_compra**: Recalcula subtotal e IVA de compras
- **tr_actualizar_totales_factura**: Recalcula subtotal e IVA de facturas

### 2. Gestión de KARDEX
- **tr_kardex_ingreso_compra**: Registra ingresos al aprobar compras
- **tr_kardex_egreso_factura**: Registra egresos al emitir facturas

### 3. Auditoría Automática
- **tr_log_clientes**: Registra cambios en clientes
- **tr_log_productos**: Registra cambios en productos
- **tr_log_proveedores**: Registra cambios en proveedores
- **tr_log_empleados**: Registra cambios en empleados

---

## 📝 Stored Procedures Disponibles

### Facturas
- `p_crear_factura(...)` - Crear factura con validaciones
- `p_anular_factura(id)` - Anular y reversar stock

### Compras
- `p_crear_compra(...)` - Crear orden de compra
- `p_aprobar_compra(id)` - Aprobar y generar recepción

### Clientes
- `p_crear_cliente(...)` - Registrar cliente
- `p_actualizar_cliente(...)` - Actualizar datos

### Productos
- `p_crear_producto(...)` - Registrar producto
- `p_actualizar_producto(...)` - Actualizar datos

### Proveedores
- `p_crear_proveedor(...)` - Registrar proveedor

### Contabilidad
- `p_aprobar_asiento(id)` - Mayorizar asiento

### Inventario
- `p_aprobar_ajuste(id)` - Aprobar ajuste

---

## 🔍 Vistas de Reporting

1. **v_productos** - Productos con categoría y unidad
2. **v_clientes** - Clientes con ciudad
3. **v_proveedores** - Proveedores con asesor y ciudad
4. **v_empleados** - Empleados con departamento y cargo
5. **v_facturas_cabecera** - Facturas con cliente y totales
6. **v_compras_cabecera** - Compras con proveedor y totales
7. **v_inventario_resumen** - Stock actual y estado
8. **v_libro_diario** - Asientos contables detallados

---

## ⚠️ Solución de Problemas

### Error: "relation does not exist"
**Causa**: No ejecutaste SQL_Maestro_Completo.sql primero  
**Solución**: Ejecuta los scripts en el orden indicado

### Error: "role already exists"
**Causa**: Los roles ya fueron creados  
**Solución**: El script maneja esto automáticamente con `DROP ROLE IF EXISTS`

### Error: "permission denied"
**Causa**: No estás conectado como superusuario  
**Solución**: Conéctate como `postgres`

### Error: "value too long for type character varying"
**Causa**: No ejecutaste SQL_Correccion_VARCHAR.sql  
**Solución**: Ejecuta SQL_Correccion_VARCHAR.sql antes de SQL_Final_Limpio.sql

---

## 📞 Soporte

Para más información, revisa la documentación incluida:
- `guia_ejecucion_sql.md` - Guía detallada de instalación
- `guia_uso_procedures.md` - Cómo usar los procedures desde Laravel
- `sistema_completo_documentacion.md` - Documentación técnica completa

---

## 📌 Notas Importantes

1. **Nomenclatura**: Todas las tablas y columnas están en minúsculas
2. **Validaciones**: RUC (13 dígitos, termina en 001), Cédula (10 dígitos)
3. **Estados**: ABI (Abierto), APR (Aprobado), ANU (Anulado), EMI (Emitido)
4. **IVA**: Configurado al 15%
5. **PostGIS**: Habilitado para geolocalización de ciudades, clientes y proveedores

---

## ✅ Checklist de Instalación

- [ ] PostgreSQL 17 instalado
- [ ] PostGIS habilitado
- [ ] Base de datos "comercial" creada
- [ ] SQL_Maestro_Completo.sql ejecutado
- [ ] SQL_Correccion_VARCHAR.sql ejecutado
- [ ] SQL_Final_Limpio.sql ejecutado
- [ ] SQL_Procedures_CRUD.sql ejecutado
- [ ] Verificación de tablas (40+)
- [ ] Verificación de datos (ciudades: 10)
- [ ] Verificación de vistas (8)
- [ ] Verificación de procedures (12)
- [ ] Verificación de roles (12)
- [ ] Prueba de conexión con usuario de prueba

---

¡Listo! Tu base de datos está completamente configurada y lista para usar con Laravel.
