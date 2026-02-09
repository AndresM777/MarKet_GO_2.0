-- ============================================================================================================
-- SCRIPT DE SEGURIDAD - VISTAS Y PROCEDURES FALTANTES
-- ============================================================================================================
-- Versión: 1.1 (Corregido con estructura real de tablas)
-- Fecha: 2026-01-18
-- Descripción: Completa el esquema de seguridad para que Laravel NO acceda directamente a tablas
-- ============================================================================================================

-- IMPORTANTE: Si hay error de transacción previa, ejecutar primero: ROLLBACK;

-- ============================================================================================================
-- SECCIÓN 1: VISTAS DE LECTURA
-- ============================================================================================================

-- 1.1 Vista de Recepciones (para RecepcionController)
-- Estructura real: id_recibo, user_id, rec_descripcion, rec_fecha_hora, rec_num_produc, estado_rec
DROP VIEW IF EXISTS v_recepciones CASCADE;
CREATE OR REPLACE VIEW v_recepciones AS
SELECT 
    r.id_recibo AS id_recepcion,
    r.user_id,
    r.rec_descripcion,
    r.rec_fecha_hora,
    COALESCE(r.rec_num_produc, 0) AS rec_num_productos,
    r.estado_rec,
    COUNT(pr.id_producto) AS num_items,
    SUM(COALESCE(pr.pxr_qty_recibida, 0)) AS total_unidades
FROM recepciones r
LEFT JOIN proxrec pr ON r.id_recibo = pr.id_recibo
GROUP BY r.id_recibo, r.user_id, r.rec_descripcion, r.rec_fecha_hora, 
         r.rec_num_produc, r.estado_rec;

COMMENT ON VIEW v_recepciones IS 'Vista segura para consultar recepciones';

-- 1.2 Vista de Detalle de Recepciones
-- Estructura proxrec: id_recibo, id_producto, pxr_cantidad, pxr_qty_recibida, estado_pxrec
DROP VIEW IF EXISTS v_recepciones_detalle CASCADE;
CREATE OR REPLACE VIEW v_recepciones_detalle AS
SELECT 
    pr.id_recibo AS id_recepcion,
    pr.id_producto,
    p.pro_descripcion AS producto,
    p.pro_codigo_barras,
    pr.pxr_cantidad AS cantidad_ordenada,
    pr.pxr_qty_recibida AS cantidad_recibida,
    pr.estado_pxrec AS estado,
    COALESCE(pb.pxb_saldo_final, 0) AS stock_actual
FROM proxrec pr
JOIN productos p ON pr.id_producto = p.id_producto
LEFT JOIN proxbod pb ON p.id_producto = pb.id_producto AND pb.id_bodega = 'BOD0001';

COMMENT ON VIEW v_recepciones_detalle IS 'Vista segura para consultar detalle de recepciones con stock';

-- 1.3 Vista de Entregas (para EntregaController)
-- Estructura real: id_entrega, user_id, ent_descripcion, ent_fecha_hora, ent_num_produc, estado_ent
DROP VIEW IF EXISTS v_entregas CASCADE;
CREATE OR REPLACE VIEW v_entregas AS
SELECT 
    e.id_entrega,
    e.user_id,
    e.ent_descripcion,
    e.ent_fecha_hora,
    COALESCE(e.ent_num_produc, 0) AS ent_num_productos,
    e.estado_ent,
    COUNT(pe.id_producto) AS num_items,
    SUM(COALESCE(pe.pxe_qty_entregada, 0)) AS total_unidades
FROM entregas e
LEFT JOIN proxent pe ON e.id_entrega = pe.id_entrega
GROUP BY e.id_entrega, e.user_id, e.ent_descripcion, e.ent_fecha_hora,
         e.ent_num_produc, e.estado_ent;

COMMENT ON VIEW v_entregas IS 'Vista segura para consultar entregas';

-- 1.4 Vista de Detalle de Entregas
-- Estructura proxent: id_entrega, id_producto, id_bodega, pxe_cantidad, pxe_qty_entregada, estado_pxent
DROP VIEW IF EXISTS v_entregas_detalle CASCADE;
CREATE OR REPLACE VIEW v_entregas_detalle AS
SELECT 
    pe.id_entrega,
    pe.id_producto,
    p.pro_descripcion AS producto,
    p.pro_codigo_barras,
    pe.pxe_cantidad AS cantidad,
    pe.pxe_qty_entregada AS cantidad_entregada,
    pe.estado_pxent AS estado,
    pe.id_bodega,
    b.bod_descripcion AS bodega
FROM proxent pe
JOIN productos p ON pe.id_producto = p.id_producto
LEFT JOIN bodegas b ON pe.id_bodega = b.id_bodega;

COMMENT ON VIEW v_entregas_detalle IS 'Vista segura para consultar detalle de entregas';

-- 1.5 Vista de Inventario por Bodega
DROP VIEW IF EXISTS v_inventario_bodega CASCADE;
CREATE OR REPLACE VIEW v_inventario_bodega AS
SELECT 
    pb.id_producto,
    pb.id_bodega,
    p.pro_descripcion AS producto,
    p.pro_codigo_barras,
    b.bod_descripcion AS bodega,
    pb.pxb_saldo_inicial AS saldo_inicial,
    pb.pxb_qty_ingresos AS ingresos,
    pb.pxb_qty_egresos AS egresos,
    pb.pxb_qty_ajustes AS ajustes,
    pb.pxb_saldo_final AS stock_actual,
    p.pro_stock_minimo,
    p.pro_stock_maximo,
    p.pro_precio_venta,
    p.pro_valor_compra,
    CASE 
        WHEN pb.pxb_saldo_final < p.pro_stock_minimo THEN 'BAJO'
        WHEN pb.pxb_saldo_final > p.pro_stock_maximo THEN 'ALTO'
        ELSE 'NORMAL'
    END AS estado_stock,
    pb.estado_pxb
FROM proxbod pb
JOIN productos p ON pb.id_producto = p.id_producto
JOIN bodegas b ON pb.id_bodega = b.id_bodega
WHERE pb.estado_pxb = 'ACT';

COMMENT ON VIEW v_inventario_bodega IS 'Vista segura de inventario por bodega con estado de stock';

-- 1.6 Vista de Productos Disponibles (para FacturaController)
DROP VIEW IF EXISTS v_productos_disponibles CASCADE;
CREATE OR REPLACE VIEW v_productos_disponibles AS
SELECT 
    p.id_producto,
    p.pro_descripcion,
    p.pro_codigo_barras,
    p.pro_precio_venta,
    p.pro_valor_compra,
    p.pro_en_oferta,
    p.pro_porcentaje_oferta,
    p.pro_fecha_vencimiento,
    p.pro_imagen,
    pb.id_bodega,
    b.bod_descripcion AS bodega,
    COALESCE(pb.pxb_saldo_final, 0) AS stock,
    p.estado_prod
FROM productos p
LEFT JOIN proxbod pb ON p.id_producto = pb.id_producto AND pb.estado_pxb = 'ACT'
LEFT JOIN bodegas b ON pb.id_bodega = b.id_bodega
WHERE p.estado_prod = 'ACT';

COMMENT ON VIEW v_productos_disponibles IS 'Vista segura de productos con stock por bodega para facturación';

-- 1.7 Vista de Facturas mejorada
DROP VIEW IF EXISTS v_facturas CASCADE;
CREATE OR REPLACE VIEW v_facturas AS
SELECT 
    f.id_factura,
    f.id_cliente,
    COALESCE(c.cli_nombre, 'CONSUMIDOR FINAL') AS cliente,
    COALESCE(c.cli_ruc_ced, '9999999999999') AS cliente_cedula,
    c.cli_direccion AS cliente_direccion,
    c.cli_email AS cliente_email,
    f.fac_tipo,
    f.fac_forma_pago,
    f.fac_fecha_hora AS fecha,
    f.fac_subtotal AS subtotal,
    f.fac_descuento AS descuento,
    f.fac_iva AS iva,
    (COALESCE(f.fac_subtotal, 0) - COALESCE(f.fac_descuento, 0) + COALESCE(f.fac_iva, 0)) AS total,
    f.fac_monto_recibido AS monto_recibido,
    f.fac_cajero AS cajero,
    f.estado_fac AS estado
FROM facturas f
LEFT JOIN clientes c ON f.id_cliente = c.id_cliente;

COMMENT ON VIEW v_facturas IS 'Vista segura de facturas con datos del cliente';

-- 1.8 Vista de Detalle de Facturas
DROP VIEW IF EXISTS v_facturas_detalle CASCADE;
CREATE OR REPLACE VIEW v_facturas_detalle AS
SELECT 
    pf.id_factura,
    pf.id_producto,
    p.pro_descripcion AS producto,
    p.pro_codigo_barras,
    pf.pxf_cantidad AS cantidad,
    pf.pxf_valor_unitario AS precio_unitario,
    pf.pxf_descuento AS descuento,
    (pf.pxf_cantidad * pf.pxf_valor_unitario) AS subtotal
FROM proxfac pf
JOIN productos p ON pf.id_producto = p.id_producto;

COMMENT ON VIEW v_facturas_detalle IS 'Vista segura del detalle de facturas';

-- 1.9 Vista de Detalle de Compras (OC)
DROP VIEW IF EXISTS v_compras_detalle CASCADE;
CREATE OR REPLACE VIEW v_compras_detalle AS
SELECT 
    po.id_compra,
    po.id_producto,
    p.pro_descripcion AS producto,
    p.pro_codigo_barras,
    po.pxo_cantidad AS cantidad,
    po.pxo_valor AS precio_unitario,
    (po.pxo_cantidad * po.pxo_valor) AS subtotal,
    po.estado_pxoc AS estado
FROM proxoc po
JOIN productos p ON po.id_producto = p.id_producto;

COMMENT ON VIEW v_compras_detalle IS 'Vista segura del detalle de órdenes de compra';

-- ============================================================================================================
-- SECCIÓN 2: STORED PROCEDURES DE LECTURA (FUNCIONES)
-- ============================================================================================================

-- 2.1 Procedure para listar facturas con filtros
CREATE OR REPLACE FUNCTION p_listar_facturas(
    p_fecha_desde DATE DEFAULT NULL,
    p_fecha_hasta DATE DEFAULT NULL,
    p_estado VARCHAR DEFAULT NULL,
    p_cliente VARCHAR DEFAULT NULL
)
RETURNS TABLE (
    id_factura VARCHAR,
    cliente VARCHAR,
    cliente_cedula VARCHAR,
    tipo VARCHAR,
    forma_pago VARCHAR,
    fecha TIMESTAMP,
    subtotal DECIMAL,
    descuento DECIMAL,
    iva DECIMAL,
    total DECIMAL,
    cajero VARCHAR,
    estado VARCHAR
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_factura,
        v.cliente,
        v.cliente_cedula,
        v.fac_tipo,
        v.fac_forma_pago,
        v.fecha,
        v.subtotal,
        v.descuento,
        v.iva,
        v.total,
        v.cajero,
        v.estado
    FROM v_facturas v
    WHERE 
        (p_fecha_desde IS NULL OR v.fecha::DATE >= p_fecha_desde)
        AND (p_fecha_hasta IS NULL OR v.fecha::DATE <= p_fecha_hasta)
        AND (p_estado IS NULL OR v.estado = p_estado)
        AND (p_cliente IS NULL OR v.cliente ILIKE '%' || p_cliente || '%')
    ORDER BY v.fecha DESC;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_listar_facturas IS 'Procedure seguro para listar facturas con filtros';

-- 2.2 Procedure para listar recepciones
CREATE OR REPLACE FUNCTION p_listar_recepciones(
    p_estado VARCHAR DEFAULT NULL
)
RETURNS TABLE (
    id_recepcion VARCHAR,
    user_id INT,
    descripcion VARCHAR,
    fecha TIMESTAMP,
    num_productos INT,
    estado VARCHAR,
    num_items BIGINT,
    total_unidades BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_recepcion,
        v.user_id,
        v.rec_descripcion,
        v.rec_fecha_hora,
        v.rec_num_productos,
        v.estado_rec,
        v.num_items,
        v.total_unidades
    FROM v_recepciones v
    WHERE (p_estado IS NULL OR v.estado_rec = p_estado)
    ORDER BY v.rec_fecha_hora DESC;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_listar_recepciones IS 'Procedure seguro para listar recepciones';

-- 2.3 Procedure para listar entregas
CREATE OR REPLACE FUNCTION p_listar_entregas(
    p_estado VARCHAR DEFAULT NULL
)
RETURNS TABLE (
    id_entrega VARCHAR,
    user_id INT,
    descripcion VARCHAR,
    fecha TIMESTAMP,
    num_productos INT,
    estado VARCHAR,
    num_items BIGINT,
    total_unidades BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_entrega,
        v.user_id,
        v.ent_descripcion,
        v.ent_fecha_hora,
        v.ent_num_productos,
        v.estado_ent,
        v.num_items,
        v.total_unidades
    FROM v_entregas v
    WHERE (p_estado IS NULL OR v.estado_ent = p_estado)
    ORDER BY v.ent_fecha_hora DESC;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_listar_entregas IS 'Procedure seguro para listar entregas';

-- 2.4 Procedure para listar productos disponibles (para facturación)
CREATE OR REPLACE FUNCTION p_productos_disponibles(
    p_buscar VARCHAR DEFAULT '',
    p_bodega VARCHAR DEFAULT 'BOD0001'
)
RETURNS TABLE (
    id_producto VARCHAR,
    descripcion VARCHAR,
    codigo_barras VARCHAR,
    precio DECIMAL,
    stock INT,
    en_oferta BOOLEAN,
    porcentaje_oferta DECIMAL
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_producto,
        v.pro_descripcion,
        v.pro_codigo_barras,
        v.pro_precio_venta,
        v.stock::INT,
        v.pro_en_oferta,
        v.pro_porcentaje_oferta
    FROM v_productos_disponibles v
    WHERE 
        v.id_bodega = p_bodega
        AND v.stock > 0
        AND (
            v.pro_descripcion ILIKE '%' || p_buscar || '%'
            OR v.pro_codigo_barras LIKE '%' || p_buscar || '%'
            OR v.id_producto LIKE '%' || p_buscar || '%'
        )
    ORDER BY v.pro_descripcion
    LIMIT 20;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_productos_disponibles IS 'Procedure seguro para buscar productos disponibles para venta';

-- 2.5 Procedure para obtener detalle de factura
CREATE OR REPLACE FUNCTION p_detalle_factura(p_id_factura VARCHAR)
RETURNS TABLE (
    id_factura VARCHAR,
    cliente VARCHAR,
    cliente_cedula VARCHAR,
    cliente_direccion VARCHAR,
    cliente_email VARCHAR,
    tipo VARCHAR,
    forma_pago VARCHAR,
    fecha TIMESTAMP,
    subtotal DECIMAL,
    descuento DECIMAL,
    iva DECIMAL,
    total DECIMAL,
    monto_recibido DECIMAL,
    cajero VARCHAR,
    estado VARCHAR
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_factura,
        v.cliente,
        v.cliente_cedula,
        v.cliente_direccion,
        v.cliente_email,
        v.fac_tipo,
        v.fac_forma_pago,
        v.fecha,
        v.subtotal,
        v.descuento,
        v.iva,
        v.total,
        v.monto_recibido,
        v.cajero,
        v.estado
    FROM v_facturas v
    WHERE v.id_factura = p_id_factura;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_detalle_factura IS 'Procedure seguro para obtener cabecera de factura';

-- 2.6 Procedure para obtener items de factura
CREATE OR REPLACE FUNCTION p_items_factura(p_id_factura VARCHAR)
RETURNS TABLE (
    id_producto VARCHAR,
    producto VARCHAR,
    cantidad INT,
    precio_unitario DECIMAL,
    descuento DECIMAL,
    subtotal DECIMAL
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_producto,
        v.producto,
        v.cantidad,
        v.precio_unitario,
        v.descuento,
        v.subtotal
    FROM v_facturas_detalle v
    WHERE v.id_factura = p_id_factura;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_items_factura IS 'Procedure seguro para obtener items de factura';

-- 2.7 Procedure para obtener detalle de recepción
CREATE OR REPLACE FUNCTION p_detalle_recepcion(p_id_recepcion VARCHAR)
RETURNS TABLE (
    id_recepcion VARCHAR,
    user_id INT,
    descripcion VARCHAR,
    fecha TIMESTAMP,
    num_productos INT,
    estado VARCHAR
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_recepcion,
        v.user_id,
        v.rec_descripcion,
        v.rec_fecha_hora,
        v.rec_num_productos,
        v.estado_rec
    FROM v_recepciones v
    WHERE v.id_recepcion = p_id_recepcion;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_detalle_recepcion IS 'Procedure seguro para obtener detalle de recepción';

-- 2.8 Procedure para items de recepción
CREATE OR REPLACE FUNCTION p_items_recepcion(p_id_recepcion VARCHAR)
RETURNS TABLE (
    id_producto VARCHAR,
    producto VARCHAR,
    codigo_barras VARCHAR,
    cantidad_ordenada INT,
    cantidad_recibida INT,
    estado VARCHAR,
    stock_actual INT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_producto,
        v.producto,
        v.pro_codigo_barras,
        v.cantidad_ordenada,
        v.cantidad_recibida,
        v.estado,
        v.stock_actual::INT
    FROM v_recepciones_detalle v
    WHERE v.id_recepcion = p_id_recepcion;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_items_recepcion IS 'Procedure seguro para obtener items de recepción';

-- 2.9 Procedure para rechazar/anular recepción
CREATE OR REPLACE FUNCTION p_rechazar_recepcion(
    p_id_recepcion VARCHAR,
    p_motivo VARCHAR DEFAULT 'Sin motivo'
)
RETURNS TEXT AS $$
DECLARE
    v_estado VARCHAR(3);
BEGIN
    -- Verificar estado (la tabla usa id_recibo como PK)
    SELECT estado_rec INTO v_estado FROM recepciones WHERE id_recibo = p_id_recepcion;
    
    IF NOT FOUND THEN
        RETURN 'ERROR: Recepción no encontrada';
    END IF;
    
    IF v_estado = 'APR' OR v_estado = 'CON' THEN
        RETURN 'ERROR: No se puede rechazar una recepción ya confirmada';
    END IF;
    
    -- Actualizar recepción
    UPDATE recepciones
    SET estado_rec = 'ANU',
        rec_descripcion = 'RECHAZADA: ' || p_motivo
    WHERE id_recibo = p_id_recepcion;
    
    -- Actualizar detalle
    UPDATE proxrec
    SET estado_pxrec = 'ANU'
    WHERE id_recibo = p_id_recepcion;
    
    RETURN 'Recepción rechazada correctamente';
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_rechazar_recepcion IS 'Procedure seguro para rechazar/anular recepción';

-- 2.10 Procedure para inventario por bodega
CREATE OR REPLACE FUNCTION p_inventario_bodega(
    p_bodega VARCHAR DEFAULT 'BOD0001',
    p_buscar VARCHAR DEFAULT ''
)
RETURNS TABLE (
    id_producto VARCHAR,
    producto VARCHAR,
    codigo_barras VARCHAR,
    bodega VARCHAR,
    stock_actual INT,
    stock_minimo INT,
    stock_maximo INT,
    estado_stock VARCHAR
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_producto,
        v.producto,
        v.pro_codigo_barras,
        v.bodega,
        v.stock_actual::INT,
        v.pro_stock_minimo,
        v.pro_stock_maximo,
        v.estado_stock
    FROM v_inventario_bodega v
    WHERE 
        v.id_bodega = p_bodega
        AND (
            p_buscar = ''
            OR v.producto ILIKE '%' || p_buscar || '%'
            OR v.pro_codigo_barras LIKE '%' || p_buscar || '%'
        )
    ORDER BY v.producto;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_inventario_bodega IS 'Procedure seguro para consultar inventario por bodega';

-- 2.11 Procedure para obtener stock de un producto
CREATE OR REPLACE FUNCTION p_obtener_stock(
    p_id_producto VARCHAR,
    p_id_bodega VARCHAR DEFAULT 'BOD0001'
)
RETURNS INT AS $$
DECLARE
    v_stock INT;
BEGIN
    SELECT COALESCE(pxb_saldo_final, 0) INTO v_stock
    FROM proxbod
    WHERE id_producto = p_id_producto AND id_bodega = p_id_bodega;
    
    RETURN COALESCE(v_stock, 0);
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_obtener_stock IS 'Procedure seguro para obtener stock de un producto';

-- ============================================================================================================
-- VERIFICACIÓN
-- ============================================================================================================
DO $$
BEGIN
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'VISTAS Y PROCEDURES DE SEGURIDAD CREADOS EXITOSAMENTE';
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'VISTAS CREADAS:';
    RAISE NOTICE '  ✓ v_recepciones, v_recepciones_detalle';
    RAISE NOTICE '  ✓ v_entregas, v_entregas_detalle';
    RAISE NOTICE '  ✓ v_inventario_bodega';
    RAISE NOTICE '  ✓ v_productos_disponibles';
    RAISE NOTICE '  ✓ v_facturas, v_facturas_detalle';
    RAISE NOTICE '  ✓ v_compras_detalle';
    RAISE NOTICE '';
    RAISE NOTICE 'PROCEDURES CREADOS:';
    RAISE NOTICE '  ✓ p_listar_facturas, p_detalle_factura, p_items_factura';
    RAISE NOTICE '  ✓ p_listar_recepciones, p_detalle_recepcion, p_items_recepcion';
    RAISE NOTICE '  ✓ p_listar_entregas';
    RAISE NOTICE '  ✓ p_productos_disponibles';
    RAISE NOTICE '  ✓ p_rechazar_recepcion';
    RAISE NOTICE '  ✓ p_inventario_bodega, p_obtener_stock';
    RAISE NOTICE '============================================================================================================';
END $$;
