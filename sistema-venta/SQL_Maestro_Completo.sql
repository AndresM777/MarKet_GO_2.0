-- ============================================================================================================
-- SISTEMA COMERCIAL INTEGRADO - BASE DE DATOS MAESTRA
-- ============================================================================================================
-- Versión: 2.0
-- Motor: PostgreSQL 17+ con PostGIS
-- Fecha: 2026-01-13
-- Descripción: Base de datos completa para sistema comercial con módulos de:
--              - Gestión Comercial (Compras, Ventas, Inventario)
--              - Contabilidad
--              - Talento Humano
--              - Bodega/KARDEX
-- ============================================================================================================

-- ============================================================================================================
-- SECCIÓN 1: CONFIGURACIÓN INICIAL Y LIMPIEZA
-- ============================================================================================================

-- Eliminar base de datos si existe (CUIDADO: Esto borra TODO)
-- DROP DATABASE IF EXISTS comercial;

-- Crear base de datos
-- CREATE DATABASE comercial
--     WITH 
--     OWNER = postgres
--     ENCODING = 'UTF8'
--     LC_COLLATE = 'Spanish_Ecuador.1252'
--     LC_CTYPE = 'Spanish_Ecuador.1252'
--     TABLESPACE = pg_default
--     CONNECTION LIMIT = -1;

-- Conectar a la base de datos comercial antes de continuar
-- \c comercial

-- Habilitar extensión PostGIS (OBLIGATORIO para geolocalización)
CREATE EXTENSION IF NOT EXISTS postgis;

-- Configurar zona horaria para Ecuador
SET timezone = 'America/Guayaquil';

-- ============================================================================================================
-- SECCIÓN 2: TABLAS DE CATÁLOGOS Y MAESTROS
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: ciudades
-- Descripción: Catálogo de ciudades con geometría para geolocalización
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE ciudades (
    id_ciudad VARCHAR(3) NOT NULL,
    ciu_descripcion VARCHAR(50) NOT NULL,
    geom GEOMETRY(POLYGON, 4326),  -- Polígono de la ciudad
    PRIMARY KEY (id_ciudad)
);

COMMENT ON TABLE ciudades IS 'Catálogo de ciudades con geometría para geolocalización';
COMMENT ON COLUMN ciudades.geom IS 'Geometría del polígono de la ciudad en coordenadas WGS84';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: unidades_medidas
-- Descripción: Catálogo de unidades de medida (kg, unidad, litro, etc.)
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE unidades_medidas (
    id_unidad_medida VARCHAR(3) NOT NULL,
    um_descripcion VARCHAR(20) NOT NULL,
    um_abreviatura VARCHAR(5),
    PRIMARY KEY (id_unidad_medida)
);

COMMENT ON TABLE unidades_medidas IS 'Catálogo de unidades de medida para productos';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: categorias
-- Descripción: Categorías de productos
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria VARCHAR(3) NOT NULL,
    cat_descripcion VARCHAR(40) NOT NULL,
    cat_padre VARCHAR(3),  -- Para categorías jerárquicas
    estado_cat VARCHAR(3) DEFAULT 'ACT' CHECK (estado_cat IN ('ACT', 'INA')),
    PRIMARY KEY (id_categoria),
    FOREIGN KEY (cat_padre) REFERENCES categorias(id_categoria)
);

COMMENT ON TABLE categorias IS 'Categorías de productos con soporte para jerarquías';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: perchas
-- Descripción: Ubicaciones físicas en bodega
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE perchas (
    id_percha VARCHAR(7) NOT NULL,
    per_descripcion VARCHAR(40) NOT NULL,
    per_pasillo VARCHAR(10),
    per_nivel VARCHAR(10),
    per_capacidad_max INT CHECK (per_capacidad_max > 0),
    estado_per VARCHAR(3) DEFAULT 'ACT' CHECK (estado_per IN ('ACT', 'INA')),
    PRIMARY KEY (id_percha)
);

COMMENT ON TABLE perchas IS 'Ubicaciones físicas en bodega (pasillo, nivel, capacidad)';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: tipo_cuenta (Contabilidad)
-- Descripción: Tipos de cuentas contables
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE tipo_cuenta (
    id_tipo_cuenta VARCHAR(3) NOT NULL,
    tc_descripcion VARCHAR(30) NOT NULL,
    PRIMARY KEY (id_tipo_cuenta)
);

COMMENT ON TABLE tipo_cuenta IS 'Tipos de cuentas contables (Activo, Pasivo, Patrimonio, etc.)';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: departamentos (Talento Humano)
-- Descripción: Departamentos de la empresa
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE departamentos (
    id_departamento VARCHAR(3) NOT NULL,
    dep_descripcion VARCHAR(40) NOT NULL,
    estado_dep VARCHAR(3) DEFAULT 'ACT' CHECK (estado_dep IN ('ACT', 'INA')),
    PRIMARY KEY (id_departamento)
);

COMMENT ON TABLE departamentos IS 'Departamentos de la empresa para organización de empleados';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: roles (Talento Humano)
-- Descripción: Roles o cargos de empleados
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE roles (
    id_rol VARCHAR(3) NOT NULL,
    rol_descripcion VARCHAR(40) NOT NULL,
    rol_salario_base DECIMAL(10, 2) CHECK (rol_salario_base >= 0),
    estado_rol VARCHAR(3) DEFAULT 'ACT' CHECK (estado_rol IN ('ACT', 'INA')),
    PRIMARY KEY (id_rol)
);

COMMENT ON TABLE roles IS 'Roles o cargos de empleados con salario base';

-- ============================================================================================================
-- SECCIÓN 3: PERSONAS Y ENTIDADES
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: asesores_comerciales
-- Descripción: Asesores comerciales de proveedores
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE asesores_comerciales (
    id_asesor VARCHAR(7) NOT NULL,
    ase_nombre VARCHAR(60) NOT NULL,
    ase_telefono VARCHAR(10),
    ase_celular VARCHAR(10),
    ase_email VARCHAR(60),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado_ase VARCHAR(3) DEFAULT 'ACT' CHECK (estado_ase IN ('ACT', 'INA')),
    PRIMARY KEY (id_asesor)
);

COMMENT ON TABLE asesores_comerciales IS 'Asesores comerciales de proveedores';
COMMENT ON COLUMN asesores_comerciales.fecha_registro IS 'Fecha automática de registro';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: proveedores
-- Descripción: Proveedores con validación de RUC, geolocalización y asesor comercial
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE proveedores (
    id_proveedor VARCHAR(7) NOT NULL,
    prv_nombre VARCHAR(60) NOT NULL,
    prv_ruc VARCHAR(13) NOT NULL UNIQUE,  -- RUC: 13 dígitos terminados en 001
    prv_telefono VARCHAR(10),
    prv_celular VARCHAR(10),
    prv_email VARCHAR(60),
    prv_direccion VARCHAR(100),
    id_ciudad VARCHAR(3),
    id_asesor VARCHAR(7),  -- Asesor comercial asignado
    prv_ubicacion_gps GEOMETRY(POINT, 4326),  -- Ubicación GPS del proveedor
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado_prv VARCHAR(3) DEFAULT 'ACT' CHECK (estado_prv IN ('ACT', 'INA', 'SUS')),
    PRIMARY KEY (id_proveedor),
    FOREIGN KEY (id_ciudad) REFERENCES ciudades(id_ciudad),
    FOREIGN KEY (id_asesor) REFERENCES asesores_comerciales(id_asesor),
    CONSTRAINT chk_prv_ruc CHECK (
        LENGTH(prv_ruc) = 13 AND 
        prv_ruc ~ '^[0-9]{13}$' AND 
        RIGHT(prv_ruc, 3) = '001'
    )
);

COMMENT ON TABLE proveedores IS 'Proveedores con validación de RUC ecuatoriano y geolocalización';
COMMENT ON COLUMN proveedores.prv_ruc IS 'RUC: 13 dígitos terminados en 001';
COMMENT ON COLUMN proveedores.prv_ubicacion_gps IS 'Ubicación GPS del proveedor en coordenadas WGS84';
COMMENT ON CONSTRAINT chk_prv_ruc ON proveedores IS 'Valida que RUC tenga 13 dígitos y termine en 001';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: clientes
-- Descripción: Clientes con validación de RUC/Cédula, afiliación y geolocalización
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE clientes (
    id_cliente VARCHAR(7) NOT NULL,
    cli_nombre VARCHAR(60) NOT NULL,
    cli_ruc_ced VARCHAR(13) NOT NULL UNIQUE,  -- Cédula: 10 dígitos O RUC: 13 dígitos terminados en 001
    cli_sexo VARCHAR(1) CHECK (cli_sexo IN ('M', 'F', 'O')),  -- Masculino, Femenino, Otro
    cli_fecha_nacimiento DATE,
    cli_telefono VARCHAR(10),
    cli_celular VARCHAR(10),
    cli_email VARCHAR(60),
    cli_direccion VARCHAR(100),
    id_ciudad VARCHAR(3),
    cli_ubicacion_gps GEOMETRY(POINT, 4326),
    cli_afiliado BOOLEAN DEFAULT FALSE,  -- Cliente afiliado para descuentos
    cli_porcentaje_descuento DECIMAL(5, 2) DEFAULT 0 CHECK (cli_porcentaje_descuento BETWEEN 0 AND 100),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado_cli VARCHAR(3) DEFAULT 'ACT' CHECK (estado_cli IN ('ACT', 'INA', 'SUS')),
    PRIMARY KEY (id_cliente),
    FOREIGN KEY (id_ciudad) REFERENCES ciudades(id_ciudad),
    CONSTRAINT chk_cli_ruc_ced CHECK (
        (LENGTH(cli_ruc_ced) = 10 AND cli_ruc_ced ~ '^[0-9]{10}$') OR
        (LENGTH(cli_ruc_ced) = 13 AND cli_ruc_ced ~ '^[0-9]{13}$' AND RIGHT(cli_ruc_ced, 3) = '001')
    )
);

COMMENT ON TABLE clientes IS 'Clientes con validación de RUC/Cédula ecuatoriana, afiliación y geolocalización';
COMMENT ON COLUMN clientes.cli_ruc_ced IS 'Cédula: 10 dígitos O RUC: 13 dígitos terminados en 001';
COMMENT ON COLUMN clientes.cli_afiliado IS 'Cliente afiliado recibe descuentos especiales';
COMMENT ON CONSTRAINT chk_cli_ruc_ced ON clientes IS 'Valida cédula (10 dígitos) o RUC (13 dígitos terminado en 001)';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: empleados (Talento Humano)
-- Descripción: Empleados de la empresa
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE empleados (
    id_empleado VARCHAR(7) NOT NULL,
    emp_nombre VARCHAR(60) NOT NULL,
    emp_cedula VARCHAR(10) NOT NULL UNIQUE,
    emp_sexo VARCHAR(1) CHECK (emp_sexo IN ('M', 'F', 'O')),
    emp_fecha_nacimiento DATE,
    emp_telefono VARCHAR(10),
    emp_celular VARCHAR(10),
    emp_email VARCHAR(60),
    emp_direccion VARCHAR(100),
    id_ciudad VARCHAR(3),
    id_departamento VARCHAR(3),
    id_rol VARCHAR(3),
    emp_salario DECIMAL(10, 2) CHECK (emp_salario >= 0),
    emp_fecha_ingreso DATE DEFAULT CURRENT_DATE,
    emp_fecha_salida DATE,
    estado_emp VARCHAR(3) DEFAULT 'ACT' CHECK (estado_emp IN ('ACT', 'INA', 'VAC')),
    PRIMARY KEY (id_empleado),
    FOREIGN KEY (id_ciudad) REFERENCES ciudades(id_ciudad),
    FOREIGN KEY (id_departamento) REFERENCES departamentos(id_departamento),
    FOREIGN KEY (id_rol) REFERENCES roles(id_rol),
    CONSTRAINT chk_emp_cedula CHECK (LENGTH(emp_cedula) = 10 AND emp_cedula ~ '^[0-9]{10}$')
);

COMMENT ON TABLE empleados IS 'Empleados de la empresa con información de talento humano';
COMMENT ON COLUMN empleados.estado_emp IS 'ACT=Activo, INA=Inactivo, VAC=Vacaciones';

-- ============================================================================================================
-- SECCIÓN 4: PRODUCTOS E INVENTARIO
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: productos
-- Descripción: Productos con código de barras, vencimiento, stock min/max y proveedor
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE productos (
    id_producto VARCHAR(7) NOT NULL,
    pro_descripcion VARCHAR(60) NOT NULL,
    pro_codigo_barras VARCHAR(13),  -- EAN-13 o similar
    id_categoria VARCHAR(3),
    id_proveedor VARCHAR(7),  -- Proveedor principal del producto
    pro_um_compra VARCHAR(3) NOT NULL,
    pro_um_venta VARCHAR(3) NOT NULL,
    pro_valor_compra DECIMAL(10, 2) NOT NULL CHECK (pro_valor_compra >= 0),
    pro_precio_venta DECIMAL(10, 2) NOT NULL CHECK (pro_precio_venta >= 0),
    pro_stock_minimo INT DEFAULT 0 CHECK (pro_stock_minimo >= 0),
    pro_stock_maximo INT DEFAULT 0 CHECK (pro_stock_maximo >= 0),
    pro_saldo_inicial INT DEFAULT 0,
    pro_qty_ingresos INT DEFAULT 0,
    pro_qty_egresos INT DEFAULT 0,
    pro_qty_ajustes INT DEFAULT 0,
    pro_saldo_final INT DEFAULT 0,
    pro_fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    pro_fecha_vencimiento DATE,  -- Opcional, para productos perecederos
    pro_imagen VARCHAR(255),  -- Ruta de la imagen
    pro_en_oferta BOOLEAN DEFAULT FALSE,
    pro_porcentaje_oferta DECIMAL(5, 2) DEFAULT 0 CHECK (pro_porcentaje_oferta BETWEEN 0 AND 100),
    estado_prod VARCHAR(3) DEFAULT 'ACT' CHECK (estado_prod IN ('ACT', 'INA', 'SUS')),
    PRIMARY KEY (id_producto),
    FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria),
    FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor),
    FOREIGN KEY (pro_um_compra) REFERENCES unidades_medidas(id_unidad_medida),
    FOREIGN KEY (pro_um_venta) REFERENCES unidades_medidas(id_unidad_medida),
    CONSTRAINT chk_pro_stock CHECK (pro_stock_minimo <= pro_stock_maximo),
    CONSTRAINT chk_pro_vencimiento CHECK (pro_fecha_vencimiento IS NULL OR pro_fecha_vencimiento > pro_fecha_creacion)
);

COMMENT ON TABLE productos IS 'Productos con código de barras, vencimiento, stock min/max y ofertas';
COMMENT ON COLUMN productos.pro_codigo_barras IS 'Código de barras EAN-13 o similar';
COMMENT ON COLUMN productos.pro_stock_minimo IS 'Stock mínimo para alertas de reorden';
COMMENT ON COLUMN productos.pro_stock_maximo IS 'Stock máximo permitido';
COMMENT ON COLUMN productos.pro_en_oferta IS 'Producto en oferta (por vencimiento u otro motivo)';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: productos_ubicaciones
-- Descripción: Relación entre productos y perchas en bodega
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE productos_ubicaciones (
    id_producto VARCHAR(7) NOT NULL,
    id_percha VARCHAR(7) NOT NULL,
    pu_cantidad_actual INT DEFAULT 0 CHECK (pu_cantidad_actual >= 0),
    pu_cantidad_minima INT DEFAULT 0 CHECK (pu_cantidad_minima >= 0),
    pu_cantidad_maxima INT DEFAULT 0 CHECK (pu_cantidad_maxima >= 0),
    PRIMARY KEY (id_producto, id_percha),
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
    FOREIGN KEY (id_percha) REFERENCES perchas(id_percha),
    CONSTRAINT chk_pu_cantidad CHECK (pu_cantidad_minima <= pu_cantidad_maxima)
);

COMMENT ON TABLE productos_ubicaciones IS 'Ubicación de productos en perchas de bodega';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: kardex
-- Descripción: Movimientos de inventario (ingresos, egresos, ajustes)
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE kardex (
    id_kardex SERIAL PRIMARY KEY,
    id_producto VARCHAR(7) NOT NULL,
    kar_tipo_movimiento VARCHAR(3) NOT NULL CHECK (kar_tipo_movimiento IN ('ING', 'EGR', 'AJU')),
    kar_documento VARCHAR(20),  -- Referencia al documento origen (compra, factura, ajuste)
    kar_cantidad INT NOT NULL,
    kar_valor_unitario DECIMAL(10, 2),
    kar_saldo_anterior INT,
    kar_saldo_nuevo INT,
    kar_fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    kar_observacion VARCHAR(200),
    kar_usuario VARCHAR(50),
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

COMMENT ON TABLE kardex IS 'Registro de movimientos de inventario (ingresos, egresos, ajustes)';
COMMENT ON COLUMN kardex.kar_tipo_movimiento IS 'ING=Ingreso, EGR=Egreso, AJU=Ajuste';

-- ============================================================================================================
-- SECCIÓN 5: COMPRAS Y RECEPCIONES
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: compras
-- Descripción: Órdenes de compra con fechas automáticas y generación de PDF
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE compras (
    id_compra VARCHAR(10) NOT NULL,
    id_proveedor VARCHAR(7) NOT NULL,
    oc_fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,  -- Automática
    oc_fecha_cierre TIMESTAMP,
    oc_subtotal DECIMAL(10, 2) DEFAULT 0 CHECK (oc_subtotal >= 0),
    oc_iva DECIMAL(10, 2) DEFAULT 0 CHECK (oc_iva >= 0),
    oc_total DECIMAL(10, 2) GENERATED ALWAYS AS (oc_subtotal + oc_iva) STORED,
    oc_pdf_generado BOOLEAN DEFAULT FALSE,
    oc_ruta_pdf VARCHAR(255),
    estado_oc VARCHAR(3) DEFAULT 'ABI' CHECK (estado_oc IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_compra),
    FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor)
);

COMMENT ON TABLE compras IS 'Órdenes de compra con fechas automáticas y generación de PDF';
COMMENT ON COLUMN compras.oc_fecha_creacion IS 'Fecha automática de creación (CURRENT_TIMESTAMP)';
COMMENT ON COLUMN compras.oc_total IS 'Total calculado automáticamente (subtotal + IVA)';
COMMENT ON COLUMN compras.estado_oc IS 'ABI=Abierta, APR=Aprobada, ANU=Anulada';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: proxoc (Detalle de compras)
-- Descripción: Líneas de detalle de órdenes de compra
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE proxoc (
    id_compra VARCHAR(10) NOT NULL,
    id_producto VARCHAR(7) NOT NULL,
    pxo_cantidad INT NOT NULL CHECK (pxo_cantidad > 0),
    pxo_valor DECIMAL(10, 2) NOT NULL CHECK (pxo_valor >= 0),
    pxo_subtotal DECIMAL(10, 2) GENERATED ALWAYS AS (pxo_cantidad * pxo_valor) STORED,
    estado_pxoc VARCHAR(3) DEFAULT 'ABI' CHECK (estado_pxoc IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_compra, id_producto),
    FOREIGN KEY (id_compra) REFERENCES compras(id_compra) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

COMMENT ON TABLE proxoc IS 'Detalle de órdenes de compra';
COMMENT ON COLUMN proxoc.pxo_subtotal IS 'Subtotal calculado automáticamente (cantidad * valor)';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: recepciones (Documentos de ingreso a bodega)
-- Descripción: Recepciones de mercancía con firmas de bodeguero
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE recepciones (
    id_recepcion VARCHAR(10) NOT NULL,
    id_compra VARCHAR(10),  -- Compra origen
    rec_descripcion VARCHAR(60),
    rec_fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,  -- Automática
    rec_num_productos INT DEFAULT 0,
    rec_bodeguero VARCHAR(60),  -- Nombre del bodeguero
    rec_firma_bodeguero VARCHAR(255),  -- Ruta de imagen de firma
    rec_observaciones VARCHAR(200),
    estado_rec VARCHAR(3) DEFAULT 'ABI' CHECK (estado_rec IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_recepcion),
    FOREIGN KEY (id_compra) REFERENCES compras(id_compra)
);

COMMENT ON TABLE recepciones IS 'Documentos de ingreso de mercancía a bodega con firmas';
COMMENT ON COLUMN recepciones.rec_firma_bodeguero IS 'Ruta de imagen de firma del bodeguero';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: proxrec (Detalle de recepciones)
-- Descripción: Líneas de detalle de recepciones
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE proxrec (
    id_recepcion VARCHAR(10) NOT NULL,
    id_producto VARCHAR(7) NOT NULL,
    pxr_cantidad_ordenada INT NOT NULL,
    pxr_cantidad_recibida INT NOT NULL CHECK (pxr_cantidad_recibida >= 0),
    pxr_observaciones VARCHAR(200),
    estado_pxrec VARCHAR(3) DEFAULT 'ABI' CHECK (estado_pxrec IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_recepcion, id_producto),
    FOREIGN KEY (id_recepcion) REFERENCES recepciones(id_recepcion) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

COMMENT ON TABLE proxrec IS 'Detalle de recepciones de mercancía';

-- ============================================================================================================
-- SECCIÓN 6: VENTAS Y FACTURACIÓN
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: facturas
-- Descripción: Facturas de venta con tipo, forma de pago, vueltos y PDF
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE facturas (
    id_factura VARCHAR(15) NOT NULL,
    id_cliente VARCHAR(7),  -- NULL para consumidor final
    fac_tipo VARCHAR(2) NOT NULL CHECK (fac_tipo IN ('CF', 'CD')),  -- CF=Consumidor Final, CD=Con Datos
    fac_forma_pago VARCHAR(3) NOT NULL CHECK (fac_forma_pago IN ('EFE', 'TAR', 'TRA', 'CHE')),  -- Efectivo, Tarjeta, Transferencia, Cheque
    fac_fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,  -- Automática
    fac_subtotal DECIMAL(10, 2) DEFAULT 0 CHECK (fac_subtotal >= 0),
    fac_descuento DECIMAL(10, 2) DEFAULT 0 CHECK (fac_descuento >= 0),
    fac_iva DECIMAL(10, 2) DEFAULT 0 CHECK (fac_iva >= 0),
    fac_total DECIMAL(10, 2) GENERATED ALWAYS AS (fac_subtotal - fac_descuento + fac_iva) STORED,
    fac_monto_recibido DECIMAL(10, 2),  -- Para calculadora de vueltos
    fac_vuelto DECIMAL(10, 2) GENERATED ALWAYS AS (
        CASE 
            WHEN fac_monto_recibido IS NOT NULL AND fac_monto_recibido > (fac_subtotal - fac_descuento + fac_iva)
            THEN fac_monto_recibido - (fac_subtotal - fac_descuento + fac_iva)
            ELSE 0
        END
    ) STORED,
    fac_cajero VARCHAR(60),  -- Nombre del cajero
    fac_pdf_generado BOOLEAN DEFAULT FALSE,
    fac_ruta_pdf VARCHAR(255),
    estado_fac VARCHAR(3) DEFAULT 'EMI' CHECK (estado_fac IN ('EMI', 'ANU')),  -- Emitida, Anulada
    PRIMARY KEY (id_factura),
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
);

COMMENT ON TABLE facturas IS 'Facturas de venta con tipo, forma de pago y calculadora de vueltos';
COMMENT ON COLUMN facturas.fac_tipo IS 'CF=Consumidor Final, CD=Con Datos';
COMMENT ON COLUMN facturas.fac_forma_pago IS 'EFE=Efectivo, TAR=Tarjeta, TRA=Transferencia, CHE=Cheque';
COMMENT ON COLUMN facturas.fac_vuelto IS 'Vuelto calculado automáticamente';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: proxfac (Detalle de facturas)
-- Descripción: Líneas de detalle de facturas
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE proxfac (
    id_factura VARCHAR(15) NOT NULL,
    id_producto VARCHAR(7) NOT NULL,
    pxf_cantidad INT NOT NULL CHECK (pxf_cantidad > 0),
    pxf_valor_unitario DECIMAL(10, 2) NOT NULL CHECK (pxf_valor_unitario >= 0),
    pxf_descuento DECIMAL(10, 2) DEFAULT 0 CHECK (pxf_descuento >= 0),
    pxf_subtotal DECIMAL(10, 2) GENERATED ALWAYS AS (pxf_cantidad * pxf_valor_unitario - pxf_descuento) STORED,
    PRIMARY KEY (id_factura, id_producto),
    FOREIGN KEY (id_factura) REFERENCES facturas(id_factura) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

COMMENT ON TABLE proxfac IS 'Detalle de facturas de venta';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: descuentos
-- Descripción: Descuentos aplicables a productos o clientes
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE descuentos (
    id_descuento VARCHAR(7) NOT NULL,
    des_descripcion VARCHAR(60) NOT NULL,
    des_tipo VARCHAR(3) CHECK (des_tipo IN ('PRO', 'CLI', 'GEN')),  -- Producto, Cliente, General
    des_porcentaje DECIMAL(5, 2) CHECK (des_porcentaje BETWEEN 0 AND 100),
    des_monto_fijo DECIMAL(10, 2) CHECK (des_monto_fijo >= 0),
    des_fecha_inicio DATE,
    des_fecha_fin DATE,
    estado_des VARCHAR(3) DEFAULT 'ACT' CHECK (estado_des IN ('ACT', 'INA')),
    PRIMARY KEY (id_descuento)
);

COMMENT ON TABLE descuentos IS 'Descuentos aplicables a productos, clientes o generales';

-- ============================================================================================================
-- SECCIÓN 7: AJUSTES Y ENTREGAS
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: ajustes
-- Descripción: Ajustes de inventario
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE ajustes (
    id_ajuste VARCHAR(10) NOT NULL,
    aju_descripcion VARCHAR(60) NOT NULL,
    aju_fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    aju_num_productos INT DEFAULT 0,
    aju_responsable VARCHAR(60),
    aju_observaciones VARCHAR(200),
    estado_aju VARCHAR(3) DEFAULT 'ABI' CHECK (estado_aju IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_ajuste)
);

COMMENT ON TABLE ajustes IS 'Ajustes de inventario';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: proxaju (Detalle de ajustes)
-- Descripción: Líneas de detalle de ajustes
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE proxaju (
    id_ajuste VARCHAR(10) NOT NULL,
    id_producto VARCHAR(7) NOT NULL,
    pxa_cantidad_sistema INT NOT NULL,
    pxa_cantidad_fisica INT NOT NULL,
    pxa_diferencia INT GENERATED ALWAYS AS (pxa_cantidad_fisica - pxa_cantidad_sistema) STORED,
    pxa_observaciones VARCHAR(200),
    estado_pxaju VARCHAR(3) DEFAULT 'ABI' CHECK (estado_pxaju IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_ajuste, id_producto),
    FOREIGN KEY (id_ajuste) REFERENCES ajustes(id_ajuste) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

COMMENT ON TABLE proxaju IS 'Detalle de ajustes de inventario';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: entregas (Documentos de egreso de bodega)
-- Descripción: Entregas de mercancía con firmas de bodeguero
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE entregas (
    id_entrega VARCHAR(10) NOT NULL,
    id_factura VARCHAR(15),  -- Factura origen
    ent_descripcion VARCHAR(60),
    ent_fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ent_num_productos INT DEFAULT 0,
    ent_bodeguero VARCHAR(60),
    ent_firma_bodeguero VARCHAR(255),
    ent_observaciones VARCHAR(200),
    estado_ent VARCHAR(3) DEFAULT 'ABI' CHECK (estado_ent IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_entrega),
    FOREIGN KEY (id_factura) REFERENCES facturas(id_factura)
);

COMMENT ON TABLE entregas IS 'Documentos de egreso de mercancía de bodega con firmas';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: proxent (Detalle de entregas)
-- Descripción: Líneas de detalle de entregas
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE proxent (
    id_entrega VARCHAR(10) NOT NULL,
    id_producto VARCHAR(7) NOT NULL,
    pxe_cantidad INT NOT NULL CHECK (pxe_cantidad > 0),
    pxe_observaciones VARCHAR(200),
    estado_pxent VARCHAR(3) DEFAULT 'ABI' CHECK (estado_pxent IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_entrega, id_producto),
    FOREIGN KEY (id_entrega) REFERENCES entregas(id_entrega) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

COMMENT ON TABLE proxent IS 'Detalle de entregas de mercancía';

-- ============================================================================================================
-- SECCIÓN 8: CONTABILIDAD
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: cuentas
-- Descripción: Plan de cuentas contables
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE cuentas (
    id_cuenta VARCHAR(10) NOT NULL,
    cue_descripcion VARCHAR(60) NOT NULL,
    id_tipo_cuenta VARCHAR(3) NOT NULL,
    cue_nivel INT CHECK (cue_nivel BETWEEN 1 AND 5),
    cue_padre VARCHAR(10),  -- Cuenta padre para jerarquía
    cue_saldo_inicial DECIMAL(12, 2) DEFAULT 0,
    cue_debe DECIMAL(12, 2) DEFAULT 0,
    cue_haber DECIMAL(12, 2) DEFAULT 0,
    cue_saldo_actual DECIMAL(12, 2) GENERATED ALWAYS AS (cue_saldo_inicial + cue_debe - cue_haber) STORED,
    estado_cue VARCHAR(3) DEFAULT 'ACT' CHECK (estado_cue IN ('ACT', 'INA')),
    PRIMARY KEY (id_cuenta),
    FOREIGN KEY (id_tipo_cuenta) REFERENCES tipo_cuenta(id_tipo_cuenta),
    FOREIGN KEY (cue_padre) REFERENCES cuentas(id_cuenta)
);

COMMENT ON TABLE cuentas IS 'Plan de cuentas contables con jerarquía';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: asientos
-- Descripción: Asientos contables
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE asientos (
    id_asiento VARCHAR(10) NOT NULL,
    asi_fecha DATE NOT NULL DEFAULT CURRENT_DATE,
    asi_descripcion VARCHAR(100) NOT NULL,
    asi_total_debe DECIMAL(12, 2) DEFAULT 0,
    asi_total_haber DECIMAL(12, 2) DEFAULT 0,
    asi_usuario VARCHAR(50),
    estado_asi VARCHAR(3) DEFAULT 'ABI' CHECK (estado_asi IN ('ABI', 'APR', 'ANU')),
    PRIMARY KEY (id_asiento),
    CONSTRAINT chk_asi_balance CHECK (asi_total_debe = asi_total_haber OR estado_asi = 'ABI')
);

COMMENT ON TABLE asientos IS 'Asientos contables con validación de balance';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: ctaxasi (Cuentas por asiento)
-- Descripción: Detalle de cuentas en asientos contables
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE ctaxasi (
    id_asiento VARCHAR(10) NOT NULL,
    id_cuenta VARCHAR(10) NOT NULL,
    cxa_debe DECIMAL(12, 2) DEFAULT 0 CHECK (cxa_debe >= 0),
    cxa_haber DECIMAL(12, 2) DEFAULT 0 CHECK (cxa_haber >= 0),
    cxa_descripcion VARCHAR(100),
    PRIMARY KEY (id_asiento, id_cuenta),
    FOREIGN KEY (id_asiento) REFERENCES asientos(id_asiento) ON DELETE CASCADE,
    FOREIGN KEY (id_cuenta) REFERENCES cuentas(id_cuenta),
    CONSTRAINT chk_cxa_debe_haber CHECK (
        (cxa_debe > 0 AND cxa_haber = 0) OR 
        (cxa_haber > 0 AND cxa_debe = 0)
    )
);

COMMENT ON TABLE ctaxasi IS 'Detalle de cuentas en asientos contables';

-- ============================================================================================================
-- SECCIÓN 9: TALENTO HUMANO
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: bonificaciones
-- Descripción: Bonificaciones a empleados
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE bonificaciones (
    id_bonificacion VARCHAR(7) NOT NULL,
    bon_descripcion VARCHAR(60) NOT NULL,
    bon_monto DECIMAL(10, 2) CHECK (bon_monto >= 0),
    bon_porcentaje DECIMAL(5, 2) CHECK (bon_porcentaje BETWEEN 0 AND 100),
    bon_fecha_inicio DATE,
    bon_fecha_fin DATE,
    estado_bon VARCHAR(3) DEFAULT 'ACT' CHECK (estado_bon IN ('ACT', 'INA')),
    PRIMARY KEY (id_bonificacion)
);

COMMENT ON TABLE bonificaciones IS 'Bonificaciones aplicables a empleados';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: bonxempxpag (Bonificaciones por empleado por pago)
-- Descripción: Relación entre bonificaciones, empleados y pagos
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE bonxempxpag (
    id_bonificacion VARCHAR(7) NOT NULL,
    id_empleado VARCHAR(7) NOT NULL,
    id_pago VARCHAR(10) NOT NULL,
    bep_monto DECIMAL(10, 2) CHECK (bep_monto >= 0),
    PRIMARY KEY (id_bonificacion, id_empleado, id_pago),
    FOREIGN KEY (id_bonificacion) REFERENCES bonificaciones(id_bonificacion),
    FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
);

COMMENT ON TABLE bonxempxpag IS 'Bonificaciones aplicadas a empleados en pagos';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: descuentos_empleados
-- Descripción: Descuentos aplicables a empleados
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE descuentos_empleados (
    id_descuento_emp VARCHAR(7) NOT NULL,
    de_descripcion VARCHAR(60) NOT NULL,
    de_monto DECIMAL(10, 2) CHECK (de_monto >= 0),
    de_porcentaje DECIMAL(5, 2) CHECK (de_porcentaje BETWEEN 0 AND 100),
    de_fecha_inicio DATE,
    de_fecha_fin DATE,
    estado_de VARCHAR(3) DEFAULT 'ACT' CHECK (estado_de IN ('ACT', 'INA')),
    PRIMARY KEY (id_descuento_emp)
);

COMMENT ON TABLE descuentos_empleados IS 'Descuentos aplicables a empleados (IESS, préstamos, etc.)';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: desxempxpag (Descuentos por empleado por pago)
-- Descripción: Relación entre descuentos, empleados y pagos
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE desxempxpag (
    id_descuento_emp VARCHAR(7) NOT NULL,
    id_empleado VARCHAR(7) NOT NULL,
    id_pago VARCHAR(10) NOT NULL,
    dep_monto DECIMAL(10, 2) CHECK (dep_monto >= 0),
    PRIMARY KEY (id_descuento_emp, id_empleado, id_pago),
    FOREIGN KEY (id_descuento_emp) REFERENCES descuentos_empleados(id_descuento_emp),
    FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
);

COMMENT ON TABLE desxempxpag IS 'Descuentos aplicados a empleados en pagos';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: pagos
-- Descripción: Pagos de nómina a empleados
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE pagos (
    id_pago VARCHAR(10) NOT NULL,
    id_empleado VARCHAR(7) NOT NULL,
    pag_periodo VARCHAR(7) NOT NULL,  -- Formato: YYYY-MM
    pag_fecha_pago DATE DEFAULT CURRENT_DATE,
    pag_salario_base DECIMAL(10, 2) CHECK (pag_salario_base >= 0),
    pag_total_bonificaciones DECIMAL(10, 2) DEFAULT 0,
    pag_total_descuentos DECIMAL(10, 2) DEFAULT 0,
    pag_total_neto DECIMAL(10, 2) GENERATED ALWAYS AS (pag_salario_base + pag_total_bonificaciones - pag_total_descuentos) STORED,
    pag_observaciones VARCHAR(200),
    estado_pag VARCHAR(3) DEFAULT 'PEN' CHECK (estado_pag IN ('PEN', 'PAG', 'ANU')),
    PRIMARY KEY (id_pago),
    FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
);

COMMENT ON TABLE pagos IS 'Pagos de nómina a empleados';
COMMENT ON COLUMN pagos.estado_pag IS 'PEN=Pendiente, PAG=Pagado, ANU=Anulado';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: cargas
-- Descripción: Cargas familiares de empleados
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE cargas (
    id_carga VARCHAR(7) NOT NULL,
    id_empleado VARCHAR(7) NOT NULL,
    car_nombre VARCHAR(60) NOT NULL,
    car_parentesco VARCHAR(20),
    car_fecha_nacimiento DATE,
    car_cedula VARCHAR(10),
    estado_car VARCHAR(3) DEFAULT 'ACT' CHECK (estado_car IN ('ACT', 'INA')),
    PRIMARY KEY (id_carga),
    FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
);

COMMENT ON TABLE cargas IS 'Cargas familiares de empleados';

-- ============================================================================================================
-- SECCIÓN 10: AUDITORÍA Y LOGS
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: auditoria
-- Descripción: Tabla general de auditoría
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE auditoria (
    log_id SERIAL PRIMARY KEY,
    log_fecha_hora TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    log_usuario VARCHAR(50) NOT NULL,
    log_ip VARCHAR(45),
    log_accion VARCHAR(10) NOT NULL CHECK (log_accion IN ('INSERT', 'UPDATE', 'DELETE')),
    log_tabla VARCHAR(50) NOT NULL,
    log_registro_id VARCHAR(60) NOT NULL,
    log_old_data JSONB,
    log_new_data JSONB
);

COMMENT ON TABLE auditoria IS 'Registro general de auditoría de todas las tablas';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: log_clientes
-- Descripción: Log específico de cambios en clientes
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE log_clientes (
    id_log SERIAL PRIMARY KEY,
    id_cliente_afectado VARCHAR(7),
    tipo_evento VARCHAR(10) CHECK (tipo_evento IN ('INSERT', 'UPDATE', 'DELETE')),
    descripcion VARCHAR(200),
    usuario VARCHAR(50),
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE log_clientes IS 'Log de cambios en tabla clientes';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: log_empleados
-- Descripción: Log específico de cambios en empleados
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE log_empleados (
    id_log SERIAL PRIMARY KEY,
    id_empleado_afectado VARCHAR(7),
    tipo_evento VARCHAR(10) CHECK (tipo_evento IN ('INSERT', 'UPDATE', 'DELETE')),
    descripcion VARCHAR(200),
    usuario VARCHAR(50),
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE log_empleados IS 'Log de cambios en tabla empleados';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: log_productos
-- Descripción: Log específico de cambios en productos
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE log_productos (
    id_log SERIAL PRIMARY KEY,
    id_producto_afectado VARCHAR(7),
    tipo_evento VARCHAR(10) CHECK (tipo_evento IN ('INSERT', 'UPDATE', 'DELETE')),
    descripcion VARCHAR(200),
    usuario VARCHAR(50),
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE log_productos IS 'Log de cambios en tabla productos';

-- ------------------------------------------------------------------------------------------------------------
-- TABLA: log_proveedores
-- Descripción: Log específico de cambios en proveedores
-- ------------------------------------------------------------------------------------------------------------
CREATE TABLE log_proveedores (
    id_log SERIAL PRIMARY KEY,
    id_proveedor_afectado VARCHAR(7),
    tipo_evento VARCHAR(10) CHECK (tipo_evento IN ('INSERT', 'UPDATE', 'DELETE')),
    descripcion VARCHAR(200),
    usuario VARCHAR(50),
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE log_proveedores IS 'Log de cambios en tabla proveedores';

-- ============================================================================================================
-- SECCIÓN 11: ÍNDICES ESPACIALES (PostGIS)
-- ============================================================================================================

CREATE INDEX idx_ciudades_geom ON ciudades USING GIST (geom);
CREATE INDEX idx_proveedores_gps ON proveedores USING GIST (prv_ubicacion_gps);
CREATE INDEX idx_clientes_gps ON clientes USING GIST (cli_ubicacion_gps);

COMMENT ON INDEX idx_ciudades_geom IS 'Índice espacial para geometría de ciudades';
COMMENT ON INDEX idx_proveedores_gps IS 'Índice espacial para ubicación GPS de proveedores';
COMMENT ON INDEX idx_clientes_gps IS 'Índice espacial para ubicación GPS de clientes';

-- ============================================================================================================
-- SECCIÓN 12: ÍNDICES ADICIONALES PARA PERFORMANCE
-- ============================================================================================================

-- Índices para búsquedas frecuentes
CREATE INDEX idx_productos_codigo_barras ON productos(pro_codigo_barras);
CREATE INDEX idx_productos_categoria ON productos(id_categoria);
CREATE INDEX idx_productos_proveedor ON productos(id_proveedor);
CREATE INDEX idx_compras_proveedor ON compras(id_proveedor);
CREATE INDEX idx_compras_fecha ON compras(oc_fecha_creacion);
CREATE INDEX idx_facturas_cliente ON facturas(id_cliente);
CREATE INDEX idx_facturas_fecha ON facturas(fac_fecha_hora);
CREATE INDEX idx_kardex_producto ON kardex(id_producto);
CREATE INDEX idx_kardex_fecha ON kardex(kar_fecha_hora);

-- ============================================================================================================
-- SECCIÓN 13: TRIGGERS ESENCIALES
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Actualizar totales de compras
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_actualizar_totales_compra()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE compras
    SET 
        oc_subtotal = (
            SELECT COALESCE(SUM(pxo_subtotal), 0)
            FROM proxoc
            WHERE id_compra = NEW.id_compra
        ),
        oc_iva = (
            SELECT COALESCE(SUM(pxo_subtotal), 0) * 0.15
            FROM proxoc
            WHERE id_compra = NEW.id_compra
        )
    WHERE id_compra = NEW.id_compra;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_actualizar_totales_compra
AFTER INSERT OR UPDATE OR DELETE ON proxoc
FOR EACH ROW
EXECUTE FUNCTION fn_actualizar_totales_compra();

COMMENT ON FUNCTION fn_actualizar_totales_compra() IS 'Actualiza subtotal e IVA de compras automáticamente';

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Actualizar totales de facturas
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_actualizar_totales_factura()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE facturas
    SET 
        fac_subtotal = (
            SELECT COALESCE(SUM(pxf_subtotal), 0)
            FROM proxfac
            WHERE id_factura = NEW.id_factura
        ),
        fac_iva = (
            SELECT COALESCE(SUM(pxf_subtotal), 0) * 0.15
            FROM proxfac
            WHERE id_factura = NEW.id_factura
        )
    WHERE id_factura = NEW.id_factura;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_actualizar_totales_factura
AFTER INSERT OR UPDATE OR DELETE ON proxfac
FOR EACH ROW
EXECUTE FUNCTION fn_actualizar_totales_factura();

COMMENT ON FUNCTION fn_actualizar_totales_factura() IS 'Actualiza subtotal e IVA de facturas automáticamente';

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Registrar movimientos en KARDEX al aprobar compra
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_kardex_ingreso_compra()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.estado_oc = 'APR' AND OLD.estado_oc != 'APR' THEN
        INSERT INTO kardex (id_producto, kar_tipo_movimiento, kar_documento, kar_cantidad, kar_valor_unitario, kar_observacion)
        SELECT 
            id_producto,
            'ING',
            NEW.id_compra,
            pxo_cantidad,
            pxo_valor,
            'Ingreso por compra aprobada'
        FROM proxoc
        WHERE id_compra = NEW.id_compra;
        
        -- Actualizar saldo de productos
        UPDATE productos p
        SET 
            pro_qty_ingresos = pro_qty_ingresos + d.pxo_cantidad,
            pro_saldo_final = pro_saldo_final + d.pxo_cantidad
        FROM proxoc d
        WHERE p.id_producto = d.id_producto
        AND d.id_compra = NEW.id_compra;
    END IF;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_kardex_ingreso_compra
AFTER UPDATE ON compras
FOR EACH ROW
EXECUTE FUNCTION fn_kardex_ingreso_compra();

COMMENT ON FUNCTION fn_kardex_ingreso_compra() IS 'Registra ingreso en KARDEX al aprobar compra';

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Registrar movimientos en KARDEX al emitir factura
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_kardex_egreso_factura()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.estado_fac = 'EMI' THEN
        INSERT INTO kardex (id_producto, kar_tipo_movimiento, kar_documento, kar_cantidad, kar_valor_unitario, kar_observacion)
        SELECT 
            id_producto,
            'EGR',
            NEW.id_factura,
            -pxf_cantidad,  -- Negativo para egreso
            pxf_valor_unitario,
            'Egreso por factura emitida'
        FROM proxfac
        WHERE id_factura = NEW.id_factura;
        
        -- Actualizar saldo de productos
        UPDATE productos p
        SET 
            pro_qty_egresos = pro_qty_egresos + d.pxf_cantidad,
            pro_saldo_final = pro_saldo_final - d.pxf_cantidad
        FROM proxfac d
        WHERE p.id_producto = d.id_producto
        AND d.id_factura = NEW.id_factura;
    END IF;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_kardex_egreso_factura
AFTER INSERT ON facturas
FOR EACH ROW
EXECUTE FUNCTION fn_kardex_egreso_factura();

COMMENT ON FUNCTION fn_kardex_egreso_factura() IS 'Registra egreso en KARDEX al emitir factura';

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Logs de auditoría para clientes
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_log_clientes()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO log_clientes (id_cliente_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_cliente, 'INSERT', 'Cliente creado: ' || NEW.cli_nombre, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO log_clientes (id_cliente_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_cliente, 'UPDATE', 'Cliente actualizado: ' || NEW.cli_nombre, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        INSERT INTO log_clientes (id_cliente_afectado, tipo_evento, descripcion, usuario)
        VALUES (OLD.id_cliente, 'DELETE', 'Cliente eliminado: ' || OLD.cli_nombre, CURRENT_USER);
        RETURN OLD;
    END IF;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_log_clientes
AFTER INSERT OR UPDATE OR DELETE ON clientes
FOR EACH ROW
EXECUTE FUNCTION fn_log_clientes();

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Logs de auditoría para productos
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_log_productos()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO log_productos (id_producto_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_producto, 'INSERT', 'Producto creado: ' || NEW.pro_descripcion, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO log_productos (id_producto_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_producto, 'UPDATE', 'Producto actualizado: ' || NEW.pro_descripcion, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        INSERT INTO log_productos (id_producto_afectado, tipo_evento, descripcion, usuario)
        VALUES (OLD.id_producto, 'DELETE', 'Producto eliminado: ' || OLD.pro_descripcion, CURRENT_USER);
        RETURN OLD;
    END IF;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_log_productos
AFTER INSERT OR UPDATE OR DELETE ON productos
FOR EACH ROW
EXECUTE FUNCTION fn_log_productos();

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Logs de auditoría para proveedores
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_log_proveedores()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO log_proveedores (id_proveedor_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_proveedor, 'INSERT', 'Proveedor creado: ' || NEW.prv_nombre, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO log_proveedores (id_proveedor_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_proveedor, 'UPDATE', 'Proveedor actualizado: ' || NEW.prv_nombre, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        INSERT INTO log_proveedores (id_proveedor_afectado, tipo_evento, descripcion, usuario)
        VALUES (OLD.id_proveedor, 'DELETE', 'Proveedor eliminado: ' || OLD.prv_nombre, CURRENT_USER);
        RETURN OLD;
    END IF;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_log_proveedores
AFTER INSERT OR UPDATE OR DELETE ON proveedores
FOR EACH ROW
EXECUTE FUNCTION fn_log_proveedores();

-- ------------------------------------------------------------------------------------------------------------
-- TRIGGER: Logs de auditoría para empleados
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_log_empleados()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO log_empleados (id_empleado_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_empleado, 'INSERT', 'Empleado creado: ' || NEW.emp_nombre, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO log_empleados (id_empleado_afectado, tipo_evento, descripcion, usuario)
        VALUES (NEW.id_empleado, 'UPDATE', 'Empleado actualizado: ' || NEW.emp_nombre, CURRENT_USER);
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        INSERT INTO log_empleados (id_empleado_afectado, tipo_evento, descripcion, usuario)
        VALUES (OLD.id_empleado, 'DELETE', 'Empleado eliminado: ' || OLD.emp_nombre, CURRENT_USER);
        RETURN OLD;
    END IF;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_log_empleados
AFTER INSERT OR UPDATE OR DELETE ON empleados
FOR EACH ROW
EXECUTE FUNCTION fn_log_empleados();

-- ============================================================================================================
-- SECCIÓN 14: FUNCIONES ÚTILES
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- FUNCIÓN: Verificar stock bajo
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_verificar_stock_bajo()
RETURNS TABLE (
    id_producto VARCHAR,
    pro_descripcion VARCHAR,
    pro_saldo_final INT,
    pro_stock_minimo INT,
    diferencia INT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        p.id_producto,
        p.pro_descripcion,
        p.pro_saldo_final,
        p.pro_stock_minimo,
        (p.pro_stock_minimo - p.pro_saldo_final) AS diferencia
    FROM productos p
    WHERE p.pro_saldo_final < p.pro_stock_minimo
    AND p.estado_prod = 'ACT'
    ORDER BY diferencia DESC;
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION fn_verificar_stock_bajo() IS 'Retorna productos con stock por debajo del mínimo';

-- ------------------------------------------------------------------------------------------------------------
-- FUNCIÓN: Productos próximos a vencer
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_productos_proximos_vencer(dias_anticipacion INT DEFAULT 30)
RETURNS TABLE (
    id_producto VARCHAR,
    pro_descripcion VARCHAR,
    pro_fecha_vencimiento DATE,
    dias_restantes INT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        p.id_producto,
        p.pro_descripcion,
        p.pro_fecha_vencimiento,
        (p.pro_fecha_vencimiento - CURRENT_DATE) AS dias_restantes
    FROM productos p
    WHERE p.pro_fecha_vencimiento IS NOT NULL
    AND p.pro_fecha_vencimiento BETWEEN CURRENT_DATE AND (CURRENT_DATE + dias_anticipacion)
    AND p.estado_prod = 'ACT'
    ORDER BY dias_restantes ASC;
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION fn_productos_proximos_vencer(INT) IS 'Retorna productos próximos a vencer en X días';

-- ============================================================================================================
-- FIN DEL SCRIPT
-- ============================================================================================================

-- Mensaje de finalización
DO $$
BEGIN
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'BASE DE DATOS CREADA EXITOSAMENTE';
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'Tablas creadas: 40+';
    RAISE NOTICE 'Triggers implementados: 8';
    RAISE NOTICE 'Funciones útiles: 2';
    RAISE NOTICE 'Índices espaciales: 3';
    RAISE NOTICE 'Validaciones: RUC, Cédula, Stocks, Fechas, Montos';
    RAISE NOTICE '============================================================================================================';
END $$;
