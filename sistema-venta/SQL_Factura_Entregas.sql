-- ============================================================================================================
-- SCRIPT: AGREGAR GENERACIÓN DE ENTREGAS A FACTURAS
-- ============================================================================================================
-- Fecha: 2026-01-21
-- Descripción: Modifica p_crear_factura para generar entrega automática al crear factura
-- ============================================================================================================

-- Eliminar funciones duplicadas
DROP FUNCTION IF EXISTS p_crear_factura(VARCHAR, VARCHAR, VARCHAR, DECIMAL, VARCHAR, JSONB, DECIMAL);
DROP FUNCTION IF EXISTS p_crear_factura(VARCHAR, VARCHAR, VARCHAR, DECIMAL, VARCHAR, JSONB, DECIMAL, VARCHAR);

-- ============================================================================================================
-- PRIMERO: AGREGAR COLUMNA id_factura A ENTREGAS SI NO EXISTE
-- ============================================================================================================
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns 
        WHERE table_name = 'entregas' AND column_name = 'id_factura'
    ) THEN
        ALTER TABLE entregas ADD COLUMN id_factura VARCHAR(15);
        RAISE NOTICE 'Columna id_factura agregada a tabla entregas';
    ELSE
        RAISE NOTICE 'Columna id_factura ya existe en tabla entregas';
    END IF;
END $$;

-- ============================================================================================================
-- ACTUALIZAR CONSTRAINTS DE ESTADO
-- ============================================================================================================
DO $$
BEGIN
    ALTER TABLE entregas DROP CONSTRAINT IF EXISTS entregas_estado_ent_check;
    ALTER TABLE entregas ADD CONSTRAINT entregas_estado_ent_check 
        CHECK (estado_ent IN ('PEN', 'CON', 'ANU'));
    RAISE NOTICE 'Constraint de estado_ent actualizado para incluir CON (Confirmada)';
EXCEPTION
    WHEN OTHERS THEN
        RAISE NOTICE 'Nota: No se pudo modificar constraint de entregas';
END $$;

DO $$
BEGIN
    ALTER TABLE proxent DROP CONSTRAINT IF EXISTS proxent_estado_pxent_check;
    ALTER TABLE proxent ADD CONSTRAINT proxent_estado_pxent_check 
        CHECK (estado_pxent IN ('PEN', 'CON', 'ANU'));
    RAISE NOTICE 'Constraint de estado_pxent actualizado para incluir CON (Confirmada)';
EXCEPTION
    WHEN OTHERS THEN
        RAISE NOTICE 'Nota: No se pudo modificar constraint de proxent';
END $$;

-- ============================================================================================================
-- CREAR LA FUNCIÓN CON GENERACIÓN DE ENTREGAS
-- ============================================================================================================
CREATE OR REPLACE FUNCTION p_crear_factura(
    p_id_cliente VARCHAR DEFAULT NULL,
    p_tipo_factura VARCHAR(2) DEFAULT 'CF',
    p_forma_pago VARCHAR(3) DEFAULT 'EFE',
    p_monto_recibido DECIMAL(10,2) DEFAULT NULL,
    p_cajero VARCHAR(60) DEFAULT NULL,
    p_productos JSONB DEFAULT '[]'::JSONB,
    p_descuento_global DECIMAL(10,2) DEFAULT 0,
    p_id_bodega VARCHAR DEFAULT 'BOD0001'
)
RETURNS TABLE (
    success BOOLEAN,
    message TEXT,
    factura_id VARCHAR,
    total DECIMAL(10,2),
    vuelto DECIMAL(10,2)
) AS $$
DECLARE
    v_id_factura VARCHAR(20);
    v_id_entrega VARCHAR(10);
    v_subtotal DECIMAL(10,2) := 0;
    v_iva DECIMAL(10,2) := 0;
    v_total DECIMAL(10,2) := 0;
    v_vuelto DECIMAL(10,2) := 0;
    v_producto JSONB;
    v_producto_id VARCHAR(7);
    v_cantidad INT;
    v_precio DECIMAL(10,2);
    v_stock_actual INT;
    v_subtotal_linea DECIMAL(10,2);
    v_descuento_cliente DECIMAL(5,2) := 0;
    v_descuento_monto DECIMAL(10,2) := 0;
    v_count INT;
    v_num_productos INT := 0;
    v_base_imponible DECIMAL(10,2) := 0;
    v_new_asiento_id VARCHAR(10);
    v_cuenta_caja VARCHAR(15) := '1.1.01.02.01';
    v_cuenta_ventas VARCHAR(15) := '4.1.01.01';
    v_cuenta_iva_ventas VARCHAR(15) := '2.1.07.01.03';
BEGIN
    -- Validaciones
    v_count := jsonb_array_length(p_productos);
    IF v_count = 0 THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Debe incluir al menos un producto'::TEXT, NULL::VARCHAR, 0::DECIMAL(10,2), 0::DECIMAL(10,2);
        RETURN;
    END IF;
    
    -- Validar stock
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_producto_id := v_producto->>'id';
        v_cantidad := (v_producto->>'cantidad')::INT;
        
        SELECT pxb_saldo_final INTO v_stock_actual
        FROM proxbod WHERE id_producto = v_producto_id AND id_bodega = p_id_bodega;
        
        IF NOT FOUND OR v_stock_actual < v_cantidad THEN
            RETURN QUERY SELECT FALSE, 
                ('ERROR: Stock insuficiente para ' || v_producto_id || ' en bodega ' || p_id_bodega)::TEXT,
                NULL::VARCHAR, 0::DECIMAL(10,2), 0::DECIMAL(10,2);
            RETURN;
        END IF;
    END LOOP;
    
    -- Descuento cliente
    IF p_tipo_factura = 'CD' AND p_id_cliente IS NOT NULL THEN
        SELECT COALESCE(cli_porcentaje_descuento, 0)
        INTO v_descuento_cliente
        FROM clientes
        WHERE id_cliente = p_id_cliente AND cli_afiliado = TRUE;
    END IF;
    
    -- Generar ID de Factura (formato: F260121-0001 para caber en VARCHAR(15))
    SELECT 'F' || TO_CHAR(CURRENT_DATE, 'YYMMDD') || '-' || 
           LPAD((COALESCE(MAX(CAST(SUBSTRING(id_factura FROM 10) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_id_factura
    FROM facturas
    WHERE id_factura LIKE 'F' || TO_CHAR(CURRENT_DATE, 'YYMMDD') || '%';
    
    -- Generar ID de Entrega (formato: E000001 para caber en VARCHAR(7))
    SELECT 'E' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_entrega FROM 2) AS INTEGER)), 0) + 1)::TEXT, 6, '0')
    INTO v_id_entrega
    FROM entregas
    WHERE id_entrega ~ '^E[0-9]+$';
    
    -- Crear factura
    INSERT INTO facturas (
        id_factura, id_cliente, fac_tipo, fac_forma_pago, fac_fecha_hora,
        fac_subtotal, fac_descuento, fac_iva, fac_monto_recibido, fac_cajero, estado_fac
    ) VALUES (
        v_id_factura, p_id_cliente, p_tipo_factura, p_forma_pago, CURRENT_TIMESTAMP,
        0, 0, 0, p_monto_recibido, COALESCE(p_cajero, CURRENT_USER), 'EMI'
    );
    
    -- Crear entrega asociada a la factura (ent_descripcion es VARCHAR(30), máximo 30 chars)
    INSERT INTO entregas (
        id_entrega, ent_descripcion, ent_fecha_hora, ent_num_produc, estado_ent, id_factura
    ) VALUES (
        v_id_entrega, SUBSTRING('Venta ' || v_id_factura, 1, 30), 
        CURRENT_TIMESTAMP, 0, 'CON', v_id_factura
    );
    
    -- Crear detalle de factura, detalle de entrega y descontar stock
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_producto_id := v_producto->>'id';
        v_cantidad := (v_producto->>'cantidad')::INT;
        v_precio := (v_producto->>'precio')::DECIMAL(10,2);
        v_subtotal_linea := v_cantidad * v_precio;
        v_num_productos := v_num_productos + 1;
        
        -- Insertar detalle de factura
        INSERT INTO proxfac (id_factura, id_producto, pxf_cantidad, pxf_valor_unitario, pxf_descuento)
        VALUES (v_id_factura, v_producto_id, v_cantidad, v_precio, 0);
        
        -- Insertar detalle de entrega (estructura real: id_entrega, id_producto, id_bodega, pxe_cantidad, pxe_qty_entregada, estado_pxent)
        INSERT INTO proxent (id_entrega, id_producto, id_bodega, pxe_cantidad, pxe_qty_entregada, estado_pxent)
        VALUES (v_id_entrega, v_producto_id, p_id_bodega, v_cantidad, v_cantidad, 'CON');
        
        -- Descontar stock de bodega
        UPDATE proxbod
        SET pxb_saldo_final = pxb_saldo_final - v_cantidad,
            pxb_qty_egresos = pxb_qty_egresos + v_cantidad
        WHERE id_producto = v_producto_id AND id_bodega = p_id_bodega;
        
        v_subtotal := v_subtotal + v_subtotal_linea;
    END LOOP;
    
    -- Actualizar número de productos en la entrega
    UPDATE entregas SET ent_num_produc = v_num_productos WHERE id_entrega = v_id_entrega;
    
    -- Calcular totales
    IF v_descuento_cliente > 0 THEN
        v_descuento_monto := v_subtotal * (v_descuento_cliente / 100);
    END IF;
    v_descuento_monto := v_descuento_monto + p_descuento_global;
    v_base_imponible := v_subtotal - v_descuento_monto;
    v_iva := v_base_imponible * 0.15;
    v_total := v_base_imponible + v_iva;
    
    IF p_monto_recibido IS NOT NULL AND p_monto_recibido > v_total THEN
        v_vuelto := p_monto_recibido - v_total;
    END IF;
    
    -- Actualizar totales factura
    UPDATE facturas
    SET fac_subtotal = v_subtotal, fac_descuento = v_descuento_monto, fac_iva = v_iva
    WHERE id_factura = v_id_factura;
    
    -- Generar asiento contable
    SELECT 'ASI' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_asiento FROM 4) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_new_asiento_id FROM asientos;
    
    INSERT INTO asientos (id_asiento, asi_fecha, asi_descripcion, asi_total_debe, asi_total_haber, asi_usuario, estado_asi)
    VALUES (v_new_asiento_id, CURRENT_DATE, 'Venta Factura ' || v_id_factura, v_total, v_total, COALESCE(p_cajero, CURRENT_USER), 'APR');
    
    -- Detalle asiento (ctaxasi)
    INSERT INTO ctaxasi (id_asiento, id_cuenta, cxa_debe, cxa_haber, cxa_descripcion)
    VALUES (v_new_asiento_id, v_cuenta_caja, v_total, 0, 'Cobro factura ' || v_id_factura);
    
    INSERT INTO ctaxasi (id_asiento, id_cuenta, cxa_debe, cxa_haber, cxa_descripcion)
    VALUES (v_new_asiento_id, v_cuenta_ventas, 0, v_base_imponible, 'Venta factura ' || v_id_factura);
    
    INSERT INTO ctaxasi (id_asiento, id_cuenta, cxa_debe, cxa_haber, cxa_descripcion)
    VALUES (v_new_asiento_id, v_cuenta_iva_ventas, 0, v_iva, 'IVA venta factura ' || v_id_factura);
    
    -- Actualizar saldos en cuentas
    UPDATE cuentas SET cue_debe = cue_debe + v_total WHERE id_cuenta = v_cuenta_caja;
    UPDATE cuentas SET cue_haber = cue_haber + v_base_imponible WHERE id_cuenta = v_cuenta_ventas;
    UPDATE cuentas SET cue_haber = cue_haber + v_iva WHERE id_cuenta = v_cuenta_iva_ventas;
    
    RETURN QUERY SELECT TRUE, ('Factura ' || v_id_factura || ' creada. Entrega: ' || v_id_entrega)::TEXT, v_id_factura, v_total, v_vuelto;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- VISTAS ACTUALIZADAS
-- ============================================================================================================

-- Vista de entregas
DROP VIEW IF EXISTS v_entregas CASCADE;
CREATE OR REPLACE VIEW v_entregas AS
SELECT 
    e.id_entrega,
    e.id_factura,
    e.ent_descripcion,
    e.ent_fecha_hora,
    COALESCE(e.ent_num_produc, 0) AS ent_num_productos,
    e.estado_ent,
    COUNT(pe.id_producto) AS num_items,
    SUM(COALESCE(pe.pxe_cantidad, 0)) AS total_unidades,
    f.fac_tipo AS tipo_factura,
    c.cli_nombre AS cliente
FROM entregas e
LEFT JOIN proxent pe ON e.id_entrega = pe.id_entrega
LEFT JOIN facturas f ON e.id_factura = f.id_factura
LEFT JOIN clientes c ON f.id_cliente = c.id_cliente
GROUP BY e.id_entrega, e.id_factura, e.ent_descripcion, e.ent_fecha_hora,
         e.ent_num_produc, e.estado_ent, f.fac_tipo, c.cli_nombre;

-- Vista de detalle de entregas
DROP VIEW IF EXISTS v_entregas_detalle CASCADE;
CREATE OR REPLACE VIEW v_entregas_detalle AS
SELECT 
    pe.id_entrega,
    pe.id_producto,
    p.pro_descripcion AS producto,
    p.pro_codigo_barras,
    pe.pxe_cantidad AS cantidad,
    pe.pxe_qty_entregada AS cantidad_entregada,
    pe.id_bodega,
    pe.estado_pxent AS estado
FROM proxent pe
JOIN productos p ON pe.id_producto = p.id_producto;

-- Procedure para listar entregas
DROP FUNCTION IF EXISTS p_listar_entregas(VARCHAR);
CREATE OR REPLACE FUNCTION p_listar_entregas(
    p_estado VARCHAR DEFAULT NULL
)
RETURNS TABLE (
    id_entrega VARCHAR,
    id_factura VARCHAR,
    ent_descripcion VARCHAR,
    ent_fecha_hora TIMESTAMP,
    ent_num_productos INT,
    estado_ent CHAR(3),
    num_items BIGINT,
    total_unidades BIGINT,
    tipo_factura VARCHAR,
    cliente VARCHAR
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_entrega,
        v.id_factura,
        v.ent_descripcion,
        v.ent_fecha_hora,
        v.ent_num_productos,
        v.estado_ent,
        v.num_items,
        v.total_unidades,
        v.tipo_factura,
        v.cliente
    FROM v_entregas v
    WHERE (p_estado IS NULL OR v.estado_ent = p_estado)
    ORDER BY v.ent_fecha_hora DESC;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

COMMENT ON FUNCTION p_listar_entregas IS 'Procedure seguro para listar entregas';

-- Verificación final
DO $$ BEGIN RAISE NOTICE 'Script ejecutado correctamente. Entregas automáticas habilitadas.'; END $$;
