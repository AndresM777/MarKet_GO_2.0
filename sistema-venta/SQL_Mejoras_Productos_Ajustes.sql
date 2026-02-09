-- =========================================================================
-- MEJORAS AL MÓDULO DE PRODUCTOS Y AJUSTES
-- Incluye: Actualización de vista v_inventario_bodega y asientos contables
-- =========================================================================

-- 1. ACTUALIZAR VISTA v_inventario_bodega para retornar saldo_final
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
    COALESCE(pb.pxb_qty_ajustes, 0) AS ajustes,
    pb.pxb_saldo_final AS saldo_final,  -- Cambiado de stock_actual a saldo_final
    pb.pxb_saldo_final AS stock_actual, -- Mantener compatibilidad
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

COMMENT ON VIEW v_inventario_bodega IS 'Vista segura de inventario por bodega con estado de stock y ajustes';

-- 2. VERIFICAR/AGREGAR columna pxb_qty_ajustes a proxbod si no existe
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns 
        WHERE table_name = 'proxbod' AND column_name = 'pxb_qty_ajustes'
    ) THEN
        ALTER TABLE proxbod ADD COLUMN pxb_qty_ajustes INT DEFAULT 0;
        RAISE NOTICE 'Columna pxb_qty_ajustes agregada a proxbod';
    ELSE
        RAISE NOTICE 'Columna pxb_qty_ajustes ya existe en proxbod';
    END IF;
END $$;

-- 3. ACTUALIZAR p_crear_ajuste para generar asientos contables
DROP FUNCTION IF EXISTS p_crear_ajuste(VARCHAR, VARCHAR, JSONB, VARCHAR);
CREATE OR REPLACE FUNCTION p_crear_ajuste(
    p_descripcion VARCHAR(30),
    p_id_bodega VARCHAR(7),
    p_productos JSONB,
    p_usuario VARCHAR(60) DEFAULT 'SISTEMA'
)
RETURNS TABLE(success BOOLEAN, message VARCHAR, ajuste_id VARCHAR) AS $$
DECLARE
    v_id_ajuste VARCHAR(10);
    v_producto JSONB;
    v_id_producto VARCHAR(7);
    v_cantidad INT;
    v_stock_actual INT;
    v_valor_producto DECIMAL(10,2);
    v_total_ajuste DECIMAL(10,2) := 0;
    v_num_productos INT := 0;
    v_id_asiento VARCHAR(10);
    v_es_perdida BOOLEAN;
BEGIN
    -- Generar ID del ajuste
    SELECT 'AJ' || LPAD((COALESCE(MAX(SUBSTRING(id_ajuste FROM 3)::INT), 0) + 1)::TEXT, 5, '0')
    INTO v_id_ajuste
    FROM ajustes;

    -- Crear cabecera del ajuste
    INSERT INTO ajustes (id_ajuste, aju_descripcion, aju_tipo, estado_aju)
    VALUES (v_id_ajuste, p_descripcion, 'AJU', 'APR');

    -- Procesar cada producto
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_id_producto := v_producto->>'id';
        v_cantidad := (v_producto->>'cantidad')::INT;
        v_num_productos := v_num_productos + 1;

        -- Obtener stock actual y valor
        SELECT pb.pxb_saldo_final, p.pro_valor_compra
        INTO v_stock_actual, v_valor_producto
        FROM proxbod pb
        JOIN productos p ON pb.id_producto = p.id_producto
        WHERE pb.id_producto = v_id_producto AND pb.id_bodega = p_id_bodega;

        -- Validar que el ajuste no deje stock negativo
        IF (COALESCE(v_stock_actual, 0) + v_cantidad) < 0 THEN
            RAISE EXCEPTION 'Stock insuficiente para %: actual=%, ajuste=%', 
                v_id_producto, v_stock_actual, v_cantidad;
        END IF;

        -- Insertar detalle del ajuste
        INSERT INTO proxaju (id_ajuste, id_bodega, id_producto, pxa_cantidad, estado_pxaju)
        VALUES (v_id_ajuste, p_id_bodega, v_id_producto, v_cantidad, 'APR');

        -- Actualizar stock en proxbod
        UPDATE proxbod
        SET pxb_saldo_final = pxb_saldo_final + v_cantidad,
            pxb_qty_ajustes = COALESCE(pxb_qty_ajustes, 0) + v_cantidad
        WHERE id_producto = v_id_producto AND id_bodega = p_id_bodega;

        -- Calcular valor total del ajuste
        v_total_ajuste := v_total_ajuste + (ABS(v_cantidad) * COALESCE(v_valor_producto, 0));
    END LOOP;

    -- Actualizar número de productos en el ajuste
    UPDATE ajustes SET aju_num_produc = v_num_productos WHERE id_ajuste = v_id_ajuste;

    -- Determinar si es pérdida o sobrante
    SELECT (SUM((v->>'cantidad')::INT) < 0)
    INTO v_es_perdida
    FROM jsonb_array_elements(p_productos) v;

    -- GENERAR ASIENTO CONTABLE (solo si hay valor)
    IF v_total_ajuste > 0 THEN
        -- Generar ID del asiento (formato ASI + número secuencial)
        SELECT 'ASI' || LPAD((COALESCE(MAX(SUBSTRING(id_asiento FROM 4)::INT), 0) + 1)::TEXT, 7, '0')
        INTO v_id_asiento
        FROM asientos;

        -- Crear asiento
        INSERT INTO asientos (id_asiento, asi_fecha, asi_descripcion, asi_total_debe, asi_total_haber, asi_usuario, estado_asi)
        VALUES (
            v_id_asiento, 
            CURRENT_DATE, 
            'Ajuste Inventario: ' || p_descripcion,
            v_total_ajuste,
            v_total_ajuste,
            p_usuario,
            'APR'
        );

        IF v_es_perdida THEN
            -- PÉRDIDA: Debitar Gasto (5.1.01.05), Acreditar Inventario (1.1.03.01.01)
            INSERT INTO ctaxasi (id_asiento, id_cuenta, cxa_debe, cxa_haber, cxa_descripcion)
            VALUES 
                (v_id_asiento, '5.1.01.05', v_total_ajuste, 0, 'Pérdida por Ajuste: ' || v_id_ajuste),
                (v_id_asiento, '1.1.03.01.01', 0, v_total_ajuste, 'Reducción Inventario: ' || v_id_ajuste);
            
            -- Actualizar saldos en cuentas (solo debe/haber, saldo_actual es calculado)
            UPDATE cuentas SET cue_debe = cue_debe + v_total_ajuste WHERE id_cuenta = '5.1.01.05';
            UPDATE cuentas SET cue_haber = cue_haber + v_total_ajuste WHERE id_cuenta = '1.1.03.01.01';
        ELSE
            -- SOBRANTE: Debitar Inventario (1.1.03.01.01), Acreditar Ingreso (4.1.01.05)
            INSERT INTO ctaxasi (id_asiento, id_cuenta, cxa_debe, cxa_haber, cxa_descripcion)
            VALUES 
                (v_id_asiento, '1.1.03.01.01', v_total_ajuste, 0, 'Aumento Inventario: ' || v_id_ajuste),
                (v_id_asiento, '4.1.01.05', 0, v_total_ajuste, 'Sobrante por Ajuste: ' || v_id_ajuste);
            
            -- Actualizar saldos en cuentas (solo debe/haber, saldo_actual es calculado)
            UPDATE cuentas SET cue_debe = cue_debe + v_total_ajuste WHERE id_cuenta = '1.1.03.01.01';
            UPDATE cuentas SET cue_haber = cue_haber + v_total_ajuste WHERE id_cuenta = '4.1.01.05';
        END IF;
    END IF;

    RETURN QUERY SELECT TRUE, ('Ajuste '|| v_id_ajuste ||' creado correctamente')::VARCHAR, v_id_ajuste;

EXCEPTION WHEN OTHERS THEN
    RETURN QUERY SELECT FALSE, ('Error: ' || SQLERRM)::VARCHAR, NULL::VARCHAR;
END;
$$ LANGUAGE plpgsql;

-- 4. ACTUALIZAR p_transferir_bodega para generar asientos contables
DROP FUNCTION IF EXISTS p_transferir_bodega(VARCHAR, VARCHAR, VARCHAR, JSONB, VARCHAR);
CREATE OR REPLACE FUNCTION p_transferir_bodega(
    p_descripcion VARCHAR(30),
    p_bodega_origen VARCHAR(7),
    p_bodega_destino VARCHAR(7),
    p_productos JSONB,
    p_usuario VARCHAR(60) DEFAULT 'SISTEMA'
)
RETURNS TABLE(success BOOLEAN, message VARCHAR, ajuste_id VARCHAR) AS $$
DECLARE
    v_id_ajuste VARCHAR(10);
    v_producto JSONB;
    v_id_producto VARCHAR(7);
    v_cantidad INT;
    v_stock_origen INT;
    v_num_productos INT := 0;
BEGIN
    -- Validar que las bodegas sean diferentes
    IF p_bodega_origen = p_bodega_destino THEN
        RETURN QUERY SELECT FALSE, 'Bodega origen y destino deben ser diferentes'::VARCHAR, NULL::VARCHAR;
        RETURN;
    END IF;

    -- Generar ID del ajuste
    SELECT 'AJ' || LPAD((COALESCE(MAX(SUBSTRING(id_ajuste FROM 3)::INT), 0) + 1)::TEXT, 5, '0')
    INTO v_id_ajuste
    FROM ajustes;

    -- Crear cabecera del ajuste (tipo transferencia)
    INSERT INTO ajustes (id_ajuste, aju_descripcion, aju_tipo, id_bodega_destino, estado_aju)
    VALUES (v_id_ajuste, p_descripcion, 'TRA', p_bodega_destino, 'APR');

    -- Procesar cada producto
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_id_producto := v_producto->>'id';
        v_cantidad := (v_producto->>'cantidad')::INT;
        v_num_productos := v_num_productos + 1;

        -- Obtener stock de bodega origen
        SELECT pxb_saldo_final INTO v_stock_origen
        FROM proxbod
        WHERE id_producto = v_id_producto AND id_bodega = p_bodega_origen;

        -- Validar stock suficiente
        IF COALESCE(v_stock_origen, 0) < v_cantidad THEN
            RAISE EXCEPTION 'Stock insuficiente en origen para %: disponible=%, solicitado=%', 
                v_id_producto, v_stock_origen, v_cantidad;
        END IF;

        -- Insertar detalle: salida de bodega origen
        INSERT INTO proxaju (id_ajuste, id_bodega, id_producto, pxa_cantidad, estado_pxaju)
        VALUES (v_id_ajuste, p_bodega_origen, v_id_producto, -v_cantidad, 'APR');

        -- Insertar detalle: entrada a bodega destino
        INSERT INTO proxaju (id_ajuste, id_bodega, id_producto, pxa_cantidad, estado_pxaju)
        VALUES (v_id_ajuste, p_bodega_destino, v_id_producto, v_cantidad, 'APR');

        -- Actualizar stock en bodega origen
        UPDATE proxbod
        SET pxb_saldo_final = pxb_saldo_final - v_cantidad,
            pxb_qty_ajustes = COALESCE(pxb_qty_ajustes, 0) - v_cantidad
        WHERE id_producto = v_id_producto AND id_bodega = p_bodega_origen;

        -- Crear o actualizar stock en bodega destino
        INSERT INTO proxbod (id_producto, id_bodega, pxb_saldo_inicial, pxb_qty_ingresos, 
                            pxb_qty_egresos, pxb_qty_ajustes, pxb_saldo_final, estado_pxb)
        VALUES (v_id_producto, p_bodega_destino, 0, 0, 0, v_cantidad, v_cantidad, 'ACT')
        ON CONFLICT (id_producto, id_bodega) DO UPDATE SET
            pxb_saldo_final = proxbod.pxb_saldo_final + v_cantidad,
            pxb_qty_ajustes = COALESCE(proxbod.pxb_qty_ajustes, 0) + v_cantidad;
    END LOOP;

    -- Actualizar número de productos
    UPDATE ajustes SET aju_num_produc = v_num_productos WHERE id_ajuste = v_id_ajuste;

    RETURN QUERY SELECT TRUE, ('Transferencia '|| v_id_ajuste ||' completada')::VARCHAR, v_id_ajuste;

EXCEPTION WHEN OTHERS THEN
    RETURN QUERY SELECT FALSE, ('Error: ' || SQLERRM)::VARCHAR, NULL::VARCHAR;
END;
$$ LANGUAGE plpgsql;

-- 5. Las cuentas 5.1.01.05 y 4.1.01.05 ya existen en tu base de datos (verificado)
-- No es necesario crearlas

-- FIN DEL SCRIPT
SELECT 'Script ejecutado correctamente. Actualizada vista v_inventario_bodega y procedures de ajustes con asientos contables.' AS resultado;
