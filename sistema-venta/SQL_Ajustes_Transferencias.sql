-- ============================================================================================================
-- SCRIPT: MÓDULO DE AJUSTES DE INVENTARIO Y TRANSFERENCIAS ENTRE BODEGAS
-- ============================================================================================================
-- Fecha: 2026-01-21
-- Descripción: Implementa ajustes de inventario (pérdidas, daños) y transferencias entre bodegas
-- ============================================================================================================

-- ============================================================================================================
-- 1. MODIFICAR TABLA PROXAJU PARA INCLUIR id_producto
-- ============================================================================================================
DO $$
BEGIN
    -- Agregar columna id_producto si no existe
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns 
        WHERE table_name = 'proxaju' AND column_name = 'id_producto'
    ) THEN
        -- Primero eliminar la PK actual
        ALTER TABLE proxaju DROP CONSTRAINT IF EXISTS proxaju_pkey;
        
        -- Agregar la columna id_producto
        ALTER TABLE proxaju ADD COLUMN id_producto VARCHAR(7);
        
        -- Crear nueva PK compuesta
        ALTER TABLE proxaju ADD PRIMARY KEY (id_ajuste, id_bodega, id_producto);
        
        -- Agregar FK a productos
        ALTER TABLE proxaju ADD CONSTRAINT fk_proxaju_producto 
            FOREIGN KEY (id_producto) REFERENCES productos(id_producto);
        
        RAISE NOTICE 'Columna id_producto agregada a proxaju';
    ELSE
        RAISE NOTICE 'Columna id_producto ya existe en proxaju';
    END IF;
END $$;

-- ============================================================================================================
-- 2. AGREGAR COLUMNA tipo_ajuste A AJUSTES (para distinguir ajustes de transferencias)
-- ============================================================================================================
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns 
        WHERE table_name = 'ajustes' AND column_name = 'aju_tipo'
    ) THEN
        ALTER TABLE ajustes ADD COLUMN aju_tipo VARCHAR(3) DEFAULT 'AJU' 
            CHECK (aju_tipo IN ('AJU', 'TRA')); -- AJU=Ajuste, TRA=Transferencia
        RAISE NOTICE 'Columna aju_tipo agregada a ajustes';
    END IF;
    
    -- Agregar bodega destino para transferencias
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns 
        WHERE table_name = 'ajustes' AND column_name = 'id_bodega_destino'
    ) THEN
        ALTER TABLE ajustes ADD COLUMN id_bodega_destino VARCHAR(7);
        RAISE NOTICE 'Columna id_bodega_destino agregada a ajustes';
    END IF;
END $$;

-- ============================================================================================================
-- 3. PROCEDURE: CREAR AJUSTE DE INVENTARIO (pérdidas, daños, etc.)
-- ============================================================================================================
CREATE OR REPLACE FUNCTION p_crear_ajuste(
    p_descripcion VARCHAR(30) DEFAULT 'Ajuste de inventario',
    p_id_bodega VARCHAR(7) DEFAULT 'BOD0001',
    p_productos JSONB DEFAULT '[]'::JSONB,
    p_usuario VARCHAR(60) DEFAULT NULL
)
RETURNS TABLE (
    success BOOLEAN,
    message TEXT,
    ajuste_id VARCHAR
) AS $$
DECLARE
    v_id_ajuste VARCHAR(7);
    v_producto JSONB;
    v_producto_id VARCHAR(7);
    v_cantidad_ajuste INT;
    v_stock_actual INT;
    v_count INT := 0;
BEGIN
    -- Validar productos
    IF jsonb_array_length(p_productos) = 0 THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Debe incluir al menos un producto'::TEXT, NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Generar ID de ajuste (formato: A000001 para caber en VARCHAR(7))
    SELECT 'A' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_ajuste FROM 2) AS INTEGER)), 0) + 1)::TEXT, 6, '0')
    INTO v_id_ajuste
    FROM ajustes
    WHERE id_ajuste ~ '^A[0-9]+$';
    
    -- Crear cabecera del ajuste
    INSERT INTO ajustes (id_ajuste, aju_descripcion, aju_fecha_hora, aju_num_produc, aju_tipo, estado_aju)
    VALUES (v_id_ajuste, p_descripcion, CURRENT_TIMESTAMP, 0, 'AJU', 'APR');
    
    -- Procesar cada producto
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_producto_id := v_producto->>'id';
        v_cantidad_ajuste := (v_producto->>'cantidad')::INT; -- Positivo = aumentar, Negativo = reducir
        
        -- Verificar que el producto existe en la bodega
        SELECT pxb_saldo_final INTO v_stock_actual
        FROM proxbod WHERE id_producto = v_producto_id AND id_bodega = p_id_bodega;
        
        IF NOT FOUND THEN
            -- Crear registro en proxbod si no existe
            INSERT INTO proxbod (id_producto, id_bodega, pxb_saldo_inicial, pxb_saldo_final, pxb_fecha_alta, estado_pxb)
            VALUES (v_producto_id, p_id_bodega, 0, 0, CURRENT_DATE, 'ACT');
            v_stock_actual := 0;
        END IF;
        
        -- Validar que no quede stock negativo
        IF v_stock_actual + v_cantidad_ajuste < 0 THEN
            -- Rollback implícito al salir con error
            RETURN QUERY SELECT FALSE, 
                ('ERROR: Stock insuficiente para ' || v_producto_id || '. Actual: ' || v_stock_actual || ', Ajuste: ' || v_cantidad_ajuste)::TEXT,
                NULL::VARCHAR;
            RETURN;
        END IF;
        
        -- Insertar detalle del ajuste
        INSERT INTO proxaju (id_ajuste, id_bodega, id_producto, pxa_cantidad, pxa_qty_ajustada, estado_pxaju)
        VALUES (v_id_ajuste, p_id_bodega, v_producto_id, v_stock_actual, v_cantidad_ajuste, 'APR');
        
        -- Actualizar stock en proxbod
        UPDATE proxbod
        SET pxb_qty_ajustes = pxb_qty_ajustes + v_cantidad_ajuste,
            pxb_saldo_final = pxb_saldo_final + v_cantidad_ajuste
        WHERE id_producto = v_producto_id AND id_bodega = p_id_bodega;
        
        v_count := v_count + 1;
    END LOOP;
    
    -- Actualizar número de productos
    UPDATE ajustes SET aju_num_produc = v_count WHERE id_ajuste = v_id_ajuste;
    
    RETURN QUERY SELECT TRUE, ('Ajuste ' || v_id_ajuste || ' creado con ' || v_count || ' productos')::TEXT, v_id_ajuste;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- 4. PROCEDURE: TRANSFERENCIA ENTRE BODEGAS
-- ============================================================================================================
CREATE OR REPLACE FUNCTION p_transferir_bodega(
    p_descripcion VARCHAR(30) DEFAULT 'Transferencia',
    p_bodega_origen VARCHAR(7) DEFAULT 'BOD0001',
    p_bodega_destino VARCHAR(7) DEFAULT 'BOD0002',
    p_productos JSONB DEFAULT '[]'::JSONB,
    p_usuario VARCHAR(60) DEFAULT NULL
)
RETURNS TABLE (
    success BOOLEAN,
    message TEXT,
    ajuste_id VARCHAR
) AS $$
DECLARE
    v_id_ajuste VARCHAR(7);
    v_producto JSONB;
    v_producto_id VARCHAR(7);
    v_cantidad INT;
    v_stock_origen INT;
    v_count INT := 0;
BEGIN
    -- Validaciones
    IF p_bodega_origen = p_bodega_destino THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Bodega origen y destino no pueden ser iguales'::TEXT, NULL::VARCHAR;
        RETURN;
    END IF;
    
    IF jsonb_array_length(p_productos) = 0 THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Debe incluir al menos un producto'::TEXT, NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Generar ID
    SELECT 'T' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_ajuste FROM 2) AS INTEGER)), 0) + 1)::TEXT, 6, '0')
    INTO v_id_ajuste
    FROM ajustes
    WHERE id_ajuste ~ '^T[0-9]+$';
    
    -- Crear cabecera
    INSERT INTO ajustes (id_ajuste, aju_descripcion, aju_fecha_hora, aju_num_produc, aju_tipo, id_bodega_destino, estado_aju)
    VALUES (v_id_ajuste, SUBSTRING(p_descripcion, 1, 30), CURRENT_TIMESTAMP, 0, 'TRA', p_bodega_destino, 'APR');
    
    -- Procesar productos
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_producto_id := v_producto->>'id';
        v_cantidad := (v_producto->>'cantidad')::INT;
        
        IF v_cantidad <= 0 THEN
            RETURN QUERY SELECT FALSE, 'ERROR: Cantidad debe ser mayor a 0'::TEXT, NULL::VARCHAR;
            RETURN;
        END IF;
        
        -- Verificar stock en bodega origen
        SELECT pxb_saldo_final INTO v_stock_origen
        FROM proxbod WHERE id_producto = v_producto_id AND id_bodega = p_bodega_origen;
        
        IF NOT FOUND OR v_stock_origen < v_cantidad THEN
            RETURN QUERY SELECT FALSE, 
                ('ERROR: Stock insuficiente de ' || v_producto_id || ' en ' || p_bodega_origen)::TEXT,
                NULL::VARCHAR;
            RETURN;
        END IF;
        
        -- Registrar en detalle (bodega origen con cantidad negativa)
        INSERT INTO proxaju (id_ajuste, id_bodega, id_producto, pxa_cantidad, pxa_qty_ajustada, estado_pxaju)
        VALUES (v_id_ajuste, p_bodega_origen, v_producto_id, v_stock_origen, -v_cantidad, 'APR');
        
        -- Descontar de bodega origen
        UPDATE proxbod
        SET pxb_qty_egresos = pxb_qty_egresos + v_cantidad,
            pxb_saldo_final = pxb_saldo_final - v_cantidad
        WHERE id_producto = v_producto_id AND id_bodega = p_bodega_origen;
        
        -- Verificar si existe en bodega destino
        IF NOT EXISTS (SELECT 1 FROM proxbod WHERE id_producto = v_producto_id AND id_bodega = p_bodega_destino) THEN
            INSERT INTO proxbod (id_producto, id_bodega, pxb_saldo_inicial, pxb_qty_ingresos, pxb_saldo_final, pxb_fecha_alta, estado_pxb)
            VALUES (v_producto_id, p_bodega_destino, 0, v_cantidad, v_cantidad, CURRENT_DATE, 'ACT');
        ELSE
            UPDATE proxbod
            SET pxb_qty_ingresos = pxb_qty_ingresos + v_cantidad,
                pxb_saldo_final = pxb_saldo_final + v_cantidad
            WHERE id_producto = v_producto_id AND id_bodega = p_bodega_destino;
        END IF;
        
        v_count := v_count + 1;
    END LOOP;
    
    -- Actualizar número de productos
    UPDATE ajustes SET aju_num_produc = v_count WHERE id_ajuste = v_id_ajuste;
    
    RETURN QUERY SELECT TRUE, 
        ('Transferencia ' || v_id_ajuste || ': ' || v_count || ' productos de ' || p_bodega_origen || ' a ' || p_bodega_destino)::TEXT, 
        v_id_ajuste;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- 5. VISTAS PARA AJUSTES
-- ============================================================================================================
DROP VIEW IF EXISTS v_ajustes CASCADE;
CREATE OR REPLACE VIEW v_ajustes AS
SELECT 
    a.id_ajuste,
    a.aju_descripcion,
    a.aju_fecha_hora,
    COALESCE(a.aju_num_produc, 0) AS aju_num_produc,
    COALESCE(a.aju_tipo, 'AJU') AS aju_tipo,
    a.id_bodega_destino,
    a.estado_aju,
    COUNT(DISTINCT pa.id_producto) AS num_items,
    SUM(COALESCE(pa.pxa_qty_ajustada, 0)) AS total_ajustado
FROM ajustes a
LEFT JOIN proxaju pa ON a.id_ajuste = pa.id_ajuste
GROUP BY a.id_ajuste, a.aju_descripcion, a.aju_fecha_hora, a.aju_num_produc, 
         a.aju_tipo, a.id_bodega_destino, a.estado_aju;

DROP VIEW IF EXISTS v_ajustes_detalle CASCADE;
CREATE OR REPLACE VIEW v_ajustes_detalle AS
SELECT 
    pa.id_ajuste,
    pa.id_bodega,
    b.bod_descripcion AS bodega,
    pa.id_producto,
    p.pro_descripcion AS producto,
    pa.pxa_cantidad AS stock_anterior,
    pa.pxa_qty_ajustada AS cantidad_ajustada,
    (pa.pxa_cantidad + pa.pxa_qty_ajustada) AS stock_nuevo,
    pa.estado_pxaju AS estado
FROM proxaju pa
JOIN productos p ON pa.id_producto = p.id_producto
JOIN bodegas b ON pa.id_bodega = b.id_bodega;

-- ============================================================================================================
-- 6. PROCEDURE PARA LISTAR AJUSTES
-- ============================================================================================================
DROP FUNCTION IF EXISTS p_listar_ajustes(VARCHAR);
CREATE OR REPLACE FUNCTION p_listar_ajustes(
    p_tipo VARCHAR DEFAULT NULL
)
RETURNS TABLE (
    id_ajuste VARCHAR,
    aju_descripcion VARCHAR,
    aju_fecha_hora TIMESTAMP,
    aju_num_produc INT,
    aju_tipo VARCHAR,
    id_bodega_destino VARCHAR,
    estado_aju CHAR(3),
    num_items BIGINT,
    total_ajustado BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        v.id_ajuste,
        v.aju_descripcion,
        v.aju_fecha_hora,
        v.aju_num_produc,
        v.aju_tipo,
        v.id_bodega_destino,
        v.estado_aju,
        v.num_items,
        v.total_ajustado
    FROM v_ajustes v
    WHERE (p_tipo IS NULL OR v.aju_tipo = p_tipo)
    ORDER BY v.aju_fecha_hora DESC;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

-- ============================================================================================================
-- 7. PROCEDURE PARA LISTAR INVENTARIO POR BODEGA
-- ============================================================================================================
DROP FUNCTION IF EXISTS p_inventario_bodega(VARCHAR);
CREATE OR REPLACE FUNCTION p_inventario_bodega(
    p_bodega VARCHAR DEFAULT NULL
)
RETURNS TABLE (
    id_producto VARCHAR,
    producto VARCHAR,
    id_bodega VARCHAR,
    bodega VARCHAR,
    saldo_inicial INT,
    ingresos INT,
    egresos INT,
    ajustes INT,
    saldo_final INT,
    estado VARCHAR
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        pb.id_producto,
        p.pro_descripcion,
        pb.id_bodega,
        b.bod_descripcion,
        pb.pxb_saldo_inicial,
        pb.pxb_qty_ingresos,
        pb.pxb_qty_egresos,
        pb.pxb_qty_ajustes,
        pb.pxb_saldo_final,
        pb.estado_pxb::VARCHAR
    FROM proxbod pb
    JOIN productos p ON pb.id_producto = p.id_producto
    JOIN bodegas b ON pb.id_bodega = b.id_bodega
    WHERE (p_bodega IS NULL OR pb.id_bodega = p_bodega)
    ORDER BY pb.id_bodega, p.pro_descripcion;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

-- Verificación
DO $$ BEGIN RAISE NOTICE 'Script ejecutado. Módulo de ajustes y transferencias habilitado.'; END $$;
