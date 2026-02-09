-- ============================================================================================================
-- SCRIPT: AGREGAR ASIENTO CONTABLE A FACTURAS
-- ============================================================================================================
-- Fecha: 2026-01-20
-- Descripción: Modifica p_crear_factura para generar asiento contable automáticamente
-- 
-- NOTA: cue_saldo_actual es una columna GENERADA, no se actualiza directamente
-- ============================================================================================================

-- Eliminar funciones duplicadas
DROP FUNCTION IF EXISTS p_crear_factura(VARCHAR, VARCHAR, VARCHAR, DECIMAL, VARCHAR, JSONB, DECIMAL);
DROP FUNCTION IF EXISTS p_crear_factura(VARCHAR, VARCHAR, VARCHAR, DECIMAL, VARCHAR, JSONB, DECIMAL, VARCHAR);

-- ============================================================================================================
-- CREAR LA FUNCIÓN ÚNICA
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
    
    -- Generar ID
    SELECT 'FAC' || TO_CHAR(CURRENT_DATE, 'YYYYMMDD') || '-' || 
           LPAD((COALESCE(MAX(CAST(SUBSTRING(id_factura FROM 16) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_id_factura
    FROM facturas
    WHERE id_factura LIKE 'FAC' || TO_CHAR(CURRENT_DATE, 'YYYYMMDD') || '%';
    
    -- Crear factura
    INSERT INTO facturas (
        id_factura, id_cliente, fac_tipo, fac_forma_pago, fac_fecha_hora,
        fac_subtotal, fac_descuento, fac_iva, fac_monto_recibido, fac_cajero, estado_fac
    ) VALUES (
        v_id_factura, p_id_cliente, p_tipo_factura, p_forma_pago, CURRENT_TIMESTAMP,
        0, 0, 0, p_monto_recibido, COALESCE(p_cajero, CURRENT_USER), 'EMI'
    );
    
    -- Crear detalle y descontar stock
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_producto_id := v_producto->>'id';
        v_cantidad := (v_producto->>'cantidad')::INT;
        v_precio := (v_producto->>'precio')::DECIMAL(10,2);
        v_subtotal_linea := v_cantidad * v_precio;
        
        INSERT INTO proxfac (id_factura, id_producto, pxf_cantidad, pxf_valor_unitario, pxf_descuento)
        VALUES (v_id_factura, v_producto_id, v_cantidad, v_precio, 0);
        
        UPDATE proxbod
        SET pxb_saldo_final = pxb_saldo_final - v_cantidad,
            pxb_qty_egresos = pxb_qty_egresos + v_cantidad
        WHERE id_producto = v_producto_id AND id_bodega = p_id_bodega;
        
        v_subtotal := v_subtotal + v_subtotal_linea;
    END LOOP;
    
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
    
    -- Actualizar saldos en cuentas (SOLO cue_debe y cue_haber, cue_saldo_actual es GENERADA)
    UPDATE cuentas SET cue_debe = cue_debe + v_total WHERE id_cuenta = v_cuenta_caja;
    UPDATE cuentas SET cue_haber = cue_haber + v_base_imponible WHERE id_cuenta = v_cuenta_ventas;
    UPDATE cuentas SET cue_haber = cue_haber + v_iva WHERE id_cuenta = v_cuenta_iva_ventas;
    
    RETURN QUERY SELECT TRUE, ('Factura creada. Asiento: ' || v_new_asiento_id)::TEXT, v_id_factura, v_total, v_vuelto;
END;
$$ LANGUAGE plpgsql;

-- Verificación
DO $$ BEGIN RAISE NOTICE 'Script ejecutado correctamente. Función p_crear_factura actualizada.'; END $$;
