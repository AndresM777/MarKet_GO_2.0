-- ============================================================================================================
-- SCRIPT FINAL LIMPIO - POSTGRESQL
-- ============================================================================================================
-- Descripción: Script consolidado listo para ejecutar en pgAdmin, DBeaver o cualquier cliente PostgreSQL
-- Incluye: Datos auxiliares, Índices, Vistas, Stored Procedures, Roles y Usuarios
-- ============================================================================================================
-- IMPORTANTE: Ejecutar DESPUÉS de SQL_Maestro_Completo.sql
-- ============================================================================================================

-- ============================================================================================================
-- SECCIÓN 1: CARGA DE DATOS AUXILIARES
-- ============================================================================================================

-- 1.1 TIPOS DE CUENTA
INSERT INTO tipo_cuenta (id_tipo_cuenta, tc_descripcion) VALUES
('MAY', 'Mayor'),
('DET', 'Detalle'),
('ACT', 'ACTIVO'),
('PAS', 'PASIVO'),
('PAT', 'PATRIMONIO'),
('ING', 'INGRESOS'),
('GAS', 'GASTOS')
ON CONFLICT (id_tipo_cuenta) DO NOTHING;

-- 1.2 CUENTAS CONTABLES
INSERT INTO cuentas (id_cuenta, cue_descripcion, id_tipo_cuenta, cue_nivel, estado_cue) VALUES
('1.1.03.01.01', 'Inventario Mercaderia', 'DET', 4, 'ACT'),
('2.1.03.01.01', 'Proveedores Locales', 'DET', 4, 'ACT'),
('2.1.07.01.02', 'IVA en Compras (Crédito)', 'DET', 4, 'ACT'),
('5.2.01.01.01', 'Gasto Sueldos y Salarios', 'DET', 4, 'ACT'),
('1.1.01.02.01', 'Banco Pichincha', 'DET', 4, 'ACT'),
('2.1.07.03.01', 'IESS y Retenciones por Pagar', 'DET', 4, 'ACT'),
('5.1.01.05', 'Pérdida por Ajuste Inventario', 'DET', 3, 'ACT'),
('4.1.01.05', 'Ingreso por Sobrante Inventario', 'DET', 3, 'ACT'),
('1.1.02.05.01', 'Cuentas por Cobrar Clientes', 'DET', 4, 'ACT'),
('4.1.01.01', 'Ventas Gravadas 15%', 'DET', 3, 'ACT'),
('2.1.07.01.03', 'IVA en Ventas por Pagar', 'DET', 4, 'ACT')
ON CONFLICT (id_cuenta) DO NOTHING;

-- 1.3 UNIDADES DE MEDIDA
INSERT INTO unidades_medidas (id_unidad_medida, um_descripcion, um_abreviatura) VALUES
('UNI', 'UNIDAD', 'UN'),
('KGM', 'KILOGRAMO', 'KG'),
('LTR', 'LITRO', 'LT'),
('BOX', 'CAJA', 'CJ'),
('MTL', 'METRO LINEAL', 'ML'),
('CAJ', 'CAJA GRANDE', 'CG'),
('BLS', 'BOLSA', 'BL'),
('PKT', 'PAQUETE', 'PQ'),
('ROL', 'ROLLO', 'RL'),
('MTS', 'METRO', 'MT'),
('HRS', 'HORAS', 'HR'),
('PCS', 'PIEZAS', 'PZ'),
('GAL', 'GALON', 'GL'),
('MLT', 'MILILITRO', 'ML'),
('GRM', 'GRAMO', 'GR')
ON CONFLICT (id_unidad_medida) DO NOTHING;

-- 1.4 CIUDADES CON GEOMETRÍAS POSTGIS
INSERT INTO ciudades (id_ciudad, ciu_descripcion, geom) VALUES
('UIO', 'QUITO', ST_GeomFromText('POLYGON((-78.6 -0.4, -78.6 0.0, -78.3 0.0, -78.3 -0.4, -78.6 -0.4))', 4326)),
('GYE', 'GUAYAQUIL', ST_GeomFromText('POLYGON((-80.1 -2.4, -80.1 -2.0, -79.7 -2.0, -79.7 -2.4, -80.1 -2.4))', 4326)),
('CUE', 'CUENCA', ST_GeomFromText('POLYGON((-79.1 -3.0, -79.1 -2.8, -78.9 -2.8, -78.9 -3.0, -79.1 -3.0))', 4326)),
('MAN', 'MANTA', ST_GeomFromText('POLYGON((-80.8 -1.1, -80.8 -0.9, -80.6 -0.9, -80.6 -1.1, -80.8 -1.1))', 4326)),
('AMB', 'AMBATO', ST_GeomFromText('POLYGON((-78.7 -1.3, -78.7 -1.1, -78.5 -1.1, -78.5 -1.3, -78.7 -1.3))', 4326)),
('IBB', 'IBARRA', ST_GeomFromText('POLYGON((-78.2 0.3, -78.2 0.4, -78.0 0.4, -78.0 0.3, -78.2 0.3))', 4326)),
('LJA', 'LOJA', ST_GeomFromText('POLYGON((-79.3 -4.1, -79.3 -3.9, -79.1 -3.9, -79.1 -4.1, -79.3 -4.1))', 4326)),
('STM', 'SANTO DOMINGO', ST_GeomFromText('POLYGON((-79.3 -0.3, -79.3 -0.1, -79.1 -0.1, -79.1 -0.3, -79.3 -0.3))', 4326)),
('PPA', 'PORTOVIEJO', ST_GeomFromText('POLYGON((-80.5 -1.1, -80.5 -0.9, -80.3 -0.9, -80.3 -1.1, -80.5 -1.1))', 4326)),
('RBA', 'RIOBAMBA', ST_GeomFromText('POLYGON((-78.7 -1.7, -78.7 -1.5, -78.5 -1.5, -78.5 -1.7, -78.7 -1.7))', 4326))
ON CONFLICT (id_ciudad) DO NOTHING;

-- 1.5 CATEGORÍAS
INSERT INTO categorias (id_categoria, cat_descripcion, estado_cat) VALUES
('ELE', 'ELECTRÓNICA', 'ACT'),
('ALI', 'ALIMENTOS', 'ACT'),
('VES', 'VESTUARIO', 'ACT'),
('FER', 'FERRETERÍA', 'ACT'),
('LIB', 'LIBRERÍA', 'ACT'),
('JUG', 'JUGUETERÍA', 'ACT'),
('DEP', 'DEPORTES', 'ACT'),
('HOG', 'HOGAR', 'ACT')
ON CONFLICT (id_categoria) DO NOTHING;

-- 1.6 DEPARTAMENTOS
INSERT INTO departamentos (id_departamento, dep_descripcion, estado_dep) VALUES
('ADM', 'ADMINISTRACION', 'ACT'),
('VEN', 'VENTAS', 'ACT'),
('CON', 'CONTABILIDAD', 'ACT'),
('INV', 'INVENTARIO', 'ACT'),
('SIS', 'SISTEMAS', 'ACT'),
('RRH', 'RECURSOS HUMANOS', 'ACT'),
('FIN', 'FINANCIERO', 'ACT'),
('MKT', 'MERCADEO', 'ACT'),
('LOG', 'LOGISTICA', 'ACT'),
('OPE', 'OPERACIONES', 'ACT')
ON CONFLICT (id_departamento) DO NOTHING;

-- 1.7 ROLES (Cargos)
INSERT INTO roles (id_rol, rol_descripcion, rol_salario_base, estado_rol) VALUES
('R01', 'GERENTE GENERAL', 2500.00, 'ACT'),
('R02', 'CONTADOR GENERAL', 1800.00, 'ACT'),
('R03', 'JEFE DE BODEGA', 1200.00, 'ACT'),
('R04', 'VENDEDOR SENIOR', 1000.00, 'ACT'),
('R05', 'AUXILIAR CONTABLE', 800.00, 'ACT'),
('R06', 'ANALISTA DE VENTAS', 900.00, 'ACT'),
('R07', 'OPERADOR DE BODEGA', 600.00, 'ACT'),
('R08', 'ASISTENTE ADMIN', 700.00, 'ACT'),
('R09', 'DESARROLLADOR JR', 1100.00, 'ACT'),
('R10', 'LIDER PROYECTO', 1500.00, 'ACT'),
('R11', 'JEFE DE COMPRAS', 1300.00, 'ACT'),
('R12', 'CONSULTOR EXT', 1600.00, 'ACT'),
('R13', 'PASANTE', 450.00, 'ACT'),
('R14', 'GERENTE VENTAS', 2000.00, 'ACT'),
('R15', 'RECEPCIONISTA', 550.00, 'ACT')
ON CONFLICT (id_rol) DO NOTHING;

-- 1.8 BONIFICACIONES
INSERT INTO bonificaciones (id_bonificacion, bon_descripcion, bon_monto, estado_bon) VALUES
('BON001', 'BONO VENTAS', 50.00, 'ACT'),
('BON002', 'BONO ASISTENCIA', 20.00, 'ACT'),
('BON003', 'CUMPLEAÑOS', 10.00, 'ACT'),
('BON004', 'PRODUCTIVIDAD', 40.00, 'ACT'),
('BON005', 'VIÁTICOS', 25.00, 'ACT'),
('BON006', 'ALIMENTACIÓN', 30.00, 'ACT')
ON CONFLICT (id_bonificacion) DO NOTHING;

-- 1.9 DESCUENTOS EMPLEADOS
INSERT INTO descuentos_empleados (id_descuento_emp, de_descripcion, de_monto, estado_de) VALUES
('DES001', 'APORTE IESS', 10.00, 'ACT'),
('DES002', 'MULTA ATRASO', 5.00, 'ACT'),
('DES003', 'IMPUESTO RENTA', 5.00, 'ACT'),
('DES004', 'PRESTAMO QUIRO', 20.00, 'ACT'),
('DES005', 'MULTA ADMIN', 10.00, 'ACT'),
('DES006', 'ANTICIPO SUELDO', 50.00, 'ACT')
ON CONFLICT (id_descuento_emp) DO NOTHING;

-- 1.10 PERCHAS
INSERT INTO perchas (id_percha, per_descripcion, per_pasillo, per_nivel, per_capacidad_max, estado_per) VALUES
('P01-A-1', 'Pasillo 1 - Nivel A', 'P01', 'A', 100, 'ACT'),
('P01-B-1', 'Pasillo 1 - Nivel B', 'P01', 'B', 100, 'ACT'),
('P02-A-1', 'Pasillo 2 - Nivel A', 'P02', 'A', 150, 'ACT'),
('P02-B-1', 'Pasillo 2 - Nivel B', 'P02', 'B', 150, 'ACT'),
('P03-A-1', 'Pasillo 3 - Nivel A', 'P03', 'A', 200, 'ACT')
ON CONFLICT (id_percha) DO NOTHING;

-- ============================================================================================================
-- SECCIÓN 2: ÍNDICES DE PERFORMANCE
-- ============================================================================================================

CREATE INDEX IF NOT EXISTS idx_clientes_nombre ON clientes (cli_nombre);
CREATE INDEX IF NOT EXISTS idx_proveedores_nombre ON proveedores (prv_nombre);
CREATE INDEX IF NOT EXISTS idx_productos_descripcion ON productos (pro_descripcion);
CREATE INDEX IF NOT EXISTS idx_productos_codigo_barras_busqueda ON productos (pro_codigo_barras) WHERE pro_codigo_barras IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_facturas_fecha ON facturas (fac_fecha_hora);
CREATE INDEX IF NOT EXISTS idx_compras_fecha ON compras (oc_fecha_creacion);
CREATE INDEX IF NOT EXISTS idx_asientos_fecha ON asientos (asi_fecha);
CREATE INDEX IF NOT EXISTS idx_recepciones_fecha ON recepciones (rec_fecha_hora);
CREATE INDEX IF NOT EXISTS idx_ajustes_fecha ON ajustes (aju_fecha_hora);
CREATE INDEX IF NOT EXISTS idx_entregas_fecha ON entregas (ent_fecha_hora);
CREATE INDEX IF NOT EXISTS idx_facturas_estado ON facturas (estado_fac);
CREATE INDEX IF NOT EXISTS idx_compras_estado ON compras (estado_oc);
CREATE INDEX IF NOT EXISTS idx_asientos_estado ON asientos (estado_asi);

-- ============================================================================================================
-- SECCIÓN 3: VISTAS DE REPORTING
-- ============================================================================================================

CREATE OR REPLACE VIEW v_productos AS
SELECT 
    p.id_producto,
    p.pro_descripcion AS producto,
    p.pro_codigo_barras,
    c.cat_descripcion AS categoria,
    p.pro_precio_venta AS pvp,
    p.pro_saldo_final AS stock_actual,
    p.pro_stock_minimo,
    p.pro_stock_maximo,
    um.um_descripcion AS unidad,
    p.estado_prod AS estado
FROM productos p
LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
LEFT JOIN unidades_medidas um ON p.pro_um_venta = um.id_unidad_medida;

CREATE OR REPLACE VIEW v_clientes AS
SELECT 
    c.id_cliente,
    c.cli_nombre AS nombre,
    c.cli_ruc_ced AS identificacion,
    c.cli_email AS email,
    c.cli_afiliado,
    ci.ciu_descripcion AS ciudad,
    c.estado_cli AS estado
FROM clientes c
LEFT JOIN ciudades ci ON c.id_ciudad = ci.id_ciudad;

CREATE OR REPLACE VIEW v_proveedores AS
SELECT 
    p.id_proveedor,
    p.prv_nombre AS empresa,
    p.prv_ruc AS ruc,
    p.prv_telefono AS telefono,
    a.ase_nombre AS asesor_comercial,
    ci.ciu_descripcion AS ciudad,
    p.estado_prv AS estado
FROM proveedores p
LEFT JOIN ciudades ci ON p.id_ciudad = ci.id_ciudad
LEFT JOIN asesores_comerciales a ON p.id_asesor = a.id_asesor;

CREATE OR REPLACE VIEW v_empleados AS
SELECT 
    e.id_empleado,
    e.emp_nombre AS nombre_completo,
    e.emp_cedula,
    d.dep_descripcion AS departamento,
    r.rol_descripcion AS cargo,
    e.emp_salario AS sueldo_base,
    e.estado_emp AS estado
FROM empleados e
LEFT JOIN departamentos d ON e.id_departamento = d.id_departamento
LEFT JOIN roles r ON e.id_rol = r.id_rol;

CREATE OR REPLACE VIEW v_facturas_cabecera AS
SELECT 
    f.id_factura,
    f.fac_fecha_hora AS fecha,
    COALESCE(c.cli_nombre, 'CONSUMIDOR FINAL') AS cliente,
    f.fac_tipo,
    f.fac_subtotal AS subtotal,
    f.fac_descuento AS descuento,
    f.fac_iva AS iva,
    f.fac_total AS total_pagar,
    f.fac_forma_pago,
    f.estado_fac AS estado
FROM facturas f
LEFT JOIN clientes c ON f.id_cliente = c.id_cliente;

CREATE OR REPLACE VIEW v_compras_cabecera AS
SELECT 
    oc.id_compra,
    oc.oc_fecha_creacion AS fecha,
    p.prv_nombre AS proveedor,
    oc.oc_subtotal AS subtotal,
    oc.oc_iva AS iva,
    oc.oc_total AS total_compra,
    oc.estado_oc AS estado
FROM compras oc
JOIN proveedores p ON oc.id_proveedor = p.id_proveedor;

CREATE OR REPLACE VIEW v_inventario_resumen AS
SELECT 
    id_producto,
    pro_descripcion,
    pro_saldo_inicial AS inicial,
    pro_qty_ingresos AS entradas,
    pro_qty_egresos AS salidas,
    pro_qty_ajustes AS ajustes,
    pro_saldo_final AS stock_actual,
    pro_stock_minimo,
    pro_stock_maximo,
    CASE 
        WHEN pro_saldo_final < pro_stock_minimo THEN 'BAJO'
        WHEN pro_saldo_final > pro_stock_maximo THEN 'ALTO'
        ELSE 'NORMAL'
    END AS estado_stock
FROM productos;

CREATE OR REPLACE VIEW v_libro_diario AS
SELECT 
    a.id_asiento,
    a.asi_fecha AS fecha,
    a.asi_descripcion AS concepto_asiento,
    cu.id_cuenta AS codigo_cuenta,
    cu.cue_descripcion AS cuenta_contable,
    d.cxa_debe AS debe,
    d.cxa_haber AS haber,
    a.estado_asi AS estado
FROM asientos a
JOIN ctaxasi d ON a.id_asiento = d.id_asiento
JOIN cuentas cu ON d.id_cuenta = cu.id_cuenta
ORDER BY a.asi_fecha DESC, a.id_asiento, d.cxa_debe DESC;

-- ============================================================================================================
-- SECCIÓN 4: STORED PROCEDURES
-- ============================================================================================================

CREATE OR REPLACE FUNCTION p_aprobar_compra(p_id_compra VARCHAR)
RETURNS TEXT AS $$
DECLARE
    v_subtotal DECIMAL(10,2);
    v_iva DECIMAL(10,2);
    v_total DECIMAL(10,2);
    v_estado VARCHAR(3);
    v_new_recibo_id VARCHAR(10);
    v_new_asiento_id VARCHAR(10);
BEGIN
    SELECT oc_subtotal, oc_iva, oc_total, estado_oc
    INTO v_subtotal, v_iva, v_total, v_estado
    FROM compras WHERE id_compra = p_id_compra FOR UPDATE;

    IF NOT FOUND THEN
        RETURN 'ERROR: Compra no encontrada';
    END IF;

    IF v_estado != 'ABI' THEN
        RETURN 'ERROR: Compra no está en estado ABIERTO';
    END IF;

    SELECT 'REC' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_recepcion FROM 4) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_new_recibo_id FROM recepciones;

    INSERT INTO recepciones (id_recepcion, id_compra, rec_descripcion, rec_fecha_hora, rec_num_productos, estado_rec)
    VALUES (v_new_recibo_id, p_id_compra, 'Recepción OC ' || p_id_compra, CURRENT_TIMESTAMP, 
            (SELECT COUNT(*) FROM proxoc WHERE id_compra = p_id_compra), 'APR');

    INSERT INTO proxrec (id_recepcion, id_producto, pxr_cantidad_ordenada, pxr_cantidad_recibida, estado_pxrec)
    SELECT v_new_recibo_id, id_producto, pxo_cantidad, pxo_cantidad, 'APR'
    FROM proxoc WHERE id_compra = p_id_compra;

    UPDATE productos p
    SET pro_saldo_final = pro_saldo_final + d.pxo_cantidad,
        pro_qty_ingresos = pro_qty_ingresos + d.pxo_cantidad,
        pro_valor_compra = d.pxo_valor
    FROM proxoc d
    WHERE p.id_producto = d.id_producto AND d.id_compra = p_id_compra;

    SELECT 'ASI' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_asiento FROM 4) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_new_asiento_id FROM asientos;

    INSERT INTO asientos (id_asiento, asi_descripcion, asi_total_debe, asi_total_haber, asi_fecha, asi_usuario, estado_asi)
    VALUES (v_new_asiento_id, 'Compra ' || p_id_compra, v_total, v_total, CURRENT_DATE, CURRENT_USER, 'ABI');

    INSERT INTO ctaxasi (id_asiento, id_cuenta, cxa_debe, cxa_haber)
    VALUES 
        (v_new_asiento_id, '1.1.03.01.01', v_subtotal, 0),
        (v_new_asiento_id, '2.1.07.01.02', v_iva, 0),
        (v_new_asiento_id, '2.1.03.01.01', 0, v_total);

    UPDATE compras SET estado_oc = 'APR', oc_fecha_cierre = CURRENT_TIMESTAMP WHERE id_compra = p_id_compra;
    UPDATE proxoc SET estado_pxoc = 'APR' WHERE id_compra = p_id_compra;

    RETURN 'Compra aprobada. Recepción: ' || v_new_recibo_id || ' (APR). Asiento: ' || v_new_asiento_id || ' (ABI).';
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION p_aprobar_asiento(p_id_asiento VARCHAR)
RETURNS TEXT AS $$
DECLARE
    v_debe DECIMAL(12,2);
    v_haber DECIMAL(12,2);
    v_estado VARCHAR(3);
BEGIN
    SELECT asi_total_debe, asi_total_haber, estado_asi
    INTO v_debe, v_haber, v_estado
    FROM asientos WHERE id_asiento = p_id_asiento FOR UPDATE;

    IF NOT FOUND THEN
        RETURN 'ERROR: Asiento no encontrado';
    END IF;

    IF v_estado != 'ABI' THEN
        RETURN 'ERROR: El asiento no está en estado ABIERTO';
    END IF;

    IF ABS(v_debe - v_haber) > 0.01 THEN
        RETURN 'ERROR CONTABLE: El asiento está descuadrado. Debe: ' || v_debe || ' Haber: ' || v_haber;
    END IF;

    UPDATE asientos SET estado_asi = 'APR' WHERE id_asiento = p_id_asiento;

    RETURN 'Asiento ' || p_id_asiento || ' MAYORIZADO correctamente.';
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION p_aprobar_ajuste(p_id_ajuste VARCHAR)
RETURNS TEXT AS $$
DECLARE
    v_estado VARCHAR(3);
    v_new_asiento_id VARCHAR(10);
    v_costo_total DECIMAL(10,2) := 0;
    rec RECORD;
BEGIN
    SELECT estado_aju INTO v_estado FROM ajustes WHERE id_ajuste = p_id_ajuste FOR UPDATE;

    IF NOT FOUND THEN
        RETURN 'ERROR: Ajuste no encontrado';
    END IF;

    IF v_estado != 'ABI' THEN
        RETURN 'ERROR: Ajuste no está en estado ABIERTO';
    END IF;

    FOR rec IN 
        SELECT pa.id_producto, pa.pxa_diferencia, p.pro_valor_compra
        FROM proxaju pa
        JOIN productos p ON pa.id_producto = p.id_producto
        WHERE pa.id_ajuste = p_id_ajuste
    LOOP
        UPDATE productos
        SET pro_saldo_final = pro_saldo_final + rec.pxa_diferencia,
            pro_qty_ajustes = pro_qty_ajustes + rec.pxa_diferencia
        WHERE id_producto = rec.id_producto;

        v_costo_total := v_costo_total + (rec.pxa_diferencia * rec.pro_valor_compra);
    END LOOP;

    SELECT 'ASI' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_asiento FROM 4) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_new_asiento_id FROM asientos;

    IF v_costo_total < 0 THEN
        INSERT INTO asientos (id_asiento, asi_descripcion, asi_total_debe, asi_total_haber, asi_fecha, asi_usuario, estado_asi)
        VALUES (v_new_asiento_id, 'Ajuste Inv ' || p_id_ajuste, ABS(v_costo_total), ABS(v_costo_total), CURRENT_DATE, CURRENT_USER, 'ABI');

        INSERT INTO ctaxasi VALUES 
            (v_new_asiento_id, '5.1.01.05', ABS(v_costo_total), 0),
            (v_new_asiento_id, '1.1.03.01.01', 0, ABS(v_costo_total));
    ELSE
        INSERT INTO asientos (id_asiento, asi_descripcion, asi_total_debe, asi_total_haber, asi_fecha, asi_usuario, estado_asi)
        VALUES (v_new_asiento_id, 'Ajuste Inv ' || p_id_ajuste, v_costo_total, v_costo_total, CURRENT_DATE, CURRENT_USER, 'ABI');

        INSERT INTO ctaxasi VALUES 
            (v_new_asiento_id, '1.1.03.01.01', v_costo_total, 0),
            (v_new_asiento_id, '4.1.01.05', 0, v_costo_total);
    END IF;

    UPDATE ajustes SET estado_aju = 'APR' WHERE id_ajuste = p_id_ajuste;
    UPDATE proxaju SET estado_pxaju = 'APR' WHERE id_ajuste = p_id_ajuste;

    RETURN 'Ajuste Aprobado. Asiento: ' || v_new_asiento_id || ' (Estado ABI).';
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- SECCIÓN 5: ROLES Y PERMISOS
-- ============================================================================================================

DO $$
BEGIN
    DROP ROLE IF EXISTS rol_jefe_comercial;
    DROP ROLE IF EXISTS rol_aux_comercial;
    DROP ROLE IF EXISTS rol_oper_comercial;
    DROP ROLE IF EXISTS rol_jefe_inventario;
    DROP ROLE IF EXISTS rol_aux_inventario;
    DROP ROLE IF EXISTS rol_oper_inventario;
    DROP ROLE IF EXISTS rol_jefe_contable;
    DROP ROLE IF EXISTS rol_aux_contable;
    DROP ROLE IF EXISTS rol_oper_contable;
    DROP ROLE IF EXISTS rol_jefe_rrhh;
    DROP ROLE IF EXISTS rol_aux_rrhh;
    DROP ROLE IF EXISTS rol_oper_rrhh;
EXCEPTION
    WHEN undefined_object THEN NULL;
END $$;

CREATE ROLE rol_jefe_comercial;
CREATE ROLE rol_aux_comercial;
CREATE ROLE rol_oper_comercial;
CREATE ROLE rol_jefe_inventario;
CREATE ROLE rol_aux_inventario;
CREATE ROLE rol_oper_inventario;
CREATE ROLE rol_jefe_contable;
CREATE ROLE rol_aux_contable;
CREATE ROLE rol_oper_contable;
CREATE ROLE rol_jefe_rrhh;
CREATE ROLE rol_aux_rrhh;
CREATE ROLE rol_oper_rrhh;

GRANT SELECT ON v_productos, v_clientes, v_proveedores, v_facturas_cabecera, v_compras_cabecera TO rol_oper_comercial;
GRANT SELECT ON v_productos, v_clientes, v_proveedores, v_facturas_cabecera, v_compras_cabecera TO rol_aux_comercial;
GRANT INSERT ON clientes, proveedores, compras, proxoc, facturas, proxfac TO rol_aux_comercial;
GRANT SELECT ON v_productos, v_facturas_cabecera, v_compras_cabecera TO rol_jefe_comercial;
GRANT EXECUTE ON FUNCTION p_aprobar_compra(VARCHAR) TO rol_jefe_comercial;
GRANT SELECT ON v_inventario_resumen, v_productos TO rol_oper_inventario;
GRANT SELECT ON v_inventario_resumen TO rol_aux_inventario;
GRANT INSERT ON productos, ajustes, proxaju TO rol_aux_inventario;
GRANT SELECT ON v_inventario_resumen TO rol_jefe_inventario;
GRANT EXECUTE ON FUNCTION p_aprobar_ajuste(VARCHAR) TO rol_jefe_inventario;
GRANT SELECT ON v_libro_diario TO rol_oper_contable;
GRANT SELECT ON v_libro_diario TO rol_aux_contable;
GRANT INSERT ON asientos, ctaxasi TO rol_aux_contable;
GRANT SELECT ON v_libro_diario TO rol_jefe_contable;
GRANT EXECUTE ON FUNCTION p_aprobar_asiento(VARCHAR) TO rol_jefe_contable;

-- ============================================================================================================
-- SECCIÓN 6: USUARIOS DE PRUEBA
-- ============================================================================================================

DO $$
BEGIN
    DROP USER IF EXISTS jefe_comercial;
    DROP USER IF EXISTS aux_comercial;
    DROP USER IF EXISTS oper_comercial;
    DROP USER IF EXISTS jefe_inventario;
    DROP USER IF EXISTS aux_inventario;
    DROP USER IF EXISTS oper_inventario;
    DROP USER IF EXISTS jefe_contable;
    DROP USER IF EXISTS aux_contable;
    DROP USER IF EXISTS oper_contable;
EXCEPTION
    WHEN undefined_object THEN NULL;
END $$;

CREATE USER jefe_comercial WITH PASSWORD '123qwe';
CREATE USER aux_comercial WITH PASSWORD '123qwe';
CREATE USER oper_comercial WITH PASSWORD '123qwe';
CREATE USER jefe_inventario WITH PASSWORD '123qwe';
CREATE USER aux_inventario WITH PASSWORD '123qwe';
CREATE USER oper_inventario WITH PASSWORD '123qwe';
CREATE USER jefe_contable WITH PASSWORD '123qwe';
CREATE USER aux_contable WITH PASSWORD '123qwe';
CREATE USER oper_contable WITH PASSWORD '123qwe';

GRANT rol_jefe_comercial TO jefe_comercial;
GRANT rol_aux_comercial TO aux_comercial;
GRANT rol_oper_comercial TO oper_comercial;
GRANT rol_jefe_inventario TO jefe_inventario;
GRANT rol_aux_inventario TO aux_inventario;
GRANT rol_oper_inventario TO oper_inventario;
GRANT rol_jefe_contable TO jefe_contable;
GRANT rol_aux_contable TO aux_contable;
GRANT rol_oper_contable TO oper_contable;

GRANT CONNECT ON DATABASE comercial TO jefe_comercial, aux_comercial, oper_comercial;
GRANT CONNECT ON DATABASE comercial TO jefe_inventario, aux_inventario, oper_inventario;
GRANT CONNECT ON DATABASE comercial TO jefe_contable, aux_contable, oper_contable;

-- ============================================================================================================
-- FINALIZACIÓN
-- ============================================================================================================

DO $$
BEGIN
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'SCRIPT EJECUTADO EXITOSAMENTE';
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'Datos cargados:';
    RAISE NOTICE '  - 10 Ciudades con geometrías PostGIS';
    RAISE NOTICE '  - 15 Unidades de medida';
    RAISE NOTICE '  - 8 Categorías';
    RAISE NOTICE '  - 10 Departamentos';
    RAISE NOTICE '  - 15 Roles (cargos)';
    RAISE NOTICE '  - 6 Bonificaciones';
    RAISE NOTICE '  - 6 Descuentos';
    RAISE NOTICE '  - 5 Perchas';
    RAISE NOTICE '  - 11 Cuentas contables';
    RAISE NOTICE '';
    RAISE NOTICE 'Creados:';
    RAISE NOTICE '  - 13 Índices de performance';
    RAISE NOTICE '  - 8 Vistas de reporting';
    RAISE NOTICE '  - 3 Stored procedures (aprobaciones)';
    RAISE NOTICE '  - 12 Roles de PostgreSQL';
    RAISE NOTICE '  - 9 Usuarios de prueba';
    RAISE NOTICE '';
    RAISE NOTICE 'Usuarios disponibles (password: 123qwe):';
    RAISE NOTICE '  - jefe_comercial / aux_comercial / oper_comercial';
    RAISE NOTICE '  - jefe_inventario / aux_inventario / oper_inventario';
    RAISE NOTICE '  - jefe_contable / aux_contable / oper_contable';
    RAISE NOTICE '============================================================================================================';
END $$;
